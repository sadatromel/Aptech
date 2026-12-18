<?php

/*
 * Which permission each page needs (checked in index.php by
 * App\Http\PageAccess before the page's handler runs).
 *
 * pages     code => [module, label]: one row in Admin > Permissions with
 *           View / Add / Edit / Delete / Approve. A request needs
 *           "<action>_<code>" (see PageAccess for how the action is read).
 *           Optional:
 *           'code'    the existing permission_code that stands for the page,
 *                     when it is not <code> itself (grants made on it keep
 *                     working; it is checked instead of <code>)
 *           'actions' limits a page to those actions; its definitions are
 *                     then "View <label>", "Create <label>", ...
 *           'seed'    an existing permission: when the migration first defines
 *                     the page, whoever holds that one (role or user) gets
 *                     the same View/Add/Edit/Delete/Approve on the page, so
 *                     people who already work in the area keep their access.
 *           database/migrate_missing_permission_definitions.php defines every
 *           page listed here that has no definition yet.
 * handlers  "ShortClass::method", "ShortClass::*" (every method of the class),
 *           "ShortClass::showTab" (tab pages), "ActionPages::<page>" or
 *           "GenericReportController::<module>" => page code, or
 *           ['by' => route variable, 'pages' => [value => code], 'default' => code],
 *           ['page' => code, 'get' => action, 'post' => action or [posted action => action, '*' => action]]
 *           to fix the action, ['resolve' => fn (array $vars): ?string] for anything else.
 *
 * Handlers not listed here make their own checks (Master Library,
 * Commercial, production orders, purchase requests, gate passes, visitors,
 * admin).
 */

