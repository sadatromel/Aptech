<?php
/**
 * ERP System - main entry point.
 *
 * Every page is answered by App\Http\Router (app/Http/Router.php). A path it
 * does not know gets the 404 page; old links of the form index.php?page=...
 * are sent on to the clean URL.
 */

use Core\Container;

// Load path configuration
require_once __DIR__ . '/config/paths.php';

// Load autoloader
require_once __DIR__ . '/vendor/autoload.php';

// Load permission helpers
require_once __DIR__ . '/core/permission_helper.php';

// Start session
session_start();

$container = Container::getInstance();
$router = $container->get(\App\Http\Router::class);
$httpMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
if (($pos = strpos($requestUri, '?')) !== false) {
    $requestUri = substr($requestUri, 0, $pos);
}
foreach (['/Aptech/public', '/Aptech'] as $base) {
    if (strpos($requestUri, $base) === 0) {
        $requestUri = substr($requestUri, strlen($base));
        break;
    }
}
$requestUri = '/' . ltrim($requestUri, '/');
$baseUrl = defined('BASE_URL') ? BASE_URL : '/Aptech';

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
    || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

/** Sends an error page (or a JSON error for scripts) and stops. */
$sendError = static function (int $code, string $message, array $data = []) use ($container, $wantsJson, $baseUrl): void {
    if (!headers_sent()) {
        http_response_code($code);
    }
    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(['success' => false, 'error' => $message, 'message' => $message]);
        exit;
    }
    try {
        $template = in_array($code, [403, 500], true) ? $code : 404; // 405 shows the not-found page
        echo $container->get(\Twig\Environment::class)->render("errors/{$template}.twig", ['BASE_URL' => $baseUrl] + $data);
    } catch (\Throwable) {
        echo '<h1>' . htmlspecialchars($message) . '</h1>';
    }
    exit;
};

// Login gate: every page except login, logout and register needs a signed-in
// user, so a routed controller that skips requireAuth() is still not open to
// anonymous visitors.
$publicPages = ['login', 'logout', 'register'];
$path = trim($requestUri, '/');
$isPublic = in_array($path, $publicPages, true)
    || (in_array($path, ['', 'index.php'], true) && in_array($_GET['page'] ?? '', $publicPages, true));
if (!$isPublic && !isset($_SESSION['user_id'])) {
    if ($wantsJson) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Not signed in']);
    } else {
        header('Location: ' . $baseUrl . '/login');
    }
    exit;
}

// Old links of the form index.php?page=<page>[&action=...]: send them to the
// clean URL /<page>, keeping the other parameters. (.htaccess turns /<page>
// into index.php?page=<page> internally; that request's path is /<page>, so
// it never gets here.)
if (in_array($path, ['', 'index.php'], true) && isset($_GET['page'])) {
    $page = trim((string) $_GET['page'], '/');
    $query = $_GET;
    unset($query['page']);

    // Only plain page names: anything else (e.g. "//evil.example") must not become the redirect target
    if (preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $page)) {
        $aliases = [
            'chart_of_accounts' => 'finance/accounts',
            'general_ledger' => 'finance/general-ledger',
            'production/cutting' => 'cutting/plans',
            'production/sewing' => 'sewing/lines',
        ];
        $page = $aliases[$page] ?? $page;
        if ($page === 'finance/general-ledger'
            && in_array($query['action'] ?? '', ['trial-balance', 'profit-and-loss', 'balance-sheet', 'cash-book'], true)) {
            $page .= '/' . $query['action'];
            unset($query['action']);
        }
        header('Location: ' . $baseUrl . '/' . $page . ($query ? '?' . http_build_query($query) : ''), true, 301);
        exit;
    }
    $sendError(404, 'Page not found');
}

$routeResult = $router->dispatch($httpMethod, $requestUri);
if ($routeResult[0] !== 200) {
    // FastRoute: 404 not found, 405 method not allowed (the path exists for other methods)
    $sendError($routeResult[0] === 405 ? 405 : 404, $routeResult[0] === 405 ? 'Method not allowed' : 'Page not found');
}

$handler = $routeResult[1];
$vars = array_values($routeResult[2] ?? []);

// The page's permission (config/page_permissions.php): View to open it, Add /
// Edit / Delete / Approve for what a write does. Pages the map does not name
// make their own checks.
$needed = \App\Http\PageAccess::required($handler, $routeResult[2] ?? [], $httpMethod);
if ($needed !== null
    && !$container->get(\Core\Auth::class)->isAdmin()
    && !checkUserPermission(Container::get(\PDO::class), (int) $_SESSION['user_id'], $needed['module'], $needed['check'], $needed['action'])) {
    $sendError(403, 'You do not have permission to do this (' . $needed['permission'] . ').', ['permission' => $needed['permission']]);
}
try {
    if ($handler instanceof \Closure) {
        call_user_func_array($handler, $vars);
    } else {
        [$controller, $method] = $handler;
        call_user_func_array([$container->make($controller), $method], $vars);
    }
} catch (\Throwable $e) {
    // A plain form post that saved a duplicate or deleted a record still in
    // use, in a handler that does not catch it: back to the form with the
    // reason instead of the error page. (Scripts still get the JSON error.)
    $friendly = \App\Controllers\BaseController::friendlyDbError($e);
    if ($friendly !== null && $httpMethod === 'POST' && !$wantsJson && !headers_sent()) {
        $_SESSION['error_message'] = $friendly;
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $sameSite = $referer !== '' && parse_url($referer, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        header('Location: ' . ($sameSite ? $referer : $baseUrl . $requestUri), true, 303);
        exit;
    }
    // Log it and answer with an error. The request is not retried anywhere
    // else: a handler that failed part-way may already have written output or
    // data. "output started" = headers already sent when the error happened.
    $handlerName = $handler instanceof \Closure ? 'closure' : implode('::', (array) $handler);
    error_log(sprintf(
        "[%s] %s %s -> %s | %s: %s at %s:%d | output started: %s\n",
        date('Y-m-d H:i:s'), $httpMethod, $requestUri, $handlerName,
        get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(),
        headers_sent() ? 'yes' : 'no'
    ), 3, __DIR__ . '/logs/handler-errors.log');
    $sendError(500, 'Server error');
}
