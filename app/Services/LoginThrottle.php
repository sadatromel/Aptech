<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

/**
 * Login throttling: limits how fast passwords can be guessed.
 *
 *   - a sign-in name (email or username, whether or not such a user exists,
 *     so the lock does not reveal which names are real) is locked for
 *     LOCK_MINUTES after ACCOUNT_LIMIT failures within WINDOW_MINUTES; a
 *     successful sign-in clears its failures;
 *   - a client IP is locked the same way after IP_LIMIT failures, against
 *     guesses spread over many names.
 *
 * Behind a proxy (Coolify) REMOTE_ADDR is the proxy's address; the client is
 * then the right-most X-Forwarded-For entry, which the proxy appends (entries
 * to its left come from the client and are not trusted). X-Forwarded-For is
 * only read when REMOTE_ADDR is a private or loopback address.
 *
 * Times come from the database clock. Rows older than a day are deleted as
 * new attempts are recorded.
 */
final class LoginThrottle
{
    public const ACCOUNT_LIMIT = 5;
    public const IP_LIMIT = 20;
    public const WINDOW_MINUTES = 15;
    public const LOCK_MINUTES = 15;

    public function __construct(private Database $db)
    {
    }

    /** Minutes until this name or IP may try again; 0 when not locked. */
    public function lockedFor(string $identifier, string $ip): int
    {
        $id = self::normalize($identifier);
        $byName = $this->lockMinutes(
            "SELECT attempted_at FROM login_attempts
              WHERE identifier = ? AND succeeded = 0
                AND attempted_at > GREATEST(NOW() - INTERVAL " . self::WINDOW_MINUTES . " MINUTE,
                    COALESCE((SELECT MAX(s.attempted_at) FROM login_attempts s WHERE s.identifier = ? AND s.succeeded = 1), '1970-01-01'))
              ORDER BY attempted_at DESC LIMIT " . self::ACCOUNT_LIMIT,
            [$id, $id],
            self::ACCOUNT_LIMIT
        );
        $byIp = $this->lockMinutes(
            "SELECT attempted_at FROM login_attempts
              WHERE ip = ? AND succeeded = 0 AND attempted_at > NOW() - INTERVAL " . self::WINDOW_MINUTES . " MINUTE
              ORDER BY attempted_at DESC LIMIT " . self::IP_LIMIT,
            [$ip],
            self::IP_LIMIT
        );
        return max($byName, $byIp);
    }

    public function recordFailure(string $identifier, string $ip): void
    {
        $this->record($identifier, $ip, false);
    }

    public function recordSuccess(string $identifier, string $ip): void
    {
        $this->record($identifier, $ip, true);
    }

    /** The client's IP (see the class note on proxies). */
    public static function clientIp(array $server): string
    {
        $remote = trim((string) ($server['REMOTE_ADDR'] ?? ''));
        $isProxy = $remote !== '' && filter_var($remote, FILTER_VALIDATE_IP)
            && !filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        if ($isProxy && !empty($server['HTTP_X_FORWARDED_FOR'])) {
            $hops = array_map('trim', explode(',', (string) $server['HTTP_X_FORWARDED_FOR']));
            $last = end($hops);
            if ($last !== false && filter_var($last, FILTER_VALIDATE_IP)) {
                return $last;
            }
        }
        return $remote !== '' ? mb_substr($remote, 0, 45) : 'unknown';
    }

    public static function normalize(string $identifier): string
    {
        return mb_substr(mb_strtolower(trim($identifier)), 0, 190);
    }

    /** Locked when $limit failures are inside the window: until the oldest of them is LOCK_MINUTES old. */
    private function lockMinutes(string $sql, array $args, int $limit): int
    {
        $times = $this->db->query($sql, $args)->fetchAll(\PDO::FETCH_COLUMN);
        if (count($times) < $limit) {
            return 0;
        }
        $seconds = (int) $this->db->query(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), ? + INTERVAL ' . self::LOCK_MINUTES . ' MINUTE)',
            [end($times)]
        )->fetchColumn();
        return $seconds > 0 ? (int) ceil($seconds / 60) : 0;
    }

    private function record(string $identifier, string $ip, bool $succeeded): void
    {
        $this->db->insert('login_attempts', [
            'identifier' => self::normalize($identifier),
            'ip' => mb_substr($ip, 0, 45),
            'succeeded' => $succeeded ? 1 : 0,
        ]);
        // Keep the table small: attempts older than a day no longer matter
        if (random_int(1, 50) === 1) {
            $this->db->query('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY LIMIT 1000');
        }
    }
}
