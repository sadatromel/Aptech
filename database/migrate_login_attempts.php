<?php
/**
 * Sign-in attempts, for login throttling (App\Services\LoginThrottle).
 *
 * The login form accepted unlimited guesses. Each attempt is now recorded
 * (the name typed, the client IP, whether it succeeded, when); too many
 * failures lock the name or the IP for a while. Rows older than a day are
 * removed as new attempts come in.
 *
 * Idempotent: safe to run on every container boot.
 *   php database/migrate_login_attempts.php
 */

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Core\Container;
use Core\Database;

$db = Container::get(Database::class);

$exists = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'login_attempts'"
)->fetchColumn() > 0;

if (!$exists) {
    $db->query(
        "CREATE TABLE login_attempts (
            id BIGINT NOT NULL AUTO_INCREMENT,
            identifier VARCHAR(190) NOT NULL COMMENT 'the email or username typed, trimmed and lower-cased',
            ip VARCHAR(45) NOT NULL,
            succeeded TINYINT(1) NOT NULL DEFAULT 0,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_login_attempts_identifier (identifier, attempted_at),
            KEY idx_login_attempts_ip (ip, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    echo "[login-attempts] created login_attempts\n";
}

echo "[login-attempts] done\n";
