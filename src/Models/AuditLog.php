<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Session;
use PDO;
use PDOException;

class AuditLog extends Model {
    private const TABLE = 'audit_logs';

    /**
     * Record an audit log entry (best-effort; never breaks primary action).
     */
    public function log(
        string $action,
        string $targetType,
        ?int $targetId = null,
        ?string $details = null,
        ?int $userId = null,
        ?string $actorName = null,
        ?string $actorRole = null
    ): bool {
        try {
            $uid = $userId ?? (Session::id() ? (int)Session::id() : null);
            $name = trim((string)($actorName ?? Session::name() ?? 'System'));
            $role = trim((string)($actorRole ?? Session::roleName() ?? 'System'));

            $sql = "INSERT INTO " . self::TABLE . " (user_id, actor_name, actor_role, action, target_type, target_id, details, created_at)
                    VALUES (:user_id, :actor_name, :actor_role, :action, :target_type, :target_id, :details, CURRENT_TIMESTAMP)";
            $stmt = $this->getDb()->prepare($sql);
            $stmt->bindValue(':user_id', $uid, $uid === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':actor_name', $name !== '' ? $name : 'System');
            $stmt->bindValue(':actor_role', $role !== '' ? $role : 'System');
            $stmt->bindValue(':action', $action);
            $stmt->bindValue(':target_type', $targetType);
            $stmt->bindValue(':target_id', $targetId, $targetId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':details', $details, $details === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            return $stmt->execute();
        } catch (\Throwable $e) {
            error_log('AuditLog insert failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve audit logs with optional role, target type, and search filters.
     */
    public function getLogs(?string $roleFilter = null, ?string $targetFilter = null, ?string $search = null, int $limit = 150): array {
        $sql = "SELECT a.*, u.email AS actor_email
                FROM " . self::TABLE . " a
                LEFT JOIN users u ON a.user_id = u.id
                WHERE 1=1";
        $params = [];

        if ($roleFilter !== null && $roleFilter !== '') {
            $sql .= " AND LOWER(a.actor_role) = :role";
            $params[':role'] = strtolower(trim($roleFilter));
        }

        if ($targetFilter !== null && $targetFilter !== '') {
            $sql .= " AND LOWER(a.target_type) = :target";
            $params[':target'] = strtolower(trim($targetFilter));
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (LOWER(a.actor_name) LIKE :search OR LOWER(a.action) LIKE :search OR LOWER(COALESCE(a.details, '')) LIKE :search)";
            $params[':search'] = '%' . strtolower(trim($search)) . '%';
        }

        $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT " . max(1, min(500, $limit));

        try {
            $stmt = $this->getDb()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('AuditLog query failed: ' . $e->getMessage());
            return [];
        }
    }
}
