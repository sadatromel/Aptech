<?php

declare(strict_types=1);

namespace App\Controllers\HR;

use App\Controllers\BaseController;
use App\Services\HR\HrRules;
use App\Services\HR\PayrollProcessService;
use App\Models\Employee;
use App\Models\MasterLibrary\Section;
use Core\Container;
use PDO;

class HRPayrollProcessController extends BaseController
{
    private Employee $employeeModel;
    private PDO $pdo;

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = Container::get(Employee::class);
        $this->pdo = Container::get(PDO::class);
    }

    private function getDepartments(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT department_id, department_name FROM departments WHERE status = 'active' ORDER BY department_name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            return [];
        }
    }

    private function getActiveEmployees(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT employee_id, employee_code, first_name, last_name, basic_salary FROM employees WHERE status = 'active' ORDER BY first_name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            return [];
        }
    }

    // 1. Bonus Re-process
    public function bonusReprocess(): void
    {
        $this->process('bonus', 'bonus-reprocess');
    }

    // 2. Cost Center Wise Salary Process
    public function costCenterSalary(): void
    {
        $this->process('cost_center_salary', 'cost-center-salary');
    }

    // 3. Earn Leave Payment Process Monthly
    public function earnLeaveMonthly(): void
    {
        $this->process('earn_leave_monthly', 'earn-leave-monthly');
    }

    // 4. Earn Leave Payment Process Yearly
    public function earnLeaveYearly(): void
    {
        $this->process('earn_leave_yearly', 'earn-leave-yearly');
    }

    // 5. Final Settlement Process
    public function finalSettlement(): void
    {
        $flash = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $data = $this->formData();
            $net = (float)($data['encashment_amount'] ?? 0) + (float)($data['gratuity_amount'] ?? 0) + (float)($data['notice_pay'] ?? 0) - (float)($data['deductions'] ?? 0);
            
            $stmt = $this->pdo->prepare("INSERT INTO final_settlements (employee_id, resignation_date, release_date, service_length_years, encashment_amount, gratuity_amount, notice_pay, deductions, net_settlement, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')");
            $stmt->execute([
                $data['employee_id'], $data['resignation_date'], $data['release_date'],
                $data['service_length_years'] ?? 1.0, $data['encashment_amount'] ?? 0,
                $data['gratuity_amount'] ?? 0, $data['notice_pay'] ?? 0,
                $data['deductions'] ?? 0, $net
            ]);

            $_SESSION['flash_success'] = 'Final settlement calculated and saved successfully.';
            $this->redirect(defined('BASE_URL') ? BASE_URL . '/hr/payroll/final-settlement' : '/hr/payroll/final-settlement');
            return;
        }

        $stmt = $this->pdo->query("SELECT fs.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, e.employee_code FROM final_settlements fs JOIN employees e ON fs.employee_id = e.employee_id ORDER BY fs.created_at DESC");
        $records = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $this->view('hr/payroll_processes/final_settlement', [
            'records' => $records,
            'employees' => $this->getActiveEmployees(),
            'flash_success' => $flash,
            'BASE_URL' => defined('BASE_URL') ? BASE_URL : ''
        ]);
    }

    // 6. Fraction Month Salary Re-process
    public function fractionSalaryReprocess(): void
    {
        $this->process('fraction_salary', 'fraction-salary-reprocess');
    }

    // 7. Holiday Allowance Process
    public function holidayAllowance(): void
    {
        $this->process('holiday_allowance', 'holiday-allowance');
    }

    // 8. Monthly Bill Process
    public function monthlyBillProcess(): void
    {
        $this->process('monthly_bill', 'monthly-bill-process');
    }

    // 9. Night Allowance Process
    public function nightAllowance(): void
    {
        $this->process('night_allowance', 'night-allowance');
    }

    // 10. Salary Adjustment Entry
    public function salaryAdjustment(): void
    {
        $flash = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $data = $this->formData();
            $adjType = strtolower($data['adjustment_type'] ?? 'addition');
            $stmt = $this->pdo->prepare("INSERT INTO salary_adjustments (employee_id, `year_month`, adjustment_type, amount, reason, status) VALUES (?, ?, ?, ?, ?, 'applied')");
            $stmt->execute([$data['employee_id'], $data['year_month'], $adjType, $data['amount'], $data['reason']]);

            $_SESSION['flash_success'] = 'Salary adjustment entry saved successfully.';
            $this->redirect(defined('BASE_URL') ? BASE_URL . '/hr/payroll/salary-adjustment' : '/hr/payroll/salary-adjustment');
            return;
        }

        $stmt = $this->pdo->query("SELECT sa.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, e.employee_code FROM salary_adjustments sa JOIN employees e ON sa.employee_id = e.employee_id ORDER BY sa.created_at DESC");
        $records = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $this->view('hr/payroll_processes/salary_adjustment', [
            'records' => $records,
            'employees' => $this->getActiveEmployees(),
            'flash_success' => $flash,
            'BASE_URL' => defined('BASE_URL') ? BASE_URL : ''
        ]);
    }

    // 11. Salary Period Lock
    public function salaryPeriodLock(): void
    {
        $flash = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $data = $this->formData();
            $stmt = $this->pdo->prepare("INSERT INTO payroll_period_locks (`year_month`, department_id, lock_status, remarks) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['year_month'], !empty($data['department_id']) ? $data['department_id'] : null, $data['lock_status'], $data['remarks'] ?? '']);

            $_SESSION['flash_success'] = 'Salary period status updated successfully.';
            $this->redirect(defined('BASE_URL') ? BASE_URL . '/hr/payroll/period-lock' : '/hr/payroll/period-lock');
            return;
        }

        $stmt = $this->pdo->query("SELECT ppl.*, ed.department_name FROM payroll_period_locks ppl LEFT JOIN departments ed ON ppl.department_id = ed.department_id ORDER BY ppl.locked_at DESC");
        $records = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $this->view('hr/payroll_processes/period_lock', [
            'records' => $records,
            'departments' => $this->getDepartments(),
            'flash_success' => $flash,
            'BASE_URL' => defined('BASE_URL') ? BASE_URL : ''
        ]);
    }

    // 12. Tiffin Bill Process
    public function tiffinBill(): void
    {
        $this->process('tiffin_bill', 'tiffin-bill');
    }

    /**
     * A payroll process page: shows the process's rules, runs it for a month
     * (and department) on POST, and lists its recent runs.
     */
    private function process(string $process, string $slug): void
    {
        $service = Container::get(PayrollProcessService::class);
        $back = 'hr/payroll/' . $slug;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $period = $process === 'earn_leave_yearly'
                ? ((int) ($_POST['year'] ?? 0) > 0 ? sprintf('%04d-12', (int) $_POST['year']) : '')
                : (string) ($_POST['year_month'] ?? '');
            if ($process === 'earn_leave_yearly' && $period > date('Y-m')) {
                $period = date('Y-m'); // the year so far
            }
            $params = array_filter([
                'bonus_type' => $_POST['bonus_type'] ?? null,
                'multiplier' => $_POST['multiplier'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');
            try {
                $r = $service->run($process, $period, (int) ($_POST['department_id'] ?? 0) ?: null, $params,
                    (string) ($_POST['remarks'] ?? ''), (int) ($_SESSION['user_id'] ?? 0));
                $_SESSION['success_message'] = PayrollProcessService::PROCESSES[$process][0] . " for {$period}: {$r['employees']} line(s), ৳ "
                    . number_format($r['total'], 2) . ($r['reversed'] ? " (run #{$r['reversed']} reversed and replaced)" : '') . '.';
                $this->redirect($back . '?run=' . $r['run_id']);
                return;
            } catch (\DomainException $e) {
                $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
            }
            $this->redirect($back);
            return;
        }

        $runId = (int) ($_GET['run'] ?? 0);
        $history = $service->history($process);
        $this->view('hr/payroll_processes/process', [
            'process' => $process,
            'slug' => $slug,
            'title' => PayrollProcessService::PROCESSES[$process][0],
            'paysWithSalary' => PayrollProcessService::PROCESSES[$process][1],
            'rules' => Container::get(HrRules::class),
            'history' => $history,
            'selectedRun' => $runId > 0 ? $runId : ($history['runs'][0]['run_id'] ?? null),
            'lines' => $runId > 0 ? $service->lines($runId) : (isset($history['runs'][0]) ? $service->lines((int) $history['runs'][0]['run_id']) : []),
            'departments' => $this->getDepartments(),
            'activeModule' => 'hr',
        ]);
    }

    /** HR › Payroll Rules: the money rules the processes and payroll use. */
    public function rules(): void
    {
        $rules = Container::get(HrRules::class);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            try {
                $changed = $rules->save((array) ($_POST['rules'] ?? []), (int) ($_SESSION['user_id'] ?? 0));
                $_SESSION['success_message'] = $changed ? count($changed) . ' rule(s) saved. They apply to the next process run and payroll generation.' : 'No rule was changed.';
            } catch (\DomainException $e) {
                $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
            }
            $this->redirect('hr/payroll/rules');
            return;
        }
        $this->view('hr/payroll_processes/rules', ['groups' => $rules->grouped(), 'activeModule' => 'hr']);
    }

    /** Reverses a process run (its posting and payroll changes too). */
    public function reverseRun(int $id): void
    {
        $this->verifyCsrf();
        $run = $this->pdo->prepare('SELECT process_type FROM hr_process_runs WHERE run_id = ?');
        $run->execute([$id]);
        $type = $run->fetchColumn();
        try {
            Container::get(PayrollProcessService::class)->reverse($id, (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = "Run #{$id} reversed.";
        } catch (\DomainException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        }
        $slugs = ['bonus' => 'bonus-reprocess', 'cost_center_salary' => 'cost-center-salary', 'earn_leave_monthly' => 'earn-leave-monthly',
            'earn_leave_yearly' => 'earn-leave-yearly', 'fraction_salary' => 'fraction-salary-reprocess', 'holiday_allowance' => 'holiday-allowance',
            'monthly_bill' => 'monthly-bill-process', 'night_allowance' => 'night-allowance', 'tiffin_bill' => 'tiffin-bill'];
        $this->redirect('hr/payroll/' . ($slugs[$type] ?? 'rules'));
    }
}
