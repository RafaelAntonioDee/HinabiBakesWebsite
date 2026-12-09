<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Cart extends Model {
    private const TABLE = 'carts';

    /**
     * Get all cart items for a user from cart_details_v.
     */
    public function getByUserId(int|string $userId): array {
        $sql = "SELECT * FROM cart_details_v WHERE user_id = :user_id ORDER BY date_created ASC, id ASC";

        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':user_id' => (int)$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Exception $e) {
            error_log("Error fetching cart for user {$userId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Add a product to the user's cart via sproc_add_cart_item().
     *
     * @return array{success: bool, cart_id?: int, error?: string}
     */
    public function addItem(int|string $userId, int $productId, int $quantity = 1, ?string $customerNote = null): array {
        $db = $this->getDb();
        $userId = (int)$userId;
        $quantity = max(1, $quantity);
        $note = trim((string)($customerNote ?? ''));

        try {
            $prodStmt = $db->prepare("SELECT id, name, price, is_active, stock FROM products WHERE id = :id LIMIT 1");
            $prodStmt->execute([':id' => $productId]);
            $product = $prodStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product || empty($product['is_active'])) {
                return ['success' => false, 'error' => 'Product not found.'];
            }
            $stock = max(0, (int)($product['stock'] ?? 0));
            if ($stock <= 0) {
                return ['success' => false, 'error' => 'This item is currently sold out.'];
            }

            $sumStmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) FROM carts WHERE user_id = :user_id AND product_id = :product_id");
            $sumStmt->execute([':user_id' => $userId, ':product_id' => $productId]);
            $currentInCart = (int)$sumStmt->fetchColumn();
            if (($currentInCart + $quantity) > $stock) {
                $errMsg = $currentInCart > 0
                    ? "Only {$stock} {$product['name']} available in stock (you already have {$currentInCart} in your cart)."
                    : "Only {$stock} {$product['name']} available in stock.";
                return ['success' => false, 'error' => $errMsg];
            }

            $stmt = $db->prepare(
                "CALL sproc_add_cart_item(:user_id, :product_id, :quantity, :customer_note, :unit_price, NULL, NULL)"
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':customer_note', $note === '' ? null : $note, $note === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':unit_price', (float)$product['price']);
            $stmt->execute();

            if (!$this->readSprocStatus($stmt, $row)) {
                return ['success' => false, 'error' => $this->lastError ?: 'Failed to add item to cart.'];
            }
            $cartId = (int)($row['cart_id'] ?? 0);

            return [
                'success' => $cartId > 0,
                'cart_id' => $cartId,
            ];
        } catch (\Throwable $e) {
            $errMsg = $this->extractDbErrorMessage($e, 'Failed to add item to cart.');
            error_log("Error adding item to cart for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => $errMsg];
        }
    }

    /**
     * Update cart item quantity (removes item if quantity <= 0).
     */
    public function updateQuantity(int|string $userId, int $cartIdOrProductId, int $quantity, bool $byCartId = true): bool {
        $res = $this->updateQuantityWithStockCheck($userId, $cartIdOrProductId, $quantity, $byCartId);
        return $res['success'];
    }

    /**
     * Update the quantity of a cart item via sproc_update_cart_item().
     *
     * @return array{success: bool, error?: string}
     */
    public function updateQuantityWithStockCheck(int|string $userId, int $cartIdOrProductId, int $quantity, bool $byCartId = true): array {
        $db = $this->getDb();
        $userId = (int)$userId;
        $column = $byCartId ? 'id' : 'product_id';

        try {
            $stmt = $db->prepare(
                "SELECT id, product_id, name, price, stock FROM cart_details_v WHERE {$column} = :target_id AND user_id = :user_id LIMIT 1"
            );
            $stmt->execute([':target_id' => $cartIdOrProductId, ':user_id' => $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return ['success' => false, 'error' => 'Item not found.'];
            }

            if ($quantity > 0) {
                $stock = max(0, (int)($row['stock'] ?? 0));
                $otherStmt = $db->prepare(
                    "SELECT COALESCE(SUM(quantity), 0) FROM carts WHERE user_id = :user_id AND product_id = :product_id AND id != :id"
                );
                $otherStmt->execute([
                    ':user_id'    => $userId,
                    ':product_id' => (int)$row['product_id'],
                    ':id'         => (int)$row['id'],
                ]);
                if (((int)$otherStmt->fetchColumn() + $quantity) > $stock) {
                    return ['success' => false, 'error' => "Only {$stock} {$row['name']} available in stock."];
                }
            }

            $subTotal = round((float)$row['price'] * max(0, $quantity), 2);
            $upd = $db->prepare("CALL sproc_update_cart_item(:id, :user_id, :quantity, :sub_total, NULL)");
            $upd->bindValue(':id', (int)$row['id'], PDO::PARAM_INT);
            $upd->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $upd->bindValue(':quantity', $quantity, PDO::PARAM_INT);
            $upd->bindValue(':sub_total', $subTotal);
            $upd->execute();

            if (!$this->readSprocStatus($upd)) {
                return ['success' => false, 'error' => $this->lastError ?: 'Could not update cart item.'];
            }
            return ['success' => true];
        } catch (\Throwable $e) {
            $errMsg = $this->extractDbErrorMessage($e, 'Could not update cart item.');
            error_log("Error updating cart for user {$userId}: " . $e->getMessage());
            return ['success' => false, 'error' => $errMsg];
        }
    }

    /**
     * Remove a single item from the user's cart via sproc_remove_cart_item().
     */
    public function removeItem(int|string $userId, int $cartIdOrProductId, bool $byCartId = true): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_remove_cart_item(:user_id, :target_id, :by_cart_id, NULL)");
            $stmt->bindValue(':user_id', (int)$userId, PDO::PARAM_INT);
            $stmt->bindValue(':target_id', $cartIdOrProductId, PDO::PARAM_INT);
            $stmt->bindValue(':by_cart_id', $byCartId, PDO::PARAM_BOOL);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (\Exception $e) {
            error_log("Error removing cart item for user {$userId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear all items from the user's cart via sproc_clear_cart().
     */
    public function clearByUserId(int|string $userId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_clear_cart(:user_id, NULL)");
            $stmt->execute([':user_id' => (int)$userId]);
            return $this->readSprocStatus($stmt);
        } catch (\Exception $e) {
            error_log("Error clearing cart for user {$userId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get the total quantity of items in a user's cart.
     */
    public function getItemCount(int|string $userId): int {
        try {
            $stmt = $this->getDb()->prepare("SELECT COALESCE(SUM(quantity), 0) FROM " . self::TABLE . " WHERE user_id = :user_id");
            $stmt->execute([':user_id' => (int)$userId]);
            return (int)$stmt->fetchColumn();
        } catch (\Exception $e) {
            error_log("Error counting cart items for user {$userId}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Calculate cart subtotal and total item quantity for a user.
     *
     * @return array{subtotal: float, itemCount: int}
     */
    public function calculateTotals(array $items): array {
        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($items as $item) {
            $qty = (int)($item['quantity'] ?? 0);
            $lineTotal = isset($item['sub_total'])
                ? (float)$item['sub_total']
                : ((float)($item['price'] ?? 0) * $qty);
            $subtotal += $lineTotal;
            $itemCount += $qty;
        }

        return [
            'subtotal'  => round($subtotal, 2),
            'itemCount' => $itemCount,
        ];
    }
}
