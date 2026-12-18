<?php

declare(strict_types=1);

namespace App\Http;

/**
 * The permission a request needs, from config/page_permissions.php.
 *
 * index.php asks this before it calls a route's handler. Each page of the map
 * is one row in Admin > Permissions with View, Add, Edit, Delete and Approve:
 *
 *   GET            view_<page>, or create_/edit_<page> for a create or
 *                  edit form (?action=create, a create()/edit() method)
 *   POST/PUT/...   what the write does, read from the posted "action" of a
 *                  tab page, the page's ?action= (or /{action} path segment),
 *                  the handler's method name, else the HTTP method: create_,
 *                  edit_, delete_ or approve_
 *
 * The check is checkUserPermission() on the page's definition (the older one
 * the map names as its 'code', if any) with that action.
 *
 * Handlers the map does not name are not checked here: they keep the checks
 * they make themselves (Master Library, Commercial, production orders,
 * purchase requests, gate passes, visitors, admin).
 */
final class PageAccess
{
    private const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve'];

    private static ?array $map = null;

    public static function map(): array
    {
        return self::$map ??= require dirname(__DIR__, 2) . '/config/page_permissions.php';
    }

    /**
     * What the request needs, or null when the map does not cover its handler:
     * ['module' => ..., 'page' => code, 'action' => view|create|..., 'permission' => "<action>_<code>",
     *  'check' => the page name to give checkUserPermission() with the action].
     *
     * @param array<string, string> $vars the route's variables, by name
     */
    public static function required(mixed $handler, array $vars, string $httpMethod): ?array
    {
        [$name, $extra] = self::describe($handler);
        $vars += $extra;
        $map = self::map();

        $rule = $map['handlers'][$name] ?? $map['handlers'][preg_replace('/::.*$/', '::*', $name)] ?? null;
        if ($rule === null) {
            return null;
        }
        if (is_string($rule)) {
            $rule = ['page' => $rule];
        }

        $page = $rule['page'] ?? null;
        if (isset($rule['resolve'])) {
            $page = ($rule['resolve'])($vars);
        } elseif (isset($rule['by'])) {
            $page = $rule['pages'][$vars[$rule['by']] ?? ''] ?? $rule['default'] ?? null;
        }
        if ($page === null || !isset($map['pages'][$page])) {
            return null;
        }

        $method = preg_replace('/^.*::/', '', $name);
        $action = self::action($rule, $method, strtoupper($httpMethod), (string) ($vars['action'] ?? ''));
        $def = $map['pages'][$page];
        $allowed = $def['actions'] ?? self::ACTIONS;
        if (!in_array($action, $allowed, true)) {
            // An action the page has no cell for: the nearest one it has
            $action = $action !== 'view' && in_array('edit', $allowed, true) ? 'edit' : 'view';
        }

        return [
            'module' => $def[0],
            'page' => $page,
            'action' => $action,
            'permission' => $action . '_' . $page,
            // A page limited to some actions has one definition per action
            // ("Create Vendors"); any other has one row for all five
            'check' => isset($def['actions']) ? $action . '_' . $page : ($def['code'] ?? $page),
        ];
    }

    private static function action(array $rule, string $method, string $httpMethod, string $pathAction = ''): string
    {
        $posted = strtolower((string) ($_POST['action'] ?? ''));
        $query = strtolower($pathAction !== '' ? $pathAction : (string) ($_GET['action'] ?? ''));
        $method = strtolower($method);

        if ($httpMethod === 'GET' || $httpMethod === 'HEAD') {
            if (isset($rule['get'])) {
                return $rule['get'];
            }
            foreach ([$query, $method] as $what) {
                if (preg_match('/^(create|add|new)/', $what)) {
                    return 'create';
                }
                if (preg_match('/^edit/', $what)) {
                    return 'edit';
                }
            }
            return 'view';
        }

        if (is_string($rule['post'] ?? null)) {
            return $rule['post'];
        }
        if (is_array($rule['post'] ?? null)) {
            // Used by action pages, which act on the URL's action
            return $rule['post'][$query !== '' ? $query : $posted] ?? $rule['post']['*'];
        }
        foreach ([$posted, $query, $method] as $what) {
            if ($what === '' || in_array($what, ['index', 'showtab'], true)) {
                continue;
            }
            return match (true) {
                // Posted only to read: a report, a search, a filter
                (bool) preg_match('/report|search|filter|export|print|preview/', $what) => 'view',
                (bool) preg_match('/delete|destroy|remove/', $what) => 'delete',
                (bool) preg_match('/approv|reject/', $what) => 'approve',
                (bool) preg_match('/update|edit|status|adjust|assign|pay|lock|cancel|complete|check_?out/', $what) => 'edit',
                default => 'create',
            };
        }
        if (in_array($method, ['index', 'showtab'], true)) {
            // A page posted to without an action only shows itself again
            // (its writes all post an action)
            return 'view';
        }
        return match ($httpMethod) {
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'create',
        };
    }

    /**
     * "Class::method" for a handler (short class name), with the route
     * variables the router's closures keep (a tab page's tab).
     *
     * @return array{0: string, 1: array<string, string>}
     */
    public static function describe(mixed $handler): array
    {
        if (is_array($handler)) {
            return [self::short($handler[0]) . '::' . $handler[1], []];
        }
        if ($handler instanceof \Closure) {
            $v = (new \ReflectionFunction($handler))->getStaticVariables();
            if (isset($v['class'], $v['tab'])) {
                return [self::short($v['class']) . '::showTab', ['tab' => (string) $v['tab']]];
            }
            if (isset($v['class'], $v['method'])) {
                return [self::short($v['class']) . '::' . $v['method'], []];
            }
            if (isset($v['class'], $v['methods'], $v['default'])) {
                $json = json_decode((string) file_get_contents('php://input'), true);
                $override = strtoupper((string) ($_POST['_method'] ?? (is_array($json) ? ($json['_method'] ?? '') : '')));
                return [self::short($v['class']) . '::' . ($v['methods'][$override] ?? $v['default']), []];
            }
            if (isset($v['name']) && is_string($v['name'])) {
                return ['ActionPages::' . $v['name'], []];
            }
            if (isset($v['module']) && is_string($v['module'])) {
                return ['GenericReportController::' . $v['module'], []];
            }
        }
        return ['closure', []];
    }

    private static function short(string $class): string
    {
        $pos = strrpos($class, '\\');
        return $pos === false ? $class : substr($class, $pos + 1);
    }
}