return [
    'pages' => [
        // Finance & Accounts
        'finance_dashboard'  => ['finance', 'Finance Dashboard'],
        'chart_of_accounts'  => ['finance', 'Chart of Accounts & Daybook'],
        'finance_vouchers'   => ['finance', 'Vouchers & Approvals'],
        'cash_bank'          => ['finance', 'Cash, Bank & Exchange', 'seed' => 'finance_view'],
        'finance_subledgers' => ['finance', 'Subledgers & Cost Centers', 'seed' => 'finance_view'],
        'grn_bills'          => ['finance', 'Supplier Bills from GRNs', 'seed' => 'finance_subledgers'],
        'general_ledger'     => ['Finance', 'General Ledger'],
        'financial_reports'  => ['finance', 'Financial Reports & Budgets'],

        // Merchandising
        'merchandising_dashboard' => ['merchandising', 'Merchandising Dashboard', 'seed' => 'styles'],
        'styles'                  => ['merchandising', 'Styles & Tech Packs'],
        'bom'                     => ['merchandising', 'BOM'],
        'tna_calendar'            => ['merchandising', 'T&A Calendar', 'seed' => 'styles'],
        'sampling'                => ['merchandising', 'Sampling & Sample Tracking'],
        'transfer'                => ['merchandising', 'Transfer Quantities'],
        'bulk-costing'            => ['merchandising', 'Bulk Costing'],
        'material_bookings'       => ['merchandising', 'Fabric & Trims Booking', 'seed' => 'bom'],
        'order_profitability'     => ['merchandising', 'Order Profitability', 'seed' => 'bulk-costing'],
        'merchandising_reports'   => ['merchandising', 'Merchandising Reports', 'seed' => 'styles'],

        // Production
        'production_dashboard' => ['Production', 'Production Control Center', 'seed' => 'production_planning'],
        'production_planning'  => ['Production', 'Production Planning'],
        'capacity_planning'    => ['Production', 'Capacity Planning'],
        'line_loading'         => ['Production', 'Line Loading'],
        'production_reports'   => ['Production', 'Production Reports', 'seed' => 'production_planning'],
        'subcontract_orders'   => ['Production', 'Subcontract & Embellishment', 'seed' => 'production_planning'],

        // Cutting
        'cutting_dashboard' => ['Cutting', 'Cutting Dashboard', 'seed' => 'cutting_plans'],
        'cutting_plans'     => ['Cutting', 'Cutting Plans'],
        'markers'           => ['Cutting', 'Marker Management'],
        'cutting_lay'       => ['Cutting', 'Lay Management', 'seed' => 'cutting_plans'],
        'cutting_fabric'    => ['Cutting', 'Cutting Fabric Management', 'seed' => 'cutting_plans'],
        'cutting_execution' => ['Cutting', 'Cutting Execution', 'seed' => 'cutting_plans'],
        'bundle_generation' => ['Cutting', 'Bundle Management'],
        'cutting_numbering' => ['Cutting', 'Cutting Numbering', 'seed' => 'bundle_generation'],
        'cutting_ticketing' => ['Cutting', 'Cutting Ticketing', 'seed' => 'bundle_generation'],
        'cutting_qc'        => ['Cutting', 'Cutting QC', 'seed' => 'cutting_plans'],
        'cutting_reports'   => ['Cutting', 'Cutting Reports', 'seed' => 'cutting_plans'],

        // Sewing
        'sewing_dashboard'    => ['Sewing', 'Sewing Dashboard', 'seed' => 'sewing_lines'],
        'sewing_lines'        => ['Sewing', 'Sewing Line Management'],
        'sewing_input'        => ['Sewing', 'Sewing Input', 'seed' => 'sewing_lines'],
        'line_performance'    => ['Sewing', 'Sewing Production'],
        'sewing_output'       => ['Sewing', 'Sewing Output', 'seed' => 'sewing_lines'],
        'sewing_wip'          => ['Sewing', 'Sewing WIP', 'seed' => 'sewing_lines'],
        'qc_tracking'         => ['Sewing', 'Sewing Quality'],
        'sewing_machines'     => ['Sewing', 'Sewing Machines', 'seed' => 'sewing_lines'],
        'sewing_operators'    => ['Sewing', 'Sewing Operators', 'seed' => 'sewing_lines'],
        'incentives'          => ['Sewing', 'Sewing Incentives'],
        'sewing_productivity' => ['Sewing', 'Sewing Productivity', 'seed' => 'line_performance'],
        'sewing_reports'      => ['Sewing', 'Sewing Reports', 'seed' => 'line_performance'],

        // Finishing
        'finishing_dashboard' => ['Finishing', 'Finishing Dashboard', 'seed' => 'production_planning'],
        'finishing_receive'   => ['Finishing', 'Finishing Washing Receive', 'seed' => 'production_planning'],
        'finishing_ironing'   => ['Finishing', 'Ironing & Trimming', 'seed' => 'production_planning'],
        'finishing_qc'        => ['Finishing', 'Finishing Final Inspection', 'seed' => 'production_planning'],
        'finishing_packing'   => ['Finishing', 'Folding & Poly Packing', 'seed' => 'production_planning'],
        'finishing_reports'   => ['Finishing', 'Finishing Reports', 'seed' => 'production_planning'],

        // Washing
        'washing_dashboard'     => ['Washing', 'Washing Dashboard', 'seed' => 'wash_batch_management'],
        'wash_batch_management' => ['Washing', 'Washing Plan'],
        'chemical_controls'     => ['Washing', 'Washing Recipe'],
        'washing_progress'      => ['Washing', 'Washing Progress', 'seed' => 'wash_batch_management'],
        'washing_qc'            => ['Washing', 'Washing QC', 'seed' => 'wash_batch_management'],
        'washing_reports'       => ['Washing', 'Washing Reports', 'seed' => 'wash_batch_management'],

        // Quality Control
        'quality_dashboard' => ['Quality', 'Quality Dashboard', 'seed' => 'qc_tracking'],
        'quality_inline'    => ['Quality', 'Inline & Endline QC', 'seed' => 'qc_tracking'],
        'quality_audit'     => ['Quality', 'Final Audit & AQL', 'seed' => 'qc_tracking'],
        'quality_library'   => ['Quality', 'Defect Library', 'seed' => 'qc_tracking'],
        'quality_capa'      => ['Quality', 'CAPA Tracking', 'seed' => 'qc_tracking'],
        'quality_reports'   => ['Quality', 'Quality Reports', 'seed' => 'qc_tracking'],

        // Packing & Shipment
        'packing_dashboard' => ['Packing', 'Packing Dashboard', 'seed' => 'packing_plans'],
        'packing_plans'     => ['Packing', 'Packing List & Assortment'],
        'carton_management' => ['Packing', 'Carton Management'],
        'packing_scan'      => ['Packing', 'Barcode Scanning', 'seed' => 'carton_management'],
        'packing_shipment'  => ['Packing', 'Shipment Packing', 'seed' => 'packing_plans'],
        'packing_reports'   => ['Packing', 'Packing Reports', 'seed' => 'packing_plans'],
        'ex_factory'        => ['Packing', 'Ex-Factory & Order Closing', 'seed' => 'packing_plans'],

        // Procurement
        'purchase_orders'     => ['Procurement', 'Purchase Orders'],
        'carton_booking'      => ['Procurement', 'Carton Booking'],
        'procurement_reports' => ['Procurement', 'Procurement Reports', 'seed' => 'purchase_orders'],
        // Listed under Master Library like its other pages: View / Create / Edit / Delete Vendors
        'vendors' => ['master_library', 'Vendors', 'actions' => ['view', 'create', 'edit', 'delete'], 'seed' => 'vendor_management'],
        'master_library_reports' => ['master_library', 'Master Library Reports', 'actions' => ['view'], 'seed' => 'view_master_library_dashboard'],

        // Store & Inventory
        'inventory_dashboard' => ['Store Inventory', 'Store Dashboard', 'seed' => 'store_stock'],
        'item_master'         => ['Store Inventory', 'Item Master', 'seed' => 'store_stock'],
        'warehouses'          => ['Store Inventory', 'Warehouse Master', 'seed' => 'store_stock'],
        'stock_transactions'  => ['Store Inventory', 'Stock Transactions & GRN', 'seed' => 'store_stock'],
        'production_stores'   => ['Store Inventory', 'Production & RMG Stores', 'seed' => 'store_stock'],
        'inventory_control'   => ['Store Inventory', 'Inventory Control', 'seed' => 'store_stock'],
        'store_stock'         => ['Store Inventory', 'Store Stock'],
        'store_requisitions'  => ['Store Inventory', 'Store Requisitions'],
        'inventory_reports'   => ['Store Inventory', 'Inventory Reports', 'seed' => 'store_stock'],

        // Transport
        'vehicles'                => ['Transport', 'Vehicles'],
        'vehicle_requisition'     => ['Transport', 'Vehicle Requisition'],
        'vehicle_routes'          => ['Transport', 'Vehicle Routes'],
        'employee_seat_allotment' => ['Transport', 'Employee Seat Allotment'],
        'vehicle_maintenance'     => ['Transport', 'Vehicle Maintenance', 'code' => 'vehicle_management/maintenance'],
        'parts_inventory'         => ['Transport', 'Parts Inventory', 'seed' => 'vehicle_management/maintenance'],
        'transport_reports'       => ['Transport', 'Transport Reports', 'seed' => 'vehicles'],

        // HR
        'hr_dashboard'         => ['hr', 'HR Dashboard', 'seed' => 'employee_master'],
        'hr_registers'         => ['hr', 'HR Registers (recruitment, shifts, training, welfare, ...)', 'seed' => 'employee_master'],
        'employee_master'      => ['HR', 'Employee Information'],
        'employee_salary_info' => ['hr', 'Employee Salary Information', 'seed' => 'payroll'],
        'attendance'           => ['HR', 'Attendance Register'],
        'leave_management'     => ['HR', 'Leave Management'],
        'payroll'              => ['HR', 'Payroll Management'],
        'hr_reports'           => ['hr', 'HR Reports', 'seed' => 'payroll'],
        'rmg_compliance'       => ['hr', 'RMG Compliance', 'seed' => 'payroll'],
        'hr_payroll_rules'     => ['hr', 'HR Payroll Rules', 'seed' => 'payroll'],
        // Attendance operations, payroll processes and career entries, defined
        // earlier as one grant each (database/permissions/*.sql)
        'movement_bulk'           => ['hr', 'Bulk Movement Entry', 'code' => 'view_movement_bulk'],
        'attendance_transfer'     => ['hr', 'Date Attendance Transfer', 'code' => 'view_attendance_transfer'],
        'define_holiday'          => ['hr', 'Define Holiday', 'code' => 'view_define_holiday'],
        'define_weekend'          => ['hr', 'Define Weekend', 'code' => 'view_define_weekend'],
        'roster_reprocess'        => ['hr', 'Duty Roster Re-process', 'code' => 'view_roster_reprocess'],
        'holiday_remove'          => ['hr', 'Holiday Remove', 'code' => 'view_holiday_remove'],
        'manual_attendance'       => ['hr', 'Manual Attendance Entry', 'code' => 'view_manual_attendance'],
        'movement_register'       => ['hr', 'Movement Register', 'code' => 'view_movement_register'],
        'ot_requisition'          => ['hr', 'OT Requisition', 'code' => 'view_ot_requisition'],
        'bonus_reprocess'         => ['hr', 'Bonus Re-process', 'code' => 'view_bonus_reprocess'],
        'cost_center_salary'      => ['hr', 'Cost Center Wise Salary Process', 'code' => 'view_cost_center_salary'],
        'earn_leave_monthly'      => ['hr', 'Earn Leave Monthly Process', 'code' => 'view_earn_leave_monthly'],
        'earn_leave_yearly'       => ['hr', 'Earn Leave Yearly Process', 'code' => 'view_earn_leave_yearly'],
        'final_settlement'        => ['hr', 'Final Settlement Process', 'code' => 'view_final_settlement'],
        'fraction_salary_reprocess' => ['hr', 'Fraction Month Salary Re-process', 'code' => 'view_fraction_salary_reprocess'],
        'holiday_allowance'       => ['hr', 'Holiday Allowance Process', 'code' => 'view_holiday_allowance'],
        'monthly_bill_process'    => ['hr', 'Monthly Bill Process', 'code' => 'view_monthly_bill_process'],
        'night_allowance'         => ['hr', 'Night Allowance Process', 'code' => 'view_night_allowance'],
        'salary_adjustment'       => ['hr', 'Salary Adjustment Entry', 'code' => 'view_salary_adjustment'],
        'salary_period_lock'      => ['hr', 'Salary Period Lock', 'code' => 'view_salary_period_lock'],
        'tiffin_bill'             => ['hr', 'Tiffin Bill Process', 'code' => 'view_tiffin_bill'],
        'increment_entry'         => ['hr', 'Increment Entry', 'code' => 'view_increment_entry'],
        'increment_bulk'          => ['hr', 'Increment Entry Bulk', 'code' => 'view_increment_bulk'],
        'lay_off_employee'        => ['hr', 'Lay Off Employee', 'code' => 'view_lay_off_employee'],
        'promotion_bulk'          => ['hr', 'Employee Promotion Bulk', 'code' => 'view_promotion_bulk'],
        'promotion_entry'         => ['hr', 'Promotion Entry', 'code' => 'view_promotion_entry'],
    ],

    'handlers' => [
        // Finance & Accounts
        'FinanceDashboardController::*'  => 'finance_dashboard',
        'ChartOfAccountsController::*'   => 'chart_of_accounts',
        'FinanceVoucherController::*'    => 'finance_vouchers',
        'CashBankController::*'          => 'cash_bank',
        'FinanceSubledgerController::*'  => 'finance_subledgers',
        'SupplierBillController::*'      => 'grn_bills',
        'GeneralLedgerController::*'     => 'general_ledger',
        'FinancialReportsController::*'  => 'financial_reports',

        // Merchandising
        'MerchandisingDashboardController::*'  => 'merchandising_dashboard',
        'StyleController::*'                   => 'styles',
        'BomController::*'                     => 'bom',
        'TnaController::*'                     => 'tna_calendar',
        'SamplingController::*'                => 'sampling',
        'SamplePlanningController::*'          => 'sampling',
        'SampleProductionTrackingController::*' => 'sampling',
        'TransferController::*'                => 'transfer',
        'BulkCostingController::*'             => 'bulk-costing',
        // Approving, rejecting and reopening a costing needs Approve
        'BulkCostingController::status'        => ['page' => 'bulk-costing', 'post' => 'approve'],
        'MaterialBookingController::*'         => 'material_bookings',
        'OrderProfitabilityController::*'      => 'order_profitability',
        'GenericReportController::merchandising' => 'merchandising_reports',

        // Production
        'ProductionController::index'  => 'production_dashboard',
        'ProductionController::showTab' => ['by' => 'tab', 'default' => 'production_dashboard', 'pages' => [
            'planning' => 'production_planning', 'capacity' => 'capacity_planning',
            'line-planning' => 'line_loading', 'reports' => 'production_reports',
        ]],
        'PlanningController::lineLoading'    => 'line_loading',
        'PlanningController::capacityReport' => 'capacity_planning',
        'PlanningController::*'              => 'production_planning',
        'CapacityController::*'              => 'capacity_planning',
        'SubcontractController::*'           => 'subcontract_orders',

        // Cutting
        'CuttingController::index'   => 'cutting_dashboard',
        'CuttingController::showTab' => ['by' => 'tab', 'default' => 'cutting_dashboard', 'pages' => [
            'plans' => 'cutting_plans', 'marker' => 'markers', 'lay' => 'cutting_lay', 'fabric' => 'cutting_fabric',
            'execution' => 'cutting_execution', 'bundles' => 'bundle_generation', 'numbering' => 'cutting_numbering',
            'ticketing' => 'cutting_ticketing', 'qc' => 'cutting_qc', 'reports' => 'cutting_reports',
        ]],
        'CuttingPlanController::*' => 'cutting_plans',
        'MarkerController::*'      => 'markers',
        'BundleController::*'      => 'bundle_generation',

        // Sewing
        'SewingController::showTab' => ['by' => 'tab', 'default' => 'sewing_dashboard', 'pages' => [
            'lines' => 'sewing_lines', 'input' => 'sewing_input', 'production' => 'line_performance',
            'output' => 'sewing_output', 'wip' => 'sewing_wip', 'quality' => 'qc_tracking',
            'machine' => 'sewing_machines', 'operator' => 'sewing_operators', 'incentives' => 'incentives',
            'productivity' => 'sewing_productivity', 'reports' => 'sewing_reports',
        ]],

        // Finishing
        'FinishingController::index'   => 'finishing_dashboard',
        'FinishingController::showTab' => ['by' => 'tab', 'default' => 'finishing_dashboard', 'pages' => [
            'receive' => 'finishing_receive', 'ironing' => 'finishing_ironing', 'qc' => 'finishing_qc',
            'packing' => 'finishing_packing', 'reports' => 'finishing_reports',
        ]],

        // Washing
        'WashingController::showTab' => ['by' => 'tab', 'default' => 'washing_dashboard', 'pages' => [
            'plan' => 'wash_batch_management', 'recipe' => 'chemical_controls', 'progress' => 'washing_progress',
            'qc' => 'washing_qc', 'reports' => 'washing_reports',
        ]],

        // Quality Control
        'QualityController::index'   => 'quality_dashboard',
        'QualityController::showTab' => ['by' => 'tab', 'default' => 'quality_dashboard', 'pages' => [
            'inline' => 'quality_inline', 'audit' => 'quality_audit', 'library' => 'quality_library',
            'capa' => 'quality_capa', 'reports' => 'quality_reports',
        ]],

        // Packing & Shipment
        'PackingController::showTab' => ['by' => 'tab', 'default' => 'packing_dashboard', 'pages' => [
            'list' => 'packing_plans', 'cartons' => 'carton_management', 'scan' => 'packing_scan',
            'shipment' => 'packing_shipment', 'reports' => 'packing_reports',
        ]],
        // Reopening a closed order needs Approve
        'ExFactoryController::reopen' => ['page' => 'ex_factory', 'post' => 'approve'],
        'ExFactoryController::*'      => 'ex_factory',

        // Procurement
        'PurchaseOrderController::*'   => 'purchase_orders',
        'ActionPages::purchaseOrders'  => 'purchase_orders',
        'ActionPages::cartonBooking'   => 'carton_booking',
        'CartonBookingController::*'   => 'carton_booking',
        'VendorController::*'          => 'vendors',
        'GenericReportController::procurement'    => 'procurement_reports',
        'GenericReportController::master_library' => 'master_library_reports',

        // Store & Inventory
        'StoreDashboardController::*'    => 'inventory_dashboard',
        'ItemMasterController::*'        => 'item_master',
        'WarehouseController::*'         => 'warehouses',
        'StockTransactionController::*'  => 'stock_transactions',
        // A GRN's page, and its QC inspection (puts goods into stock: Edit)
        'GrnController::inspect'         => ['page' => 'stock_transactions', 'post' => 'edit'],
        'GrnController::*'               => 'stock_transactions',
        'ProductionStoreController::*'   => 'production_stores',
        'InventoryControlController::*'  => 'inventory_control',
        'StockController::*'             => 'store_stock',
        'StoreRequisitionController::*'  => 'store_requisitions',
        'GenericReportController::inventory' => 'inventory_reports',

        // Transport
        'ActionPages::vehicles'           => 'vehicles',
        // Approve / reject / cancel / assign: the controller decides who may
        // (approvers, or the requester for a cancel); creating needs Add.
        'ActionPages::vehicleRequisitions' => ['page' => 'vehicle_requisition', 'post' => ['create' => 'create', '*' => 'view']],
        'VehicleController::showRequisition' => 'vehicle_requisition',
        'VehicleController::*'            => 'vehicles',
        'ActionPages::vehicleRoutes'      => 'vehicle_routes',
        'TransportController::routes'     => 'vehicle_routes',
        'ActionPages::seatAllotment'      => 'employee_seat_allotment',
        'TransportController::seatAllotment' => 'employee_seat_allotment',
        'TransportController::requisition'   => 'vehicle_requisition',
        'ActionPages::maintenance'        => 'vehicle_maintenance',
        'MaintenanceController::*'        => 'vehicle_maintenance',
        'PartsInventoryController::*'     => 'parts_inventory',
        'GenericReportController::transport' => 'transport_reports',

        // HR
        'HRDashboardController::index' => 'hr_dashboard',
        'HRDashboardController::*'     => 'hr_registers',
        'EmployeeController::*'        => 'employee_master',
        'HREmployeeInfoController::salaryInfo' => 'employee_salary_info',
        'HREmployeeInfoController::*'  => 'employee_master',
        'AttendanceController::*'      => 'attendance',
        'LeaveController::*'           => 'leave_management',
        'PayrollController::*'         => 'payroll',
        'HRReportController::*'        => 'hr_reports',
        'RmgComplianceController::*'   => 'rmg_compliance',
        'HRAttendanceOperationController::bulkMovement'            => 'movement_bulk',
        'HRAttendanceOperationController::dateAttendanceTransfer'  => 'attendance_transfer',
        'HRAttendanceOperationController::defineHoliday'           => 'define_holiday',
        'HRAttendanceOperationController::defineWeekend'           => 'define_weekend',
        'HRAttendanceOperationController::dutyRosterReprocess'     => 'roster_reprocess',
        'HRAttendanceOperationController::holidayRemove'           => 'holiday_remove',
        'HRAttendanceOperationController::manualAttendanceEntry'   => 'manual_attendance',
        'HRAttendanceOperationController::movementRegister'        => 'movement_register',
        'HRAttendanceOperationController::otRequisition'           => 'ot_requisition',
        'HRPayrollProcessController::rules'                        => 'hr_payroll_rules',
        'HRPayrollProcessController::reverseRun'                   => 'payroll',
        'HRPayrollProcessController::bonusReprocess'               => 'bonus_reprocess',
        'HRPayrollProcessController::costCenterSalary'             => 'cost_center_salary',
        'HRPayrollProcessController::earnLeaveMonthly'             => 'earn_leave_monthly',
        'HRPayrollProcessController::earnLeaveYearly'              => 'earn_leave_yearly',
        'HRPayrollProcessController::finalSettlement'              => 'final_settlement',
        'HRPayrollProcessController::fractionSalaryReprocess'      => 'fraction_salary_reprocess',
        'HRPayrollProcessController::holidayAllowance'             => 'holiday_allowance',
        'HRPayrollProcessController::monthlyBillProcess'           => 'monthly_bill_process',
        'HRPayrollProcessController::nightAllowance'               => 'night_allowance',
        'HRPayrollProcessController::salaryAdjustment'             => 'salary_adjustment',
        'HRPayrollProcessController::salaryPeriodLock'             => 'salary_period_lock',
        'HRPayrollProcessController::tiffinBill'                   => 'tiffin_bill',
        'HRCareerProcessController::incrementEntry'                => 'increment_entry',
        'HRCareerProcessController::incrementBulk'                 => 'increment_bulk',
        'HRCareerProcessController::layoffEmployee'                => 'lay_off_employee',
        'HRCareerProcessController::promotionBulk'                 => 'promotion_bulk',
        'HRCareerProcessController::promotionEntry'                => 'promotion_entry',
    ],
];
