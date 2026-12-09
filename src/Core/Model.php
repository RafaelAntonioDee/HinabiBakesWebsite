<?php

namespace App\Core;

use PDO;
use Throwable;

abstract class Model {
    protected ?PDO $db = null;
    protected ?string $lastError = null;

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function __construct() {
        try {
            $this->db = Database::getConnection();
        } catch (Throwable $e) {
            $this->db = null;
        }
    }

    /**
     * Get active database connection or throw if unavailable
     */
    protected function getDb(): PDO {
        if ($this->db === null) {
            $this->db = Database::getConnection();
        }
        return $this->db;
    }

    /**
     * Extract a user-facing message from PostgreSQL custom RAISE EXCEPTION (SQLSTATE P0001).
     */
    protected function extractDbErrorMessage(Throwable $e, string $fallback): string {
        $msg = $e->getMessage();
        if (str_contains($msg, 'P0001') || (method_exists($e, 'getCode') && (string)$e->getCode() === 'P0001')) {
            if (preg_match('/ERROR:\s*(.+?)(?:\r?\nCONTEXT:|$)/s', $msg, $m)) {
                $clean = trim(preg_replace('/^ERROR:\s*/i', '', trim($m[1])));
                if ($clean !== '') {
                    $this->lastError = $clean;
                    return $clean;
                }
            }
        }
        $this->lastError = $fallback;
        return $fallback;
    }

    /**
     * Read OUT status_message from a stored procedure CALL and track errors without throwing.
     */
    protected function readSprocStatus(\PDOStatement $stmt, ?array &$row = null): bool {
        $fetched = $stmt->fetch(PDO::FETCH_ASSOC);
        $row = is_array($fetched) ? $fetched : [];
        $msg = trim((string)($row['status_message'] ?? ''));
        if ($msg !== '' && stripos($msg, 'ERROR:') === 0) {
            $this->lastError = trim(preg_replace('/^ERROR:\s*/i', '', $msg));
            return false;
        }
        $this->lastError = null;
        return true;
    }
}
