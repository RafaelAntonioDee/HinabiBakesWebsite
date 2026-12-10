<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;

class BakerController extends Controller {
    private Order $orderModel;
    private Product $productModel;
    private AuditLog $auditLog;

    public function __construct() {
        // Enforce RBAC: Only Baker and Admin accounts can access
        Session::requireRole(['baker', 'admin']);
        $this->orderModel = new Order();
        $this->productModel = new Product();
        $this->auditLog = new AuditLog();
    }

    /**
     * Filter out completed, cancelled, declined pre-orders, and unpaid GCash orders without a transaction number.
     */
    private function filterVisibleQueueOrders(array $allOrders): array {
        return array_values(array_filter($allOrders, function ($o) {
            $st = (int)($o['status'] ?? 0);
            if ($st === 4 || $st === 5) {
                return false;
            }
            $pa = $o['preorder_accepted'] ?? null;
            $isDeclined = !empty($o['is_preorder']) && ($pa === false || $pa === 0 || $pa === '0' || $pa === 'f' || $pa === 'false');
            if ($isDeclined) {
                return false;
            }

            // Keep pre-orders awaiting initial review; hide other pending GCash orders without a transaction number
            $isPreorderAwaitingReview = !empty($o['is_preorder']) && $pa === null && $st === 1;
            if (!$isPreorderAwaitingReview) {
                $isGcash = ((int)($o['payment_type_id'] ?? 0) === 2);
                $isPaymentPending = ((int)($o['payment_status_id'] ?? 3) === 3);
                $hasTx = trim((string)($o['transaction_number'] ?? '')) !== '';
                if ($isGcash && $isPaymentPending && !$hasTx) {
                    return false;
                }
            }
            return true;
        }));
    }

    /**
     * Count visible kitchen queue orders per category so tab/KPI badges match displayed cards.
     */
    private function buildQueueCounts(array $visibleQueue): array {
        return [
            'active'   => count($visibleQueue),
            'preorder' => count(array_filter($visibleQueue, fn($o) => !empty($o['is_preorder']))),
            'pending'  => count(array_filter($visibleQueue, fn($o) => (int)($o['status'] ?? 0) === 1)),
            'baking'   => count(array_filter($visibleQueue, fn($o) => (int)($o['status'] ?? 0) === 2)),
            'ready'    => count(array_filter($visibleQueue, fn($o) => (int)($o['status'] ?? 0) === 3)),
        ];
    }

    /**
     * Gather Baker Dashboard payload for initial render and live polling.
     */
    private function getDashboardPayload(): array {
        $visibleQueue = $this->filterVisibleQueueOrders($this->orderModel->getAllOrders(null, 200, 'ASC'));
        $queueCounts = $this->buildQueueCounts($visibleQueue);
        $stats = $this->orderModel->getOrderStats();
        $stats['pending_count'] = $queueCounts['pending'];
        $stats['baking_count'] = $queueCounts['baking'];
        $stats['ready_count'] = $queueCounts['ready'];

        // Show newest visible active orders first on dashboard overview
        $activeOrders = array_slice(array_reverse($visibleQueue), 0, 10);
        $bakingQueue = $this->orderModel->getKitchenBakingSummary();
        $products = $this->productModel->allForManagement();
        $outOfStockCount = count(array_filter($products, fn($p) => ((int)($p['stock'] ?? 0) <= 0) || empty($p['is_active'])));

        return [
            'stats'           => $stats,
            'bakingQueue'     => $bakingQueue,
            'activeOrders'    => $activeOrders,
            'totalProducts'   => count($products),
            'outOfStockCount' => $outOfStockCount,
        ];
    }

    /**
     * Baker Kitchen Dashboard Overview
     */
    public function index(): void {
        $this->view('baker/dashboard', array_merge(
            ['pageTitle' => 'Baker Kitchen Dashboard - Hinabi Bakes'],
            $this->getDashboardPayload()
        ), false);
    }

    /**
     * Live JSON snapshot for Baker Kitchen Dashboard polling
     */
    public function liveData(): void {
        $this->json(array_merge(['success' => true], $this->getDashboardPayload()));
    }

