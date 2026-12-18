<?php

declare(strict_types=1);

namespace App\Services\HR;

use App\Services\AuditLog;
use App\Services\Finance\PostingService;
use Core\Database;

/**
 * The HR payroll processes. Each one works out, from employees, attendance,
 * leave, factory holidays and payroll, what every employee (or cost center)
 * gets for a month, using the rules in HrRules, and saves it as a run with
 * one line per employee. Running a process again for the same month and
 * department reverses the earlier run (re-process).
 *
 * Night, tiffin, holiday and monthly bill amounts are paid with the salary:
 * PayrollService adds a month's processed amounts to the employee's
 * earnings. Bonus and earned-leave encashment are paid on their own sheets.
 */
final class PayrollProcessService
{
    /** process => [title, pays with salary] */
    public const PROCESSES = [
        'bonus' => ['Festival & Performance Bonus', false],
        'cost_center_salary' => ['Cost Center Wise Salary Posting', false],
        'earn_leave_monthly' => ['Earned Leave Payment (Monthly)', false],
        'earn_leave_yearly' => ['Earned Leave Encashment (Yearly)', false],
        'fraction_salary' => ['Fraction Month Salary', false],
        'holiday_allowance' => ['Holiday Duty Allowance', true],
        'monthly_bill' => ['Monthly Bill (Conveyance / Mobile)', true],
        'night_allowance' => ['Night Allowance', true],
        'tiffin_bill' => ['Tiffin Bill', true],
    ];

    public function __construct(private Database $db, private HrRules $rules, private PostingService $posting)
    {
    }

