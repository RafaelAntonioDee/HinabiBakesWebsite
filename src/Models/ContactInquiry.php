<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class ContactInquiry extends Model {
    /**
     * Store a new contact message for a logged-in user
     */
    public function create(int $userId, string $name, string $email, string $message): bool {
        $stmt = $this->getDb()->prepare("CALL sproc_insert_inquiry(:user_id, :name, :email, :message, NULL)");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':message', $message);
        $stmt->execute();
        return $this->readSprocStatus($stmt);
    }

    /**
     * Get all contact inquiries from contact_inquiries_v
     */
    public function getAll(int $limit = 50): array {
        try {
            $stmt = $this->getDb()->query("SELECT * FROM contact_inquiries_v ORDER BY id DESC LIMIT " . (int)$limit);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Count total inquiries
     */
    public function count(): int {
        try {
            $stmt = $this->getDb()->query("SELECT COUNT(*) FROM contact_inquiries");
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
