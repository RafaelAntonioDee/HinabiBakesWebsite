<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Address extends Model {
    private const TABLE = 'user_address_details';
    public const MAX_ADDRESSES_PER_USER = 3;

    /**
     * Get all saved addresses for a user (default first, then oldest to newest).
     */
    public function getAllByUserId(int|string $userId): array {
        try {
            $sql = "SELECT id, user_id, recipient_name, street_address, barangay, city, postal_code, delivery_notes, latitude, longitude, is_default
                    FROM " . self::TABLE . "
                    WHERE user_id = :user_id
                    ORDER BY is_default DESC, id ASC";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':user_id' => (int)$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Exception $e) {
            error_log("Error fetching addresses for user {$userId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compatibility alias for CheckoutController
     */
    public function findByUser(int|string $userId): array {
        return $this->getAllByUserId($userId);
    }

    /**
     * Get primary/default address by User ID.
     */
    public function getByUserId(int|string $userId): ?array {
        try {
            $sql = "SELECT id, user_id, recipient_name, street_address, barangay, city, postal_code, delivery_notes, latitude, longitude, is_default
                    FROM " . self::TABLE . "
                    WHERE user_id = :user_id
                    ORDER BY is_default DESC, id ASC
                    LIMIT 1";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':user_id' => (int)$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Exception $e) {
            error_log("Error fetching address for user {$userId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Find a single address by ID.
     */
    public function findById(int|string $addressId): ?array {
        try {
            $sql = "SELECT id, user_id, recipient_name, street_address, barangay, city, postal_code, delivery_notes, latitude, longitude, is_default
                    FROM " . self::TABLE . "
                    WHERE id = :id
                    LIMIT 1";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':id' => (int)$addressId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Exception $e) {
            error_log("Error finding address {$addressId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Find a specific address owned by the given user.
     */
    public function findByIdForUser(int|string $addressId, int|string $userId): ?array {
        try {
            $sql = "SELECT id, user_id, recipient_name, street_address, barangay, city, postal_code, delivery_notes, latitude, longitude, is_default
                    FROM " . self::TABLE . "
                    WHERE id = :id AND user_id = :user_id
                    LIMIT 1";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([
                ':id'      => (int)$addressId,
                ':user_id' => (int)$userId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Exception $e) {
            error_log("Error finding address {$addressId} for user {$userId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Compatibility alias for CheckoutController
     */
    public function findByIdAndUser(int|string $addressId, int|string $userId): ?array {
        return $this->findByIdForUser($addressId, $userId);
    }

    /**
     * Count how many addresses a user currently has.
     */
    public function countByUserId(int|string $userId): int {
        try {
            $sql = "SELECT COUNT(*) FROM " . self::TABLE . " WHERE user_id = :user_id";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute([':user_id' => (int)$userId]);
            return (int)$stmt->fetchColumn();
        } catch (\Exception $e) {
            error_log("Error counting addresses for user {$userId}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Create a new delivery address via sproc_insert_address (max 3 enforced by before_address_insert trigger).
     *
     * @return array{success: bool, address?: array, error?: string}
     */
    public function createForUser(int|string $userId, array $data): array {
        $db = $this->getDb();
        $userId = (int)$userId;
        $normalized = $this->normalizeAddressData($db, $userId, $data);
        $isDefault = !empty($data['is_default']);

        try {
            $stmt = $db->prepare(
                "CALL sproc_insert_address(
                    :user_id, :recipient_name, :street_address, :barangay, :city,
                    :postal_code, :delivery_notes, :latitude, :longitude, :is_default, NULL, NULL
                )"
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':recipient_name', $normalized['recipient_name']);
            $stmt->bindValue(':street_address', $normalized['street_address']);
            $stmt->bindValue(':barangay', $normalized['barangay']);
            $stmt->bindValue(':city', $normalized['city']);
            $stmt->bindValue(':postal_code', $normalized['postal_code']);
            $stmt->bindValue(':delivery_notes', $normalized['delivery_notes']);
            $stmt->bindValue(':latitude', $normalized['latitude'], $normalized['latitude'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':longitude', $normalized['longitude'], $normalized['longitude'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':is_default', $isDefault, PDO::PARAM_BOOL);
            $stmt->execute();

            if (!$this->readSprocStatus($stmt, $row)) {
                return ['success' => false, 'error' => $this->lastError ?: 'Failed to save address to database.'];
            }
            $newId = (int)($row['new_address_id'] ?? 0);
            $created = $newId > 0 ? $this->findByIdForUser($newId, $userId) : null;

            return [
                'success' => !empty($created),
                'address' => $created ?: [],
            ];
        } catch (\Throwable $e) {
            $errMsg = $this->extractDbErrorMessage($e, 'Failed to save address to database.');
            error_log("Error creating address for user {$userId}: " . $e->getMessage());
            return [
                'success' => false,
                'error'   => $errMsg,
            ];
        }
    }

    /**
     * Compatibility helper for CheckoutController::createInlineAddress()
     */
    public function create(array $data): int|string|false {
        if (empty($data['user_id'])) {
            return false;
        }
        $res = $this->createForUser($data['user_id'], $data);
        return ($res['success'] && !empty($res['address']['id'])) ? $res['address']['id'] : false;
    }

    /**
     * Update an existing delivery address via sproc_update_address.
     *
     * @return array{success: bool, address?: array, error?: string}
     */
    public function updateForUser(int|string $addressId, int|string $userId, array $data): array {
        $db = $this->getDb();
        $userId = (int)$userId;
        $addressId = (int)$addressId;
        $existing = $this->findByIdForUser($addressId, $userId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Address not found.'];
        }

        $normalized = $this->normalizeAddressData($db, $userId, $data);
        $makeDefault = array_key_exists('is_default', $data) ? !empty($data['is_default']) : (bool)$existing['is_default'];

        try {
            $stmt = $db->prepare(
                "CALL sproc_update_address(
                    :id, :user_id, :recipient_name, :street_address, :barangay, :city,
                    :postal_code, :delivery_notes, :latitude, :longitude, :is_default, NULL
                )"
            );
            $stmt->bindValue(':id', $addressId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':recipient_name', $normalized['recipient_name']);
            $stmt->bindValue(':street_address', $normalized['street_address']);
            $stmt->bindValue(':barangay', $normalized['barangay']);
            $stmt->bindValue(':city', $normalized['city']);
            $stmt->bindValue(':postal_code', $normalized['postal_code']);
            $stmt->bindValue(':delivery_notes', $normalized['delivery_notes']);
            $stmt->bindValue(':latitude', $normalized['latitude'], $normalized['latitude'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':longitude', $normalized['longitude'], $normalized['longitude'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':is_default', $makeDefault, PDO::PARAM_BOOL);
            $stmt->execute();

            if (!$this->readSprocStatus($stmt)) {
                return ['success' => false, 'error' => $this->lastError ?: 'Failed to update address.'];
            }

            return [
                'success' => true,
                'address' => $this->findByIdForUser($addressId, $userId) ?: [],
            ];
        } catch (\Throwable $e) {
            $errMsg = $this->extractDbErrorMessage($e, 'Failed to update address.');
            error_log("Error updating address {$addressId} for user {$userId}: " . $e->getMessage());
            return [
                'success' => false,
                'error'   => $errMsg,
            ];
        }
    }

    /**
     * Set a specific address as default via sproc_set_default_address.
     */
    public function setDefaultForUser(int|string $addressId, int|string $userId): bool {
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_set_default_address(:id, :user_id, NULL)");
            $stmt->execute([':id' => (int)$addressId, ':user_id' => (int)$userId]);
            return $this->readSprocStatus($stmt);
        } catch (\Throwable $e) {
            error_log("Error setting default address {$addressId} for user {$userId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a user's saved address via sproc_delete_address.
     */
    public function deleteForUser(int|string $addressId, int|string $userId): bool {
        $userId = (int)$userId;
        $addressId = (int)$addressId;
        $existing = $this->findByIdForUser($addressId, $userId);
        if (!$existing) {
            return false;
        }

        try {
            $stmt = $this->getDb()->prepare("CALL sproc_delete_address(:id, :user_id, NULL)");
            $stmt->execute([':id' => $addressId, ':user_id' => $userId]);
            if (!$this->readSprocStatus($stmt)) {
                return false;
            }

            if (!empty($existing['is_default'])) {
                $next = $this->getByUserId($userId);
                if ($next) {
                    $this->setDefaultForUser((int)$next['id'], $userId);
                }
            }
            return true;
        } catch (\Throwable $e) {
            error_log("Error deleting address {$addressId} for user {$userId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Backward-compatible save helper: updates specified ID or creates a new address.
     */
    public function saveForUser(int|string $userId, array $data): bool {
        if (!empty($data['id'])) {
            $res = $this->updateForUser((int)$data['id'], $userId, $data);
            return $res['success'];
        }
        $res = $this->createForUser($userId, $data);
        return $res['success'];
    }

    /**
     * Normalize incoming address payload to match user_address_details columns.
     */
    private function normalizeAddressData(PDO $db, int $userId, array $data): array {
        $recipientName = trim((string)($data['recipient_name'] ?? $data['full_name'] ?? ''));
        if ($recipientName === '') {
            $userStmt = $db->prepare("SELECT full_name FROM users WHERE id = :id LIMIT 1");
            $userStmt->execute([':id' => $userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            $recipientName = $user['full_name'] ?? 'Customer';
        }

        $lat = $data['lat'] ?? $data['latitude'] ?? null;
        $lng = $data['lng'] ?? $data['longitude'] ?? null;

        return [
            'recipient_name' => $recipientName,
            'street_address' => trim((string)($data['street'] ?? $data['street_address'] ?? '')),
            'barangay'       => trim((string)($data['barangay'] ?? '')),
            'city'           => trim((string)($data['city'] ?? '')),
            'postal_code'    => trim((string)($data['postal_code'] ?? $data['zip_code'] ?? '')),
            'delivery_notes' => trim((string)($data['notes'] ?? $data['delivery_notes'] ?? '')),
            'latitude'       => is_numeric($lat) ? (string)(float)$lat : null,
            'longitude'      => is_numeric($lng) ? (string)(float)$lng : null,
        ];
    }
}
