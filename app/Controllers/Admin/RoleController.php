<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\UserPermissionService;

class RoleController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();

        if ($isSuperOrSystemAdmin) {
            // Get all roles with user counts
            $sql = "
                SELECT r.*, COUNT(u.user_id) as user_count
                FROM roles r
                LEFT JOIN users u ON r.role_id = u.role_id
                GROUP BY r.role_id
                ORDER BY r.role_name ASC
            ";
            $roles = $this->db->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
            $totalUsers = $this->db->count('users');
            $activeRoles = count($roles);
        } else {
            // Exclude Super Admin and System Administrator roles and info
            $sql = "
                SELECT r.*, COUNT(u.user_id) as user_count
                FROM roles r
                LEFT JOIN users u ON r.role_id = u.role_id AND u.role_id NOT IN (1, 2)
                WHERE r.role_id NOT IN (1, 2)
                  AND LOWER(r.role_name) NOT IN ('system administrator', 'supper admin', 'super admin', 'super_admin', 'system_administrator')
                GROUP BY r.role_id
                ORDER BY r.role_name ASC
            ";
            $roles = $this->db->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
            $totalUsers = (int) ($this->db->count('users', ['role_id[!]' => [1, 2]]) ?? 0);
            $activeRoles = count($roles);
        }

        $this->view('admin/roles/index', [
            'roles' => $roles,
            'totalUsers' => $totalUsers,
            'activeRoles' => $activeRoles
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $this->view('admin/roles/create');
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $data = $this->roleInput();
        $errors = $this->roleErrors($data);
        if ($errors) {
            $this->json(['success' => false, 'message' => reset($errors), 'errors' => $errors], 422);
            return;
        }

        try {
            $roleId = $this->db->insert('roles', [
                'role_name'   => $data['name'],
                'description' => $data['description'],
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'The role was not created: ' . $e->getMessage()], 500);
            return;
        }

        $this->json([
            'success'  => true,
            'message'  => "Role {$data['name']} created. Choose what it can access next.",
            'role_id'  => $roleId,
            'redirect' => BASE_URL . '/admin/roles/' . $roleId . '/permissions',
        ]);
    }

    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($id)) {
            $this->redirect('/admin/roles');
            return;
        }

        $role = $this->db->get('roles', '*', ['role_id' => $id]);
        if (!$role) {
            $this->redirect('/admin/roles');
            return;
        }

        $this->view('admin/roles/edit', [
            'role' => $role
        ]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($id)) {
            $this->json(['success' => false, 'message' => 'You cannot change an administrator role.'], 403);
            return;
        }

        if (!$this->db->get('roles', 'role_id', ['role_id' => $id])) {
            $this->json(['success' => false, 'message' => 'Role not found.'], 404);
            return;
        }

        $data = $this->roleInput();
        $errors = $this->roleErrors($data, $id);
        if ($errors) {
            $this->json(['success' => false, 'message' => reset($errors), 'errors' => $errors], 422);
            return;
        }

        try {
            $this->db->update('roles', [
                'role_name'   => $data['name'],
                'description' => $data['description'],
            ], ['role_id' => $id]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'The role was not saved: ' . $e->getMessage()], 500);
            return;
        }

        $this->json(['success' => true, 'message' => "Role {$data['name']} saved."]);
    }

    /** Role name and description from a form post or JSON body, trimmed. */
    private function roleInput(): array
    {
        $data = $this->request->all();
        return [
            'name'        => trim((string) ($data['name'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
        ];
    }

    /** @return array<string, string> field => message */
    private function roleErrors(array $data, ?int $ignoreId = null): array
    {
        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Enter a role name.';
        } elseif (mb_strlen($data['name']) > 50) {
            $errors['name'] = 'Role names can be at most 50 characters.';
        } elseif (!$this->auth->isSuperAdminOrSystemAdmin()
            && in_array(strtolower($data['name']), UserPermissionService::BYPASS_ROLES, true)) {
            $errors['name'] = 'Only a system administrator can use this role name.';
        } else {
            $sql = 'SELECT COUNT(*) FROM roles WHERE LOWER(role_name) = LOWER(?)';
            $params = [$data['name']];
            if ($ignoreId !== null) {
                $sql .= ' AND role_id <> ?';
                $params[] = $ignoreId;
            }
            if ((int) $this->db->query($sql, $params)->fetchColumn() > 0) {
                $errors['name'] = "A role called {$data['name']} already exists.";
            }
        }
        if (mb_strlen($data['description']) > 255) {
            $errors['description'] = 'The description can be at most 255 characters.';
        }
        return $errors;
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($id)) {
            $this->json(['success' => false, 'message' => 'You cannot delete an administrator role.'], 403);
            return;
        }

        $role = $this->db->get('roles', '*', ['role_id' => $id]);
        if (!$role) {
            $this->json(['success' => false, 'message' => 'Role not found.'], 404);
            return;
        }

        // A role in use cannot be deleted: its users would be left without one.
        $usersWithRole = $this->db->count('users', ['role_id' => $id]);
        if ($usersWithRole > 0) {
            $this->json([
                'success' => false,
                'message' => "{$role['role_name']} is still given to {$usersWithRole} " . ($usersWithRole === 1 ? 'user' : 'users')
                    . '. Move them to another role first.'
            ], 409);
            return;
        }

        try {
            $this->db->beginTransaction();

            // Delete role permissions
            $this->db->delete('role_permissions', ['role_id' => $id]);
            
            // Delete role
            $this->db->delete('roles', ['role_id' => $id]);

            $this->db->commit();

            $this->json([
                'success' => true,
                'message' => "Role {$role['role_name']} deleted."
            ]);
        } catch (\Exception $e) {
            $this->db->rollback();
            $this->json([
                'success' => false,
                'message' => 'Failed to delete role: ' . $e->getMessage()
            ], 500);
        }
    }

    public function permissions(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($id)) {
            $this->redirect('/admin/roles');
            return;
        }

        $role = $this->db->get('roles', '*', ['role_id' => $id]);
        if (!$role) {
            $this->redirect('/admin/roles');
            return;
        }

        $roleSql = "SELECT role_id, role_name FROM roles";
        if (!$isSuperOrSystemAdmin) {
            $roleSql .= " WHERE role_id NOT IN (1, 2)
                          AND LOWER(role_name) NOT IN ('system administrator', 'supper admin', 'super admin', 'super_admin', 'system_administrator')";
        }
        $roles = $this->db->query($roleSql . " ORDER BY role_name")->fetchAll(\PDO::FETCH_ASSOC);

        $service = new UserPermissionService($this->db);
        $cells = $service->cellValues($service->roleFlags($id));
        [$modules, $stats] = $service->matrix($cells, $cells);

        $users = $service->roleUsers($id);
        $customUsers = array_values(array_filter($users, fn ($u) => (bool) $u['has_overrides']));

        $this->view('admin/roles/permissions', [
            'role'          => $role,
            'roles_list'    => $roles,
            'modules'       => $modules,
            'actions'       => UserPermissionService::COLUMNS,
            'stats'         => $stats,
            'users'         => $users,
            'custom_users'  => $customUsers,
            'bypasses_checks' => in_array(strtolower(trim((string) $role['role_name'])), UserPermissionService::BYPASS_ROLES, true),
        ]);
    }

    public function updatePermissions(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireRole('admin');

        $isSuperOrSystemAdmin = $this->auth->isSuperAdminOrSystemAdmin();
        if (!$isSuperOrSystemAdmin && $this->auth->isPrivilegedRole($id)) {
            $this->json(['success' => false, 'message' => 'You cannot change the permissions of an administrator role.'], 403);
            return;
        }

        $role = $this->db->get('roles', '*', ['role_id' => $id]);
        if (!$role) {
            $this->json(['success' => false, 'message' => 'Role not found.'], 404);
            return;
        }

        $posted = $this->request->input('p');
        $submitted = [];
        if (is_array($posted)) {
            foreach ($posted as $permissionId => $actions) {
                if (is_array($actions)) {
                    $submitted[(int) $permissionId] = $actions;
                }
            }
        }

        try {
            (new UserPermissionService($this->db))->saveRole($id, $submitted);
        } catch (\Throwable $e) {
            error_log('Role permission save failed: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Permissions were not saved: ' . $e->getMessage()], 500);
            return;
        }

        $message = "Permissions saved for the {$role['role_name']} role.";
        if (!$this->request->isAjax()) {
            $_SESSION['success_message'] = $message;
            $this->redirect('/admin/roles/' . $id . '/permissions');
            return;
        }

        $this->json([
            'success' => true,
            'message' => $message,
        ]);
    }
}
