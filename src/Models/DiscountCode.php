<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class DiscountCode extends Model {
    private const TABLE = 'discount_codes';

    /**
     * Find any discount code by code (case-insensitive), regardless of active/use_count.
     */
    public function findByCode(string $code): ?array {
        $clean = strtoupper(trim($code));
        if ($clean === '') {
            return null;
        }
        try {
            $stmt = $this->getDb()->prepare(
                "SELECT id, code, discount, is_active, COALESCE(use_count, 0) AS use_count
                 FROM " . self::TABLE . "
                 WHERE UPPER(TRIM(code)) = :code
                 LIMIT 1"
            );
            $stmt->execute([':code' => $clean]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('DiscountCode lookup failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find an active discount code with remaining uses (case-insensitive).
     */
    public function findActiveByCode(string $code): ?array {
        $row = $this->findByCode($code);
        if (!$row || empty($row['is_active']) || (int)($row['use_count'] ?? 0) <= 0) {
            return null;
        }
        return $row;
    }

    /**
     * Get all discount codes for Admin management (syncing exhausted codes first).
     */
    public function getAll(): array {
        try {
            $db = $this->getDb();
            $db->exec("CALL sproc_deactivate_exhausted_discounts()");
            $stmt = $db->query(
                "SELECT id, code, discount, is_active, COALESCE(use_count, 0) AS use_count FROM " . self::TABLE . " ORDER BY id DESC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    public function findById(int $id): ?array {
        try {
            $stmt = $this->getDb()->prepare(
                "SELECT id, code, discount, is_active, COALESCE(use_count, 0) AS use_count FROM " . self::TABLE . " WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Validate a discount code via fn_validate_discount_code() stored function.
     *
     * @return array{success: bool, discount?: array, error?: string, status?: int}
     */
    public function validateForUse(string $code): array {
        $clean = strtoupper(trim($code));
        if ($clean === '') {
            return ['success' => false, 'error' => 'Please enter a promo code.', 'status' => 422];
        }
        $row = $this->findByCode($clean);
        if (!$row) {
            return ['success' => false, 'error' => 'Invalid or inactive promo code.', 'status' => 404];
        }
        if ((int)($row['use_count'] ?? 0) <= 0) {
            return ['success' => false, 'error' => 'This promo code has reached its maximum uses.', 'status' => 422];
        }
        if (empty($row['is_active'])) {
            return ['success' => false, 'error' => 'Invalid or inactive promo code.', 'status' => 404];
        }
        return ['success' => true, 'discount' => $row];
    }

    public function create(string $code, float $discountPercent, int $useCount = 1, bool $isActive = true): bool {
        try {
            $stmt = $this->getDb()->prepare(
                "CALL sproc_save_discount_code(NULL, :code, :discount, :use_count, :is_active, NULL)"
            );
            $stmt->bindValue(':code', strtoupper(trim($code)));
            $stmt->bindValue(':discount', round(max(0, min(100, $discountPercent)), 2));
            $stmt->bindValue(':use_count', max(0, $useCount), PDO::PARAM_INT);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log('DiscountCode create failed: ' . $e->getMessage());
            return false;
        }
    }

    public function update(int $id, string $code, float $discountPercent, int $useCount, bool $isActive): bool {
        try {
            $stmt = $this->getDb()->prepare(
                "CALL sproc_save_discount_code(:id, :code, :discount, :use_count, :is_active, NULL)"
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':code', strtoupper(trim($code)));
            $stmt->bindValue(':discount', round(max(0, min(100, $discountPercent)), 2));
            $stmt->bindValue(':use_count', max(0, $useCount), PDO::PARAM_INT);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->execute();
            return $this->readSprocStatus($stmt);
        } catch (PDOException $e) {
            error_log('DiscountCode update failed: ' . $e->getMessage());
            return false;
        }
    }
}
