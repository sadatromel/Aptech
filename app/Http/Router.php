<?php

declare(strict_types=1);

namespace App\Http;

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

class Router
{
    private Dispatcher $dispatcher;

    public function __construct()
    {
        $this->dispatcher = simpleDispatcher(function (RouteCollector $r) {
            // API Routes
            $r->addGroup('/api', function (RouteCollector $r) {

                // HR APIs
                $r->get('/hr/employee-details', ['App\Controllers\HR\LeaveController', 'getEmployeeDetailsApi']);
                $r->get('/hr/leave-balance', ['App\Controllers\HR\LeaveController', 'getLeaveBalanceApi']);
            });

            // Cutting Routes
            $r->addGroup('/cutting', function (RouteCollector $r) {
                // Cutting Plans CRUD
                $r->addRoute(['POST'], '/plans/store', ['App\Controllers\Cutting\CuttingPlanController', 'store']);
                $r->addRoute(['POST'], '/plans/{id:\d+}/update-status', ['App\Controllers\Cutting\CuttingPlanController', 'updateStatus']);
                $r->addRoute(['POST'], '/plans/{id:\d+}/delete', ['App\Controllers\Cutting\CuttingPlanController', 'destroy']);

                // Markers CRUD
                $r->addRoute(['POST'], '/markers/store', ['App\Controllers\Cutting\MarkerController', 'store']);
                $r->addRoute(['POST'], '/markers/{id:\d+}/delete', ['App\Controllers\Cutting\MarkerController', 'destroy']);

                // Bundles CRUD
                $r->addRoute(['POST'], '/bundles/store', ['App\Controllers\Cutting\BundleController', 'store']);
                $r->addRoute(['POST'], '/bundles/{id:\d+}/delete', ['App\Controllers\Cutting\BundleController', 'destroy']);

                // Catch-all tab routes (must be last)
                $r->addRoute(['GET', 'POST'], '/{tab:[a-zA-Z0-9_-]+}', ['App\Controllers\Cutting\CuttingController', 'showTab']);
                $r->addRoute(['GET', 'POST'], '', ['App\Controllers\Cutting\CuttingController', 'index']);
            });

            // Tabbed production modules: one page per module, each tab at its own URL.
            // A tab's forms post back to that URL, where showTab() handles them, so every
            // tab answers GET and POST. Old page names (cutting_plans, sewing_lines, ...)
            // are kept as aliases.
            self::tabs($r, '', 'App\Controllers\Cutting\CuttingController', [], ['/cutting_plans' => 'plans', '/bundle_generation' => 'bundles']);
            self::tabs($r, '/sewing', 'App\Controllers\Sewing\SewingController',
                ['dashboard', 'lines', 'input', 'production', 'output', 'wip', 'quality', 'machine', 'operator', 'incentives', 'productivity', 'reports'],
                ['/sewing/performance' => 'production', '/sewing_lines' => 'lines', '/sewing_progress' => 'production', '/incentives' => 'incentives']);
            self::tabs($r, '/washing', 'App\Controllers\Washing\WashingController', ['dashboard', 'plan', 'recipe', 'progress', 'qc', 'reports']);
            self::tabs($r, '/packing', 'App\Controllers\Packing\PackingController', ['dashboard', 'list', 'cartons', 'scan', 'shipment', 'reports']);

            // Ex-factory shipments and order closing
            $exf = 'App\Controllers\Packing\ExFactoryController';
            $r->get('/packing/ex-factory', [$exf, 'index']);
            $r->get('/packing/ex-factory/orders', [$exf, 'orders']);
            $r->get('/packing/ex-factory/order/{poId:\d+}', [$exf, 'order']);
            $r->post('/packing/ex-factory/order/{poId:\d+}/close', [$exf, 'completeOrder']);
            $r->post('/packing/ex-factory/order/{poId:\d+}/reopen', [$exf, 'reopen']);
            $r->get('/packing/ex-factory/create', [$exf, 'create']);
            $r->post('/packing/ex-factory', [$exf, 'store']);
            $r->get('/packing/ex-factory/{id:\d+}', [$exf, 'show']);
            $r->get('/packing/ex-factory/{id:\d+}/print', [$exf, 'printChallan']);
            $r->post('/packing/ex-factory/{id:\d+}/cancel', [$exf, 'cancel']);
            self::tabs($r, '/finishing', 'App\Controllers\Production\FinishingController', ['dashboard', 'receive', 'ironing', 'qc', 'packing', 'reports']);
            self::tabs($r, '/quality', 'App\Controllers\Production\QualityController', ['dashboard', 'inline', 'audit', 'library', 'capa', 'reports'],
                ['/qc_checks' => 'inline', '/defects' => 'inline', '/sewing/qc' => 'inline']);

            // Pages that pick their action from ?action= (or, for some, a last path
            // segment); the logic per page is in App\Http\ActionPages.
            foreach (['/vehicles', '/vehicle_management'] as $p) { $r->addRoute(['GET', 'POST'], $p, self::actionPage('vehicles')); }
            // One requisition's page; before the next line, whose {action} would take the id
            $r->get('/vehicle_requisitions/{id:\d+}', ['App\Controllers\Transport\VehicleController', 'showRequisition']);
            foreach (['/vehicle_requisition', '/vehicle_requisitions'] as $p) { $r->addRoute(['GET', 'POST'], $p . '[/{action}]', self::actionPage('vehicleRequisitions')); }
            $r->addRoute(['GET', 'POST'], '/vehicle_routes', self::actionPage('vehicleRoutes'));
            $r->addRoute(['GET', 'POST'], '/employee_seat_allotment', self::actionPage('seatAllotment'));
            $r->addRoute(['GET', 'POST'], '/visitor_log', self::actionPage('visitorLog'));
            $r->addRoute(['GET', 'POST'], '/add_visitor', self::actionPage('addVisitor'));
            $r->addRoute(['GET', 'POST', 'DELETE'], '/purchase_orders', self::actionPage('purchaseOrders'));
            $r->addRoute(['GET', 'POST', 'DELETE'], '/carton_booking', self::actionPage('cartonBooking'));
            $r->addRoute(['GET', 'POST', 'DELETE'], '/procurement/carton-booking[/{action}]', self::actionPage('cartonBooking'));

            // Single pages known by older names
            $r->addRoute(['GET', 'POST'], '/finance/ledger', ['App\Controllers\Finance\FinancialReportsController', 'index']);
            $r->addRoute(['GET', 'POST'], '/general_ledger', ['App\Controllers\Finance\FinancialReportsController', 'index']);
            $r->addRoute(['GET', 'POST'], '/chart_of_accounts', ['App\Controllers\Finance\ChartOfAccountsController', 'index']);
            $r->addRoute(['GET', 'POST'], '/parts_inventory', ['App\Controllers\Transport\PartsInventoryController', 'index']);
            // The maintenance forms post ?action=store|updateStatus|delete back to the page's own path
            foreach (['/maintenance', '/vehicle_management/maintenance'] as $p) { $r->addRoute(['GET', 'POST'], $p, self::actionPage('maintenance')); }
            $r->addRoute(['POST'], '/transport/maintenance', self::actionPage('maintenance'));
            $r->addRoute(['GET', 'POST'], '/transport', static function (): void {
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/vehicles' . (($_GET['action'] ?? '') === 'create' ? '?action=create' : ''));
            });

            foreach (['/production_floors', '/production_lines'] as $p) { $r->get($p, self::redirectTo('/master_library' . $p)); }

            // Old top-level names of production planning pages: the production page's tabs
            self::tabs($r, '', 'App\Controllers\Production\ProductionController', [], [
                '/capacity_planning' => 'capacity', '/line_loading' => 'line-planning',
                '/production_planning' => 'planning', '/planning' => 'planning',
            ]);

            // Old top-level names of merchandising pages
            foreach (['/styles' => 'styles', '/bom' => 'bom', '/sampling' => 'sampling', '/sample-production' => 'sample-production',
                      '/purchase_requests' => 'purchase-requests', '/production-orders' => 'production-orders', '/production_orders' => 'production-orders',
                      '/bulk-costing' => 'costing', '/transfer' => 'transfer'] as $old => $page) {
                $r->get($old, self::redirectTo('/merchandising/' . $page));
            }

            // Old names of HR pages
            foreach (['/employees' => '/hr/employees', '/attendance' => '/hr/attendance', '/payroll' => '/hr/payroll',
                      '/leave_management' => '/hr/leave', '/hr/leave/entry' => '/hr/leave-entry',
                      '/hr/leave/delete' => '/hr/leave-delete'] as $old => $new) {
                $r->get($old, self::redirectTo($new));
            }

            // Old names of admin pages
            foreach (['/users' => '/admin/users', '/user_management' => '/admin/users', '/role_permissions' => '/admin/roles',
                      '/permissions' => '/admin/permissions', '/system_settings' => '/admin/settings',
                      '/system_library' => '/admin/setup', '/backups' => '/admin/setup/backup'] as $old => $new) {
                $r->get($old, self::redirectTo($new));
            }
            $r->get('/admin', static function (): void {
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/dashboard', true, 302);
            });

            // Old top-level names of master library pages
            foreach (['countries', 'cities', 'districts', 'sub_districts', 'banks', 'currencies', 'factories', 'stores',
                      'store_locations', 'item_categories', 'store_rooms', 'store_racks', 'buyers', 'buyer_brands',
                      'product_categories', 'product_departments', 'garment_sample_types', 'product_natures', 'product_types',
                      'garments_items', 'size-ranges', 'trims_costing_template', 'terms_conditions', 'uoms',
                      'employee_departments', 'employee_sections', 'employee_designations', 'vendors'] as $page) {
                $r->get('/' . $page, self::redirectTo('/master_library/' . $page));
            }

            // Admin Routes
            $r->addGroup('/admin', function (RouteCollector $r) {
                // Role Management
                $r->get('/roles', ['App\Controllers\Admin\RoleController', 'index']);
                $r->get('/roles/create', ['App\Controllers\Admin\RoleController', 'create']);
                $r->post('/roles', ['App\Controllers\Admin\RoleController', 'store']);
                $r->get('/roles/{id:\d+}/edit', ['App\Controllers\Admin\RoleController', 'edit']);
                $r->post('/roles/{id:\d+}', ['App\Controllers\Admin\RoleController', 'update']);
                $r->delete('/roles/{id:\d+}', ['App\Controllers\Admin\RoleController', 'destroy']);
                
                // Enhanced Permission Management
                $r->get('/roles/{id:\d+}/permissions', ['App\Controllers\Admin\RoleController', 'permissions']);
                $r->post('/roles/{id:\d+}/update-permissions', ['App\Controllers\Admin\RoleController', 'updatePermissions']);
                
                // User Permissions Management
                $r->addRoute(['GET', 'POST'], '/permissions', ['App\Controllers\Admin\PermissionController', 'index']);
                $r->addRoute(['GET', 'POST'], '/permissions/{userId:\d+}', ['App\Controllers\Admin\PermissionController', 'index']);
                $r->post('/permissions/update', ['App\Controllers\Admin\PermissionController', 'update']);
                $r->post('/permissions/reset', ['App\Controllers\Admin\PermissionController', 'reset']);

                // User Management
                $r->get('/users', ['App\Controllers\Admin\UserController', 'index']);
                $r->get('/users/create', ['App\Controllers\Admin\UserController', 'create']);
                $r->post('/users', ['App\Controllers\Admin\UserController', 'store']);
                $r->get('/users/{id:\d+}', ['App\Controllers\Admin\UserController', 'show']);
                $r->get('/users/{id:\d+}/edit', ['App\Controllers\Admin\UserController', 'edit']);
                $r->post('/users/{id:\d+}', ['App\Controllers\Admin\UserController', 'update']);
                $r->delete('/users/{id:\d+}', ['App\Controllers\Admin\UserController', 'destroy']);
                $r->post('/users/{id:\d+}/reset-password', ['App\Controllers\Admin\UserController', 'resetPassword']);
                $r->post('/users/{id:\d+}/toggle-status', ['App\Controllers\Admin\UserController', 'toggleStatus']);
                // The names the user pages call, with the id as ?id= or in the posted body
                $r->post('/users/store', ['App\Controllers\Admin\UserController', 'store']);
                $r->get('/users/show', self::idFromBody('App\Controllers\Admin\UserController', 'show', 'index'));
                $r->get('/users/edit', self::idFromBody('App\Controllers\Admin\UserController', 'edit', 'index'));
                $r->post('/users/edit', self::idFromBody('App\Controllers\Admin\UserController', 'update'));
                $r->post('/users/reset_password', self::idFromBody('App\Controllers\Admin\UserController', 'resetPassword'));
                $r->post('/users/toggle_status', self::idFromBody('App\Controllers\Admin\UserController', 'toggleStatus'));
                foreach (['/users/delete', '/users/destroy'] as $p) { $r->post($p, self::idFromBody('App\Controllers\Admin\UserController', 'destroy')); }

                // Access applications are listed on the users page
                $r->post('/access_applications/approve', ['App\Controllers\Admin\AccessApplicationController', 'approve']);
                $r->post('/access_applications/reject', ['App\Controllers\Admin\AccessApplicationController', 'reject']);
                $r->get('/access_applications[/{rest:.+}]', self::redirectTo('/admin/users'));


                // Setup & Installation Routes
                $r->get('/setup', ['App\Controllers\Admin\SetupInstallationController', 'index']);
                $r->get('/setup/system-info', ['App\Controllers\Admin\SetupInstallationController', 'systemInfo']);
                $r->get('/setup/configuration', ['App\Controllers\Admin\SetupInstallationController', 'configuration']);
                $r->post('/setup/save-config', ['App\Controllers\Admin\SetupInstallationController', 'saveConfiguration']);
                $r->post('/setup/delete-config', ['App\Controllers\Admin\SetupInstallationController', 'deleteConfiguration']);
                $r->get('/setup/backup', ['App\Controllers\Admin\SetupInstallationController', 'backup']);
                $r->post('/setup/create-backup', ['App\Controllers\Admin\SetupInstallationController', 'createBackup']);
                // ?filename=... names the backup; both spellings are linked from the backup pages
                $r->get('/setup/download', self::withQueryArg('App\Controllers\Admin\SetupInstallationController', 'downloadBackup', 'filename'));
                $r->get('/setup/download_backup', self::withQueryArg('App\Controllers\Admin\SetupInstallationController', 'downloadBackup', 'filename'));
                $r->post('/setup/delete-backup', ['App\Controllers\Admin\SetupInstallationController', 'deleteBackup']);
                $r->get('/setup/wizard', ['App\Controllers\Admin\SetupInstallationController', 'wizard']);
                $r->post('/setup/install', ['App\Controllers\Admin\SetupInstallationController', 'install']);
                // The names the backup page's script calls
                $r->post('/setup/create_backup', ['App\Controllers\Admin\SetupInstallationController', 'createBackup']);
                $r->post('/setup/delete_backup', ['App\Controllers\Admin\SetupInstallationController', 'deleteBackup']);
                $r->post('/setup/save_config', ['App\Controllers\Admin\SetupInstallationController', 'saveConfiguration']);
                $r->get('/setup/phpinfo', ['App\Controllers\Admin\SetupInstallationController', 'phpInfo']);
                
                // Settings Routes
                $r->get('/settings', ['App\Controllers\Admin\SettingsController', 'index']);
                $r->post('/settings', ['App\Controllers\Admin\SettingsController', 'update']);
            });

            // Core pages
            foreach (['/dashboard', '/home'] as $p) { $r->get($p, ['App\Controllers\DashboardController', 'index']); }
            $r->get('/profile', ['App\Controllers\ProfileController', 'index']);
            $r->post('/profile', ['App\Controllers\ProfileController', 'update']);

            // Auth Routes
            $r->get('/login', ['App\Controllers\AuthController', 'showLogin']);
            $r->post('/login', ['App\Controllers\AuthController', 'login']);
            $r->post('/logout', ['App\Controllers\AuthController', 'logout']);
            $r->get('/logout', ['App\Controllers\AuthController', 'logout']);
            $r->get('/register', ['App\Controllers\AuthController', 'showRegister']);
            $r->post('/register', ['App\Controllers\AuthController', 'register']);



            // HR Routes
            $r->addGroup('/hr', function (RouteCollector $r) {
                $r->get('', ['App\Controllers\HR\HRDashboardController', 'index']);
                $r->get('/dashboard', ['App\Controllers\HR\HRDashboardController', 'index']);
                $r->get('/showcase/{section}/{page}', ['App\Controllers\HR\HRDashboardController', 'showcase']);
                $r->post('/showcase/{section}/{page}', ['App\Controllers\HR\HRDashboardController', 'storeRecord']);
                $r->delete('/showcase/{id:\d+}', ['App\Controllers\HR\HRDashboardController', 'deleteRecord']);

                $r->get('/employees', ['App\Controllers\HR\EmployeeController', 'index']);
                $r->get('/employees/create', ['App\Controllers\HR\EmployeeController', 'create']);
                $r->post('/employees', ['App\Controllers\HR\EmployeeController', 'store']);
                $r->post('/employees/search', ['App\Controllers\HR\EmployeeController', 'search']);
                $r->get('/employees/export', ['App\Controllers\HR\EmployeeController', 'export']);
                $r->get('/employees/{id:\d+}', ['App\Controllers\HR\EmployeeController', 'show']);
                $r->get('/employees/{id:\d+}/edit', ['App\Controllers\HR\EmployeeController', 'edit']);
                // The edit form posts here (an HTML form cannot send PUT)
                $r->addRoute(['PUT', 'POST'], '/employees/{id:\d+}', ['App\Controllers\HR\EmployeeController', 'update']);
                $r->delete('/employees/{id:\d+}', ['App\Controllers\HR\EmployeeController', 'destroy']);
                
                $r->get('/attendance', ['App\Controllers\HR\AttendanceController', 'index']);
                $r->post('/attendance', ['App\Controllers\HR\AttendanceController', 'store']);
                
                $r->get('/payroll', ['App\Controllers\HR\PayrollController', 'index']);
                $r->post('/payroll/generate', ['App\Controllers\HR\PayrollController', 'generate']);
                $r->get('/payroll/{id:\d+}', ['App\Controllers\HR\PayrollController', 'show']);
                $r->post('/payroll/{id:\d+}/approve', ['App\Controllers\HR\PayrollController', 'approve']);
                $r->post('/payroll/{id:\d+}/pay', ['App\Controllers\HR\PayrollController', 'pay']);
                $r->post('/payroll/{id:\d+}/destroy', ['App\Controllers\HR\PayrollController', 'destroy']);
                $r->delete('/payroll/{id:\d+}', ['App\Controllers\HR\PayrollController', 'destroy']);

                // Extended HR Payroll Processes
                $r->addRoute(['GET', 'POST'], '/payroll/bonus-reprocess', ['App\Controllers\HR\HRPayrollProcessController', 'bonusReprocess']);
                $r->addRoute(['GET', 'POST'], '/payroll/cost-center-salary', ['App\Controllers\HR\HRPayrollProcessController', 'costCenterSalary']);
                $r->addRoute(['GET', 'POST'], '/payroll/earn-leave-monthly', ['App\Controllers\HR\HRPayrollProcessController', 'earnLeaveMonthly']);
                $r->addRoute(['GET', 'POST'], '/payroll/earn-leave-yearly', ['App\Controllers\HR\HRPayrollProcessController', 'earnLeaveYearly']);
                $r->addRoute(['GET', 'POST'], '/payroll/final-settlement', ['App\Controllers\HR\HRPayrollProcessController', 'finalSettlement']);
                $r->addRoute(['GET', 'POST'], '/payroll/fraction-salary-reprocess', ['App\Controllers\HR\HRPayrollProcessController', 'fractionSalaryReprocess']);
                $r->addRoute(['GET', 'POST'], '/payroll/holiday-allowance', ['App\Controllers\HR\HRPayrollProcessController', 'holidayAllowance']);
                $r->addRoute(['GET', 'POST'], '/payroll/monthly-bill-process', ['App\Controllers\HR\HRPayrollProcessController', 'monthlyBillProcess']);
                $r->addRoute(['GET', 'POST'], '/payroll/night-allowance', ['App\Controllers\HR\HRPayrollProcessController', 'nightAllowance']);
                $r->addRoute(['GET', 'POST'], '/payroll/salary-adjustment', ['App\Controllers\HR\HRPayrollProcessController', 'salaryAdjustment']);
                $r->addRoute(['GET', 'POST'], '/payroll/period-lock', ['App\Controllers\HR\HRPayrollProcessController', 'salaryPeriodLock']);
                $r->addRoute(['GET', 'POST'], '/payroll/tiffin-bill', ['App\Controllers\HR\HRPayrollProcessController', 'tiffinBill']);
                $r->addRoute(['GET', 'POST'], '/payroll/rules', ['App\Controllers\HR\HRPayrollProcessController', 'rules']);
                $r->post('/payroll/process-runs/{id:\d+}/reverse', ['App\Controllers\HR\HRPayrollProcessController', 'reverseRun']);

                // Extended HR Employee Career Processes
                $r->addRoute(['GET', 'POST'], '/employees/increment-entry', ['App\Controllers\HR\HRCareerProcessController', 'incrementEntry']);
                $r->addRoute(['GET', 'POST'], '/employees/increment-bulk', ['App\Controllers\HR\HRCareerProcessController', 'incrementBulk']);
                $r->addRoute(['GET', 'POST'], '/employees/promotion-entry', ['App\Controllers\HR\HRCareerProcessController', 'promotionEntry']);
                $r->addRoute(['GET', 'POST'], '/employees/promotion-bulk', ['App\Controllers\HR\HRCareerProcessController', 'promotionBulk']);
                $r->addRoute(['GET', 'POST'], '/employees/lay-off', ['App\Controllers\HR\HRCareerProcessController', 'layoffEmployee']);
                
                // Employee Information Routes
                $r->addRoute(['GET', 'POST'], '/employees/weekend', ['App\Controllers\HR\HREmployeeInfoController', 'weekendInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/basic-info', ['App\Controllers\HR\HREmployeeInfoController', 'basicInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/details-info', ['App\Controllers\HR\HREmployeeInfoController', 'detailsInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/policy-tagging', ['App\Controllers\HR\HREmployeeInfoController', 'policyTagging']);
                $r->addRoute(['GET', 'POST'], '/employees/salary-info', ['App\Controllers\HR\HREmployeeInfoController', 'salaryInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/submitted-documents', ['App\Controllers\HR\HREmployeeInfoController', 'submittedDocuments']);
                $r->addRoute(['GET', 'POST'], '/employees/vaccination-info', ['App\Controllers\HR\HREmployeeInfoController', 'vaccinationInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/health-medical', ['App\Controllers\HR\HREmployeeInfoController', 'healthMedicalInfo']);
                $r->addRoute(['GET', 'POST'], '/employees/tax-certificate', ['App\Controllers\HR\HREmployeeInfoController', 'taxCertificateInfo']);
                
                // Extended HR Attendance & Roster Operations
                $r->addRoute(['GET', 'POST'], '/attendance/movement-bulk', ['App\Controllers\HR\HRAttendanceOperationController', 'bulkMovement']);
                $r->addRoute(['GET', 'POST'], '/attendance/date-transfer', ['App\Controllers\HR\HRAttendanceOperationController', 'dateAttendanceTransfer']);
                $r->addRoute(['GET', 'POST'], '/attendance/define-holiday', ['App\Controllers\HR\HRAttendanceOperationController', 'defineHoliday']);
                $r->addRoute(['GET', 'POST'], '/attendance/define-weekend', ['App\Controllers\HR\HRAttendanceOperationController', 'defineWeekend']);
                $r->addRoute(['GET', 'POST'], '/attendance/roster-reprocess', ['App\Controllers\HR\HRAttendanceOperationController', 'dutyRosterReprocess']);
                $r->addRoute(['GET', 'POST'], '/attendance/holiday-remove', ['App\Controllers\HR\HRAttendanceOperationController', 'holidayRemove']);
                $r->addRoute(['GET', 'POST'], '/attendance/manual-entry', ['App\Controllers\HR\HRAttendanceOperationController', 'manualAttendanceEntry']);
                $r->addRoute(['GET'], '/attendance/movement-register', ['App\Controllers\HR\HRAttendanceOperationController', 'movementRegister']);
                $r->addRoute(['GET', 'POST'], '/attendance/ot-requisition', ['App\Controllers\HR\HRAttendanceOperationController', 'otRequisition']);
                
                // Leave Routes
                $r->get('/leave', ['App\Controllers\HR\LeaveController', 'index']);
                $r->get('/leave/create', ['App\Controllers\HR\LeaveController', 'create']);
                $r->post('/leave', ['App\Controllers\HR\LeaveController', 'store']);
                $r->post('/leave/update-status', ['App\Controllers\HR\LeaveController', 'updateStatus']);
                $r->get('/leaves', ['App\Controllers\HR\LeaveController', 'index']);
                $r->post('/leaves', ['App\Controllers\HR\LeaveController', 'store']);
                $r->addRoute(['GET', 'POST'], '/leave-entry', ['App\Controllers\HR\LeaveController', 'entryPage']);
                $r->post('/leave-entry/store', ['App\Controllers\HR\LeaveController', 'storeEntry']);
                $r->addRoute(['GET', 'POST'], '/leave-delete', ['App\Controllers\HR\LeaveController', 'deletePage']);
                $r->post('/leave-delete/perform', ['App\Controllers\HR\LeaveController', 'deletePerform']);

                // RMG Compliance Routes
                $r->get('/rmg-compliance', ['App\Controllers\HR\RmgComplianceController', 'index']);
                $r->get('/rmg-compliance/wage-compliance', ['App\Controllers\HR\RmgComplianceController', 'wageCompliance']);
                $r->get('/rmg-compliance/attendance-bonus', ['App\Controllers\HR\RmgComplianceController', 'attendanceBonus']);
                $r->get('/rmg-compliance/festival-bonus', ['App\Controllers\HR\RmgComplianceController', 'festivalBonus']);
                $r->get('/rmg-compliance/maternity', ['App\Controllers\HR\RmgComplianceController', 'maternity']);
                $r->post('/rmg-compliance/maternity', ['App\Controllers\HR\RmgComplianceController', 'createMaternityCase']);
                $r->post('/rmg-compliance/maternity/{id:\d+}/approve', ['App\Controllers\HR\RmgComplianceController', 'approveMaternityCase']);
                $r->post('/rmg-compliance/maternity/{id:\d+}/payout', ['App\Controllers\HR\RmgComplianceController', 'payoutMaternity']);
                $r->delete('/rmg-compliance/maternity/{id:\d+}', ['App\Controllers\HR\RmgComplianceController', 'deleteMaternityCase']);
                $r->post('/rmg-compliance/maternity/{id:\d+}/delete', ['App\Controllers\HR\RmgComplianceController', 'deleteMaternityCase']);
                
                // HR Reports
                $r->get('/reports', ['App\Controllers\HR\HRReportController', 'index']);
                $r->get('/reports/job-card', ['App\Controllers\HR\HRReportController', 'jobCardReport']);
                $r->get('/reports/job-card-four-hours', ['App\Controllers\HR\HRReportController', 'jobCardFourHoursReport']);
                $r->get('/reports/extra-ot-payment-sheet', ['App\Controllers\HR\HRReportController', 'extraOtPaymentSheetReport']);
                $r->get('/reports/extra-ot-payment-sheet/export-excel', ['App\Controllers\HR\HRReportController', 'exportExtraOtPaymentExcel']);
                $r->get('/reports/salary-sheet-staff', ['App\Controllers\HR\HRReportController', 'salarySheetStaffReport']);
                $r->get('/reports/salary-sheet-worker', ['App\Controllers\HR\HRReportController', 'salarySheetWorkerReport']);
                $r->get('/reports/ot-payment-sheet', ['App\Controllers\HR\HRReportController', 'otPaymentSheetReport']);
                $r->get('/reports/ot-payment-sheet/export-excel', ['App\Controllers\HR\HRReportController', 'exportOtPaymentExcel']);
                $r->get('/reports/payslip-bangla', ['App\Controllers\HR\HRReportController', 'payslipBanglaReport']);
                $r->get('/reports/payslip-english', ['App\Controllers\HR\HRReportController', 'payslipEnglishReport']);
                $r->get('/reports/leave-status', ['App\Controllers\HR\HRReportController', 'leaveStatusReport']);
                $r->get('/reports/employee-leave-record', ['App\Controllers\HR\HRReportController', 'employeeLeaveRecordReport']);
                $r->get('/reports/annual-leave-statement', ['App\Controllers\HR\HRReportController', 'annualLeaveStatementReport']);
                $r->get('/reports/yearly-leave-balance', ['App\Controllers\HR\HRReportController', 'yearlyLeaveBalanceReport']);
                $r->get('/reports/monthly-detailed-attendance', ['App\Controllers\HR\HRReportController', 'monthlyDetailedAttendance']);
                $r->get('/reports/monthly-detailed-attendance/export-excel', ['App\Controllers\HR\HRReportController', 'exportMonthlyAttendanceExcel']);
            });

            // Generic Module Reports Hub Routes (App\Http\PageAccess names each
            // "GenericReportController::<module>" by the closure's $module)
            foreach (['commercial', 'merchandising', 'procurement', 'inventory', 'transport', 'master_library'] as $module) {
                $r->get("/{$module}/reports", static function () use ($module): void {
                    (new \App\Controllers\GenericReportController())->show($module);
                });
            }

            // Commercial Routes
            $r->addGroup('/commercial', function (RouteCollector $r) {

                // Commercial Dashboard
                $r->get('', ['App\Controllers\Commercial\CommercialDashboardController', 'index']);
                $r->get('/dashboard', ['App\Controllers\Commercial\CommercialDashboardController', 'index']);

                // Quotations
                $r->get('/quotations', ['App\Controllers\Commercial\QuotationController', 'index']);
                $r->get('/quotations/create', ['App\Controllers\Commercial\QuotationController', 'create']);
                $r->post('/quotations', ['App\Controllers\Commercial\QuotationController', 'store']);
                $r->get('/quotations/{id:\d+}', ['App\Controllers\Commercial\QuotationController', 'show']);
                $r->get('/quotations/{id:\d+}/edit', ['App\Controllers\Commercial\QuotationController', 'edit']);
                $r->post('/quotations/{id:\d+}', ['App\Controllers\Commercial\QuotationController', 'update']);
                $r->delete('/quotations/{id:\d+}', ['App\Controllers\Commercial\QuotationController', 'destroy']);
                $r->post('/quotations/{id:\d+}/status', ['App\Controllers\Commercial\QuotationController', 'status']);

                // Sales Contracts
                $r->get('/sales-contracts', ['App\Controllers\Commercial\SalesContractController', 'index']);
                $r->get('/sales-contracts/create', ['App\Controllers\Commercial\SalesContractController', 'create']);
                $r->get('/sales-contracts/allocation/{number}', ['App\Controllers\Commercial\SalesContractController', 'getOrdersByAllocation']);
                $r->post('/sales-contracts', ['App\Controllers\Commercial\SalesContractController', 'store']);
                $r->get('/sales-contracts/{id:\d+}', ['App\Controllers\Commercial\SalesContractController', 'show']);

                // Sales Orders
                $r->get('/sales-orders', ['App\Controllers\Commercial\SalesOrderController', 'index']);
                $r->get('/sales-orders/create', ['App\Controllers\Commercial\SalesOrderController', 'create']);
                $r->post('/sales-orders', ['App\Controllers\Commercial\SalesOrderController', 'store']);
                $r->get('/sales-orders/{id:\d+}', ['App\Controllers\Commercial\SalesOrderController', 'show']);
                $r->get('/sales-orders/{id:\d+}/edit', ['App\Controllers\Commercial\SalesOrderController', 'edit']);
                $r->post('/sales-orders/{id:\d+}', ['App\Controllers\Commercial\SalesOrderController', 'update']);
                $r->post('/sales-orders/{id:\d+}/status', ['App\Controllers\Commercial\SalesOrderController', 'status']);
                
                // Commercial Invoices
                $r->get('/invoices', ['App\Controllers\Commercial\InvoiceController', 'index']);
                $r->get('/invoices/create', ['App\Controllers\Commercial\InvoiceController', 'create']);
                $r->post('/invoices', ['App\Controllers\Commercial\InvoiceController', 'store']);
                $r->get('/invoices/{id:\d+}', ['App\Controllers\Commercial\InvoiceController', 'show']);
                $r->post('/invoices/{id:\d+}/payment', ['App\Controllers\Commercial\InvoiceController', 'receivePayment']);
                $r->get('/invoices/{id:\d+}/print', ['App\Controllers\Commercial\InvoiceController', 'printInvoice']);

                // Export Documents
                $r->get('/export-documents', ['App\Controllers\Commercial\ExportController', 'index']);
                $r->post('/export-documents', ['App\Controllers\Commercial\ExportController', 'store']);
                $r->get('/export-documents/{id:\d+}', ['App\Controllers\Commercial\ExportController', 'show']);

                // Export bills and realization
                $eb = 'App\Controllers\Commercial\ExportBillController';
                $r->get('/export-bills', [$eb, 'index']);
                $r->get('/export-bills/create', [$eb, 'create']);
                $r->post('/export-bills', [$eb, 'store']);
                $r->get('/export-bills/{id:\d+}', [$eb, 'show']);
                $r->post('/export-bills/{id:\d+}/accept', [$eb, 'accept']);
                $r->post('/export-bills/{id:\d+}/realize', [$eb, 'realize']);
                $r->post('/export-bills/{id:\d+}/cancel', [$eb, 'cancel']);
                $r->get('/export', ['App\Controllers\Commercial\ExportController', 'index']);
                // Old page names
                // .../create to the create page, an order's id (in the path or ?id=) to that order, else the list
                foreach (['/orders', '/sales_orders'] as $p) {
                    $r->get($p . '[/{rest:.+}]', static function (string $rest = ''): void {
                        $id = preg_match('~(?:^|/)(\d+)(?:/|$)~', $rest, $m) ? (int) $m[1] : (int) ($_GET['id'] ?? 0);
                        $to = str_starts_with($rest, 'create') ? '/create' : ($id > 0 ? '/' . $id : '');
                        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/commercial/sales-orders' . $to, true, 302);
                    });
                }
                $r->get('/lc[/{rest:.+}]', self::redirectTo('/commercial/letters-of-credit'));

                // Letters of Credit
                $lc = 'App\Controllers\Commercial\LetterOfCreditController';
                $r->get('/letters-of-credit', [$lc, 'index']);
                $r->post('/letters-of-credit', [$lc, 'store']);
                $r->get('/letters-of-credit/maturities', [$lc, 'maturities']);
                $r->get('/letters-of-credit/btb/create', [$lc, 'createBtb']);
                $r->post('/letters-of-credit/btb', [$lc, 'storeBtb']);
                $r->get('/letters-of-credit/{id:\d+}', [$lc, 'show']);
                $r->post('/letters-of-credit/{id:\d+}/amend', [$lc, 'amend']);
                $r->post('/letters-of-credit/{id:\d+}/cancel', [$lc, 'cancel']);
                $r->post('/letters-of-credit/{id:\d+}/bills', [$lc, 'storeBill']);
                $r->post('/letters-of-credit/bills/{billId:\d+}/accept', [$lc, 'acceptBill']);
                $r->post('/letters-of-credit/bills/{billId:\d+}/refuse', [$lc, 'refuseBill']);
                $r->post('/letters-of-credit/bills/{billId:\d+}/pay', [$lc, 'payBill']);
            });

            // Production Routes
            $r->addGroup('/production', function (RouteCollector $r) {
                $r->get('', ['App\Controllers\Production\ProductionController', 'index']);
                $r->get('/dashboard', ['App\Controllers\Production\ProductionController', 'index']);

                // Planning
                $r->get('/planning', ['App\Controllers\Production\PlanningController', 'index']);
                $r->get('/planning/create', ['App\Controllers\Production\PlanningController', 'create']);
                $r->get('/planning/line-loading', ['App\Controllers\Production\PlanningController', 'lineLoading']);
                $r->get('/planning/capacity-report', ['App\Controllers\Production\PlanningController', 'capacityReport']);
                $r->post('/planning/store', ['App\Controllers\Production\PlanningController', 'store']);

                // The production page's other tabs (the Gantt line plan posts to /line-planning)
                self::tabs($r, '', 'App\Controllers\Production\ProductionController', [], [
                    '/line-planning' => 'line-planning', '/mrp' => 'mrp', '/wip' => 'wip',
                    '/monitoring' => 'monitoring', '/reports' => 'reports',
                ]);

                // Capacity
                $r->get('/capacity', ['App\Controllers\Production\CapacityController', 'index']);

                // Subcontract & embellishment work orders
                $sc = 'App\Controllers\Production\SubcontractController';
                $r->get('/subcontract', [$sc, 'index']);
                $r->get('/subcontract/create', [$sc, 'create']);
                $r->post('/subcontract', [$sc, 'store']);
                $r->get('/subcontract/{id:\d+}', [$sc, 'show']);
                $r->get('/subcontract/{id:\d+}/edit', [$sc, 'edit']);
                $r->post('/subcontract/{id:\d+}', [$sc, 'update']);
                $r->post('/subcontract/{id:\d+}/approve', [$sc, 'approve']);
                $r->post('/subcontract/{id:\d+}/issue', [$sc, 'issue']);
                $r->post('/subcontract/{id:\d+}/receive', [$sc, 'receive']);
                $r->post('/subcontract/{id:\d+}/close', [$sc, 'complete']);
                $r->post('/subcontract/{id:\d+}/cancel', [$sc, 'cancel']);
                $r->post('/subcontract/{id:\d+}/delete', [$sc, 'destroy']);
                $r->post('/subcontract/{id:\d+}/bills', [$sc, 'storeBill']);
                $r->post('/subcontract/bills/{billId:\d+}/cancel', [$sc, 'cancelBill']);
                $r->get('/subcontract/{id:\d+}/challans/{challanId:\d+}/print', [$sc, 'printChallan']);

                // Cutting, Sewing, Packing and Washing live in their own modules
                // (/cutting, /sewing, /packing, /washing); old links redirect there.
                $r->get('/cutting[/{rest:.+}]', self::redirectTo('/cutting/dashboard'));
                $r->get('/sewing[/{rest:.+}]', self::redirectTo('/sewing/dashboard'));
                $r->get('/packing[/{rest:.+}]', self::redirectTo('/packing/dashboard'));
                $r->get('/washing[/{rest:.+}]', self::redirectTo('/washing/dashboard'));

                // Finishing
                $r->get('/finishing', ['App\Controllers\Production\FinishingController', 'index']);
                $r->get('/finishing/{tab}', ['App\Controllers\Production\FinishingController', 'showTab']);

                // Quality
                $r->get('/quality', ['App\Controllers\Production\QualityController', 'index']);
                $r->get('/quality/{tab}', ['App\Controllers\Production\QualityController', 'showTab']);
            });


            // Merchandising Routes
            $r->addGroup('/merchandising', function (RouteCollector $r) {
                $r->get('', ['App\Controllers\Merchandising\MerchandisingDashboardController', 'index']);
                $r->get('/dashboard', ['App\Controllers\Merchandising\MerchandisingDashboardController', 'index']);
                
                $r->get('/tna', ['App\Controllers\Merchandising\TnaController', 'index']);
                $r->get('/tna/{poId:\d+}', ['App\Controllers\Merchandising\TnaController', 'show']);
                $r->post('/tna/update-milestone/{id:\d+}', ['App\Controllers\Merchandising\TnaController', 'updateMilestone']);

                $r->get('/tech-packs', ['App\Controllers\Merchandising\StyleController', 'techPacksIndex']);
                $r->get('/styles/{id:\d+}/tech-pack', ['App\Controllers\Merchandising\StyleController', 'techPack']);

                $r->get('/bulk-costing', ['App\Controllers\Merchandising\BulkCostingController', 'index']);
                $r->get('/bulk-costing/create', ['App\Controllers\Merchandising\BulkCostingController', 'create']);
                $r->post('/bulk-costing', ['App\Controllers\Merchandising\BulkCostingController', 'store']);
                $r->get('/bulk-costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'show']);
                $r->get('/bulk-costing/{id:\d+}/edit', ['App\Controllers\Merchandising\BulkCostingController', 'edit']);
                $r->get('/bulk-costing/{id:\d+}/report', ['App\Controllers\Merchandising\BulkCostingController', 'report']);
                $r->put('/bulk-costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'update']);
                $r->delete('/bulk-costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'destroy']);
                $r->post('/bulk-costing/{id:\d+}/status', ['App\Controllers\Merchandising\BulkCostingController', 'status']);

                // Costing aliases matching sidebar & views
                $r->get('/costing', ['App\Controllers\Merchandising\BulkCostingController', 'index']);
                $r->get('/costing/create', ['App\Controllers\Merchandising\BulkCostingController', 'create']);
                $r->post('/costing', ['App\Controllers\Merchandising\BulkCostingController', 'store']);
                $r->get('/costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'show']);
                $r->get('/costing/{id:\d+}/edit', ['App\Controllers\Merchandising\BulkCostingController', 'edit']);
                $r->get('/costing/{id:\d+}/report', ['App\Controllers\Merchandising\BulkCostingController', 'report']);
                $r->put('/costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'update']);
                $r->delete('/costing/{id:\d+}', ['App\Controllers\Merchandising\BulkCostingController', 'destroy']);

                // BOM: the create and edit pages' forms (/bom/store, /bom/update/{id}), the REST
                // URLs, and the components the BOM page's script adds, edits and removes
                self::resource($r, '/bom', 'App\Controllers\Merchandising\BomController', ['post_root' => 'store', 'extra' => [
                    'PUT /{id:\d+}' => 'update',
                    'DELETE /{id:\d+}' => 'destroy',
                    'POST /components' => 'storeComponent',
                    'GET /components/{id:\d+}' => 'showComponent',
                    'PUT /components/{id:\d+}' => 'updateComponent',
                    'DELETE /components/{id:\d+}' => 'destroyComponent',
                ]]);

                $r->get('/production-orders', ['App\Controllers\Merchandising\ProductionOrderController', 'index']);
                $r->post('/production-orders/store', ['App\Controllers\Merchandising\ProductionOrderController', 'store']);
                $r->get('/production-orders/show/{poId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'show']);
                $r->post('/production-orders/update/{poId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'update']);
                $r->post('/production-orders/update-status/{poId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'updateStatus']);
                $r->post('/production-orders/delete/{poId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'destroy']);
                $r->get('/production-orders/style-details/{styleId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'getStyleDetails']);
                $r->get('/production-orders/get-cities/{countryId:\d+}', ['App\Controllers\Merchandising\ProductionOrderController', 'getCities']);
                $r->get('/sampling', ['App\Controllers\Merchandising\SamplingController', 'index']);
                $r->post('/sampling', ['App\Controllers\Merchandising\SamplingController', 'store']);
                $r->get('/sampling/{id:\d+}', ['App\Controllers\Merchandising\SamplingController', 'show']);
                $r->put('/sampling/{id:\d+}', ['App\Controllers\Merchandising\SamplingController', 'update']);
                $r->post('/sampling/{id:\d+}/status', ['App\Controllers\Merchandising\SamplingController', 'updateStatus']);
                $r->delete('/sampling/{id:\d+}', ['App\Controllers\Merchandising\SamplingController', 'destroy']);


                // Styles: the create and edit pages' forms (/styles/store, /styles/update/{id},
                // /styles/edit?id=), and the list page's script, which sends POST /styles/{id}
                // with _method PUT or DELETE
                self::resource($r, '/styles', 'App\Controllers\Merchandising\StyleController', [
                    'post_root' => 'store',
                    'extra' => ['PUT /{id:\d+}' => 'update', 'DELETE /{id:\d+}' => 'delete', 'POST /delete/{id:\d+}' => 'delete'],
                    'override' => ['POST /{id:\d+}' => self::methodOverride('App\Controllers\Merchandising\StyleController', ['PUT' => 'update', 'DELETE' => 'delete'], 'show')],
                ]);
                $r->get('/styles/download-template', ['App\Controllers\Merchandising\StyleController', 'downloadTemplate']);
                $r->post('/styles/bulk-upload', ['App\Controllers\Merchandising\StyleController', 'bulkUpload']);
                $r->post('/styles/bulk-store', ['App\Controllers\Merchandising\StyleController', 'bulkStore']);

                $r->get('/purchase-requests', ['App\Controllers\Merchandising\PurchaseRequestController', 'index']);
                $r->post('/purchase-requests', ['App\Controllers\Merchandising\PurchaseRequestController', 'store']);
                $r->get('/purchase-requests/{id:\d+}', ['App\Controllers\Merchandising\PurchaseRequestController', 'show']);
                $r->put('/purchase-requests/{id:\d+}', ['App\Controllers\Merchandising\PurchaseRequestController', 'update']);
                $r->post('/purchase-requests/{id:\d+}/status', ['App\Controllers\Merchandising\PurchaseRequestController', 'updateStatus']);
                $r->delete('/purchase-requests/{id:\d+}', ['App\Controllers\Merchandising\PurchaseRequestController', 'destroy']);

                $r->get('/sample-planning', ['App\Controllers\Merchandising\SamplePlanningController', 'index']);
                $r->post('/sample-planning', ['App\Controllers\Merchandising\SamplePlanningController', 'store']);

                $r->get('/sample-production', ['App\Controllers\Merchandising\SampleProductionTrackingController', 'index']);
                $r->post('/sample-production', ['App\Controllers\Merchandising\SampleProductionTrackingController', 'store']);
                $r->get('/sample-production/requisitions', ['App\Controllers\Merchandising\SampleProductionTrackingController', 'requisitions']);
                $r->put('/sample-production/{id:\d+}', ['App\Controllers\Merchandising\SampleProductionTrackingController', 'update']);
                $r->delete('/sample-production/{id:\d+}', ['App\Controllers\Merchandising\SampleProductionTrackingController', 'destroy']);

                $r->get('/production_orders[/{rest:.+}]', self::redirectTo('/merchandising/production-orders'));

                // Fabric & trims booking
                $booking = 'App\Controllers\Merchandising\MaterialBookingController';
                $r->get('/profitability', ['App\Controllers\Merchandising\OrderProfitabilityController', 'index']);
                $r->get('/profitability/{poId:\d+}', ['App\Controllers\Merchandising\OrderProfitabilityController', 'show']);

                $r->get('/bookings', [$booking, 'index']);
                $r->get('/bookings/orders', [$booking, 'orders']);
                $r->get('/bookings/order/{poId:\d+}', [$booking, 'order']);
                $r->get('/bookings/create', [$booking, 'create']);
                $r->post('/bookings', [$booking, 'store']);
                $r->get('/bookings/{id:\d+}', [$booking, 'show']);
                $r->get('/bookings/{id:\d+}/edit', [$booking, 'edit']);
                $r->post('/bookings/{id:\d+}', [$booking, 'update']);
                $r->post('/bookings/{id:\d+}/confirm', [$booking, 'approve']);
                $r->post('/bookings/{id:\d+}/cancel', [$booking, 'cancel']);
                $r->post('/bookings/{id:\d+}/receive', [$booking, 'receive']);
                $r->post('/bookings/{id:\d+}/delete', [$booking, 'destroy']);
                $r->post('/bookings/{id:\d+}/bills', [$booking, 'storeBill']);
                $r->post('/bookings/bills/{billId:\d+}/cancel', [$booking, 'cancelBill']);
                $r->get('/bookings/{id:\d+}/print', [$booking, 'printBooking']);

                $r->get('/transfer', ['App\Controllers\Merchandising\TransferController', 'index']);
                $r->post('/transfer', ['App\Controllers\Merchandising\TransferController', 'store']);
                $r->get('/transfer/history', ['App\Controllers\Merchandising\TransferController', 'history']);
                $r->get('/transfer/{id:\d+}', ['App\Controllers\Merchandising\TransferController', 'show']);
                $r->get('/transfer/skus', ['App\Controllers\Merchandising\TransferController', 'getPOSKUs']);
            });

            // Transport Routes
            $r->addGroup('/transport', function (RouteCollector $r) {
                // Parts Inventory
                $r->get('/parts-inventory', ['App\Controllers\Transport\PartsInventoryController', 'index']);
                $r->post('/parts-inventory', ['App\Controllers\Transport\PartsInventoryController', 'store']);
                $r->get('/parts-inventory/{id:\d+}', ['App\Controllers\Transport\PartsInventoryController', 'show']);
                $r->put('/parts-inventory/{id:\d+}', ['App\Controllers\Transport\PartsInventoryController', 'update']);
                $r->delete('/parts-inventory/{id:\d+}', ['App\Controllers\Transport\PartsInventoryController', 'destroy']);

                // Vehicles are managed in the vehicle module (/vehicles)
                $r->get('/vehicles', self::redirectTo('/vehicles'));
                $r->get('/vehicles/create', self::redirectTo('/vehicles?action=create'));
                
                // Routes
                $r->get('/routes', ['App\Controllers\Transport\TransportController', 'routes']);
                
                // Requisition & Seat Allotment & Maintenance
                $r->get('/vehicle-requisition', ['App\Controllers\Transport\TransportController', 'requisition']);
                $r->get('/employee-seat-allotment', ['App\Controllers\Transport\TransportController', 'seatAllotment']);
                $r->get('/maintenance', ['App\Controllers\Transport\MaintenanceController', 'index']);
            });

            // Procurement routes
            $r->addGroup('/procurement', function ($r) {
                $r->get('/purchase-orders', ['App\Controllers\Procurement\PurchaseOrderController', 'index']);
                $r->post('/purchase-orders', ['App\Controllers\Procurement\PurchaseOrderController', 'store']);
                $r->get('/purchase-orders/{id:\d+}', ['App\Controllers\Procurement\PurchaseOrderController', 'show']);
                $r->put('/purchase-orders/{id:\d+}', ['App\Controllers\Procurement\PurchaseOrderController', 'update']);
                $r->post('/purchase-orders/{id:\d+}/status', ['App\Controllers\Procurement\PurchaseOrderController', 'updateStatus']);
                $r->delete('/purchase-orders/{id:\d+}', ['App\Controllers\Procurement\PurchaseOrderController', 'destroy']);

                self::resource($r, '/vendors', 'App\Controllers\Procurement\VendorController', ['extra' => ['POST /import' => 'import', 'GET /download_template' => 'downloadTemplate']]);
            });

            // Inventory routes
            $r->addGroup('/inventory', function ($r) {
                $r->get('/dashboard', ['App\Controllers\Inventory\StoreDashboardController', 'index']);
                $r->get('/items', ['App\Controllers\Inventory\ItemMasterController', 'index']);
                $r->post('/items/store', ['App\Controllers\Inventory\ItemMasterController', 'store']);
                $r->post('/items/category', ['App\Controllers\Inventory\ItemMasterController', 'storeCategory']);
                $r->post('/items/opening-balance', ['App\Controllers\Inventory\ItemMasterController', 'updateOpeningBalance']);
                
                $r->get('/warehouses', ['App\Controllers\Inventory\WarehouseController', 'index']);
                $r->post('/warehouses/store', ['App\Controllers\Inventory\WarehouseController', 'storeWarehouse']);
                $r->post('/warehouses/room', ['App\Controllers\Inventory\WarehouseController', 'storeRoom']);
                $r->post('/warehouses/rack', ['App\Controllers\Inventory\WarehouseController', 'storeRack']);
                
                $r->get('/transactions', ['App\Controllers\Inventory\StockTransactionController', 'index']);
                $r->post('/transactions/grn', ['App\Controllers\Inventory\StockTransactionController', 'storeGRN']);
                $r->get('/grn/{id:\d+}', ['App\Controllers\Inventory\GrnController', 'show']);
                $r->post('/grn/{id:\d+}/inspect', ['App\Controllers\Inventory\GrnController', 'inspect']);
                $r->post('/transactions/requisition', ['App\Controllers\Inventory\StockTransactionController', 'storeRequisition']);
                $r->post('/transactions/issue', ['App\Controllers\Inventory\StockTransactionController', 'storeIssue']);
                $r->post('/transactions/transfer', ['App\Controllers\Inventory\StockTransactionController', 'storeTransfer']);
                $r->post('/transactions/adjustment', ['App\Controllers\Inventory\StockTransactionController', 'storeAdjustment']);
                
                $r->get('/production', ['App\Controllers\Inventory\ProductionStoreController', 'index']);
                $r->post('/production/inspection', ['App\Controllers\Inventory\ProductionStoreController', 'storeInspection']);
                
                $r->get('/control', ['App\Controllers\Inventory\InventoryControlController', 'index']);
                $r->post('/control/approval', ['App\Controllers\Inventory\InventoryControlController', 'processApproval']);
                $r->get('/control/barcode', ['App\Controllers\Inventory\InventoryControlController', 'generateBarcode']);
                // Physical counts (count sheet), warehouse capacity and user access, leftover fabric
                $r->post('/control/count', ['App\Controllers\Inventory\InventoryControlController', 'storeCount']);
                $r->get('/control/count/{id:\d+}', ['App\Controllers\Inventory\InventoryControlController', 'showCount']);
                $r->post('/control/count/{id:\d+}', ['App\Controllers\Inventory\InventoryControlController', 'updateCount']);
                $r->post('/warehouses/{id:\d+}/capacity', ['App\Controllers\Inventory\WarehouseController', 'updateCapacity']);
                $r->post('/warehouses/users/{id:\d+}', ['App\Controllers\Inventory\WarehouseController', 'updateUserAccess']);
                $r->post('/production/leftover', ['App\Controllers\Inventory\ProductionStoreController', 'storeLeftover']);
                $r->post('/production/leftover/{id:\d+}', ['App\Controllers\Inventory\ProductionStoreController', 'updateLeftover']);
                
                // Keep compatibility routes
                $r->get('/stock', ['App\Controllers\Inventory\StockController', 'index']);
                $r->post('/stock', ['App\Controllers\Inventory\StockController', 'store']);
                $r->get('/stock/{id:\d+}', ['App\Controllers\Inventory\StockController', 'show']);
                $r->post('/stock/{id:\d+}/adjust', ['App\Controllers\Inventory\StockController', 'adjust']);
                $r->delete('/stock/{id:\d+}', ['App\Controllers\Inventory\StockController', 'destroy']);
                $r->get('/gate-passes', ['App\Controllers\Inventory\GatePassController', 'index']);
                $r->get('/gate-passes/create', ['App\Controllers\Inventory\GatePassController', 'create']);
                $r->post('/gate-passes/store', ['App\Controllers\Inventory\GatePassController', 'store']);
                $r->get('/gate-passes/show/{id:\d+}', ['App\Controllers\Inventory\GatePassController', 'show']);
                $r->post('/gate-passes/delete/{id:\d+}', ['App\Controllers\Inventory\GatePassController', 'destroy']);
            });
            $r->get('/inventory', self::redirectTo('/inventory/dashboard'));
            foreach (['/stock', '/stock_transfers'] as $p) { $r->get($p, self::redirectTo('/inventory/stock')); }
            // Store requisitions: the pages use both names
            foreach (['/store_requisitions', '/store_requisition'] as $p) {
                self::resource($r, $p, 'App\Controllers\Inventory\StoreRequisitionController', ['post_root' => 'store']);
            }


            $r->addGroup('/finance', function ($r) {
                // Dashboard
                $r->get('', ['App\Controllers\Finance\FinanceDashboardController', 'index']);
                $r->get('/', ['App\Controllers\Finance\FinanceDashboardController', 'index']);
                $r->get('/dashboard', ['App\Controllers\Finance\FinanceDashboardController', 'index']);

                // Chart of Accounts & Daybook
                $r->get('/accounts', ['App\Controllers\Finance\ChartOfAccountsController', 'index']);
                $r->post('/accounts/store', ['App\Controllers\Finance\ChartOfAccountsController', 'storeAccount']);
                $r->post('/accounts/opening-balance', ['App\Controllers\Finance\ChartOfAccountsController', 'storeOpeningBalance']);
                $r->post('/accounts/fiscal-year', ['App\Controllers\Finance\ChartOfAccountsController', 'storeFiscalYear']);

                // Vouchers
                $r->get('/vouchers', ['App\Controllers\Finance\FinanceVoucherController', 'index']);
                $r->post('/vouchers/store', ['App\Controllers\Finance\FinanceVoucherController', 'store']);
                $r->post('/vouchers/approve', ['App\Controllers\Finance\FinanceVoucherController', 'approve']);

                // Cash & Bank
                $r->get('/cash-bank', ['App\Controllers\Finance\CashBankController', 'index']);
                $r->post('/cash-bank/transfer', ['App\Controllers\Finance\CashBankController', 'storeTransfer']);
                $r->post('/cash-bank/cheque', ['App\Controllers\Finance\CashBankController', 'storeCheque']);
                $r->post('/cash-bank/reconciliation', ['App\Controllers\Finance\CashBankController', 'storeReconciliation']);
                $r->post('/cash-bank/cheque/{id:\d+}/status', ['App\Controllers\Finance\CashBankController', 'updateCheque']);

                // Subledgers, Cost & Profit Centers
                $r->get('/subledgers', ['App\Controllers\Finance\FinanceSubledgerController', 'index']);
                // Supplier bills matched to goods receipts
                $r->get('/grn-bills', ['App\Controllers\Finance\SupplierBillController', 'index']);
                $r->post('/grn-bills', ['App\Controllers\Finance\SupplierBillController', 'storeBill']);
                $r->post('/grn-bills/{billId:\d+}/cancel', ['App\Controllers\Finance\SupplierBillController', 'cancelBill']);
                $r->post('/subledgers/receipt', ['App\Controllers\Finance\FinanceSubledgerController', 'storeReceipt']);
                $r->post('/subledgers/payment', ['App\Controllers\Finance\FinanceSubledgerController', 'storePayment']);
                $r->post('/subledgers/cost-center', ['App\Controllers\Finance\FinanceSubledgerController', 'storeCostCenter']);
                $r->post('/subledgers/cost-center/{id:\d+}', ['App\Controllers\Finance\FinanceSubledgerController', 'updateCostCenter']);
                $r->post('/subledgers/profit-center', ['App\Controllers\Finance\FinanceSubledgerController', 'storeProfitCenter']);
                $r->post('/subledgers/receivable/{id:\d+}/receive', ['App\Controllers\Finance\FinanceSubledgerController', 'receive']);
                $r->post('/subledgers/payable/{id:\d+}/pay', ['App\Controllers\Finance\FinanceSubledgerController', 'payBill']);
                $r->get('/subledgers/statement', ['App\Controllers\Finance\FinanceSubledgerController', 'statement']);

                // General Ledger
                $r->get('/general-ledger', ['App\Controllers\Finance\GeneralLedgerController', 'index']);
                $r->post('/general-ledger/store', ['App\Controllers\Finance\GeneralLedgerController', 'store']);
                $r->post('/general-ledger/journal', ['App\Controllers\Finance\GeneralLedgerController', 'storeJournal']);
                $r->get('/general-ledger/show/{id:\d+}', ['App\Controllers\Finance\GeneralLedgerController', 'show']);
                $r->post('/general-ledger/delete/{id:\d+}', ['App\Controllers\Finance\GeneralLedgerController', 'destroy']);

                // Financial Reports, Statements & Budgets
                $r->get('/reports', ['App\Controllers\Finance\FinancialReportsController', 'index']);
                $r->get('/reports/trial-balance', ['App\Controllers\Finance\FinancialReportsController', 'trialBalance']);
                $r->get('/reports/profit-and-loss', ['App\Controllers\Finance\FinancialReportsController', 'profitAndLoss']);
                $r->get('/reports/balance-sheet', ['App\Controllers\Finance\FinancialReportsController', 'balanceSheet']);
                $r->get('/reports/cash-book', ['App\Controllers\Finance\FinancialReportsController', 'cashBook']);
                $r->post('/reports/depreciation', ['App\Controllers\Finance\FinancialReportsController', 'postDepreciation']);

                // Backward-compatibility General Ledger Aliases
                $r->get('/general-ledger/trial-balance', ['App\Controllers\Finance\FinancialReportsController', 'trialBalance']);
                $r->get('/general-ledger/profit-and-loss', ['App\Controllers\Finance\FinancialReportsController', 'profitAndLoss']);
                $r->get('/general-ledger/balance-sheet', ['App\Controllers\Finance\FinancialReportsController', 'balanceSheet']);
                $r->get('/general-ledger/cash-book', ['App\Controllers\Finance\FinancialReportsController', 'cashBook']);
                $r->post('/reports/budget', ['App\Controllers\Finance\FinancialReportsController', 'storeBudget']);
                $r->post('/reports/vat', ['App\Controllers\Finance\FinancialReportsController', 'storeVAT']);
                $r->post('/reports/vat/{id:\d+}/pay', ['App\Controllers\Finance\FinancialReportsController', 'payVAT']);
                $r->post('/reports/asset', ['App\Controllers\Finance\FinancialReportsController', 'storeAsset']);
            });

            // Master Library Routes
            $r->addGroup('/master_library', function (RouteCollector $r) {
                $r->get('', ['App\Controllers\MasterLibrary\MasterLibraryController', 'index']);
                
                // Countries
                self::resource($r, '/countries', 'App\Controllers\MasterLibrary\CountryController', ['post_root' => 'store']);

                // Cities
                self::resource($r, '/cities', 'App\Controllers\MasterLibrary\CityController', ['post_root' => 'store']);

                // Banks
                self::resource($r, '/banks', 'App\Controllers\MasterLibrary\BankController', ['post_root' => 'store', 'extra' => ['POST /import' => 'import']]);

                // Currencies
                self::resource($r, '/currencies', 'App\Controllers\MasterLibrary\CurrencyController', ['post_root' => 'store']);

                // Factories
                self::resource($r, '/factories', 'App\Controllers\MasterLibrary\FactoryController', ['post_root' => 'store']);

                // Stores
                self::resource($r, '/stores', 'App\Controllers\MasterLibrary\StoreController', ['post_root' => 'store']);

                // Store Locations
                self::resource($r, '/store_locations', 'App\Controllers\MasterLibrary\StoreLocationController', [
                    'post_root' => 'store',
                    'extra' => ['GET /get-stores' => 'getStoresByFactory', 'GET /get-locations' => 'getLocationsByStore'],
                    // destroy() reads the posted id itself
                    'override' => ['POST /delete' => ['App\Controllers\MasterLibrary\StoreLocationController', 'destroy']],
                ]);

                // Item Categories
                self::resource($r, '/item_categories', 'App\Controllers\MasterLibrary\ItemCategoryController', ['post_root' => 'store']);

                // Production Floors
                self::resource($r, '/production_floors', 'App\Controllers\MasterLibrary\ProductionFloorController', ['post_root' => 'store', 'extra' => ['GET /get-floors' => 'getFloorsByLocation']]);

                // Store Rooms
                self::resource($r, '/store_rooms', 'App\Controllers\MasterLibrary\StoreRoomController', ['post_root' => 'store', 'extra' => ['GET /get-rooms' => 'getRoomsByFloor']]);

                // Store Racks
                self::resource($r, '/store_racks', 'App\Controllers\MasterLibrary\StoreRackController', ['post_root' => 'store']);

                // Production Lines
                self::resource($r, '/production_lines', 'App\Controllers\MasterLibrary\ProductionLineController', ['post_root' => 'store']);

                // Trims Costing Template
                self::resource($r, '/trims_costing_template', 'App\Controllers\MasterLibrary\TrimsCostingTemplateController', [
                    'post_root' => 'store',
                    'extra' => ['GET /show' => 'show', 'GET /templates-by-buyer' => 'getTemplatesByBuyer', 'POST /copy' => 'copyTemplate'],
                    // show() reads ?id=, so an id in the path is passed on as ?id=
                    'override' => ['GET /show/{id:\d+}' => self::idAsQuery('App\Controllers\MasterLibrary\TrimsCostingTemplateController', 'show'), 'GET /{id:\d+}' => self::idAsQuery('App\Controllers\MasterLibrary\TrimsCostingTemplateController', 'show')],
                ]);
                
                // API endpoints for AJAX operations

                // Employee Departments
                self::resource($r, '/employee_departments', 'App\Controllers\MasterLibrary\EmployeeDepartmentController', []);

                // Employee Sections
                self::resource($r, '/employee_sections', 'App\Controllers\MasterLibrary\EmployeeSectionController', []);

                // Employee Designations
                self::resource($r, '/employee_designations', 'App\Controllers\MasterLibrary\EmployeeDesignationController', []);

                // Garment Sample Types
                self::resource($r, '/garment_sample_types', 'App\Controllers\MasterLibrary\GarmentSampleTypeController', ['post_root' => 'store']);
                
                // Compatibility with slash/id suffix formats

                // Product Natures
                self::resource($r, '/product_natures', 'App\Controllers\MasterLibrary\ProductNatureController', []);

                // Product Types
                self::resource($r, '/product_types', 'App\Controllers\MasterLibrary\ProductTypeController', []);

                // Garments Items
                self::resource($r, '/garments_items', 'App\Controllers\MasterLibrary\GarmentsItemController', []);

                // Units of Measure (UOM)
                self::resource($r, '/uoms', 'App\Controllers\MasterLibrary\UomController', []);

                // Pages that only the old page switch in index.php (since removed) answered until now
                self::resource($r, '/districts', 'App\Controllers\MasterLibrary\DistrictController', []);
                self::resource($r, '/sub_districts', 'App\Controllers\MasterLibrary\SubDistrictController', ['extra' => [
                    // ?district_id= lists one district's sub-districts; without it, the list page
                    'GET /get-by-district' => static function (): void {
                        $controller = \Core\Container::getInstance()->make('App\Controllers\MasterLibrary\SubDistrictController');
                        isset($_GET['district_id']) ? $controller->getSubDistrictsByDistrict((int) $_GET['district_id']) : $controller->index();
                    },
                ]]);
                self::resource($r, '/buyers', 'App\Controllers\MasterLibrary\BuyerController', []);
                self::resource($r, '/buyer_brands', 'App\Controllers\MasterLibrary\BuyerBrandController', []);
                self::resource($r, '/product_categories', 'App\Controllers\MasterLibrary\ProductCategoryController', []);
                self::resource($r, '/product_departments', 'App\Controllers\MasterLibrary\ProductDepartmentController', []);
                self::resource($r, '/terms_conditions', 'App\Controllers\MasterLibrary\TermsConditionController', []);
                // POST to the list page or /index stores, as the old page switch did; there is no GET delete
                self::resource($r, '/size-ranges', 'App\Controllers\MasterLibrary\SizeRangeController', ['post_root' => 'store', 'extra' => ['POST /index' => 'store']]);
                // The sidebar's Vendors link: the procurement vendor pages under /master_library/vendors
                self::resource($r, '/vendors', 'App\Controllers\Procurement\VendorController', ['extra' => ['POST /import' => 'import', 'GET /download_template' => 'downloadTemplate']]);
            });

            // Default route
            $r->get('/', ['App\Controllers\HomeController', 'index']);
        });
    }

    /**
     * Route handler that sends the browser to another app path (relative to BASE_URL).
     * Used for retired URLs so old links and bookmarks keep working. The query
     * string is kept, so ?action=edit&id=3 still reaches the new page.
     */
    private static function redirectTo(string $path): \Closure
    {
        return static function () use ($path): void {
            $query = $_SERVER['QUERY_STRING'] ?? '';
            // .htaccess adds page=<path> to every rewritten request; it is not part of the link
            parse_str($query, $params);
            unset($params['page']);
            $query = http_build_query($params);
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . $path . ($query !== '' ? '?' . $query : ''), true, 302);
        };
    }

    /**
     * Handler for POST routes whose form sends the record id in the body
     * (`id`) rather than in the URL, e.g. the delete buttons on list pages.
     * Same rules as the old page switch: the id comes from ?id= or the posted
     * id, and nothing is done without one.
     */
    private static function idFromBody(string $class, string $method, ?string $withoutId = null): \Closure
    {
        return static function () use ($class, $method, $withoutId): void {
            $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($id > 0) {
                \Core\Container::getInstance()->make($class)->$method($id);
            } elseif ($withoutId !== null) {
                \Core\Container::getInstance()->make($class)->$withoutId();
            }
        };
    }

    /**
     * Handler for POST P/{id} from forms and scripts that cannot send PUT or
     * DELETE: the _method they send (form field or JSON body) picks the
     * controller method, as the old page switch did; without one, $default.
     */
    private static function methodOverride(string $class, array $methods, string $default): \Closure
    {
        return static function (string $id) use ($class, $methods, $default): void {
            $json = json_decode((string) file_get_contents('php://input'), true);
            $override = strtoupper((string) ($_POST['_method'] ?? (is_array($json) ? ($json['_method'] ?? '') : '')));
            $method = $methods[$override] ?? $default;
            \Core\Container::getInstance()->make($class)->$method((int) $id);
        };
    }

    /**
     * Handler for a controller method that reads the record id from ?id= rather
     * than taking it as an argument: the id from the path is put there first.
     */
    private static function idAsQuery(string $class, string $method): \Closure
    {
        return static function (string $id) use ($class, $method): void {
            $_GET['id'] = (int) $id;
            \Core\Container::getInstance()->make($class)->$method();
        };
    }

    /**
     * Handler for a page in App\Http\ActionPages. The action is the last path
     * segment when the route has one ({action}), else ?action=, else "index",
     * as the old page switch read it.
     */
    private static function actionPage(string $name): \Closure
    {
        return static function (?string $action = null) use ($name): void {
            ActionPages::$name(\Core\Container::getInstance(), $action ?? (string) ($_GET['action'] ?? 'index'));
        };
    }

    /**
     * Register a tabbed module page answered by $class->showTab($tab): $path is the
     * dashboard tab and $path/<tab> each listed tab, for GET and POST (tab forms
     * post back to their own URL). $aliases maps other full paths to a tab. With
     * $path '' only the aliases are registered.
     */
    private static function tabs(RouteCollector $r, string $path, string $class, array $tabs, array $aliases = []): void
    {
        $show = static fn (string $tab): \Closure => static function () use ($class, $tab): void {
            \Core\Container::getInstance()->make($class)->showTab($tab);
        };
        if ($path !== '') {
            $r->addRoute(['GET', 'POST'], $path, $show('dashboard'));
            foreach ($tabs as $tab) {
                $r->addRoute(['GET', 'POST'], "$path/$tab", $show($tab));
            }
        }
        foreach ($aliases as $alias => $tab) {
            $r->addRoute(['GET', 'POST'], $alias, $show($tab));
        }
    }

    /**
     * Register the standard URLs of one master-data page, answering them the way
     * the old page switch's handleCrud() (since removed) did:
     *
     *   GET  P, P/create                                   index, create
     *   POST P                                             index (or store, see post_root)
     *   POST P/create, P/store                             store
     *   GET  P/edit/{id}, P/{id}/edit, P/edit?id=          edit (P/edit without an id: index)
     *   POST P/edit/{id}, P/{id}, P/update/{id}            update
     *   POST P/update                                      update, id in the body
     *   POST P/delete/{id}, P/{id}/delete                  destroy
     *   POST P/delete                                      destroy, id in the body
     *   GET  P/show/{id}, P/{id}, P/show?id=               show, if the controller has one
     *
     * A URL whose method the controller does not have is not registered.
     *
     * Options:
     *   post_root  what a POST to P itself does: 'index' (default) or 'store'
     *   extra      more URLs of the page: ['GET /get-stores' => 'methodName' or a handler]
     *   override   another handler for one of the URLs above: ['POST /delete' => handler]
     */
    private static function resource(RouteCollector $r, string $path, string $class, array $options = []): void
    {
        $routes = [
            'GET '                  => [$class, 'index'],
            'POST '                 => [$class, $options['post_root'] ?? 'index'],
            'GET /create'           => [$class, 'create'],
            'POST /create'          => [$class, 'store'],
            'POST /store'           => [$class, 'store'],
            'GET /edit/{id:\d+}'    => [$class, 'edit'],
            'POST /edit/{id:\d+}'   => [$class, 'update'],
            'GET /{id:\d+}/edit'    => [$class, 'edit'],
            'POST /{id:\d+}'        => [$class, 'update'],
            'GET /edit'             => self::idFromBody($class, 'edit', 'index'),
            'POST /update'          => self::idFromBody($class, 'update'),
            'POST /update/{id:\d+}' => [$class, 'update'],
            'POST /delete'          => self::idFromBody($class, 'destroy'),
            'POST /delete/{id:\d+}' => [$class, 'destroy'],
            'POST /{id:\d+}/delete' => [$class, 'destroy'],
        ];
        if (method_exists($class, 'show')) {
            $routes['GET /show/{id:\d+}'] = [$class, 'show'];
            $routes['GET /{id:\d+}'] = [$class, 'show'];
            $routes['GET /show'] = self::idFromBody($class, 'show', 'index');
        }
        // The id-in-the-body handlers above, by the method they call
        $needs = ['GET /edit' => 'edit', 'POST /update' => 'update', 'POST /delete' => 'destroy'];
        foreach ($options['extra'] ?? [] as $key => $handler) {
            $routes[$key] = is_string($handler) ? [$class, $handler] : $handler;
        }
        foreach ($options['override'] ?? [] as $key => $handler) {
            $routes[$key] = $handler;
        }
        foreach ($routes as $key => $handler) {
            $missing = is_array($handler)
                ? !method_exists($handler[0], $handler[1])
                : isset($needs[$key]) && $handler !== ($options['override'][$key] ?? null) && !method_exists($class, $needs[$key]);
            if ($missing) {
                continue;
            }
            [$verb, $suffix] = explode(' ', $key, 2);
            $r->addRoute($verb, $path . $suffix, $handler);
        }
    }

    /**
     * Handler that passes one query-string value to the controller method,
     * e.g. ?filename=... for a download.
     */
    private static function withQueryArg(string $class, string $method, string $param): \Closure
    {
        return static function () use ($class, $method, $param): void {
            \Core\Container::getInstance()->make($class)->$method((string) ($_GET[$param] ?? ''));
        };
    }

    public function dispatch(string $httpMethod, string $uri): array
    {
        $routeInfo = $this->dispatcher->dispatch($httpMethod, $uri);
        
        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                return [404, 'Not Found'];
            case Dispatcher::METHOD_NOT_ALLOWED:
                return [405, 'Method Not Allowed'];
            case Dispatcher::FOUND:
                $handler = $routeInfo[1];
                $vars = $routeInfo[2];
                return [200, $handler, $vars];
            default:
                return [404, 'Not Found']; // Handle unexpected return values
        }
    }
}
