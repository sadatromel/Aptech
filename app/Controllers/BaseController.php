<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Container;
use Twig\Environment;

abstract class BaseController extends Controller
{
    /**
     * Fix #4: Static cache for system settings.
     * Populated on first controller instantiation per request; subsequent
     * controllers reuse the cached array without hitting the DB again.
     */
    private static ?array $settingsCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->loadGlobalSettings();
    }

    /**
     * The submitted form, with blank fields as null. A field left empty sends
     * '', which strict SQL mode refuses for number and date columns; as null,
     * `$data['x'] ?? default` falls back to the default as intended.
     */
    protected function formData(): array
    {
        return array_map(static fn ($v) => $v === '' ? null : $v, $this->request->all());
    }

    /**
     * Refuses a delete while other records still point at this one, for
     * references no foreign key protects (or one that would cascade and
     * delete them, or set them empty, without asking). $uses maps a label
     * to [table, column]; a row whose column equals $value counts. When any
     * do, sets the error, redirects to $redirectTo and returns true.
     */
    protected function refuseDeleteInUse(array $uses, mixed $value, string $redirectTo): bool
    {
        $found = [];
        foreach ($uses as $label => [$table, $column]) {
            try {
                $n = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?", [$value])->fetchColumn();
            } catch (\PDOException $e) {
                // Skip only a table this installation does not have. Any other
                // failure (a renamed column, a lost connection) must not let a
                // delete through, least of all a cascading one
                if ($e->getCode() === '42S02') {
                    continue;
                }
                throw $e;
            }
            if ($n > 0) {
                $found[] = "{$n} {$label}";
            }
        }
        if (!$found) {
            return false;
        }
        $_SESSION['error_message'] = 'It cannot be deleted: it is still used by ' . implode(', ', $found)
            . '. Remove or change those first, or set it to Inactive.';
        $this->redirect($redirectTo);
        return true;
    }

    /**
     * An error message fit to show a user. The two database errors people
     * cause in normal use (deleting a record other records use, and saving a
     * duplicate) are put in words; anything else is passed on as it is.
     */
    protected function dbErrorMessage(\Throwable $e): string
    {
        return self::friendlyDbError($e) ?? $e->getMessage();
    }

    /**
     * The words for those two errors, or null for any other. Also used by
     * index.php for form posts whose handler does not catch them.
     */
    public static function friendlyDbError(\Throwable $e): ?string
    {
        $msg = $e->getMessage();
        if (str_contains($msg, '1451') && preg_match('/fails \(`[^`]+`\.`([^`]+)`/', $msg, $m)) {
            return 'It cannot be deleted: it is still used by ' . str_replace('_', ' ', $m[1]) . ' records. Remove or change those first.';
        }
        if (str_contains($msg, '1062') && preg_match("/Duplicate entry '([^']*)'/", $msg, $m)) {
            // A composite key reads 'A-B'; show it as given
            return "A record with \"{$m[1]}\" already exists.";
        }
        if (str_contains($msg, '1406') && preg_match("/Data too long for column '([^']*)'/", $msg, $m)) {
            return 'The ' . str_replace('_', ' ', $m[1]) . ' is too long.';
        }
        return null;
    }

    protected function loadGlobalSettings(): void
    {
        // Fix #4: Only query the DB if settings have not been loaded yet this request.
        if (self::$settingsCache === null) {
            try {
                $settingsData = $this->db->select('settings', ['setting_key', 'value']);

                self::$settingsCache = [];
                if ($settingsData) {
                    foreach ($settingsData as $row) {
                        self::$settingsCache[$row['setting_key']] = $row['value'];
                    }
                }
            } catch (\Throwable $e) {
                // Silently fail if settings table is missing (fresh install / migration)
                error_log("Settings load error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
                self::$settingsCache = []; // Mark as loaded (empty) so we don't retry
            }
        }

        // Inject settings and BASE_URL into Twig globals.
        // Done outside the cache check so Twig is always initialised even if
        // settings were already cached by a previous controller in this request.
        try {
            $twig = Container::get(Environment::class);
            if (!empty(self::$settingsCache)) {
                $twig->addGlobal('settings', self::$settingsCache);
            }
            $twig->addGlobal('BASE_URL', defined('BASE_URL') ? BASE_URL : '');
            $twig->addGlobal('session', $_SESSION ?? []);
            $twig->addGlobal('is_super_or_system_admin', $this->auth->isSuperAdminOrSystemAdmin());

            // Clear flash messages after passing to Twig
            unset($_SESSION['success_message'], $_SESSION['error_message']);
        } catch (\Throwable $e) {
            error_log("Twig Global Injection Error: " . $e->getMessage());
        }
    }
}
