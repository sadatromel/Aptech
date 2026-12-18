<?php
/**
 * Session cookie and ID settings, before any session_start().
 *
 * PHP's defaults left the session cookie readable by page scripts (no
 * HttpOnly), sent on cross-site requests (no SameSite), sent over plain
 * HTTP behind the HTTPS proxy (no Secure), and accepted any session ID a
 * browser offered (no strict mode), so an ID planted before login stayed
 * valid after it. With these settings, and a new session ID at login
 * (AuthController::login, Core\Auth::login), a stolen or planted ID is far
 * less useful.
 *
 * Loaded by config/paths.php, which every entry point requires first.
 */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('session.use_strict_mode', '1');      // refuse session IDs the server did not issue
    ini_set('session.use_only_cookies', '1');     // never from the URL
    ini_set('session.cookie_httponly', '1');      // not readable by page scripts
    ini_set('session.cookie_samesite', 'Lax');    // not sent on cross-site posts
    if ($https) {
        ini_set('session.cookie_secure', '1');    // HTTPS only (Coolify terminates TLS at its proxy)
    }
    unset($https);
}
