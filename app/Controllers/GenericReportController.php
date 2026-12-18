<?php

declare(strict_types=1);

namespace App\Controllers;

class GenericReportController extends BaseController
{
    public function show(string $module): void
    {
        $this->requireAuth();
        
        $validModules = [
            'commercial',
            'merchandising',
            'procurement',
            'inventory',
            'transport',
            'master_library'
        ];

        if (!in_array($module, $validModules, true)) {
            $this->notFound();
            return;
        }

        // Commercial checks its own permission here; index.php checks the other
        // modules' (config/page_permissions.php, GenericReportController::<module>)
        $permissions = ['commercial' => 'view_commercial_reports'];
        if (isset($permissions[$module])) {
            $this->requirePermission($permissions[$module]);
        }

        $this->view("{$module}/reports", [
            'activeModule' => $module,
            'activeSubModule' => 'reports'
        ]);
    }
}
