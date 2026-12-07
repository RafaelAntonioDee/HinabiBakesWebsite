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
     * Get all discount codes for Admin management.
     */
    public function getAll(): array {
        try {
            $stmt = $this->getDb()->query(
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

    public function create(string $code, float $discountPercent, int $useCount = 1, bool $isActive = true): bool {
        try {
            $stmt = $this->getDb()->prepare(
                "INSERT INTO " . self::TABLE . " (code, discount, use_count, is_active) VALUES (:code, :discount, :use_count, :is_active)"
            );
            $stmt->bindValue(':code', strtoupper(trim($code)));
            $stmt->bindValue(':discount', round(max(0, min(100, $discountPercent)), 2));
            $stmt->bindValue(':use_count', max(0, $useCount), PDO::PARAM_INT);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('DiscountCode create failed: ' . $e->getMessage());
            return false;
        }
    }

    public function update(int $id, string $code, float $discountPercent, int $useCount, bool $isActive): bool {
        try {
            $stmt = $this->getDb()->prepare(
                "UPDATE " . self::TABLE . "
                 SET code = :code, discount = :discount, use_count = :use_count, is_active = :is_active
                 WHERE id = :id"
            );
            $stmt->bindValue(':code', strtoupper(trim($code)));
            $stmt->bindValue(':discount', round(max(0, min(100, $discountPercent)), 2));
            $stmt->bindValue(':use_count', max(0, $useCount), PDO::PARAM_INT);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('DiscountCode update failed: ' . $e->getMessage());
            return false;
        }
    }
}
