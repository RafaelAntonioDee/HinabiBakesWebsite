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
     * Calculate delivery fee based on Haversine distance from Biñan City (₱40 within 5 km, +₱10/km beyond).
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

    public function createOrder(int $userId, array $address, array $items, string $paymentMethod, string $note = ''): array {
        $db = $this->getDb();

       $ids = array_map('intval', array_keys($items));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
        $products = [];
        foreach ($stmt->fetchAll() as $row) {
            $products[(int)$row['id']] = $row;
        }

        $subtotal = 0.0;
        foreach ($items as $productId => $qty) {
            $product = $products[(int)$productId] ?? null;
            if ($product === null || empty($product['is_active'])
                || (array_key_exists('stock', $product) && (int)$product['stock'] <= 0)) {
                $name = $product['name'] ?? 'An item in your cart';
                return ['success' => false, 'message' => "{$name} is no longer available. Please update your cart."];
            }
            $subtotal += (float)$product['price'] * $qty;
        }

        $deliveryFee   = 0.00;
        $total         = $subtotal + $deliveryFee;
        $paymentTypeId = self::PAYMENT_TYPES[$paymentMethod] ?? self::PAYMENT_TYPES['cod'];
        $paymentStatus = $paymentTypeId === self::PAYMENT_TYPES['cod'] ? self::PAYMENT_STATUS_COD : self::PAYMENT_STATUS_PENDING;
        $orderNumber   = 'HB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        try {
            $db->beginTransaction();

            // Delivery address
            $stmt = $db->prepare("INSERT INTO address_details
                    (user_id, recipient_name, phone_number, street_address, barangay, city, delivery_notes, is_default)
                VALUES (:user_id, :recipient_name, :phone_number, :street_address, :barangay, :city, :delivery_notes, FALSE)");
            $stmt->execute([
                ':user_id'        => $userId,
                ':recipient_name' => $address['recipient_name'],
                ':phone_number'   => $address['phone_number'],
                ':street_address' => $address['street_address'],
                ':barangay'       => $address['barangay'],
                ':city'           => $address['city'],
                ':delivery_notes' => $address['delivery_notes'] ?? null,
            ]);
            $addressId = (int)$db->lastInsertId();

            // Order header (status 1: Pending)
            $stmt = $db->prepare("INSERT INTO orders
                    (order_number, user_id, address_id, status, subtotal, delivery_fee, total_amount, payment_method, payment_status, customer_note)
                VALUES (:order_number, :user_id, :address_id, 1, :subtotal, :delivery_fee, :total_amount, :payment_method, :payment_status, :customer_note)");
            $stmt->execute([
                ':order_number'   => $orderNumber,
                ':user_id'        => $userId,
                ':address_id'     => $addressId,
                ':subtotal'       => round($subtotal, 2),
                ':delivery_fee'   => $deliveryFee,
                ':total_amount'   => round($total, 2),
                ':payment_method' => $paymentTypeId,
                ':payment_status' => $paymentStatus,
                ':customer_note'  => $note !== '' ? $note : null,
            ]);
            $orderId = (int)$db->lastInsertId();
           $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity) VALUES (:order_id, :product_id, :quantity)");
            foreach ($items as $productId => $qty) {
                $stmt->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => (int)$productId,
                    ':quantity'   => (int)$qty,
                ]);
            }

            $db->commit();

            return [
                'success'      => true,
                'message'      => 'Order placed successfully.',
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'total'        => round($total, 2),
            ];
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Order creation failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to save your order right now. Please try again.'];
        }
    }

    /**
     * Get all orders with customer details, address, status, and payment
     */
    public function getAllOrders(?int $statusId = null, int $limit = 100, string $orderDir = 'DESC'): array {
        $dir = strtoupper($orderDir) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT o.*, 
                       u.full_name AS customer_name, 
                       u.email AS customer_email,
                       u.phone_number,
                       os.status AS status_name,
                       pay.payment_type AS payment_type_id,
                       pay.payment_status AS payment_status_id,
                       pay.transaction_number,
                       pt.type AS payment_type_name,
                       ps.status_type AS payment_status_name,
                       dc.code AS discount_code,
                       dc.discount AS discount_percent,
                       ad.street_address, ad.barangay, ad.city
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN order_status os ON o.status = os.id
                LEFT JOIN payments pay ON o.payment_id = pay.id
                LEFT JOIN payment_types pt ON pay.payment_type = pt.id
                LEFT JOIN payment_statuses ps ON pay.payment_status = ps.id
                LEFT JOIN discount_codes dc ON o.discount_id = dc.id
                LEFT JOIN user_address_details ad ON o.address_id = ad.id
                WHERE 1=1";
        $params = [];

        if ($statusId !== null && $statusId > 0) {
            $sql .= " AND o.status = :status";
            $params[':status'] = $statusId;
        }

        $sql .= " ORDER BY o.created_at {$dir}, o.id {$dir} LIMIT " . (int)$limit;

        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll() ?: [];

            // Attach items to each order
            foreach ($orders as &$order) {
                $order['items'] = $this->getOrderItems($order['id']);
            }

            return $orders;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get items for a specific order
     */
    public function getOrderItems(int $orderId): array {
        $sql = "SELECT oi.*, p.name AS product_name, p.price, p.image_url, pc.category_name
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_categories pc ON p.category_id = pc.id
                WHERE oi.order_id = :order_id";
        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':order_id' => $orderId]);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get single order by ID
     */
    public function findById(int $orderId): ?array {
        $sql = "SELECT o.*, 
                       u.full_name AS customer_name, 
                       u.email AS customer_email,
                       u.phone_number,
                       os.status AS status_name,
                       ad.street_address, ad.barangay, ad.city, ad.recipient_name
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN order_status os ON o.status = os.id
                LEFT JOIN user_address_details ad ON o.address_id = ad.id
                WHERE o.id = :id
                LIMIT 1";
        try {
            $stmt = $this->getDb()->prepare($sql);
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
     * Update order status (1: Pending, 2: Baking, 3: Ready for Delivery, 4: Completed)
     */
    public function updateStatus(int $orderId, int $statusId): bool {
        $sql = "UPDATE orders SET status = :status WHERE id = :id";
        try {
            $stmt = $this->getDb()->prepare($sql);
            return $stmt->execute([
                ':status' => $statusId,
                ':id'     => $orderId,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Kitchen Queue Summary: Total product quantities needed for Pending (1) & Baking (2) orders
     */
    public function getKitchenBakingSummary(): array {
        $sql = "SELECT p.id AS product_id, 
                       p.name AS product_name, 
                       pc.category_name,
                       COALESCE(SUM(oi.quantity), 0) AS total_needed,
                       COUNT(DISTINCT o.id) AS order_count
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_categories pc ON p.category_id = pc.id
                WHERE o.status IN (1, 2)
                  AND NOT (o.is_preorder = TRUE AND o.preorder_accepted IS FALSE)
                GROUP BY p.id, p.name, pc.category_name
                ORDER BY total_needed DESC";
        try {
            $stmt = $this->getDb()->query($sql);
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
        $isPgsql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $period = strtolower(trim((string)($period ?? 'all')));

        $baseFilter = "NOT (is_preorder = TRUE AND preorder_accepted IS FALSE)";
        if ($isPgsql) {
            $localCreated = "(created_at AT TIME ZONE 'Asia/Manila')";
            $localNow = "(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')";
            $where = match ($period) {
                'today' => " WHERE {$baseFilter} AND {$localCreated}::date = {$localNow}::date",
                'week'  => " WHERE {$baseFilter} AND DATE_TRUNC('week', {$localCreated}) = DATE_TRUNC('week', {$localNow})",
                'month' => " WHERE {$baseFilter} AND DATE_TRUNC('month', {$localCreated}) = DATE_TRUNC('month', {$localNow})",
                'year'  => " WHERE {$baseFilter} AND DATE_TRUNC('year', {$localCreated}) = DATE_TRUNC('year', {$localNow})",
                default => " WHERE {$baseFilter}",
            };
        } else {
            $where = match ($period) {
                'today' => " WHERE {$baseFilter} AND DATE(created_at) = CURDATE()",
                'week'  => " WHERE {$baseFilter} AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)",
                'month' => " WHERE {$baseFilter} AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())",
                'year'  => " WHERE {$baseFilter} AND YEAR(created_at) = YEAR(CURDATE())",
                default => " WHERE {$baseFilter}",
            };
        }

        $sql = "SELECT 
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(total_amount), 0) AS total_revenue,
                    COUNT(CASE WHEN status = 1 THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN status = 2 THEN 1 END) AS baking_count,
                    COUNT(CASE WHEN status = 3 THEN 1 END) AS ready_count,
                    COUNT(CASE WHEN status = 4 THEN 1 END) AS completed_count
                FROM orders{$where}";
        try {
            $stmt = $db->query($sql);
            return $stmt->fetch() ?: [
                'total_orders' => 0,
                'total_revenue' => 0,
                'pending_count' => 0,
                'baking_count' => 0,
                'ready_count' => 0,
                'completed_count' => 0,
            ];
        } catch (PDOException $e) {
            return [
                'total_orders' => 0,
                'total_revenue' => 0,
                'pending_count' => 0,
                'baking_count' => 0,
                'ready_count' => 0,
                'completed_count' => 0,
            ];
        }
    }

    /**
     * Get all possible order statuses
     */
    public function getAllStatuses(): array {
        try {
            $stmt = $this->getDb()->query("SELECT id, status FROM order_status ORDER BY id ASC");
            return $stmt->fetchAll() ?: [
                ['id' => 1, 'status' => 'Pending'],
                ['id' => 2, 'status' => 'Baking'],
                ['id' => 3, 'status' => 'Ready for Delivery'],
                ['id' => 4, 'status' => 'Completed'],
            ];
        } catch (PDOException $e) {
            return [
                ['id' => 1, 'status' => 'Pending'],
                ['id' => 2, 'status' => 'Baking'],
                ['id' => 3, 'status' => 'Ready for Delivery'],
                ['id' => 4, 'status' => 'Completed'],
            ];
        }
    }

    /**
     * Transfer a user's Supabase cart into payments, orders, and order_items, then clear the cart.
     *
     * @return array{success: bool, order_id?: int, order_number?: string, error?: string}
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
        $isPgsql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';

        try {
            $db->beginTransaction();

            $cartStmt = $db->prepare(
                "SELECT c.id, c.product_id, c.quantity, c.customer_note
                 FROM carts c
                 WHERE c.user_id = :user_id
                 ORDER BY c.id ASC"
            );
            $cartStmt->execute([':user_id' => $userId]);
            $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($cartItems)) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Your cart is empty.'];
            }

            // Aggregate quantities per product and sort product IDs to prevent lock-order deadlocks
            $qtyByProduct = [];
            foreach ($cartItems as $item) {
                $pid = (int)$item['product_id'];
                $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int)$item['quantity'];
            }
            $productIds = array_keys($qtyByProduct);
            sort($productIds, SORT_NUMERIC);

            // Lock product rows (FOR UPDATE) so concurrent checkouts serialize cleanly and cannot oversell stock
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $lockStmt = $db->prepare(
                "SELECT id, name, price, stock, is_active
                 FROM products
                 WHERE id IN ({$placeholders})
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $lockStmt->execute($productIds);
            $lockedProducts = [];
            foreach ($lockStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                $lockedProducts[(int)$pRow['id']] = $pRow;
            }

            $subtotal = 0.0;
            $noteParts = [];
            $checkoutNote = trim((string)($customerNote ?? ''));
            if ($checkoutNote !== '') {
                $noteParts[] = $checkoutNote;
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

            foreach ($cartItems as $item) {
                $pid = (int)$item['product_id'];
                $qty = (int)$item['quantity'];
                $prod = $lockedProducts[$pid];

                $subtotal += (float)$prod['price'] * $qty;
                $itemNote = trim((string)($item['customer_note'] ?? ''));
                if ($itemNote !== '') {
                    $itemName = trim((string)($prod['name'] ?? 'Item'));
                    $noteParts[] = "{$itemName}: {$itemNote}";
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
                $discRow = (new DiscountCode())->findByCode($cleanCode);
                if (!$discRow || empty($discRow['is_active'])) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' is invalid or inactive."];
                }
                if ((int)($discRow['use_count'] ?? 0) <= 0) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $discountId = (int)$discRow['id'];
                $decDisc = $db->prepare(
                    "UPDATE discount_codes SET use_count = use_count - 1 WHERE id = :id AND is_active = TRUE AND use_count > 0"
                );
                $decDisc->execute([':id' => $discountId]);
                if ($decDisc->rowCount() !== 1) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $discountAmount = round($subtotal * ((float)$discRow['discount'] / 100.0), 2);
            }

            $discountedSubtotal = max(0.0, round($subtotal - $discountAmount, 2));
            $totalAmount = round($discountedSubtotal + $deliveryFee, 2);
            $orderNumber = 'HB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

            // Deduct stock atomically with guard (stock >= :qty) to prevent negative stock
            $deductStmt = $db->prepare(
                "UPDATE products
                 SET stock = stock - :qty
                 WHERE id = :id AND stock >= :qty"
            );
            foreach ($qtyByProduct as $pid => $totalQty) {
                $deductStmt->execute([
                    ':qty' => $totalQty,
                    ':id'  => $pid,
                ]);
                if ($deductStmt->rowCount() !== 1) {
                    $db->rollBack();
                    $itemName = trim((string)($lockedProducts[$pid]['name'] ?? 'Item'));
                    return ['success' => false, 'error' => "{$itemName} just ran out of stock. Please update your cart."];
                }
            }

            // 1. Create payment record (1: Cash on Delivery -> status 1, 2: GCash / 3: Bank -> status 3 Pending)
            $paymentStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod'])
                ? self::PAYMENT_STATUS_COD
                : self::PAYMENT_STATUS_PENDING;
            $tx = ($paymentTypeId === self::PAYMENT_TYPES['gcash']) ? trim((string)($transactionNumber ?? '')) : '';
            $paySql = "INSERT INTO payments (payment_type, payment_status, transaction_number) VALUES (:payment_type, :payment_status, :tx)";
            if ($isPgsql) {
                $paySql .= " RETURNING id";
            }
            $payStmt = $db->prepare($paySql);
            $payStmt->bindValue(':payment_type', $paymentTypeId, PDO::PARAM_INT);
            $payStmt->bindValue(':payment_status', $paymentStatusId, PDO::PARAM_INT);
            $payStmt->bindValue(':tx', $tx === '' ? null : $tx, $tx === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $payStmt->execute();
            $paymentId = $isPgsql ? (int)$payStmt->fetchColumn() : (int)$db->lastInsertId();

            // 2. Create order record (COD -> status 2 Baking; GCash/Bank -> status 1 Pending)
            $orderStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod']) ? 2 : 1;
            $ordSql = "INSERT INTO orders (order_number, user_id, address_id, status, subtotal, delivery_fee, total_amount, payment_id, customer_note, discount_id, created_at)
                       VALUES (:order_number, :user_id, :address_id, :status, :subtotal, :delivery_fee, :total_amount, :payment_id, :customer_note, :discount_id, CURRENT_TIMESTAMP)";
            if ($isPgsql) {
                $ordSql .= " RETURNING id";
            }
            $ordStmt = $db->prepare($ordSql);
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
            $orderId = $isPgsql ? (int)$ordStmt->fetchColumn() : (int)$db->lastInsertId();

            // 3. Transfer cart items to order_items
            $itemStmt = $db->prepare(
                "INSERT INTO order_items (order_id, product_id, quantity)
                 VALUES (:order_id, :product_id, :quantity)"
            );
            foreach ($cartItems as $item) {
                $itemStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
                $itemStmt->bindValue(':product_id', (int)$item['product_id'], PDO::PARAM_INT);
                $itemStmt->bindValue(':quantity', (int)$item['quantity'], PDO::PARAM_INT);
                $itemStmt->execute();
            }

            // 4. Clear user's cart
            $clearStmt = $db->prepare("DELETE FROM carts WHERE user_id = :user_id");
            $clearStmt->execute([':user_id' => $userId]);

            $db->commit();

            return [
                'success'      => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'status_id'    => $orderStatusId,
                'status_name'  => $orderStatusId === 2 ? 'Baking' : 'Pending',
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error creating order from cart for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to place order: ' . $e->getMessage()];
        }
    }

    /**
     * Create a Pre-Order with a target deadline (does not deduct ready stock).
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
        $isPgsql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';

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
                $discRow = (new DiscountCode())->findByCode($cleanCode);
                if (!$discRow || empty($discRow['is_active'])) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' is invalid or inactive."];
                }
                if ((int)($discRow['use_count'] ?? 0) <= 0) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $discountId = (int)$discRow['id'];
                $decDisc = $db->prepare(
                    "UPDATE discount_codes SET use_count = use_count - 1 WHERE id = :id AND is_active = TRUE AND use_count > 0"
                );
                $decDisc->execute([':id' => $discountId]);
                if ($decDisc->rowCount() !== 1) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Promo code '{$cleanCode}' has reached its maximum uses."];
                }
                $discountAmount = round($subtotal * ((float)$discRow['discount'] / 100.0), 2);
            }

            $discountedSubtotal = max(0.0, round($subtotal - $discountAmount, 2));
            $totalAmount = round($discountedSubtotal + $deliveryFee, 2);
            $orderNumber = 'HB-PO-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $note = trim((string)($customerNote ?? ''));

            // 1. Payment record (COD -> 1, GCash -> 3 Pending)
            $paymentStatusId = ($paymentTypeId === self::PAYMENT_TYPES['cod'])
                ? self::PAYMENT_STATUS_COD
                : self::PAYMENT_STATUS_PENDING;
            $paySql = "INSERT INTO payments (payment_type, payment_status) VALUES (:payment_type, :payment_status)";
            if ($isPgsql) {
                $paySql .= " RETURNING id";
            }
            $payStmt = $db->prepare($paySql);
            $payStmt->execute([
                ':payment_type'   => $paymentTypeId,
                ':payment_status' => $paymentStatusId,
            ]);
            $paymentId = $isPgsql ? (int)$payStmt->fetchColumn() : (int)$db->lastInsertId();

            // 2. Order record (status = 1 Pending, is_preorder = true, preorder_deadline = :deadline)
            $ordSql = "INSERT INTO orders (order_number, user_id, address_id, status, subtotal, delivery_fee, total_amount, payment_id, customer_note, discount_id, is_preorder, preorder_deadline, created_at)
                       VALUES (:order_number, :user_id, :address_id, 1, :subtotal, :delivery_fee, :total_amount, :payment_id, :customer_note, :discount_id, TRUE, :preorder_deadline, CURRENT_TIMESTAMP)";
            if ($isPgsql) {
                $ordSql .= " RETURNING id";
            }
            $ordStmt = $db->prepare($ordSql);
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
            $orderId = $isPgsql ? (int)$ordStmt->fetchColumn() : (int)$db->lastInsertId();

            // 3. Order items
            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity) VALUES (:order_id, :product_id, :quantity)");
            foreach ($qtyByProduct as $pid => $qty) {
                $itemStmt->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $pid,
                    ':quantity'   => $qty,
                ]);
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
            error_log("Error creating pre-order for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to schedule pre-order: ' . $e->getMessage()];
        }
    }

    /**
     * Get all orders belonging to a specific user
     */
    public function findByUser(int|string $userId): array {
        $sql = "SELECT o.*, os.status AS status_name,
                       pt.type AS payment_type_name,
                       pay.payment_type AS payment_type_id,
                       pay.payment_status AS payment_status_id,
                       pay.transaction_number,
                       ps.status_type AS payment_status_name,
                       dc.code AS discount_code,
                       dc.discount AS discount_percent,
                       ad.recipient_name, ad.street_address, ad.barangay, ad.city
                FROM orders o
                LEFT JOIN order_status os ON o.status = os.id
                LEFT JOIN payments pay ON o.payment_id = pay.id
                LEFT JOIN payment_types pt ON pay.payment_type = pt.id
                LEFT JOIN payment_statuses ps ON pay.payment_status = ps.id
                LEFT JOIN discount_codes dc ON o.discount_id = dc.id
                LEFT JOIN user_address_details ad ON o.address_id = ad.id
                WHERE o.user_id = :user_id
                ORDER BY o.created_at DESC, o.id DESC";
        try {
            $db = $this->getDb();
            $stmt = $db->prepare($sql);
            $stmt->execute([':user_id' => (int)$userId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (empty($orders)) {
                return [];
            }

            // Batch-fetch all items for these orders to avoid N+1 queries
            $orderIds = array_map(fn($o) => (int)$o['id'], $orders);
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $itemsSql = "SELECT oi.*, p.name AS product_name, p.price, p.image_url, pc.category_name
                         FROM order_items oi
                         LEFT JOIN products p ON oi.product_id = p.id
                         LEFT JOIN product_categories pc ON p.category_id = pc.id
                         WHERE oi.order_id IN ({$placeholders})
                         ORDER BY oi.id ASC";
            $itemsStmt = $db->prepare($itemsSql);
            $itemsStmt->execute($orderIds);
            $allItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $itemsByOrder = [];
            foreach ($allItems as $item) {
                $oid = (int)$item['order_id'];
                $itemsByOrder[$oid][] = $item;
            }

            foreach ($orders as &$order) {
                $order['items'] = $itemsByOrder[(int)$order['id']] ?? [];
            }
            unset($order);

            return $orders;
        } catch (PDOException $e) {
            error_log("Error fetching orders for user {$userId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Mark a pre-order as accepted/verified by Baker or Admin.
     */
    public function acceptPreOrder(int $orderId): bool {
        try {
            $stmt = $this->getDb()->prepare(
                "UPDATE orders SET preorder_accepted = TRUE WHERE id = :id AND is_preorder = TRUE"
            );
            $stmt->execute([':id' => $orderId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error accepting pre-order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark a pre-order as declined (preorder_accepted = FALSE) with an optional reason.
     */
    public function declinePreOrder(int $orderId, ?string $reason = null): bool {
        try {
            $cleanReason = trim((string)($reason ?? ''));
            $stmt = $this->getDb()->prepare(
                "UPDATE orders
                 SET preorder_accepted = FALSE,
                     decline_reason = :reason
                 WHERE id = :id AND is_preorder = TRUE"
            );
            $stmt->bindValue(':reason', $cleanReason === '' ? null : $cleanReason, $cleanReason === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error declining pre-order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Record GCash reference number for any pending GCash order (regular or accepted pre-order).
     * Keeps payment_status = 3 (Pending) until verified by Baker/Admin.
     */
    public function submitGcashPayment(int $orderId, int $userId, string $transactionNumber): bool {
        $db = $this->getDb();
        $tx = trim($transactionNumber);
        if ($tx === '') {
            return false;
        }

        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                "SELECT o.id, o.payment_id, o.is_preorder, o.preorder_accepted, p.payment_type
                 FROM orders o
                 INNER JOIN payments p ON o.payment_id = p.id
                 WHERE o.id = :id AND o.user_id = :user_id
                 LIMIT 1"
            );
            $stmt->execute([':id' => $orderId, ':user_id' => $userId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || (int)($order['payment_type'] ?? 0) !== self::PAYMENT_TYPES['gcash'] || empty($order['payment_id'])) {
                $db->rollBack();
                return false;
            }
            if (!empty($order['is_preorder']) && empty($order['preorder_accepted'])) {
                $db->rollBack();
                return false;
            }

            $upd = $db->prepare(
                "UPDATE payments
                 SET transaction_number = :tx,
                     payment_status = 3
                 WHERE id = :payment_id"
            );
            $upd->execute([
                ':tx'         => $tx,
                ':payment_id' => (int)$order['payment_id'],
            ]);

            $clearReason = $db->prepare(
                "UPDATE orders SET decline_reason = NULL WHERE id = :id"
            );
            $clearReason->execute([':id' => $orderId]);

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error submitting GCash payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Baker/Admin verifies a GCash payment (sets payment_status = 2 Paid).
     */
    public function verifyPayment(int $orderId): bool {
        $db = $this->getDb();
        try {
            $db->beginTransaction();
            $stmt = $db->prepare(
                "UPDATE payments
                 SET payment_status = 2,
                     completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP)
                 WHERE id = (SELECT payment_id FROM orders WHERE id = :order_id LIMIT 1)
                   AND payment_type = 2
                   AND payment_status = 3"
            );
            $stmt->execute([':order_id' => $orderId]);
            $ok = $stmt->rowCount() > 0;

            $clear = $db->prepare("UPDATE orders SET decline_reason = NULL WHERE id = :order_id");
            $clear->execute([':order_id' => $orderId]);

            $db->commit();
            return $ok;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error verifying payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Baker/Admin declines a submitted GCash payment with a reason so the customer can retry.
     */
    public function declinePayment(int $orderId, ?string $reason = null): bool {
        $db = $this->getDb();
        $cleanReason = trim((string)($reason ?? ''));
        if ($cleanReason === '') {
            $cleanReason = 'GCash reference could not be verified. Please double-check and submit again.';
        }

        try {
            $db->beginTransaction();
            $stmt = $db->prepare(
                "UPDATE payments
                 SET transaction_number = NULL,
                     payment_status = 3
                 WHERE id = (SELECT payment_id FROM orders WHERE id = :order_id LIMIT 1)"
            );
            $stmt->execute([':order_id' => $orderId]);

            $updOrder = $db->prepare(
                "UPDATE orders
                 SET decline_reason = :reason
                 WHERE id = :order_id"
            );
            $updOrder->execute([
                ':reason'   => $cleanReason,
                ':order_id' => $orderId,
            ]);

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error declining payment for order {$orderId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cancel (delete) a Pending order owned by the user.
     */
    public function cancel(int|string $orderId, int|string $userId): bool {
        $db = $this->getDb();
        $oid = (int)$orderId;
        $uid = (int)$userId;

        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                "SELECT id, status, payment_id, is_preorder FROM orders WHERE id = :id AND user_id = :user_id LIMIT 1"
            );
            $stmt->execute([':id' => $oid, ':user_id' => $uid]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            // Only Pending (status = 1) orders can be cancelled
            if (!$order || (int)($order['status'] ?? 0) !== 1) {
                $db->rollBack();
                return false;
            }

            // Restore ordered quantities back to products.stock (skip for pre-orders)
            if (empty($order['is_preorder'])) {
                $itemsStmt = $db->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = :order_id");
                $itemsStmt->execute([':order_id' => $oid]);
                $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

                $restoreStmt = $db->prepare("UPDATE products SET stock = stock + :qty WHERE id = :id");
                foreach ($orderItems as $oi) {
                    $restoreQty = max(0, (int)($oi['quantity'] ?? 0));
                    if ($restoreQty > 0 && !empty($oi['product_id'])) {
                        $restoreStmt->execute([
                            ':qty' => $restoreQty,
                            ':id'  => (int)$oi['product_id'],
                        ]);
                    }
                }
            }

            $delItems = $db->prepare("DELETE FROM order_items WHERE order_id = :order_id");
            $delItems->execute([':order_id' => $oid]);

            $delOrder = $db->prepare("DELETE FROM orders WHERE id = :id AND user_id = :user_id");
            $delOrder->execute([':id' => $oid, ':user_id' => $uid]);

            if (!empty($order['payment_id'])) {
                $delPay = $db->prepare("DELETE FROM payments WHERE id = :id");
                $delPay->execute([':id' => (int)$order['payment_id']]);
            }

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error cancelling order {$oid} for user {$uid}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find a single order owned by a specific user
     */
    public function findByIdAndUser(int|string $orderId, int|string $userId): ?array {
        $sql = "SELECT o.*, os.status AS status_name
                FROM orders o
                LEFT JOIN order_status os ON o.status = os.id
                WHERE o.id = :id AND o.user_id = :user_id
                LIMIT 1";
        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':id' => (int)$orderId, ':user_id' => (int)$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }
}