    /** Runs a process; returns ['run_id', 'employees', 'total', 'reversed' => earlier run id or null]. */
    public function run(string $process, string $period, ?int $departmentId, array $params, string $remarks, int $userId): array
    {
        if (!isset(self::PROCESSES[$process])) {
            throw new \DomainException('Unknown process.');
        }
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) || $period > date('Y-m')) {
            throw new \DomainException('Choose the month (not a future month).');
        }

        return $this->inTransaction(function () use ($process, $period, $departmentId, $params, $remarks, $userId) {
            $previous = $this->db->query(
                "SELECT * FROM hr_process_runs WHERE process_type = ? AND period = ? AND status = 'processed' AND department_id <=> ? FOR UPDATE",
                [$process, $period, $departmentId]
            )->fetch(\PDO::FETCH_ASSOC);
            if ($previous) {
                $this->reverse((int) $previous['run_id'], $userId);
            }

            $lines = $this->{'calc' . str_replace('_', '', ucwords($process, '_'))}($period, $departmentId, $params);
            $lines = array_values(array_filter($lines, fn ($l) => round((float) $l['amount'], 2) != 0.0));
            $total = round(array_sum(array_column($lines, 'amount')), 2);

            $runId = $this->db->insert('hr_process_runs', [
                'process_type' => $process, 'period' => $period, 'department_id' => $departmentId,
                'params' => json_encode($params), 'employee_count' => count(array_filter($lines, fn ($l) => !empty($l['employee_id']))),
                'total_amount' => $total, 'status' => 'processed',
                'remarks' => mb_substr(trim($remarks), 0, 255) ?: null, 'created_by' => $userId ?: null,
            ]);
            foreach ($lines as $l) {
                $this->db->insert('hr_process_run_lines', [
                    'run_id' => $runId, 'employee_id' => $l['employee_id'] ?? null, 'cost_center_id' => $l['cost_center_id'] ?? null,
                    'basis' => round((float) ($l['basis'] ?? 0), 2), 'rate' => round((float) ($l['rate'] ?? 0), 2),
                    'amount' => round((float) $l['amount'], 2), 'note' => mb_substr((string) ($l['note'] ?? ''), 0, 255) ?: null,
                ]);
            }
            $this->afterRun($process, $runId, $period, $lines, $params, $userId);
            AuditLog::record('hr_process_' . $process, 'hr_process_run', $runId, self::PROCESSES[$process][0] . " {$period}: " . count($lines) . ' line(s), ' . number_format($total, 2) . ($previous ? " (re-processed run {$previous['run_id']})" : ''));

            return ['run_id' => $runId, 'employees' => count($lines), 'total' => $total, 'reversed' => $previous ? (int) $previous['run_id'] : null];
        });
    }

    /** Reverses a run (and what it changed outside its own tables). */
    public function reverse(int $runId, int $userId): void
    {
        $run = $this->db->query('SELECT * FROM hr_process_runs WHERE run_id = ?', [$runId])->fetch(\PDO::FETCH_ASSOC);
        if (!$run || $run['status'] !== 'processed') {
            throw new \DomainException('Run not found, or already reversed.');
        }
        $params = json_decode((string) $run['params'], true) ?: [];
        if ($run['process_type'] === 'cost_center_salary') {
            // Post the opposite of each salary posting voucher
            foreach ($params['vouchers'] ?? [] as $vid) {
                $v = $this->db->query('SELECT * FROM vouchers WHERE id = ?', [$vid])->fetch(\PDO::FETCH_ASSOC);
                if ($v) {
                    $this->posting->createVoucher([
                        'type' => 'Journal', 'date' => date('Y-m-d') < $v['transaction_date'] ? $v['transaction_date'] : date('Y-m-d'),
                        'debit_account_id' => $v['credit_account_id'], 'credit_account_id' => $v['debit_account_id'],
                        'cost_center_id' => $v['cost_center_id'], 'amount' => $v['amount'],
                        'description' => "Reversal of {$v['voucher_number']} (salary posting {$run['period']} re-processed)", 'status' => 'posted',
                    ], $userId);
                }
            }
        }
        if (in_array($run['process_type'], ['earn_leave_monthly', 'earn_leave_yearly'], true)) {
            // Only this run's employees (another department's run keeps its own)
            $this->db->query(
                "DELETE FROM earn_leave_payouts WHERE payout_type = ? AND `year_month` = ? AND status = 'processed'
                   AND employee_id IN (SELECT employee_id FROM hr_process_run_lines WHERE run_id = ?)",
                [$run['process_type'] === 'earn_leave_monthly' ? 'monthly' : 'yearly', $run['period'], $runId]
            );
        }
        if ($run['process_type'] === 'fraction_salary') {
            foreach ($params['payroll_changes'] ?? [] as $c) {
                $this->db->query("UPDATE payroll SET total_earned = ?, net_salary = ? WHERE id = ? AND status = 'Pending'", [$c['old_earned'], $c['old_net'], $c['id']]);
            }
        }
        $this->db->query("UPDATE hr_process_runs SET status = 'reversed', reversed_by = ?, reversed_at = NOW() WHERE run_id = ?", [$userId ?: null, $runId]);
        AuditLog::record('hr_process_reverse', 'hr_process_run', $runId, "{$run['process_type']} {$run['period']} reversed");
    }

    /** Recent runs of a process with totals, and figures for its cards. */
    public function history(string $process, int $limit = 12): array
    {
        $runs = $this->db->query(
            "SELECT r.*, d.department_name, u.username FROM hr_process_runs r
             LEFT JOIN departments d ON d.department_id = r.department_id
             LEFT JOIN users u ON u.user_id = r.created_by
             WHERE r.process_type = ? ORDER BY r.run_id DESC LIMIT " . max(1, $limit),
            [$process]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $year = date('Y');
        $stats = $this->db->query(
            "SELECT COUNT(*) AS runs, COALESCE(SUM(total_amount), 0) AS total, COALESCE(SUM(employee_count), 0) AS employees
             FROM hr_process_runs WHERE process_type = ? AND status = 'processed' AND period LIKE ?",
            [$process, $year . '-%']
        )->fetch(\PDO::FETCH_ASSOC);
        return ['runs' => $runs, 'year' => $year, 'stats' => $stats];
    }

    public function lines(int $runId): array
    {
        return $this->db->query(
            "SELECT l.*, e.employee_code, CONCAT_WS(' ', e.first_name, e.last_name) AS employee_name, d.department_name, cc.cost_center_name
             FROM hr_process_run_lines l
             LEFT JOIN employees e ON e.employee_id = l.employee_id
             LEFT JOIN departments d ON d.department_id = e.department_id
             LEFT JOIN cost_centers cc ON cc.cost_center_id = l.cost_center_id
             WHERE l.run_id = ? ORDER BY e.employee_code, cc.cost_center_name",
            [$runId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Amounts processed for an employee in a month that are paid with the salary. */
    public function salaryAllowances(int $employeeId, string $period): float
    {
        $types = array_keys(array_filter(self::PROCESSES, fn ($p) => $p[1]));
        return round((float) $this->db->query(
            'SELECT COALESCE(SUM(l.amount), 0) FROM hr_process_run_lines l JOIN hr_process_runs r ON r.run_id = l.run_id
             WHERE r.status = \'processed\' AND r.period = ? AND l.employee_id = ? AND r.process_type IN (' . implode(',', array_fill(0, count($types), '?')) . ')',
            array_merge([$period, $employeeId], $types)
        )->fetchColumn(), 2);
    }

    // ── calculations ───────────────────────────────────────────────────────

    private function employees(?int $departmentId, string $extraWhere = '', array $extra = []): array
    {
        $sql = "SELECT e.*, COALESCE(e.basic_salary, 0) + COALESCE(e.house_rent, 0) + COALESCE(e.medical_allowance, 0)
                       + COALESCE(e.transport_allowance, 0) + COALESCE(e.food_allowance, 0) + COALESCE(e.other_allowances, 0) AS gross
                FROM employees e WHERE e.status = 'active'";
        $params = [];
        if ($departmentId) {
            $sql .= ' AND e.department_id = ?';
            $params[] = $departmentId;
        }
        return $this->db->query($sql . $extraWhere . ' ORDER BY e.employee_code', array_merge($params, $extra))->fetchAll(\PDO::FETCH_ASSOC);
    }

    private function monthRange(string $period): array
    {
        return [$period . '-01', date('Y-m-t', strtotime($period . '-01'))];
    }

    /** Per employee: rows of attendance in a range matching an extra condition. */
    private function attendanceCount(string $from, string $to, string $condition, array $params = []): array
    {
        return $this->db->query(
            "SELECT employee_id, COUNT(*) FROM attendance WHERE date BETWEEN ? AND ? AND ({$condition}) GROUP BY employee_id",
            array_merge([$from, $to], $params)
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    private function calcBonus(string $period, ?int $dept, array $params): array
    {
        $multiplier = isset($params['multiplier']) && is_numeric($params['multiplier']) ? (float) $params['multiplier'] : $this->rules->num('festival_bonus_multiplier');
        $minMonths = (int) $this->rules->num('festival_bonus_min_service_months');
        [, $end] = $this->monthRange($period);
        $lines = [];
        foreach ($this->employees($dept) as $e) {
            if (!$e['hire_date']) {
                continue;
            }
            $months = (int) floor((strtotime($end) - strtotime($e['hire_date'])) / (86400 * 30.4375));
            if ($months < $minMonths) {
                continue;
            }
            $lines[] = ['employee_id' => $e['employee_id'], 'basis' => $months, 'rate' => $multiplier,
                'amount' => (float) $e['basic_salary'] * $multiplier, 'note' => ($params['bonus_type'] ?? 'Bonus') . ", {$months} months of service"];
        }
        return $lines;
    }

    private function calcCostCenterSalary(string $period, ?int $dept, array $params): array
    {
        $sql = "SELECT COALESCE(e.cost_center_id, 0) AS cc, COUNT(*) AS n, SUM(p.total_earned + COALESCE(p.overtime_amount, 0)) AS cost
                FROM payroll p JOIN employees e ON e.employee_id = p.employee_id
                WHERE p.payroll_period = ?";
        $args = [$period];
        if ($dept) {
            $sql .= ' AND e.department_id = ?';
            $args[] = $dept;
        }
        $rows = $this->db->query($sql . ' GROUP BY cc', $args)->fetchAll(\PDO::FETCH_ASSOC);
        if (!$rows) {
            throw new \DomainException("No payroll is generated for {$period} yet: generate it under Payroll Management first.");
        }
        return array_map(fn ($r) => ['cost_center_id' => (int) $r['cc'] ?: null, 'basis' => $r['n'], 'amount' => $r['cost'],
            'note' => (int) $r['cc'] ? "{$r['n']} employee(s)" : "{$r['n']} employee(s) with no cost center"], $rows);
    }

    private function calcEarnLeaveMonthly(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        $worked = $this->attendanceCount($from, $to, "status IN ('Present', 'Late')");
        return $this->earnLeaveLines($dept, fn ($id) => (float) ($worked[$id] ?? 0), 'days worked in the month');
    }

    private function calcEarnLeaveYearly(string $period, ?int $dept, array $params): array
    {
        $year = substr($period, 0, 4);
        $worked = $this->attendanceCount("{$year}-01-01", "{$year}-12-31", "status IN ('Present', 'Late')");
        $taken = $this->db->query(
            "SELECT employee_id, SUM(COALESCE(total_days, DATEDIFF(end_date, start_date) + 1)) FROM leaves
             WHERE status = 'Approved' AND (leave_type LIKE 'Earn%' OR leave_type LIKE 'Annual%' OR leave_type = 'EL')
               AND start_date BETWEEN ? AND ? GROUP BY employee_id",
            ["{$year}-01-01", "{$year}-12-31"]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $paidMonthly = $this->db->query(
            "SELECT employee_id, SUM(leave_days) FROM earn_leave_payouts WHERE payout_type = 'monthly' AND `year_month` LIKE ? GROUP BY employee_id",
            ["{$year}-%"]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $per = $this->rules->num('earn_leave_days_per_leave');
        return $this->earnLeaveLines($dept, function ($id) use ($worked, $taken, $paidMonthly, $per) {
            $earned = floor((float) ($worked[$id] ?? 0) / $per * 2) / 2;
            return max(0, $earned - (float) ($taken[$id] ?? 0) - (float) ($paidMonthly[$id] ?? 0)) * $per; // back to "days worked" terms
        }, "unused earned leave in {$year}");
    }

    /** $workedFor(employee) gives days worked; earned days = worked ÷ rule, in half days. */
    private function earnLeaveLines(?int $dept, callable $workedFor, string $what): array
    {
        $per = $this->rules->num('earn_leave_days_per_leave');
        $wageDays = $this->rules->num('wage_days_per_month');
        $base = $this->rules->get('earn_leave_rate_base');
        $lines = [];
        foreach ($this->employees($dept) as $e) {
            $days = floor($workedFor((int) $e['employee_id']) / $per * 2) / 2;
            if ($days <= 0) {
                continue;
            }
            $rate = ($base === 'gross' ? (float) $e['gross'] : (float) $e['basic_salary']) / $wageDays;
            $lines[] = ['employee_id' => $e['employee_id'], 'basis' => $days, 'rate' => $rate, 'amount' => $days * $rate, 'note' => "{$days} day(s) of earned leave ({$what})"];
        }
        return $lines;
    }

    private function calcFractionSalary(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        $daysInMonth = (int) date('t', strtotime($from));
        $lines = [];
        foreach ($this->employees($dept, ' AND e.hire_date BETWEEN ? AND ?', [$from, $to]) as $e) {
            $days = (int) ((strtotime($to) - strtotime($e['hire_date'])) / 86400) + 1;
            $rate = (float) $e['gross'] / $daysInMonth;
            $lines[] = ['employee_id' => $e['employee_id'], 'basis' => $days, 'rate' => $rate,
                'amount' => min((float) $e['gross'], $days * $rate), 'note' => "Joined {$e['hire_date']}: {$days} of {$daysInMonth} days"];
        }
        return $lines;
    }

    private function calcHolidayAllowance(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        $dates = [];
        foreach ($this->db->query("SELECT start_date, end_date FROM factory_holidays WHERE status = 'active' AND start_date <= ? AND end_date >= ?", [$to, $from])->fetchAll(\PDO::FETCH_ASSOC) as $h) {
            for ($d = strtotime(max($h['start_date'], $from)); $d <= strtotime(min($h['end_date'], $to)); $d += 86400) {
                $dates[date('Y-m-d', $d)] = true;
            }
        }
        if (!$dates) {
            return [];
        }
        $in = implode(',', array_fill(0, count($dates), '?'));
        $worked = $this->attendanceCount($from, $to, "status IN ('Present', 'Late') AND date IN ({$in})", array_keys($dates));
        $mult = $this->rules->num('holiday_allowance_multiplier');
        $wageDays = $this->rules->num('wage_days_per_month');
        return $this->perEmployee($dept, $worked, fn ($e) => (float) $e['basic_salary'] / $wageDays * $mult, 'holiday(s) worked');
    }

    private function calcMonthlyBill(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        $types = array_filter(array_map('trim', explode(',', $this->rules->get('monthly_bill_types'))));
        if (!$types) {
            return [];
        }
        $present = $this->attendanceCount($from, $to, "status IN ('Present', 'Late')");
        $min = $this->rules->num('monthly_bill_min_present_days');
        $amount = $this->rules->num('monthly_bill_amount');
        $lines = [];
        foreach ($this->employees($dept, ' AND e.employment_type IN (' . implode(',', array_fill(0, count($types), '?')) . ')', $types) as $e) {
            $days = (int) ($present[$e['employee_id']] ?? 0);
            if ($days >= $min) {
                $lines[] = ['employee_id' => $e['employee_id'], 'basis' => $days, 'rate' => $amount, 'amount' => $amount, 'note' => "{$days} days present"];
            }
        }
        return $lines;
    }

    private function calcNightAllowance(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        // Out at or after the night start, or past midnight (check-out before check-in)
        $nights = $this->attendanceCount($from, $to, 'check_out IS NOT NULL AND (check_out >= ? OR (check_in IS NOT NULL AND check_out < check_in))', [$this->rules->get('night_shift_start') . ':00']);
        $amount = $this->rules->num('night_allowance_amount');
        return $this->perEmployee($dept, $nights, fn () => $amount, 'night(s)');
    }

    private function calcTiffinBill(string $period, ?int $dept, array $params): array
    {
        [$from, $to] = $this->monthRange($period);
        $days = $this->attendanceCount($from, $to, 'overtime_hours >= ?', [$this->rules->num('tiffin_min_ot_hours')]);
        $amount = $this->rules->num('tiffin_allowance_amount');
        return $this->perEmployee($dept, $days, fn () => $amount, 'day(s) with overtime');
    }

    /** One line per employee with a count: count x rate. */
    private function perEmployee(?int $dept, array $counts, callable $rateFor, string $what): array
    {
        $lines = [];
        foreach ($this->employees($dept) as $e) {
            $n = (float) ($counts[$e['employee_id']] ?? 0);
            if ($n <= 0) {
                continue;
            }
            $rate = $rateFor($e);
            $lines[] = ['employee_id' => $e['employee_id'], 'basis' => $n, 'rate' => $rate, 'amount' => $n * $rate, 'note' => "{$n} {$what}"];
        }
        return $lines;
    }

    /** What a run changes outside its own tables. */
    private function afterRun(string $process, int $runId, string $period, array $lines, array $params, int $userId): void
    {
        if (in_array($process, ['earn_leave_monthly', 'earn_leave_yearly'], true)) {
            foreach ($lines as $l) {
                // year_month is a reserved word: quoted by hand
                $this->db->query(
                    'INSERT INTO earn_leave_payouts (employee_id, payout_type, `year_month`, leave_days, daily_rate, total_payout, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$l['employee_id'], $process === 'earn_leave_monthly' ? 'monthly' : 'yearly', $period, $l['basis'], round((float) $l['rate'], 2), round((float) $l['amount'], 2), 'processed']
                );
            }
        }
        if (in_array($process, ['holiday_allowance', 'monthly_bill', 'night_allowance', 'tiffin_bill'], true)) {
            $this->db->query(
                'INSERT INTO special_allowance_processes (process_type, `year_month`, total_employees, total_amount) VALUES (?, ?, ?, ?)',
                [$process, $period, count($lines), round(array_sum(array_column($lines, 'amount')), 2)]
            );
        }
        if ($process === 'cost_center_salary') {
            $expense = $this->accountByCode($this->rules->get('salary_expense_account'));
            $payable = $this->accountByCode($this->rules->get('salary_payable_account'));
            $vouchers = [];
            foreach ($lines as $l) {
                $v = $this->posting->createVoucher([
                    'type' => 'Journal', 'date' => date('Y-m-t', strtotime($period . '-01')),
                    'debit_account_id' => $expense, 'credit_account_id' => $payable, 'cost_center_id' => $l['cost_center_id'] ?? null,
                    'amount' => round((float) $l['amount'], 2), 'description' => "Salary {$period}: {$l['note']}", 'status' => 'posted',
                ], $userId);
                $vouchers[] = $v['id'];
            }
            $this->db->query('UPDATE hr_process_runs SET params = ? WHERE run_id = ?', [json_encode($params + ['vouchers' => $vouchers]), $runId]);
        }
        if ($process === 'fraction_salary') {
            $changes = [];
            foreach ($lines as $l) {
                $p = $this->db->query("SELECT id, total_earned, net_salary FROM payroll WHERE employee_id = ? AND payroll_period = ? AND status = 'Pending'", [$l['employee_id'], $period])->fetch(\PDO::FETCH_ASSOC);
                if ($p) {
                    $net = round((float) $p['net_salary'] - (float) $p['total_earned'] + (float) $l['amount'], 2);
                    $this->db->query('UPDATE payroll SET total_earned = ?, net_salary = ? WHERE id = ?', [round((float) $l['amount'], 2), $net, $p['id']]);
                    $changes[] = ['id' => $p['id'], 'old_earned' => $p['total_earned'], 'old_net' => $p['net_salary']];
                }
            }
            $this->db->query('UPDATE hr_process_runs SET params = ? WHERE run_id = ?', [json_encode($params + ['payroll_changes' => $changes]), $runId]);
        }
    }

    private function accountByCode(string $code): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        if (!$id) {
            throw new \DomainException("Ledger account {$code} (from HR › Payroll Rules) is not in the chart of accounts.");
        }
        return (int) $id;
    }

    private function inTransaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $r = $work();
            $this->db->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
