<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use Throwable;

class StoreSetting extends Model {
    private static array $cache = [];

    /**
     * Retrieve a persistent store setting from the database (cached per request).
     */
    public function get(string $key, ?string $default = null): ?string {
        $cleanKey = trim($key);
        if ($cleanKey === '') {
            return $default;
        }
        if (array_key_exists($cleanKey, self::$cache)) {
            return self::$cache[$cleanKey] ?? $default;
        }

        try {
            $stmt = $this->getDb()->prepare(
                "SELECT setting_value FROM store_settings WHERE setting_key = :key LIMIT 1"
            );
            $stmt->execute([':key' => $cleanKey]);
            $val = $stmt->fetchColumn();
            if ($val === false || $val === null) {
                self::$cache[$cleanKey] = null;
                return $default;
            }
            $str = (string)$val;
            self::$cache[$cleanKey] = $str;
            return $str;
        } catch (Throwable $e) {
            error_log('StoreSetting read failed: ' . $e->getMessage());
            return $default;
        }
    }

    /**
     * Persist a store setting via sproc_save_store_setting().
     */
    public function set(string $key, ?string $value): bool {
        $cleanKey = trim($key);
        if ($cleanKey === '') {
            return false;
        }
        try {
            $stmt = $this->getDb()->prepare("CALL sproc_save_store_setting(:key, :value, NULL)");
            $stmt->bindValue(':key', $cleanKey);
            $stmt->bindValue(':value', $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->execute();
            $ok = $this->readSprocStatus($stmt);
            if ($ok) {
                self::$cache[$cleanKey] = $value;
            }
            return $ok;
        } catch (Throwable $e) {
            error_log('StoreSetting save failed: ' . $e->getMessage());
            return false;
        }
    }
}
