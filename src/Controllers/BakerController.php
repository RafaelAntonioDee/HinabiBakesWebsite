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
     * Baker Kitchen Dashboard Overview
     */
    public function index(): void {
        $stats = $this->orderModel->getOrderStats();
        $bakingQueue = $this->orderModel->getKitchenBakingSummary();
        $activeOrders = $this->orderModel->getAllOrders(null, 10);
        $products = $this->productModel->allForManagement();

        // Calculate out-of-stock items
        $outOfStockCount = count(array_filter($products, fn($p) => ((int)($p['stock'] ?? 0) <= 0) || empty($p['is_active'])));

        $this->view('baker/dashboard', [
            'pageTitle'       => 'Baker Kitchen Dashboard - Hinabi Bakes',
            'stats'           => $stats,
            'bakingQueue'     => $bakingQueue,
            'activeOrders'    => $activeOrders,
            'totalProducts'   => count($products),
            'outOfStockCount' => $outOfStockCount,
        ], false);
    }

    /**
     * Live JSON snapshot for Baker Kitchen Dashboard polling
     */
    public function liveData(): void {
        $stats = $this->orderModel->getOrderStats();
        $bakingQueue = $this->orderModel->getKitchenBakingSummary();
        $activeOrders = $this->orderModel->getAllOrders(null, 10);
        $products = $this->productModel->allForManagement();
        $outOfStockCount = count(array_filter($products, fn($p) => ((int)($p['stock'] ?? 0) <= 0) || empty($p['is_active'])));

        $this->json([
            'success'         => true,
            'stats'           => $stats,
            'bakingQueue'     => $bakingQueue,
            'activeOrders'    => $activeOrders,
            'totalProducts'   => count($products),
            'outOfStockCount' => $outOfStockCount,
        ]);
    }

    /**
     * Kitchen Orders Queue with Status Management
     */
    public function orders(): void {
        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
        if ($statusFilter === 4) {
            $statusFilter = null;
        }
        $orders = array_values(array_filter(
            $this->orderModel->getAllOrders($statusFilter, 100, 'ASC'),
            fn($o) => (int)($o['status'] ?? 0) !== 4
        ));
        $statuses = $this->orderModel->getAllStatuses();
        $stats = $this->orderModel->getOrderStats();
        $bakingQueue = $this->orderModel->getKitchenBakingSummary();

        $this->view('baker/orders', [
            'pageTitle'    => 'Baking Queue & Orders - Hinabi Bakes',
            'orders'       => $orders,
            'statuses'     => $statuses,
            'currentFilter'=> $statusFilter,
            'stats'        => $stats,
            'bakingQueue'  => $bakingQueue,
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
