<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Payroll;
use App\Models\Employee;
use App\Models\Attendance;
use Core\Database;

class PayrollService
{
    private Database $db;
    
    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function generatePayroll(string $period, string $startDate, string $endDate, string $paymentDate, int $creatorId): array
    {
        $employeeModel = new Employee();
        $payrollModel = new Payroll();
        $attendanceModel = new Attendance();
        
        $employees = $employeeModel->activeEmployees();
        $generatedCount = 0;
        $errors = [];

        foreach ($employees as $employee) {
            try {
                // Skip if already generated
                if ($payrollModel->hasPayrollForPeriod((int)$employee['employee_id'], $period)) {
                    continue;
                }

                // 1. Get Attendance Stats
                // We need to query the attendance table for aggregate stats
                $stats = $this->getAttendanceStats($employee['employee_id'], $startDate, $endDate);

                // 2. Calculate Components
                $salary = $this->calculateSalaryComponents($employee, $stats, $period);

                // 3. Prepare Data
                $payrollData = [
                    'employee_id' => $employee['employee_id'],
                    'payroll_period' => $period,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'payment_date' => $paymentDate,
                    'pay_date' => $paymentDate, // required column; the employee page lists payslips by it
                    
                    // Base Components from Employee
                    'basic_salary' => $salary['basic'],
                    'house_rent' => $salary['house_rent'],
                    'medical_allowance' => $salary['medical'],
                    'transport_allowance' => $salary['transport'],
                    'food_allowance' => $salary['food'],
                    'other_allowances' => $salary['other'],
                    
                    // Earned (Prorated)
                    'earned_basic' => $salary['earned_basic'],
                    'earned_house_rent' => $salary['earned_house_rent'],
                    'earned_medical' => $salary['earned_medical'],
                    'earned_transport' => $salary['earned_transport'],
                    'earned_food' => $salary['earned_food'],
                    'earned_other' => $salary['earned_other'],
                    'total_earned' => $salary['total_earned'],
                    
                    // Stats
                    'working_days' => 30, // Standard or $stats['working_days']
                    'present_days' => $stats['present'],
                    'absent_days' => $stats['absent'],
                    'leave_days' => $stats['leave'],
                    'total_late_minutes' => $stats['late_minutes'],
                    'overtime_hours' => $stats['overtime_hours'],
                    'overtime_amount' => $salary['overtime_amount'],
                    
                    // Deductions
                    'absent_deduction' => $salary['absent_deduction'],
                    'late_deduction' => $salary['late_deduction'],
                    'provident_fund' => $salary['provident_fund'],
                    'tax_deduction' => $salary['tax_deduction'],
                    'total_deductions' => $salary['total_deductions'],
                    
                    // Net
                    'net_salary' => $salary['net_salary'],
                    'status' => 'Pending',
                    'created_by' => $creatorId,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                $payrollModel->create($payrollData);
                $generatedCount++;

            } catch (\Exception $e) {
                $errors[] = "Error for {$employee['employee_code']}: " . $e->getMessage();
            }
        }

        return [
            'success' => true,
            'generated_count' => $generatedCount,
            'errors' => $errors
        ];
    }

    private function getAttendanceStats($employeeId, $startDate, $endDate): array
    {
        // late_minutes and overtime_hours are attendance columns (they were left
        // out as 0, so overtime was never paid); Late days count as present
        $sql = "SELECT
                    COUNT(*) as working_days,
                    SUM(CASE WHEN status IN ('Present', 'Late') THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                    SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_days,
                    COALESCE(SUM(late_minutes), 0) as total_late_minutes,
                    COALESCE(SUM(overtime_hours), 0) as total_overtime_hours
                FROM attendance
                WHERE employee_id = ? AND date BETWEEN ? AND ?";

        $stmt = $this->db->query($sql, [$employeeId, $startDate, $endDate]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return [
            'present' => (int)($result['present_days'] ?? 0),
            'absent' => (int)($result['absent_days'] ?? 0),
            'leave' => (int)($result['leave_days'] ?? 0),
            'late_minutes' => (int)($result['total_late_minutes'] ?? 0),
            'overtime_hours' => (float)($result['total_overtime_hours'] ?? 0)
        ];
    }

    /**
     * A month's pay from the employee's salary structure, attendance and the
     * HR payroll rules (HR › Payroll Rules):
     *   earnings   the monthly components, plus overtime and the allowances
     *              processed for the month that are paid with salary (night,
     *              tiffin, holiday duty, monthly bill)
     *   overtime   hours x (basic ÷ divisor) x multiplier (BLA s.108: basic/208 x 2)
     *   absence    each absent day deducts a day of basic (or gross)
     *   PF, tax    as the rules set them (0 = none)
     * Absence is deducted once (earnings are not also cut by days present).
     */
    private function calculateSalaryComponents(array $employee, array $stats, string $period = ''): array
    {
        $rules = \Core\Container::get(\App\Services\HR\HrRules::class);
        $basic = (float) ($employee['basic_salary'] ?? 0);
        $house_rent = (float) ($employee['house_rent'] ?? 0);
        $medical = (float) ($employee['medical_allowance'] ?? 0);
        $transport = (float) ($employee['transport_allowance'] ?? 0);
        $food = (float) ($employee['food_allowance'] ?? 0);
        $other = (float) ($employee['other_allowances'] ?? 0);
        $gross = $basic + $house_rent + $medical + $transport + $food + $other;

        $processed = $period !== ''
            ? \Core\Container::get(\App\Services\HR\PayrollProcessService::class)->salaryAllowances((int) $employee['employee_id'], $period)
            : 0.0;

        $earned_basic = $basic;
        $earned_house_rent = $house_rent;
        $earned_medical = $medical;
        $earned_transport = $transport;
        $earned_food = $food;
        $earned_other = $other + $processed;
        $total_earned = $earned_basic + $earned_house_rent + $earned_medical + $earned_transport + $earned_food + $earned_other;

        $overtime_amount = round((float) $stats['overtime_hours'] * $basic / $rules->num('ot_hour_divisor') * $rules->num('ot_multiplier'), 2);

        $wageDays = $rules->num('wage_days_per_month');
        $absent_deduction = round((float) $stats['absent'] * ($rules->get('absent_deduction_base') === 'gross' ? $gross : $basic) / $wageDays, 2);
        $hourly_rate = $basic / $rules->num('ot_hour_divisor');
        $late_deduction = $stats['late_minutes'] > 0 ? min(100, ($stats['late_minutes'] / 60) * $hourly_rate) : 0;
        $provident_fund = round($basic * $rules->num('provident_fund_percent') / 100, 2);
        $threshold = $rules->num('monthly_tax_threshold');
        $tax_deduction = $threshold > 0 && $total_earned > $threshold ? round(($total_earned - $threshold) * $rules->num('monthly_tax_percent') / 100, 2) : 0;

        $total_deductions = $absent_deduction + $late_deduction + $provident_fund + $tax_deduction;
        $net_salary = $total_earned + $overtime_amount - $total_deductions;

        return [
            'basic' => $basic,
            'house_rent' => $house_rent,
            'medical' => $medical,
            'transport' => $transport,
            'food' => $food,
            'other' => $other,

            'earned_basic' => $earned_basic,
            'earned_house_rent' => $earned_house_rent,
            'earned_medical' => $earned_medical,
            'earned_transport' => $earned_transport,
            'earned_food' => $earned_food,
            'earned_other' => $earned_other,
            'total_earned' => $total_earned,

            'overtime_amount' => $overtime_amount,

            'absent_deduction' => $absent_deduction,
            'late_deduction' => $late_deduction,
            'provident_fund' => $provident_fund,
            'tax_deduction' => $tax_deduction,
            'total_deductions' => $total_deductions,

            'net_salary' => $net_salary
        ];
    }
    public function approve(int $id, int $approverId): bool
    {
        $payroll = new Payroll();
        return $payroll->update($id, [
            'status' => 'Approved',
            'approved_by' => $approverId,
            'approved_date' => date('Y-m-d H:i:s')
        ]);
    }

    public function pay(int $id, int $payerId): bool
    {
        $payroll = new Payroll();
        return $payroll->update($id, [
            'status' => 'Paid',
            'paid_by' => $payerId,
            'paid_date' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function delete(int $id): bool
    {
        $payroll = new Payroll();
        return $payroll->delete($id);
    }
}
