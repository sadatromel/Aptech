<?php
/**
 * The factory's timezone, for PHP and for every database session.
 *
 * PHP used to run on UTC while the database ran on the server's local time
 * (UTC+6), so date('Y-m-d') was a day behind between midnight and 6 am. Both
 * now use APP_TIMEZONE (environment or .env; default Asia/Dhaka): PHP through
 * date_default_timezone_set(), MySQL through app_db_time_zone(), which the
 * connections in core/Container.php and core/legacy_helpers.php set as their
 * session time_zone (so NOW() and CURDATE() agree with PHP even on a server
 * running on UTC).
 *
 * Loaded by config/paths.php, which every entry point requires.
 */

if (!defined('APP_TIMEZONE')) {
    $appTimezone = getenv('APP_TIMEZONE') ?: null;
    if (!$appTimezone && is_file(__DIR__ . '/../.env')) {
        foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (preg_match('/^\s*APP_TIMEZONE\s*=\s*["\']?([^"\'\s#]+)/', $line, $m)) {
                $appTimezone = $m[1];
                break;
            }
        }
    }
    if (!$appTimezone || !in_array($appTimezone, timezone_identifiers_list(), true)) {
        $appTimezone = 'Asia/Dhaka';
    }
    define('APP_TIMEZONE', $appTimezone);
    date_default_timezone_set(APP_TIMEZONE);
    unset($appTimezone);
}

if (!function_exists('app_db_time_zone')) {
    /** The database session time zone for APP_TIMEZONE right now, as an offset (e.g. "+06:00"). */
    function app_db_time_zone(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('P');
    }
}
