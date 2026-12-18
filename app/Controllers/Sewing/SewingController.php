<?php

declare(strict_types=1);

namespace App\Controllers\Sewing;

use App\Controllers\BaseController;

class SewingController extends BaseController
{
    public function index(): void
    {
        $this->showTab('dashboard');
    }

    public function showTab(string $tab): void
    {
        $this->requireAuth();

        $validTabs = [
            'dashboard', 'lines', 'input', 'production', 'output', 
            'wip', 'quality', 'machine', 'operator', 'incentives', 'productivity', 'reports'
        ];

        if (!in_array($tab, $validTabs, true)) {
            $tab = 'dashboard';
        }

        // Fetch real database records where applicable
        $lines = [];
        $styles = [];
        $orders = [];
        $performance = [];
        $shifts = [];

        try {
            $lines = $this->db->query("SELECT * FROM production_lines WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $styles = $this->db->query("SELECT * FROM styles WHERE status != 'cancelled'")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $orders = $this->db->query("SELECT po_id as id, po_number FROM production_orders ORDER BY po_id DESC LIMIT 15")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $shifts = $this->db->query("SELECT shift_id, shift_name FROM shifts WHERE status = 'active' ORDER BY shift_id")->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $performance = $this->db->query("
                SELECT lp.*, pl.line_name, pl.production_line_id,
                       lp.planned_output AS hourly_target, lp.actual_output AS hourly_actual,
                       TIME_FORMAT(lp.recorded_hour, '%H:%i') AS recorded_hour
                FROM line_performance lp 
                LEFT JOIN production_lines pl ON lp.line_id = pl.production_line_id 
                ORDER BY lp.performance_id DESC 
                LIMIT 30
            ")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Exception $e) {
            // Schema fallback
        }

        // Pre-compute aggregate stats (avoid unsupported Twig filters)
        $totalActual = array_sum(array_column($performance, 'hourly_actual'));
        $totalTarget = array_sum(array_column($performance, 'hourly_target'));
        $overallEff  = $totalTarget > 0 ? round(($totalActual / $totalTarget) * 100) : 0;

        // Per-line stats indexed by line_name
        $lineStats = [];
        foreach ($lines as $line) {
            $lineName  = $line['line_name'];
            $lineId    = $line['production_line_id'] ?? null;
            $linePerf  = array_filter($performance, fn($p) => $p['line_name'] === $lineName);
            $la = array_sum(array_column($linePerf, 'hourly_actual'));
            $lt = array_sum(array_column($linePerf, 'hourly_target'));
            $le = $lt > 0 ? round(($la / $lt) * 100) : 0;
            $wip = max($lt - $la, 0);
            $wipPct = $lt > 0 ? round(($wip / $lt) * 100) : 0;
            $lineStats[$lineName] = [
                'actual'   => $la,
                'target'   => $lt,
                'eff'      => $le,
                'wip'      => $wip,
                'wip_pct'  => $wipPct,
                'log_count'=> count($linePerf),
            ];
        }

        // Process POST submissions
        if ($this->request->isPost()) {
            $this->verifyCsrf();
            $action = $this->request->input('action', ''); // the forms post it

            if ($action === 'create_line') {
                $this->handleCreateLine();
                return;
            }
            if ($action === 'log_input') {
                $this->handleLogInput();
                return;
            }
            if ($action === 'log_production') {
                $this->handleLogProduction();
                return;
            }
            if ($action === 'log_qc') {
                $this->handleLogQC();
                return;
            }
            if ($action === 'log_output') {
                $this->handleLogOutput();
                return;
            }
            if ($action === 'add_machine') {
                $this->handleAddMachine();
                return;
            }
            if ($action === 'assign_operator') {
                $this->handleAssignOperator();
                return;
            }
            if ($action === 'add_incentive') {
                $this->handleAddIncentive();
                return;
            }
            if ($action === 'update_machine_status') {
                $this->handleUpdateMachineStatus();
                return;
            }
            if ($action === 'remove_operator') {
                $this->handleRemoveOperator();
                return;
            }
            if ($action === 'delete_incentive') {
                $this->handleDeleteIncentive();
                return;
            }
        }

        // Render Sewing view
        $tabData = [];
        try {
            $tabData = $this->tabData($tab, $lines);
        } catch (\Exception $e) {
            error_log('[sewing] ' . $tab . ' data: ' . $e->getMessage());
        }
        $this->view('sewing/index', $tabData + [
            'activeTab'   => $tab,
            'lines'       => $lines,
            'styles'      => $styles,
            'orders'      => $orders,
            'shifts'      => $shifts,
            'performance' => $performance,
            'lineStats'   => $lineStats,
            'totalActual' => $totalActual,
            'totalTarget' => $totalTarget,
            'overallEff'  => $overallEff,
            'pageTitle'   => 'Sewing Control Center'
        ]);
    }

    private function handleCreateLine(): void
    {
        try {
            $data = $this->request->all();
            $this->db->insert('production_lines', [
                'line_name' => $data['line_name'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $_SESSION['success_message'] = "Sewing line created successfully!";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Failed to create sewing line: " . $e->getMessage();
        }
        $this->redirect('sewing/lines');
    }

    private function handleLogProduction(): void
    {
        try {
            $data = $this->request->all();
            $lineId = (int) ($data['line_id'] ?? 0);
            $shiftId = (int) ($data['shift_id'] ?? 0);
            $target = (int) ($data['hourly_target'] ?? 0);
            $actual = (int) ($data['hourly_actual'] ?? 0);
            if ($lineId <= 0 || $shiftId <= 0 || $target <= 0 || $actual < 0) {
                $_SESSION['error_message'] = 'Choose the line and shift, and enter a target above 0 and the actual output. Nothing was saved.';
                $this->redirect('sewing/production');
                return;
            }

            // One line_performance row per logged hour
            $this->db->insert('line_performance', [
                'line_id' => $lineId,
                'date' => date('Y-m-d'),
                'shift' => $shiftId,
                'recorded_hour' => ($data['recorded_hour'] ?? '') !== '' ? $data['recorded_hour'] : date('H:i'),
                'planned_output' => $target,
                'actual_output' => $actual,
                'efficiency' => round($actual / $target * 100, 2),
                'created_by' => $_SESSION['user_id'] ?? null,
            ]);

            $_SESSION['success_message'] = "Production log entered successfully!";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Failed to enter production log: " . $e->getMessage();
        }

        $this->redirect('sewing/production');
    }
    /** True when $lineId is an active production line; otherwise sets an error */
    private function validLine(int $lineId): bool
    {
        if ($lineId > 0 && $this->db->has('production_lines', ['production_line_id' => $lineId])) {
            return true;
        }
        $_SESSION['error_message'] = 'Choose a sewing line. Nothing was saved.';
        return false;
    }

    private function handleLogInput(): void
    {
        $data = $this->request->all();
        $lineId = (int) ($data['line_id'] ?? 0);
        $bundles = (int) ($data['bundle_count'] ?? 0);
        $perBundle = (int) ($data['pcs_per_bundle'] ?? 0);

        if ($this->validLine($lineId)) {
            if ($bundles <= 0 || $perBundle <= 0) {
                $_SESSION['error_message'] = 'Enter the number of bundles and pieces per bundle. Nothing was saved.';
            } else {
                try {
                    $this->db->insert('sewing_inputs', [
                        'line_id' => $lineId,
                        'style_id' => (int) ($data['style_id'] ?? 0) ?: null,
                        'order_id' => (int) ($data['order_id'] ?? 0) ?: null,
                        'bundle_count' => $bundles,
                        'pcs_per_bundle' => $perBundle,
                        'total_pcs' => $bundles * $perBundle,
                        'input_date' => ($data['input_date'] ?? '') ?: date('Y-m-d'),
                        'input_time' => ($data['input_time'] ?? '') ?: null,
                        'remarks' => trim((string) ($data['remarks'] ?? '')),
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = sprintf('Bundle input registered: %d bundles, %d pcs.', $bundles, $bundles * $perBundle);
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to register input: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/input');
    }

    private function handleLogOutput(): void
    {
        $data = $this->request->all();
        $lineId = (int) ($data['line_id'] ?? 0);
        $qty = (int) ($data['output_qty'] ?? 0);
        $destination = (string) ($data['destination'] ?? '');

        if ($this->validLine($lineId)) {
            if ($qty <= 0) {
                $_SESSION['error_message'] = 'Enter the output quantity. Nothing was saved.';
            } elseif (!in_array($destination, ['Washing', 'Finishing', 'QC Inspection'], true)) {
                $_SESSION['error_message'] = 'Choose where the output goes. Nothing was saved.';
            } else {
                try {
                    // The order's style when only the order is chosen
                    $orderId = (int) ($data['order_id'] ?? 0) ?: null;
                    $styleId = (int) ($data['style_id'] ?? 0) ?: null;
                    if ($orderId !== null && $styleId === null) {
                        $styleId = (int) $this->db->query('SELECT style_id FROM production_orders WHERE po_id = ?', [$orderId])->fetchColumn() ?: null;
                    }
                    $this->db->insert('sewing_outputs', [
                        'line_id' => $lineId,
                        'style_id' => $styleId,
                        'order_id' => $orderId,
                        'output_qty' => $qty,
                        'destination' => $destination,
                        'output_date' => ($data['output_date'] ?? '') ?: date('Y-m-d'),
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = "Sewing output logged: {$qty} pcs to {$destination}.";
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to log output: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/output');
    }

    private function handleLogQC(): void
    {
        $data = $this->request->all();
        $lineId = (int) ($data['line_id'] ?? 0);
        $inspected = (int) ($data['qty_inspected'] ?? 0);
        $defects = (int) ($data['qty_defects'] ?? -1);
        $severity = (string) ($data['severity'] ?? 'minor');
        $defectType = trim((string) ($data['defect_type'] ?? ''));

        if ($this->validLine($lineId)) {
            if ($defectType === '' || $inspected <= 0 || $defects < 0 || $defects > $inspected) {
                $_SESSION['error_message'] = 'Choose the defect type and enter pieces inspected and defects found (no more than inspected). Nothing was saved.';
            } elseif (!in_array($severity, ['minor', 'major', 'critical'], true)) {
                $_SESSION['error_message'] = 'Choose a severity. Nothing was saved.';
            } else {
                try {
                    $this->db->insert('sewing_qc_checks', [
                        'line_id' => $lineId,
                        'defect_type' => $defectType,
                        'qty_inspected' => $inspected,
                        'qty_defects' => $defects,
                        'severity' => $severity,
                        'inspector_name' => trim((string) ($data['inspector_name'] ?? '')) ?: null,
                        'inspection_date' => ($data['inspection_date'] ?? '') ?: date('Y-m-d'),
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = sprintf('Inline QC saved: DHU %.1f%%.', $defects / $inspected * 100);
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to save QC check: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/quality');
    }

    private const MACHINE_STATUSES = ['operational', 'maintenance', 'breakdown'];

    private function handleAddMachine(): void
    {
        $data = $this->request->all();
        $lineId = (int) ($data['line_id'] ?? 0);
        $type = trim((string) ($data['machine_type'] ?? ''));
        $status = (string) ($data['machine_status'] ?? 'operational');

        if ($this->validLine($lineId)) {
            if ($type === '' || !in_array($status, self::MACHINE_STATUSES, true)) {
                $_SESSION['error_message'] = 'Choose the machine type and status. Nothing was saved.';
            } else {
                try {
                    $this->db->insert('sewing_machines', [
                        'line_id' => $lineId,
                        'machine_type' => $type,
                        'machine_model' => trim((string) ($data['machine_model'] ?? '')) ?: null,
                        'machine_status' => $status,
                        'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = "Machine added successfully!";
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to add machine: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/machine');
    }

    private function handleUpdateMachineStatus(): void
    {
        $data = $this->request->all();
        $id = (int) ($data['machine_id'] ?? 0);
        $status = (string) ($data['machine_status'] ?? '');
        if (!in_array($status, self::MACHINE_STATUSES, true)) {
            $_SESSION['error_message'] = 'Choose a machine status.';
        } elseif (!$this->db->has('sewing_machines', ['machine_id' => $id])) {
            $_SESSION['error_message'] = 'That machine no longer exists.';
        } else {
            // update() reports changed rows, so an unchanged status is not an error
            $this->db->update('sewing_machines', ['machine_status' => $status], ['machine_id' => $id]);
            $_SESSION['success_message'] = 'Machine status updated to ' . $status . '.';
        }
        $this->redirect('sewing/machine');
    }

    private function handleAssignOperator(): void
    {
        $data = $this->request->all();
        $lineId = (int) ($data['line_id'] ?? 0);
        $name = trim((string) ($data['operator_name'] ?? ''));
        $grade = (string) ($data['skill_grade'] ?? 'B');
        $code = trim((string) ($data['employee_code'] ?? ''));

        if ($this->validLine($lineId)) {
            if ($name === '' || !in_array($grade, ['A', 'B', 'C'], true)) {
                $_SESSION['error_message'] = 'Enter the operator name and choose a skill grade. Nothing was saved.';
            } elseif ($code !== '' && $this->db->has('sewing_operators', ['employee_code' => $code])) {
                $_SESSION['error_message'] = "Employee {$code} is already assigned to a line. Remove that assignment first. Nothing was saved.";
            } else {
                try {
                    $smv = (string) ($data['smv'] ?? '');
                    $this->db->insert('sewing_operators', [
                        'line_id' => $lineId,
                        'operator_name' => $name,
                        'employee_code' => $code ?: null,
                        'operation' => trim((string) ($data['operation'] ?? '')) ?: null,
                        'skill_grade' => $grade,
                        'smv' => $smv === '' ? null : (float) $smv,
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = "Operator {$name} assigned.";
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to assign operator: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/operator');
    }

    private function handleRemoveOperator(): void
    {
        $id = (int) $this->request->input('assignment_id', 0);
        if ($id > 0 && $this->db->delete('sewing_operators', ['assignment_id' => $id])) {
            $_SESSION['success_message'] = 'Operator assignment removed.';
        } else {
            $_SESSION['error_message'] = 'That assignment no longer exists.';
        }
        $this->redirect('sewing/operator');
    }

    /**
     * Incentive tiers shown on the page, by achievement (actual / target):
     * 110% and up +15% of base, 100-109% +10%, 90-99% +5%, below 90% nothing.
     */
    public static function incentiveTier(?int $target, ?int $actual): array
    {
        if (!$target || $target <= 0 || $actual === null) {
            return ['label' => '—', 'rate' => null, 'pct' => null];
        }
        $pct = $actual / $target * 100;
        return match (true) {
            $pct >= 110 => ['label' => 'Excellent', 'rate' => 0.15, 'pct' => $pct],
            $pct >= 100 => ['label' => 'Target Met', 'rate' => 0.10, 'pct' => $pct],
            $pct >= 90 => ['label' => 'Good', 'rate' => 0.05, 'pct' => $pct],
            default => ['label' => 'Below Target', 'rate' => 0.0, 'pct' => $pct],
        };
    }

    private function handleAddIncentive(): void
    {
        $data = $this->request->all();
        $name = trim((string) ($data['operator_name'] ?? ''));
        $month = (string) ($data['month'] ?? '');
        $type = (string) ($data['incentive_type'] ?? 'production');
        $num = static fn (string $k): ?float => ($data[$k] ?? '') === '' ? null : (float) $data[$k];

        if ($name === '' || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $_SESSION['error_message'] = 'Enter the operator name and month. Nothing was saved.';
        } elseif (!in_array($type, ['production', 'attendance', 'quality', 'efficiency'], true)) {
            $_SESSION['error_message'] = 'Choose an incentive type. Nothing was saved.';
        } else {
            $target = $num('production_target');
            $actual = $num('actual_production');
            $base = $num('base_salary');
            $amount = $num('incentive_amount');
            // No amount given: the page's tier table, applied to the base salary
            if ($amount === null) {
                $tier = self::incentiveTier($target === null ? null : (int) $target, $actual === null ? null : (int) $actual);
                $amount = ($tier['rate'] !== null && $base !== null) ? round($base * $tier['rate'], 2) : 0.0;
            }
            if ($amount < 0) {
                $_SESSION['error_message'] = 'The incentive amount cannot be negative. Nothing was saved.';
            } else {
                try {
                    $this->db->insert('sewing_incentives', [
                        'operator_name' => $name,
                        'month' => $month,
                        'incentive_type' => $type,
                        'base_salary' => $base,
                        'production_target' => $target === null ? null : (int) $target,
                        'actual_production' => $actual === null ? null : (int) $actual,
                        'incentive_amount' => $amount,
                        'attendance_rate' => $num('attendance_rate'),
                        'quality_rate' => $num('quality_rate'),
                        'efficiency_rate' => $num('efficiency_rate'),
                        'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
                        'created_by' => $_SESSION['user_id'] ?? null,
                    ]);
                    $_SESSION['success_message'] = sprintf('Incentive of ৳%s saved for %s.', number_format($amount, 2), $name);
                } catch (\Exception $e) {
                    $_SESSION['error_message'] = "Failed to save incentive: " . $e->getMessage();
                }
            }
        }
        $this->redirect('sewing/incentives');
    }

    private function handleDeleteIncentive(): void
    {
        $id = (int) $this->request->input('incentive_id', 0);
        if ($id > 0 && $this->db->delete('sewing_incentives', ['incentive_id' => $id])) {
            $_SESSION['success_message'] = 'Incentive record deleted.';
        } else {
            $_SESSION['error_message'] = 'That incentive record no longer exists.';
        }
        $this->redirect('sewing/incentives');
    }

    /** What the input, output, quality, machine, operator and incentive tabs list */
    private function tabData(string $tab, array $lines): array
    {
        $rows = fn (string $sql, array $p = []) => $this->db->query($sql, $p)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        $byLine = static function (array $items) use ($lines): array {
            $out = [];
            foreach ($lines as $l) {
                $out[$l['production_line_id']] = [];
            }
            foreach ($items as $i) {
                $out[$i['line_id']][] = $i;
            }
            return $out;
        };

        switch ($tab) {
            case 'input':
                $today = [];
                foreach ($rows("SELECT line_id, SUM(bundle_count) bundles, SUM(total_pcs) pcs FROM sewing_inputs WHERE input_date = CURDATE() GROUP BY line_id") as $r) {
                    $today[$r['line_id']] = $r;
                }
                return [
                    'inputsToday' => $today,
                    'inputs' => $rows("
                        SELECT si.*, pl.line_name, s.style_code, s.style_name, po.po_number
                        FROM sewing_inputs si
                        LEFT JOIN production_lines pl ON si.line_id = pl.production_line_id
                        LEFT JOIN styles s ON si.style_id = s.style_id
                        LEFT JOIN production_orders po ON si.order_id = po.po_id
                        ORDER BY si.input_date DESC, si.input_id DESC LIMIT 50"),
                ];
            case 'output':
                return ['outputs' => $rows("
                    SELECT so.*, pl.line_name FROM sewing_outputs so
                    LEFT JOIN production_lines pl ON so.line_id = pl.production_line_id
                    ORDER BY so.output_date DESC, so.output_id DESC LIMIT 50")];
            case 'quality':
                $qc = $rows("
                    SELECT q.*, pl.line_name, ROUND(q.qty_defects / q.qty_inspected * 100, 2) AS dhu
                    FROM sewing_qc_checks q
                    LEFT JOIN production_lines pl ON q.line_id = pl.production_line_id
                    ORDER BY q.inspection_date DESC, q.qc_id DESC LIMIT 50");
                $t = $rows("SELECT COUNT(*) n, COALESCE(SUM(qty_inspected), 0) inspected, COALESCE(SUM(qty_defects), 0) defects,
                                   COALESCE(SUM(severity = 'critical'), 0) critical FROM sewing_qc_checks")[0];
                return [
                    'qcChecks' => $qc,
                    'qcStats' => [
                        'count' => (int) $t['n'],
                        'critical' => (int) $t['critical'],
                        // Pieces passed / inspected, and defects per hundred units
                        'pass_rate' => $t['inspected'] > 0 ? round(($t['inspected'] - $t['defects']) / $t['inspected'] * 100, 1) : null,
                        'dhu' => $t['inspected'] > 0 ? round($t['defects'] / $t['inspected'] * 100, 2) : null,
                    ],
                ];
            case 'machine':
                $machines = $rows("
                    SELECT m.*, pl.line_name FROM sewing_machines m
                    LEFT JOIN production_lines pl ON m.line_id = pl.production_line_id
                    ORDER BY m.line_id, m.machine_id");
                $count = static fn (string $s) => count(array_filter($machines, fn ($m) => $m['machine_status'] === $s));
                return [
                    'machines' => $machines,
                    'machinesByLine' => $byLine($machines),
                    'machineStats' => [
                        'total' => count($machines),
                        'operational' => $count('operational'),
                        'maintenance' => $count('maintenance'),
                        'breakdown' => $count('breakdown'),
                    ],
                ];
            case 'operator':
                $ops = $rows("
                    SELECT o.*, pl.line_name FROM sewing_operators o
                    LEFT JOIN production_lines pl ON o.line_id = pl.production_line_id
                    ORDER BY pl.line_name, o.operator_name");
                $grade = static fn (string $g) => count(array_filter($ops, fn ($o) => $o['skill_grade'] === $g));
                return [
                    'operators' => $ops,
                    'operatorsByLine' => $byLine($ops),
                    'operatorStats' => ['total' => count($ops), 'A' => $grade('A'), 'B' => $grade('B'), 'C' => $grade('C')],
                ];
            case 'incentives':
                $inc = $rows("SELECT * FROM sewing_incentives ORDER BY month DESC, incentive_id DESC LIMIT 100");
                foreach ($inc as &$i) {
                    $tier = self::incentiveTier(
                        $i['production_target'] === null ? null : (int) $i['production_target'],
                        $i['actual_production'] === null ? null : (int) $i['actual_production']
                    );
                    $i['rating'] = $tier['label'];
                    $i['achievement'] = $tier['pct'] === null ? null : round($tier['pct'], 1);
                }
                unset($i);
                $t = $rows("SELECT COUNT(*) n, COALESCE(SUM(incentive_amount), 0) total, COALESCE(AVG(incentive_amount), 0) avg_amount,
                                   COALESCE(SUM(month = DATE_FORMAT(CURDATE(), '%Y-%m')), 0) this_month FROM sewing_incentives")[0];
                return [
                    'incentives' => $inc,
                    'incentiveStats' => [
                        'count' => (int) $t['n'], 'total' => (float) $t['total'],
                        'avg' => (float) $t['avg_amount'], 'this_month' => (int) $t['this_month'],
                    ],
                ];
        }
        return [];
    }
}
