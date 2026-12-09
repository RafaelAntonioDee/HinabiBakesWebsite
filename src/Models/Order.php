<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class Order extends Model {
    public const PAYMENT_TYPES = [
        'cod'   => 1,
        'gcash' => 2,
        'bank'  => 3,
    ];

    private const PAYMENT_STATUS_COD     = 1;
    private const PAYMENT_STATUS_PENDING = 3;
    private const BINAN_LAT = 14.3367;
    private const BINAN_LNG = 121.0806;

    /**
     * Calculate delivery fee based on Haversine distance from the store pin (₱40 within 5 km, +₱10 per started km beyond).
     */
    public static function calculateDeliveryFeeFromAddress(?array $address): float {
        if (!$address) {
            return 40.00;
        }
        $lat = isset($address['latitude']) && is_numeric($address['latitude']) ? (float)$address['latitude'] : null;
        $lng = isset($address['longitude']) && is_numeric($address['longitude']) ? (float)$address['longitude'] : null;

        if ($lat !== null && $lng !== null && ($lat != 0.0 || $lng != 0.0)) {
            $storeLoc = function_exists('storeLocation') ? storeLocation() : ['latitude' => self::BINAN_LAT, 'longitude' => self::BINAN_LNG];
            $baseLat = (float)($storeLoc['latitude'] ?? self::BINAN_LAT);
            $baseLng = (float)($storeLoc['longitude'] ?? self::BINAN_LNG);

            $earthRadiusKm = 6371.0;
            $dLat = deg2rad($lat - $baseLat);
            $dLng = deg2rad($lng - $baseLng);
            $a = sin($dLat / 2) * sin($dLat / 2)
                + cos(deg2rad($baseLat)) * cos(deg2rad($lat)) * sin($dLng / 2) * sin($dLng / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distanceKm = $earthRadiusKm * $c;

            if ($distanceKm <= 5.0) {
                return 40.00;
            }
            return (float)(40 + ((int)ceil($distanceKm - 5.0) * 10));
        }

        $city = strtolower(trim((string)($address['city'] ?? '')));
        return (str_contains($city, 'biñan') || str_contains($city, 'binan')) ? 40.00 : 60.00;
    }

    /**
     * Get all orders from order_details_v with items attached.
     */
    public function getAllOrders(?int $statusId = null, int $limit = 100, string $orderDir = 'DESC'): array {
        $dir = strtoupper($orderDir) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT * FROM order_details_v WHERE 1=1";
        $params = [];

        if ($statusId !== null && $statusId > 0) {
            $sql .= " AND status = :status";
            $params[':status'] = $statusId;
        }

        $sql .= " ORDER BY created_at {$dir}, id {$dir} LIMIT " . (int)$limit;

        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll() ?: [];

            $this->attachItemsToOrders($orders);
            return $orders;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get items for a specific order from order_items_details_v.
     */
    public function getOrderItems(int $orderId): array {
        try {
            $stmt = $this->getDb()->prepare(
                "SELECT * FROM order_items_details_v WHERE order_id = :order_id ORDER BY id ASC"
            );
            $stmt->execute([':order_id' => $orderId]);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get single order by ID from order_details_v.
     */
    public function findById(int $orderId): ?array {
        try {
            $stmt = $this->getDb()->prepare("SELECT * FROM order_details_v WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();
            if ($order) {
                $order['items'] = $this->getOrderItems($orderId);
                return $order;
            }
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Update order status via sproc_update_order_status().
     */
    public function updateStatus(int $orderId, int $statusId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_update_order_status(:order_id, :status_id, NULL)");
            $stmt->execute([
                ':order_id'  => $orderId,
                ':status_id' => $statusId,
            ]);
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log("Error updating status for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Kitchen Queue Summary from kitchen_baking_summary_v.
     */
    public function getKitchenBakingSummary(): array {
        try {
            $stmt = $this->getDb()->query(
                "SELECT * FROM kitchen_baking_summary_v ORDER BY total_needed DESC"
            );
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Overall order statistics for Baker & Admin Dashboards, optionally filtered by period.
     *
     * @param string|null $period 'today', 'week', 'month', 'year', or null/'all'
     */
    public function getOrderStats(?string $period = null): array {
        $db = $this->getDb();
        $period = strtolower(trim((string)($period ?? 'all')));

        $baseFilter = "NOT (is_preorder = TRUE AND preorder_accepted IS FALSE)";
        $localCreated = "(created_at AT TIME ZONE 'Asia/Manila')";
        $localNow = "(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')";
        $where = match ($period) {
            'today' => " WHERE {$baseFilter} AND {$localCreated}::date = {$localNow}::date",
            'week'  => " WHERE {$baseFilter} AND DATE_TRUNC('week', {$localCreated}) = DATE_TRUNC('week', {$localNow})",
            'month' => " WHERE {$baseFilter} AND DATE_TRUNC('month', {$localCreated}) = DATE_TRUNC('month', {$localNow})",
            'year'  => " WHERE {$baseFilter} AND DATE_TRUNC('year', {$localCreated}) = DATE_TRUNC('year', {$localNow})",
            default => " WHERE {$baseFilter}",
        };

        $sql = "SELECT
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(total_amount), 0) AS total_revenue,
                    COUNT(CASE WHEN status = 1 THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN status = 2 THEN 1 END) AS baking_count,
                    COUNT(CASE WHEN status = 3 THEN 1 END) AS ready_count,
                    COUNT(CASE WHEN status = 4 THEN 1 END) AS completed_count
                FROM orders{$where}";
        $empty = [
            'total_orders'    => 0,
            'total_revenue'   => 0,
            'pending_count'   => 0,
            'baking_count'    => 0,
            'ready_count'     => 0,
            'completed_count' => 0,
        ];
        try {
            $stmt = $db->query($sql);
            return $stmt->fetch() ?: $empty;
        } catch (PDOException $e) {
            return $empty;
        }
    }

    /**
     * Get all possible order statuses.
     */
    public function getAllStatuses(): array {
        $fallback = [
            ['id' => 1, 'status' => 'Pending'],
            ['id' => 2, 'status' => 'Baking'],
            ['id' => 3, 'status' => 'Ready for Delivery'],
            ['id' => 4, 'status' => 'Completed'],
        ];
        try {
            $stmt = $this->getDb()->query("SELECT id, status FROM order_status ORDER BY id ASC");
            return $stmt->fetchAll() ?: $fallback;
        } catch (PDOException $e) {
            return $fallback;
        }
    }

    /**
     * Transfer a user's cart into payments, orders, and order_items using stored procedures.
     *
     * @return array{success: bool, order_id?: int, order_number?: string, status_id?: int, status_name?: string, total?: float, error?: string}
     */
    public function createFromCart(
        int $userId,
        int $addressId,
        int $paymentTypeId = 1,
        float $deliveryFee = 40.00,
        ?string $customerNote = null,
        ?string $discountCode = null,
        ?string $transactionNumber = null
    ): array {
        $db = $this->getDb();

        try {
            $db->beginTransaction();

            $cartStmt = $db->prepare(
                "SELECT id, product_id, quantity, customer_note FROM carts WHERE user_id = :user_id ORDER BY id ASC"
            );
            $cartStmt->execute([':user_id' => $userId]);
            $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($cartItems)) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Your cart is empty.'];
            }

            $qtyByProduct = [];
            foreach ($cartItems as $item) {
                $pid = (int)$item['product_id'];
                $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int)$item['quantity'];
            }
            $productIds = array_keys($qtyByProduct);
            sort($productIds, SORT_NUMERIC);

            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $lockStmt = $db->prepare(
                "SELECT id, name, price, stock, is_active FROM products WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE"
            );
            $lockStmt->execute($productIds);
            $lockedProducts = [];
            foreach ($lockStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                $lockedProducts[(int)$pRow['id']] = $pRow;
            }

            foreach ($qtyByProduct as $pid => $totalQty) {
                $prod = $lockedProducts[$pid] ?? null;
                $stock = $prod ? max(0, (int)($prod['stock'] ?? 0)) : 0;
                $itemName = $prod ? trim((string)($prod['name'] ?? 'Item')) : 'Item';
                if (!$prod || empty($prod['is_active'])) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "{$itemName} is no longer available."];
                }
                if ($totalQty > $stock) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Only {$stock} {$itemName} left in stock. Please update your cart."];
                }
            }

            $subtotal = 0.0;
            $noteParts = [];
            $checkoutNote = trim((string)($customerNote ?? ''));
            if ($checkoutNote !== '') {
                $noteParts[] = $checkoutNote;
            }
            foreach ($cartItems as $item) {
                $prod = $lockedProducts[(int)$item['product_id']];
                $subtotal += (float)$prod['price'] * (int)$item['quantity'];
                $itemNote = trim((string)($item['customer_note'] ?? ''));
                if ($itemNote !== '') {
                    $noteParts[] = trim((string)($prod['name'] ?? 'Item')) . ": {$itemNote}";
                }
            }
            $orderCustomerNote = implode(' | ', $noteParts);
            $subtotal = round($subtotal, 2);
            if ($subtotal < 100.00) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Minimum order amount is ₱100.00 before checkout.'];
            }

            $discountId = null;
            $discountAmount = 0.0;
            $cleanCode = strtoupper(trim((string)($discountCode ?? '')));
            if ($cleanCode !== '') {
                $discRes = (new DiscountCode())->validateForUse($cleanCode);
                if (!$discRes['success']) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $discRes['error'] ?? "Promo code '{$cleanCode}' is invalid or inactive."];
                }
                $discRow = $discRes['discount'];
                $discountId = (int)$discRow['id'];
                $useStmt = $db->prepare("CALL sproc_use_discount_code(:id, NULL)");
                $useStmt->execute([':id' => $discountId]);
                if (!$this->readSprocStatus($useStmt)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $this->lastError ?: "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $db->exec("CALL sproc_deactivate_exhausted_discounts()");
                $discountAmount = round($subtotal * ((float)$discRow['discount'] / 100.0), 2);
            }

            $discountedSubtotal = max(0.0, round($subtotal - $discountAmount, 2));
            $totalAmount = round($discountedSubtotal + $deliveryFee, 2);
            $orderNumber = 'HB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

            // Deduct stock via sproc_deduct_product_stock
            $deductStmt = $db->prepare("CALL sproc_deduct_product_stock(:id, :qty, NULL)");
            foreach ($qtyByProduct as $pid => $totalQty) {
                $deductStmt->execute([':id' => $pid, ':qty' => $totalQty]);
                if (!$this->readSprocStatus($deductStmt)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $this->lastError ?: 'Product out of stock.'];
                }
            }

            // 1. Create payment record via sproc_insert_payment
            $paymentStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod'])
                ? self::PAYMENT_STATUS_COD
                : self::PAYMENT_STATUS_PENDING;
            $tx = ($paymentTypeId === self::PAYMENT_TYPES['gcash']) ? trim((string)($transactionNumber ?? '')) : '';
            $payStmt = $db->prepare("CALL sproc_insert_payment(:payment_type, :payment_status, :tx, NULL, NULL)");
            $payStmt->bindValue(':payment_type', $paymentTypeId, PDO::PARAM_INT);
            $payStmt->bindValue(':payment_status', $paymentStatusId, PDO::PARAM_INT);
            $payStmt->bindValue(':tx', $tx === '' ? null : $tx, $tx === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $payStmt->execute();
            if (!$this->readSprocStatus($payStmt, $payRow)) {
                $db->rollBack();
                return ['success' => false, 'error' => $this->lastError ?: 'Unable to create payment record.'];
            }
            $paymentId = (int)($payRow['new_payment_id'] ?? 0);

            // 2. Create order record via sproc_insert_order (COD -> 2 Baking; GCash/Bank -> 1 Pending)
            $orderStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod']) ? 2 : 1;
            $ordStmt = $db->prepare(
                "CALL sproc_insert_order(
                    :order_number, :user_id, :address_id, :status, :subtotal, :delivery_fee,
                    :total_amount, :payment_id, :customer_note, :discount_id, FALSE, NULL, NULL, NULL
                )"
            );
            $ordStmt->bindValue(':order_number', $orderNumber);
            $ordStmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $ordStmt->bindValue(':address_id', $addressId, PDO::PARAM_INT);
            $ordStmt->bindValue(':status', $orderStatusId, PDO::PARAM_INT);
            $ordStmt->bindValue(':subtotal', $subtotal);
            $ordStmt->bindValue(':delivery_fee', $deliveryFee);
            $ordStmt->bindValue(':total_amount', $totalAmount);
            $ordStmt->bindValue(':payment_id', $paymentId, PDO::PARAM_INT);
            $ordStmt->bindValue(':customer_note', $orderCustomerNote === '' ? null : $orderCustomerNote, $orderCustomerNote === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $ordStmt->bindValue(':discount_id', $discountId, $discountId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $ordStmt->execute();
            if (!$this->readSprocStatus($ordStmt, $ordRow)) {
                $db->rollBack();
                return ['success' => false, 'error' => $this->lastError ?: 'Unable to create order.'];
            }
            $orderId = (int)($ordRow['new_order_id'] ?? 0);

            // 3. Transfer cart items via sproc_insert_order_item & clear cart via sproc_clear_cart
            $itemStmt = $db->prepare("CALL sproc_insert_order_item(:order_id, :product_id, :quantity, NULL)");
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => (int)$item['product_id'],
                    ':quantity'   => (int)$item['quantity'],
                ]);
                if (!$this->readSprocStatus($itemStmt)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $this->lastError ?: 'Unable to add order item.'];
                }
            }

            $clearStmt = $db->prepare("CALL sproc_clear_cart(:user_id, NULL)");
            $clearStmt->execute([':user_id' => $userId]);
            $this->readSprocStatus($clearStmt);

            $db->commit();

            return [
                'success'      => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'status_id'    => $orderStatusId,
                'status_name'  => $orderStatusId === 2 ? 'Baking' : 'Pending',
                'total'        => $totalAmount,
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errMsg = $this->extractDbErrorMessage($e, 'Failed to place order. Please try again.');
            error_log("Error creating order from cart for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => $errMsg];
        }
    }

    /**
     * Create a Pre-Order using stored procedures (does not deduct ready stock).
     *
     * @return array{success: bool, order_id?: int, order_number?: string, total?: float, error?: string}
     */
    public function createPreOrder(
        int $userId,
        int $addressId,
        array $items,
        string $preorderDeadline,
        int $paymentTypeId = 2,
        float $deliveryFee = 40.00,
        ?string $customerNote = null,
        ?string $discountCode = null
    ): array {
        $db = $this->getDb();

        try {
            $db->beginTransaction();

            $qtyByProduct = [];
            foreach ($items as $item) {
                $pid = (int)($item['product_id'] ?? $item['id'] ?? 0);
                $qty = max(1, min(200, (int)($item['quantity'] ?? $item['qty'] ?? 1)));
                if ($pid > 0) {
                    $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + $qty;
                }
            }
            if (empty($qtyByProduct)) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Please select at least one item to pre-order.'];
            }

            $productIds = array_keys($qtyByProduct);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $prodStmt = $db->prepare("SELECT id, name, price, is_active FROM products WHERE id IN ({$placeholders})");
            $prodStmt->execute($productIds);
            $products = [];
            foreach ($prodStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                $products[(int)$pRow['id']] = $pRow;
            }

            $subtotal = 0.0;
            foreach ($qtyByProduct as $pid => $qty) {
                $prod = $products[$pid] ?? null;
                if (!$prod || empty($prod['is_active'])) {
                    $db->rollBack();
                    $itemName = $prod['name'] ?? 'An item';
                    return ['success' => false, 'error' => "{$itemName} is no longer available for pre-order."];
                }
                $subtotal += (float)$prod['price'] * $qty;
            }
            $subtotal = round($subtotal, 2);
            if ($subtotal < 100.00) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Minimum pre-order amount is ₱100.00.'];
            }

            $discountId = null;
            $discountAmount = 0.0;
            $cleanCode = strtoupper(trim((string)($discountCode ?? '')));
            if ($cleanCode !== '') {
                $discRes = (new DiscountCode())->validateForUse($cleanCode);
                if (!$discRes['success']) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $discRes['error'] ?? "Promo code '{$cleanCode}' is invalid or inactive."];
                }
                $discRow = $discRes['discount'];
                $discountId = (int)$discRow['id'];
                $useStmt = $db->prepare("CALL sproc_use_discount_code(:id, NULL)");
                $useStmt->execute([':id' => $discountId]);
                if (!$this->readSprocStatus($useStmt)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $this->lastError ?: "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $db->exec("CALL sproc_deactivate_exhausted_discounts()");
                $discountAmount = round($subtotal * ((float)$discRow['discount'] / 100.0), 2);
            }

            $discountedSubtotal = max(0.0, round($subtotal - $discountAmount, 2));
            $totalAmount = round($discountedSubtotal + $deliveryFee, 2);
            $orderNumber = 'HB-PO-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $note = trim((string)($customerNote ?? ''));

            // 1. Payment record via sproc_insert_payment
            $paymentStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod'])
                ? self::PAYMENT_STATUS_COD
                : self::PAYMENT_STATUS_PENDING;
            $payStmt = $db->prepare("CALL sproc_insert_payment(:payment_type, :payment_status, NULL, NULL, NULL)");
            $payStmt->bindValue(':payment_type', $paymentTypeId, PDO::PARAM_INT);
            $payStmt->bindValue(':payment_status', $paymentStatusId, PDO::PARAM_INT);
            $payStmt->execute();
            if (!$this->readSprocStatus($payStmt, $payRow)) {
                $db->rollBack();
                return ['success' => false, 'error' => $this->lastError ?: 'Unable to create payment record.'];
            }
            $paymentId = (int)($payRow['new_payment_id'] ?? 0);

            // 2. Order record via sproc_insert_order
            $ordStmt = $db->prepare(
                "CALL sproc_insert_order(
                    :order_number, :user_id, :address_id, 1, :subtotal, :delivery_fee,
                    :total_amount, :payment_id, :customer_note, :discount_id, TRUE, CAST(:preorder_deadline AS TIMESTAMPTZ), NULL, NULL
                )"
            );
            $ordStmt->bindValue(':order_number', $orderNumber);
            $ordStmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $ordStmt->bindValue(':address_id', $addressId, PDO::PARAM_INT);
            $ordStmt->bindValue(':subtotal', $subtotal);
            $ordStmt->bindValue(':delivery_fee', $deliveryFee);
            $ordStmt->bindValue(':total_amount', $totalAmount);
            $ordStmt->bindValue(':payment_id', $paymentId, PDO::PARAM_INT);
            $ordStmt->bindValue(':customer_note', $note === '' ? null : $note, $note === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $ordStmt->bindValue(':discount_id', $discountId, $discountId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $ordStmt->bindValue(':preorder_deadline', $preorderDeadline);
            $ordStmt->execute();
            if (!$this->readSprocStatus($ordStmt, $ordRow)) {
                $db->rollBack();
                return ['success' => false, 'error' => $this->lastError ?: 'Unable to create pre-order.'];
            }
            $orderId = (int)($ordRow['new_order_id'] ?? 0);

            // 3. Order items via sproc_insert_order_item
            $itemStmt = $db->prepare("CALL sproc_insert_order_item(:order_id, :product_id, :quantity, NULL)");
            foreach ($qtyByProduct as $pid => $qty) {
                $itemStmt->execute([':order_id' => $orderId, ':product_id' => $pid, ':quantity' => $qty]);
                if (!$this->readSprocStatus($itemStmt)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $this->lastError ?: 'Unable to add pre-order item.'];
                }
            }

            $db->commit();

            return [
                'success'      => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'total'        => $totalAmount,
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errMsg = $this->extractDbErrorMessage($e, 'Failed to schedule pre-order.');
            error_log("Error creating pre-order for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => $errMsg];
        }
    }

    /**
     * Get all orders belonging to a specific user from order_details_v.
     */
    public function findByUser(int|string $userId): array {
        try {
            $stmt = $this->getDb()->prepare(
                "SELECT * FROM order_details_v WHERE user_id = :user_id ORDER BY created_at DESC, id DESC"
            );
            $stmt->execute([':user_id' => (int)$userId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $this->attachItemsToOrders($orders);
            return $orders;
        } catch (PDOException $e) {
            error_log("Error fetching orders for user {$userId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Mark a pre-order as accepted via sproc_accept_preorder().
     */
    public function acceptPreOrder(int $orderId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_accept_preorder(:id, NULL)");
            $stmt->execute([':id' => $orderId]);
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log("Error accepting pre-order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark a pre-order as declined via sproc_decline_preorder().
     */
    public function declinePreOrder(int $orderId, ?string $reason = null): bool {
        try {
            $cleanReason = trim((string)($reason ?? ''));
            $stmt = $this->getDb()->prepare("CALL sproc_decline_preorder(:id, :reason, NULL)");
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':reason', $cleanReason === '' ? null : $cleanReason, $cleanReason === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log("Error declining pre-order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Record GCash reference number via sproc_submit_gcash_payment().
     */
    public function submitGcashPayment(int $orderId, int $userId, string $transactionNumber): bool {
        $db = $this->getDb();
        $tx = trim($transactionNumber);
        if ($tx === '') {
            return false;
        }

        try {
            $stmt = $db->prepare(
                "SELECT id, payment_id, is_preorder, preorder_accepted, payment_type_id
                 FROM order_details_v
                 WHERE id = :id AND user_id = :user_id
                 LIMIT 1"
            );
            $stmt->execute([':id' => $orderId, ':user_id' => $userId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || (int)($order['payment_type_id'] ?? 0) !== self::PAYMENT_TYPES['gcash'] || empty($order['payment_id'])) {
                return false;
            }
            if (!empty($order['is_preorder']) && empty($order['preorder_accepted'])) {
                return false;
            }

            $upd = $db->prepare("CALL sproc_submit_gcash_payment(:payment_id, :order_id, :tx, NULL)");
            $upd->bindValue(':payment_id', (int)$order['payment_id'], PDO::PARAM_INT);
            $upd->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $upd->bindValue(':tx', $tx);
            $upd->execute();
            return $this->readSprocStatus($upd);
        } catch (\Throwable $e) {
            error_log("Error submitting GCash payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Baker/Admin verifies a GCash payment via sproc_verify_gcash_payment().
     */
    public function verifyPayment(int $orderId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_verify_gcash_payment(:order_id, NULL)");
            $stmt->execute([':order_id' => $orderId]);
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log("Error verifying payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Baker/Admin declines a submitted GCash payment via sproc_decline_gcash_payment().
     */
    public function declinePayment(int $orderId, ?string $reason = null): bool {
        $cleanReason = trim((string)($reason ?? ''));
        if ($cleanReason === '') {
            $cleanReason = 'GCash reference could not be verified. Please double-check and submit again.';
        }
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_decline_gcash_payment(:order_id, :reason, NULL)");
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':reason', $cleanReason);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (\Throwable $e) {
            error_log("Error declining payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cancel (delete) a Pending order owned by the user via sproc_cancel_order().
     */
    public function cancel(int|string $orderId, int|string $userId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_cancel_order(:id, :user_id, NULL)");
            $stmt->bindValue(':id', (int)$orderId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', (int)$userId, PDO::PARAM_INT);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (\Throwable $e) {
            error_log("Error cancelling order {$orderId} for user {$userId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find a single order owned by a specific user from order_details_v.
     */
    public function findByIdAndUser(int|string $orderId, int|string $userId): ?array {
        try {
            $stmt = $this->getDb()->prepare(
                "SELECT * FROM order_details_v WHERE id = :id AND user_id = :user_id LIMIT 1"
            );
            $stmt->execute([':id' => (int)$orderId, ':user_id' => (int)$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Batch-attach order items from order_items_details_v to an array of orders.
     */
    private function attachItemsToOrders(array &$orders): void {
        if (empty($orders)) {
            return;
        }
        $orderIds = array_map(fn($o) => (int)$o['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $itemsStmt = $this->getDb()->prepare(
            "SELECT * FROM order_items_details_v WHERE order_id IN ({$placeholders}) ORDER BY id ASC"
        );
        $itemsStmt->execute($orderIds);
        $allItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $itemsByOrder = [];
        foreach ($allItems as $item) {
            $itemsByOrder[(int)$item['order_id']][] = $item;
        }

        foreach ($orders as &$order) {
            $order['items'] = $itemsByOrder[(int)$order['id']] ?? [];
        }
        unset($order);
    }
}
