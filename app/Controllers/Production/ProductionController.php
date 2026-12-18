<?php

declare(strict_types=1);

namespace App\Controllers\Production;

use App\Services\Production\LinePlanException;
use App\Services\Production\LinePlanService;
use App\Controllers\BaseController;

class ProductionController extends BaseController
{
    public function index(): void
    {
        $this->showTab('dashboard');
    }

    public function showTab(string $tab): void
    {
        $this->requireAuth();
        // Validate tab
        $validTabs = [
            'dashboard', 'planning', 'capacity', 'line-planning',
            'mrp', 'wip', 'monitoring', 'reports'
        ];

        if (!in_array($tab, $validTabs, true)) {
            $tab = 'dashboard';
        }

        // --- Gantt Calendar: dynamic month/year from GET params ---
        $ganttYear  = max(2020, min(2035, (int)($this->request->get('year',  date('Y')))));
        $ganttMonth = max(1,    min(12,   (int)($this->request->get('month', date('n')))));
        $ganttDaysInMonth = (int)date('t', mktime(0, 0, 0, $ganttMonth, 1, $ganttYear));
        $ganttMonthName   = date('F', mktime(0, 0, 0, $ganttMonth, 1, $ganttYear));
        $ganttPrevMonth   = $ganttMonth === 1  ? 12 : $ganttMonth - 1;
        $ganttPrevYear    = $ganttMonth === 1  ? $ganttYear - 1 : $ganttYear;
        $ganttNextMonth   = $ganttMonth === 12 ? 1  : $ganttMonth + 1;
        $ganttNextYear    = $ganttMonth === 12 ? $ganttYear + 1 : $ganttYear;

        // Today marker: day number if today falls in this month/year
        $todayMarkerDay = null;
        if ((int)date('Y') === $ganttYear && (int)date('n') === $ganttMonth) {
            $todayMarkerDay = (int)date('j');
        }

        // Process POST submissions (each changes data)
        if ($this->request->isPost()) {
            $input  = $this->request->all();
            // Only an action the page permission check saw (App\Http\PageAccess reads the
            // query string and the form, not a JSON body): delete_plan needs Delete
            $action = (string) ($this->request->get('action', '') ?: ($_POST['action'] ?? ''));
            $this->verifyCsrf();

            if ($action === 'save_gantt_plan') {
                $this->handleSaveGantt($input);
                return;
            }
            if ($action === 'delete_plan') {
                $this->handleDeletePlan($input);
                return;
            }
            if ($action === 'create_plan') {
                $this->handleCreatePlan($input, $ganttYear, $ganttMonth);
                return;
            }
        }

        // The line plan board, and the styles the MRP tab chooses from
        $board = null;
        $styles = [];
        try {
            if ($tab === 'planning' || $tab === 'line-planning') {
                $board = \Core\Container::get(LinePlanService::class)->board($ganttYear, $ganttMonth);
            }
            if ($tab === 'mrp') {
                $styles = $this->db->query("SELECT style_id, style_code, style_name FROM styles WHERE status != 'cancelled' ORDER BY style_code")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
        } catch (\Throwable $e) {
            error_log('[production] ' . $tab . ': ' . $e->getMessage());
            $boardError = 'The line plan could not be loaded: ' . $e->getMessage();
        }

        // Figures for the tab being shown, from the floors' records
        $insight = \Core\Container::get(\App\Services\Production\ProductionInsightService::class);
        $tabData = [];
        $date = $this->validDate((string) $this->request->get('date', '')) ?? date('Y-m-d');
        try {
            switch ($tab) {
                case 'dashboard':
                    $tabData['dash'] = $insight->dashboard($date);
                    break;
                case 'capacity':
                    $month = (string) $this->request->get('month', date('Y-m'));
                    $tabData['capacity'] = $insight->capacity(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : date('Y-m'));
                    break;
                case 'mrp':
                    $styleId = (int) $this->request->get('style_id', 0);
                    $tabData['mrpStyleId'] = $styleId;
                    $tabData['mrp'] = $styleId > 0 ? $insight->mrp($styleId) : null;
                    break;
                case 'wip':
                    $tabData['wipRows'] = \Core\Container::get(\App\Services\Production\WipService::class)->byStyle(200);
                    break;
                case 'monitoring':
                    $tabData['hourly'] = $insight->hourly($date);
                    break;
                case 'reports':
                    $type = (string) $this->request->get('report', '');
                    $from = $this->validDate((string) $this->request->get('from', '')) ?? date('Y-m-01');
                    $to = $this->validDate((string) $this->request->get('to', '')) ?? date('Y-m-d');
                    $tabData += ['reportType' => $type, 'reportFrom' => $from, 'reportTo' => $to,
                        'report' => in_array($type, ['daily', 'efficiency', 'wip', 'shortage'], true) ? $insight->report($type, $from, $to) : null];
                    break;
            }
        } catch (\Throwable $e) {
            error_log('[production] ' . $tab . ': ' . $e->getMessage());
            $tabData['tabError'] = 'These figures could not be loaded: ' . $e->getMessage();
        }

        // Render base view
        $this->view('production/index', $tabData + [
            'selectedDate'      => $date,
            'activeTab'         => $tab,
            'board'             => $board,
            'boardError'        => $boardError ?? null,
            'styles'            => $styles,
            'pageTitle'         => 'Production Control Center',
            // Gantt calendar context
            'ganttYear'         => $ganttYear,
            'ganttMonth'        => $ganttMonth,
            'ganttMonthName'    => $ganttMonthName,
            'ganttDaysInMonth'  => $ganttDaysInMonth,
            'ganttPrevMonth'    => $ganttPrevMonth,
            'ganttPrevYear'     => $ganttPrevYear,
            'ganttNextMonth'    => $ganttNextMonth,
            'ganttNextYear'     => $ganttNextYear,
            'todayMarkerDay'    => $todayMarkerDay,
        ]);
    }

    /** Board strips moved, trimmed, edited, split or dropped from the order tray (JSON). */
    private function handleSaveGantt(array $input): void
    {
        $plans = $input['plans'] ?? null;
        $this->planJson(function () use ($plans) {
            if (!is_array($plans)) {
                throw new LinePlanException('Nothing has changed on the board.');
            }
            $r = \Core\Container::get(LinePlanService::class)->save($plans, $this->userId());
            $parts = [];
            if ($r['created']) {
                $parts[] = $r['created'] . ' added';
            }
            if ($r['updated']) {
                $parts[] = $r['updated'] . ' changed';
            }
            return 'Line plan saved' . ($parts ? ': ' . implode(', ', $parts) : ' (no changes)') . '.';
        });
    }

    private function handleDeletePlan(array $input): void
    {
        $planId = (int) ($input['plan_id'] ?? 0);
        $this->planJson(function () use ($planId) {
            \Core\Container::get(LinePlanService::class)->remove($planId, $this->userId());
            return 'Strip removed.';
        });
    }

    /** Runs a line plan change and answers in JSON: 422 with the message when a rule is broken. */
    private function planJson(callable $work): void
    {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => true, 'message' => $work()]);
        } catch (LinePlanException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('[line plan] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'The line plan could not be saved. Nothing was changed.']);
        }
        exit;
    }

    /** The "Add Order Strip" form: one plan for an order, from a start date for a number of days. */
    private function handleCreatePlan(array $data, int $year, int $month): void
    {
        $start = $this->validDate((string) ($data['planned_date'] ?? ''));
        $days = (int) ($data['duration_days'] ?? 0);
        try {
            if (!$start || $days < 1) {
                throw new LinePlanException('Enter the start date and the number of days.');
            }
            \Core\Container::get(LinePlanService::class)->createOne([
                'po_id' => (int) ($data['order_id'] ?? 0),
                'line_id' => (int) ($data['line_id'] ?? 0),
                'start_date' => $start,
                'end_date' => date('Y-m-d', strtotime($start . ' +' . ($days - 1) . ' days')),
                'quantity' => $data['quantity'] ?? null,
            ], $this->userId());
            $_SESSION['success_message'] = 'The order was added to the line plan.';
        } catch (LinePlanException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('[line plan] ' . $e->getMessage());
            $_SESSION['error_message'] = 'The plan could not be saved.';
        }
        $this->redirect("production/line-planning?month={$month}&year={$year}");
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    private function validDate(string $date): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date ? $date : null;
    }
}
