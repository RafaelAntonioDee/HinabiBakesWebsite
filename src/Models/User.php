<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class User extends Model {
    /**
     * Find user by email (including role info)
     */
    public function findByEmail(string $email): ?array {
        $stmt = $this->getDb()->prepare(
            "SELECT * FROM user_profiles_v WHERE LOWER(email) = LOWER(:email) LIMIT 1"
        );
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find user by ID (including role info)
     */
    public function findById(int|string $id): ?array {
        $stmt = $this->getDb()->prepare(
            "SELECT id, full_name, email, phone_number, role_id, role_name, created_at
             FROM user_profiles_v WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => (int)$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Create a new user via sp_create_user
     */
    public function create(string $fullName, string $email, string $passwordHash, int $roleId = 1, ?string $phoneNumber = null): bool {
        $stmt = $this->getDb()->prepare(
            "CALL sproc_create_user(:name, :email, :phone_number, :password, :role, NULL)"
        );
        $stmt->bindValue(':name', $fullName);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':phone_number', $phoneNumber, $phoneNumber === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':password', $passwordHash);
        $stmt->bindValue(':role', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->readSprocStatus($stmt);
    }

    /**
     * Validate a Philippine mobile (09XXXXXXXXX / +639XXXXXXXXX) or landline number
     */
    public static function isValidPhoneNumber(string $phone): bool {
        $phone = trim($phone);
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]+$/', $phone)) {
            return false;
        }
        $clean = preg_replace('/[\s\-()]/', '', $phone);
        $isMobile09 = (bool)preg_match('/^09\d{9}$/', $clean);
        $isMobile63 = (bool)preg_match('/^\+?639\d{9}$/', $clean);
        $isLandline = (bool)preg_match('/^0[2-8]\d{7,8}$/', $clean);

        if (!$isMobile09 && !$isMobile63 && !$isLandline) {
            return false;
        }

        $digitsOnly = preg_replace('/\D/', '', $clean);
        if (preg_match('/^(\d)\1+$/', substr($digitsOnly, -9))) {
            return false;
        }
        return true;
    }

    /**
     * Update a user's full name
     */
    public function updateFullName(int $userId, string $fullName): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_update_user_name(:id, :val, NULL)");
        $stmt->execute([':id' => $userId, ':val' => trim($fullName)]);
        return $this->readSprocStatus($stmt);
    }

    /**
     * Update a user's phone number
     */
    public function updatePhoneNumber(int $userId, string $phoneNumber): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_update_user_phone(:id, :val, NULL)");
        $stmt->execute([':id' => $userId, ':val' => trim($phoneNumber)]);
        return $this->readSprocStatus($stmt);
    }

    /**
     * Update a user's email address
     */
    public function updateEmail(int $userId, string $email): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_update_user_email(:id, :val, NULL)");
        $stmt->execute([':id' => $userId, ':val' => trim($email)]);
        return $this->readSprocStatus($stmt);
    }

    /**
     * Get all users for admin management with optional search & role filtering
     */
    public function getAllUsers(?string $search = null, ?int $roleFilter = null): array {
        $sql = "SELECT id, full_name, email, phone_number, role_id, role_name, created_at
                FROM user_profiles_v
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (LOWER(full_name) LIKE :search OR LOWER(email) LIKE :search)";
            $params[':search'] = '%' . strtolower(trim($search)) . '%';
        }

        if (!empty($roleFilter)) {
            $sql .= " AND role_id = :role";
            $params[':role'] = (int)$roleFilter;
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Update user role via sp_update_user_role
     */
    public function updateRole(int $userId, int $newRoleId): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_update_user_role(:id, :role, NULL)");
        $stmt->execute([
            ':role' => $newRoleId,
            ':id'   => $userId,
        ]);
        return $this->readSprocStatus($stmt);
    }

    /**
     * Delete user by ID via sproc_delete_user
     */
    public function delete(int $userId): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_delete_user(:id, NULL)");
        $stmt->execute([':id' => $userId]);
        return $this->readSprocStatus($stmt);
    }

    /**
     * Get user count breakdown by role
     */
    public function getUserStats(): array {
        $sql = "SELECT 
                    COUNT(*) AS total_users,
                    COUNT(CASE WHEN role = 1 OR role IS NULL THEN 1 END) AS total_customers,
                    COUNT(CASE WHEN role = 2 THEN 1 END) AS total_bakers,
                    COUNT(CASE WHEN role = 3 THEN 1 END) AS total_admins
                FROM users";
        $stmt = $this->getDb()->query($sql);
        return $stmt->fetch() ?: [
            'total_users' => 0,
            'total_customers' => 0,
            'total_bakers' => 0,
            'total_admins' => 0,
        ];
    }
}
