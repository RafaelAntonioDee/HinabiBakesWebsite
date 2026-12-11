<?php

namespace App\Core;

use PDO;
use SessionHandlerInterface;
use Throwable;

/**
 * PostgreSQL/MySQL database session handler for stateless serverless environments (e.g. Vercel).
 */
class DbSessionHandler implements SessionHandlerInterface {
    private int $ttl;
    private array $loadedNonEmpty = [];

    public function __construct(?int $ttl = null) {
        $this->ttl = $ttl ?? max(300, (int)(ini_get('session.gc_maxlifetime') ?: 1440));
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare(
                "SELECT payload
                 FROM php_sessions
                 WHERE id = :id
                   AND EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) <= :ttl
                 LIMIT 1"
            );
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':ttl', $this->ttl, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $payload = $row ? (string)$row['payload'] : '';
            if ($payload !== '') {
                $this->loadedNonEmpty[$id] = true;
            }
            return $payload;
        } catch (Throwable $e) {
            error_log('DbSessionHandler read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        // Avoid an unnecessary DB write on public guest pages when no session data was set
        if ($data === '' && empty($this->loadedNonEmpty[$id])) {
            return true;
        }
        try {
            $db = Database::getConnection();
            $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $stmt = $db->prepare(
                    "INSERT INTO php_sessions (id, payload, last_activity)
                     VALUES (:id, :payload, CURRENT_TIMESTAMP)
                     ON DUPLICATE KEY UPDATE payload = VALUES(payload), last_activity = CURRENT_TIMESTAMP"
                );
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO php_sessions (id, payload, last_activity)
                     VALUES (:id, :payload, CURRENT_TIMESTAMP)
                     ON CONFLICT (id)
                     DO UPDATE SET payload = EXCLUDED.payload, last_activity = CURRENT_TIMESTAMP"
                );
            }
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':payload', $data);
            $ok = $stmt->execute();
            if ($ok && $data !== '') {
                $this->loadedNonEmpty[$id] = true;
            }
            return $ok;
        } catch (Throwable $e) {
            error_log('DbSessionHandler write failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool {
        try {
            $stmt = Database::getConnection()->prepare("DELETE FROM php_sessions WHERE id = :id");
            $stmt->bindValue(':id', $id);
            return $stmt->execute();
        } catch (Throwable $e) {
            error_log('DbSessionHandler destroy failed: ' . $e->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        try {
            $stmt = Database::getConnection()->prepare(
                "DELETE FROM php_sessions
                 WHERE EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - last_activity)) > :ttl"
            );
            $stmt->bindValue(':ttl', max(60, $max_lifetime), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('DbSessionHandler gc failed: ' . $e->getMessage());
            return false;
        }
    }
}
