<?php

declare(strict_types=1);

namespace App\Services\HR;

use App\Services\AuditLog;
use Core\Database;

/**
 * The money rules of payroll and the HR payroll processes, editable under
 * HR › Payroll Rules. Defaults follow the Bangladesh Labour Act 2006 (as
 * amended) and common RMG practice; a saved value overrides a default.
 */
final class HrRules
{
    /** key => [group, label, default, kind (number|time|text|choice), help, choices] */
    public const DEFAULTS = [
        // Salary
        'wage_days_per_month'   => ['Salary', 'Days in a month for daily wage', '30', 'number', 'Daily wage = monthly amount ÷ this (BLA uses 30).'],
        'absent_deduction_base' => ['Salary', 'Absent deduction is a day of', 'basic', 'choice', 'Each absent day deducts one day of this.', ['basic' => 'Basic', 'gross' => 'Gross']],
        'ot_hour_divisor'       => ['Salary', 'Overtime hourly basic divisor', '208', 'number', 'Hourly basic = basic ÷ this (BLA s.108: 208).'],
        'ot_multiplier'         => ['Salary', 'Overtime rate (× hourly basic)', '2', 'number', 'BLA s.108: twice the ordinary basic rate.'],
        'provident_fund_percent'=> ['Salary', 'Provident fund (% of basic)', '0', 'number', '0 = no provident fund deduction.'],
        'monthly_tax_threshold' => ['Salary', 'Monthly tax-free earnings', '0', 'number', 'Tax is deducted on earnings above this; 0 = no tax deducted in payroll.'],
        'monthly_tax_percent'   => ['Salary', 'Tax rate above the threshold (%)', '0', 'number', ''],
        // Festival bonus
        'festival_bonus_multiplier'         => ['Festival bonus', 'Bonus (× basic)', '1', 'number', 'BLA 2015 rules: up to one month\'s basic per festival bonus.'],
        'festival_bonus_min_service_months' => ['Festival bonus', 'Minimum service (months)', '12', 'number', 'Employees with less continuous service get no bonus.'],
        // Earned leave
        'earn_leave_days_per_leave' => ['Earned leave', 'Days worked per earned leave day', '18', 'number', 'BLA s.117: one day for every 18 days of work.'],
        'earn_leave_rate_base'      => ['Earned leave', 'Encashment is paid on', 'gross', 'choice', 'Daily rate = this ÷ days in a month.', ['basic' => 'Basic', 'gross' => 'Gross']],
        // Allowances paid with salary
        'holiday_allowance_multiplier' => ['Allowances', 'Holiday duty (× daily basic)', '2', 'number', 'Paid for each factory holiday worked.'],
        'night_shift_start'            => ['Allowances', 'Night allowance from check-out at', '22:00', 'time', ''],
        'night_allowance_amount'       => ['Allowances', 'Night allowance per night (৳)', '100', 'number', ''],
        'tiffin_min_ot_hours'          => ['Allowances', 'Tiffin after overtime of (hours)', '2', 'number', ''],
        'tiffin_allowance_amount'      => ['Allowances', 'Tiffin bill per day (৳)', '35', 'number', ''],
        'monthly_bill_types'           => ['Allowances', 'Monthly bill for employment types', 'Staff', 'text', 'Comma separated, e.g. Staff, Officer.'],
        'monthly_bill_amount'          => ['Allowances', 'Monthly bill (৳)', '1000', 'number', 'Conveyance / mobile allowance per month.'],
        'monthly_bill_min_present_days'=> ['Allowances', 'Monthly bill needs present days', '15', 'number', ''],
        // Attendance (duty roster re-process)
        'office_start_time'  => ['Attendance', 'Duty starts at', '08:00', 'time', 'Late minutes are counted from this, after the grace.'],
        'late_grace_minutes' => ['Attendance', 'Late grace (minutes)', '10', 'number', ''],
        'standard_work_hours'=> ['Attendance', 'Standard working hours', '8', 'number', 'Hours beyond these (incl. 1 hour break) are overtime.'],
        'break_hours'        => ['Attendance', 'Break (hours)', '1', 'number', ''],
        // Accounting
        'salary_expense_account' => ['Accounting', 'Salary expense account (code)', '5100', 'text', 'Cost center salary posting debits this account.'],
        'salary_payable_account' => ['Accounting', 'Salary payable account (code)', '2200', 'text', 'and credits this one (accrued wages).'],
    ];

    private ?array $saved = null;

    public function __construct(private Database $db)
    {
    }

    public function get(string $key): string
    {
        if (!isset(self::DEFAULTS[$key])) {
            throw new \InvalidArgumentException("Unknown HR rule {$key}.");
        }
        return $this->saved()[$key] ?? self::DEFAULTS[$key][2];
    }

    public function num(string $key): float
    {
        return (float) $this->get($key);
    }

    /** Every rule with its current value, grouped for the settings page. */
    public function grouped(): array
    {
        $out = [];
        foreach (self::DEFAULTS as $key => [$group, $label, $default, $kind, $help]) {
            $out[$group][] = [
                'key' => $key, 'label' => $label, 'default' => $default, 'kind' => $kind, 'help' => $help,
                'choices' => self::DEFAULTS[$key][5] ?? [], 'value' => $this->get($key),
                'changed' => isset($this->saved()[$key]) && $this->saved()[$key] !== $default,
            ];
        }
        return $out;
    }

    /** Validates and saves submitted values; returns the keys changed. */
    public function save(array $values, int $userId): array
    {
        $changed = [];
        foreach (self::DEFAULTS as $key => $def) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $v = trim((string) $values[$key]);
            match ($def[3]) {
                'number' => is_numeric($v) && (float) $v >= 0 ?: throw new \DomainException("{$def[1]}: enter a number of zero or more."),
                'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ?: throw new \DomainException("{$def[1]}: enter a time as HH:MM."),
                'choice' => isset($def[5][$v]) ?: throw new \DomainException("{$def[1]}: choose one of the options."),
                default => mb_strlen($v) <= 120 ?: throw new \DomainException("{$def[1]}: at most 120 characters."),
            };
            if (in_array($key, ['wage_days_per_month', 'ot_hour_divisor', 'earn_leave_days_per_leave'], true) && (float) $v <= 0) {
                throw new \DomainException("{$def[1]} must be above zero.");
            }
            if ($v === $this->get($key)) {
                continue;
            }
            $this->db->query(
                'INSERT INTO hr_payroll_rules (rule_key, rule_value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rule_value = VALUES(rule_value), updated_by = VALUES(updated_by)',
                [$key, $v, $userId ?: null]
            );
            AuditLog::record('hr_rule', 'hr_rule', null, "{$key}: {$this->get($key)} -> {$v}");
            $changed[] = $key;
        }
        $this->saved = null;
        return $changed;
    }

    private function saved(): array
    {
        if ($this->saved === null) {
            try {
                $this->saved = $this->db->query('SELECT rule_key, rule_value FROM hr_payroll_rules')->fetchAll(\PDO::FETCH_KEY_PAIR);
            } catch (\Throwable) {
                $this->saved = [];
            }
        }
        return $this->saved;
    }
}