    /**
     * Kitchen Orders Queue with Status Management
     */
    public function orders(): void {
        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
        $typeFilter = strtolower(trim((string)($_GET['type'] ?? '')));
        if ($statusFilter === 4) {
            $statusFilter = null;
        }

        // Always build full visible queue first so all category counts match displayed cards
        $visibleQueue = $this->filterVisibleQueueOrders($this->orderModel->getAllOrders(null, 200, 'ASC'));
        $queueCounts = $this->buildQueueCounts($visibleQueue);

        if ($typeFilter === 'preorder') {
            $orders = array_values(array_filter($visibleQueue, fn($o) => !empty($o['is_preorder'])));
        } elseif ($statusFilter !== null) {
            $orders = array_values(array_filter($visibleQueue, fn($o) => (int)($o['status'] ?? 0) === $statusFilter));
        } else {
            $orders = $visibleQueue;
        }

        $statuses = $this->orderModel->getAllStatuses();
        $stats = $this->orderModel->getOrderStats();
        $stats['pending_count'] = $queueCounts['pending'];
        $stats['baking_count'] = $queueCounts['baking'];
        $stats['ready_count'] = $queueCounts['ready'];
        $bakingQueue = $this->orderModel->getKitchenBakingSummary();

        $this->view('baker/orders', [
            'pageTitle'     => 'Baking Queue & Orders - Hinabi Bakes',
            'orders'        => $orders,
            'statuses'      => $statuses,
            'currentFilter' => $statusFilter,
            'typeFilter'    => $typeFilter,
            'queueCounts'   => $queueCounts,
            'preorderCount' => $queueCounts['preorder'],
            'stats'         => $stats,
            'bakingQueue'   => $bakingQueue,
        ], false);
    }

    /**
     * Update order status (Pending -> Baking -> Ready -> Completed)
     */
    public function updateOrderStatus(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $statusId = (int)($_POST['status_id'] ?? 0);

        if ($orderId <= 0 || $statusId <= 0) {
            $err = 'Invalid order or status selection.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/orders');
            return;
        }

        $success = $this->orderModel->updateStatus($orderId, $statusId);
        if ($success) {
            if ($statusId >= 2) {
                $this->orderModel->verifyPayment($orderId);
            }
            $statusLabels = [
                1 => 'Pending',
                2 => 'Baking / In Oven',
                3 => 'Ready for Delivery',
                4 => 'Completed',
            ];
            $label = $statusLabels[$statusId] ?? "Status #{$statusId}";
            $msg = "Order #{$orderId} updated to {$label}!";
            $this->auditLog->log('Updated Order Status', 'order', $orderId, "Order #{$orderId} changed to {$label}");
            if ($this->isAjax()) {
                $this->json([
                    'success'     => true,
                    'message'     => $msg,
                    'order_id'    => $orderId,
                    'status_id'   => $statusId,
                    'status_name' => $label,
                ]);
            }
            flash('success', $msg);
        } else {
            $err = "Could not update order #{$orderId}.";
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/orders');
    }

    /**
     * Decline a pre-order (sets preorder_accepted = FALSE)
     */
    public function declinePreOrder(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $reason = trim((string)($_POST['decline_reason'] ?? ''));
        if ($orderId <= 0) {
            $err = 'Invalid pre-order selected.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/orders');
            return;
        }

        $declined = $this->orderModel->declinePreOrder($orderId, $reason);
        if ($declined) {
            $msg = "Pre-order #{$orderId} has been declined.";
            $detail = $reason !== '' ? "Declined pre-order #{$orderId} (Reason: {$reason})" : "Declined pre-order #{$orderId}";
            $this->auditLog->log('Declined Pre-Order', 'order', $orderId, $detail);
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/baker/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not decline pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/orders');
    }

