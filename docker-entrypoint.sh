#!/bin/bash
set -e

# Run database auto-migration
php /var/www/html/bin/migrate_db.php || true
php /var/www/html/database/migrate_costing_production_order_link.php || true
php /var/www/html/database/migrate_missing_permission_definitions.php || true
php /var/www/html/database/migrate_vehicle_requisitions.php || true
php /var/www/html/database/migrate_warehouse_stores_and_statuses.php || true
php /var/www/html/database/migrate_production_tables.php || true
php /var/www/html/database/migrate_quotations.php || true
php /var/www/html/database/migrate_finance_tables.php || true
php /var/www/html/database/migrate_inventory_control.php || true
php /var/www/html/database/migrate_hr_processes.php || true
php /var/www/html/database/migrate_material_bookings.php || true
php /var/www/html/database/migrate_btb_lc.php || true
php /var/www/html/database/migrate_export_bills.php || true
php /var/www/html/database/migrate_subcontracting.php || true
php /var/www/html/database/migrate_ex_factory.php || true
php /var/www/html/database/migrate_grn_bills.php || true
php /var/www/html/database/migrate_purchase_returns.php || true
php /var/www/html/database/migrate_opening_balances.php || true
php /var/www/html/database/migrate_sales_orders.php || true
php /var/www/html/database/migrate_bulk_costing.php || true
php /var/www/html/database/migrate_document_numbers.php || true
php /var/www/html/database/migrate_login_attempts.php || true
php /var/www/html/database/migrate_collation_unicode_ci.php || true

# Execute main process
exec "$@"

