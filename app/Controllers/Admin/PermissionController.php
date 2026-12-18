<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\UserPermissionService;

/**
 * User-wise permissions: overrides on top of the user's role defaults.
 *
 * A user with no rows in user_permissions follows the role. Once overrides are
 * saved, the full matrix is stored (denials included) and the role no longer
 * applies, which is how checkUserPermission() reads it.
 */
class PermissionController extends BaseController
{
    private ?UserPermissionService $service = null;

    private function service(): UserPermissionService
    {
        return $this->service ??= new UserPermissionService($this->db);
    }

    public function index(?int $userId = null): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $targetUserId = $userId ?: (int) ($this->request->get('user_id') ?: $this->request->get('id', 0));

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        $userQuery = "SELECT u.user_id, u.username, u.first_name, u.last_name, u.email, u.role_id, u.status, r.role_name
                      FROM users u
                      LEFT JOIN roles r ON u.role_id = r.role_id";
        if (!$isSuperOrSystemAdmin) {
            $userQuery .= " WHERE u.role_id NOT IN (1, 2)
                            AND LOWER(COALESCE(r.role_name, '')) NOT IN ('system administrator', 'supper admin', 'super admin', 'super_admin', 'system_administrator')";
        }
        $userQuery .= " ORDER BY u.first_name ASC, u.last_name ASC";
        $usersList = $this->db->query($userQuery)->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        if ($targetUserId <= 0 && !empty($usersList)) {
            $targetUserId = (int) $usersList[0]['user_id'];
        }

        $user = $targetUserId > 0 ? $this->findUser($targetUserId) : null;
        if (!$user) {
            $this->redirect('/admin/users');
            return;
        }

        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($user['role_id'] ?? 0)) {
            $this->redirect('/admin/users');
            return;
        }

        $service = $this->service();
        $roleId = !empty($user['role_id']) ? (int) $user['role_id'] : null;
        $hasOverrides = $service->hasOverrides($targetUserId);

        $roleCells = $service->cellValues($service->roleFlags($roleId));
        $effectiveCells = $hasOverrides ? $service->cellValues($service->userFlags($targetUserId)) : $roleCells;

        [$modules, $matrixStats] = $service->matrix($effectiveCells, $roleCells);

        $this->view('admin/permissions/index', [
            'target_user' => $user,
            'users_list'  => $usersList,
            'modules'     => $modules,
            'actions'     => UserPermissionService::COLUMNS,
            'bypasses_checks' => in_array(strtolower(trim((string) ($user['role_name'] ?? ''))), UserPermissionService::BYPASS_ROLES, true),
            'stats' => [
                'mode'              => $hasOverrides ? 'custom' : 'role',
                'total_rows'        => $matrixStats['total_rows'],
                'rows_with_access'  => $matrixStats['rows_with_access'],
                'changed_from_role' => $matrixStats['differences'],
            ],
        ]);
    }

    public function update(?int $userId = null): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $user = $this->authorizeTarget($userId);
        if ($user === null) {
            return;
        }

        $posted = $this->request->input('p');
        $submitted = [];
        if (is_array($posted)) {
            foreach ($posted as $id => $actions) {
                if (is_array($actions)) {
                    $submitted[(int) $id] = $actions;
                }
            }
        }

        try {
            $result = $this->service()->save(
                (int) $user['user_id'],
                !empty($user['role_id']) ? (int) $user['role_id'] : null,
                $submitted
            );
        } catch (\Throwable $e) {
            error_log('User permission save failed: ' . $e->getMessage());
            $this->respond(['success' => false, 'message' => 'Permissions were not saved: ' . $e->getMessage()], 500);
            return;
        }

        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: $user['username'];
        $role = $user['role_name'] ?: 'role';
        $message = $result['mode'] === 'role'
            ? "Saved. These match the {$role} defaults, so {$name} now follows the role."
            : "Permissions saved for {$name}.";

        $this->respond(['success' => true, 'message' => $message] + $result);
    }

    public function reset(?int $userId = null): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $user = $this->authorizeTarget($userId);
        if ($user === null) {
            return;
        }

        try {
            $this->service()->reset((int) $user['user_id']);
        } catch (\Throwable $e) {
            $this->respond(['success' => false, 'message' => 'Permissions were not reset: ' . $e->getMessage()], 500);
            return;
        }

        $this->respond([
            'success' => true,
            'mode'    => 'role',
            'message' => 'Custom permissions removed. The user now follows the ' . ($user['role_name'] ?: 'role') . ' defaults.',
        ]);
    }

    private function findUser(int $userId): ?array
    {
        $user = $this->db->query(
            'SELECT u.*, r.role_name FROM users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?',
            [$userId]
        )->fetch(\PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    /** The target user of a POST, or null after responding with an error. */
    private function authorizeTarget(?int $userId): ?array
    {
        $targetUserId = $userId ?: (int) ($this->request->input('user_id') ?: $this->request->get('user_id', 0));
        $user = $targetUserId > 0 ? $this->findUser($targetUserId) : null;

        if (!$user) {
            $this->respond(['success' => false, 'message' => 'User not found.'], 404);
            return null;
        }

        if (!$this->auth->isSuperAdminOrSystemAdmin() && $this->auth->isPrivilegedRole($user['role_id'] ?? 0)) {
            $this->respond(['success' => false, 'message' => 'You cannot change permissions of an administrator account.'], 403);
            return null;
        }

        return $user;
    }

    private function respond(array $data, int $status = 200): void
    {
        $isAjax = $this->request->isAjax()
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if ($isAjax) {
            $this->json($data, $status);
            return;
        }

        // A plain form post (no script): say what happened on the page it returns to
        if (!empty($data['message'])) {
            $_SESSION[!empty($data['success']) ? 'success_message' : 'error_message'] = $data['message'];
        }
        $userId = (int) ($this->request->input('user_id') ?: $this->request->get('user_id', 0));
        $this->redirect('/admin/permissions?user_id=' . $userId);
    }
}