    /**
     * Accept/verify a pre-order so the customer can proceed to GCash payment
     */
    public function acceptPreOrder(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $err = 'Invalid pre-order selected.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/orders');
            return;
        }

        $accepted = $this->orderModel->acceptPreOrder($orderId);
        if ($accepted) {
            $msg = "Pre-order #{$orderId} accepted! Customer can now complete GCash payment.";
            $this->auditLog->log('Accepted Pre-Order', 'order', $orderId, "Verified and accepted pre-order #{$orderId}");
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/baker/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not accept pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/orders');
    }

    /**
     * Verify GCash payment for an order (sets payment_status = 2 Paid)
     */
    public function verifyPayment(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $err = 'Invalid order selected.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/orders');
            return;
        }

        $verified = $this->orderModel->verifyPayment($orderId);
        if ($verified) {
            $msg = "GCash payment verified for Order #{$orderId}!";
            $this->auditLog->log('Verified GCash Payment', 'order', $orderId, "Verified GCash payment for Order #{$orderId}");
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/baker/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not verify payment.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/orders');
    }

    /**
     * Decline a GCash payment with a reason so the customer can re-submit
     */
    public function declinePayment(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $reason = trim((string)($_POST['decline_reason'] ?? ''));
        if ($orderId <= 0) {
            $err = 'Invalid order selected.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/orders');
            return;
        }

        $declined = $this->orderModel->declinePayment($orderId, $reason);
        if ($declined) {
            $msg = "GCash payment declined for Order #{$orderId}. Customer can submit a new reference.";
            $this->auditLog->log('Declined GCash Payment', 'order', $orderId, "Declined GCash payment for Order #{$orderId}" . ($reason !== '' ? " — Reason: {$reason}" : ''));
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/baker/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not decline payment.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/orders');
    }

    /**
     * Inventory & Flavor Stock Management
     */
    public function inventory(): void {
        $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
        $search = trim($_GET['search'] ?? '');

        $products = $this->productModel->allForManagement($categoryId, $search);
        $categories = $this->productModel->getCategories();

        $this->view('baker/inventory', [
            'pageTitle'       => 'Kitchen Inventory - Hinabi Bakes',
            'products'        => $products,
            'categories'      => $categories,
            'selectedCategory'=> $categoryId,
            'searchQuery'     => $search,
        ], false);
    }

    /**
     * Toggle product availability (In Stock / Sold Out)
     */
    public function toggleStock(): void {
        $productId = (int)($_POST['product_id'] ?? 0);

        if ($productId <= 0) {
            $err = 'Invalid product selected.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/baker/inventory');
            return;
        }

        $product = $this->productModel->findById($productId);
        if (!$product) {
            $err = 'Product not found.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 404);
            }
            flash('error', $err);
            $this->redirect('/baker/inventory');
            return;
        }

        $toggled = $this->productModel->toggleAvailability($productId);
        if ($toggled) {
            $isAvailable = ((int)($product['stock'] ?? 0) <= 0);
            $newStock = $isAvailable ? 1 : 0;
            $msg = "Updated stock status for '" . $product['name'] . "'!";
            $this->auditLog->log('Toggled Product Stock', 'product', $productId, "Set '{$product['name']}' stock to {$newStock}");
            if ($this->isAjax()) {
                $this->json([
                    'success'      => true,
                    'message'      => $msg,
                    'product_id'   => $productId,
                    'stock'        => $newStock,
                    'is_available' => $isAvailable,
                ]);
            }
            flash('success', "Updated stock status for '" . htmlspecialchars($product['name']) . "'!");
        } else {
            $err = 'Failed to update stock status.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/inventory');
    }

    /**
     * Add estimated batter yield to product stock (POST / AJAX)
     */
    public function addStock(): void {
        $productId = (int)($_POST['product_id'] ?? 0);
        $amount = (int)($_POST['amount'] ?? 0);

        if ($productId <= 0 || $amount <= 0 || $amount > 1000) {
            $err = 'Please enter a valid stock amount between 1 and 1000.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/baker/inventory');
            return;
        }

        $product = $this->productModel->findById($productId);
        if (!$product) {
            $err = 'Product not found.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 404);
            }
            flash('error', $err);
            $this->redirect('/baker/inventory');
            return;
        }

        $newStock = $this->productModel->addStock($productId, $amount);
        if ($newStock !== null) {
            $oldStock = max(0, $newStock - $amount);
            $msg = "Added {$amount} to '" . $product['name'] . "' (New stock: {$newStock}).";
            $this->auditLog->log(
                'Added Stock',
                'product',
                $productId,
                "Added +{$amount} to '{$product['name']}' ({$oldStock} → {$newStock})"
            );
            if ($this->isAjax()) {
                $this->json([
                    'success'      => true,
                    'message'      => $msg,
                    'product_id'   => $productId,
                    'added'        => $amount,
                    'stock'        => $newStock,
                    'is_available' => $newStock > 0,
                ]);
            }
            flash('success', $msg);
        } else {
            $err = 'Failed to add stock.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/baker/inventory');
    }
}
