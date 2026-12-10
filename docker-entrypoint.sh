#!/bin/bash
set -e

# Run database auto-migration
php /var/www/html/bin/migrate_db.php || true
php /var/www/html/database/migrate_costing_production_order_link.php || true

# Execute main process
exec "$@"

