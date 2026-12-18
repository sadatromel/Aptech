<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

/**
 * Document numbers in sequence: <prefix><number>, one past the highest
 * number already stored under that prefix (PO-2026-12-0001, then -0002 ...).
 *
 * Document numbers used to end in rand(100, 999): two documents of the same
 * day matched about once in 900, which is an error on a unique column and a
 * silent duplicate elsewhere. Inside a transaction the highest number is read
 * with FOR UPDATE, so two saves in parallel wait for each other; the unique
 * keys added by database/migrate_document_numbers.php refuse anything that
 * still slips through.
 */
final class DocumentNumber
{
    public function __construct(private Database $db)
    {
    }

    /**
     * The next number for $prefix in $table.$column, its sequence padded to $pad digits.
     * A stored number with the prefix but a non-numeric rest counts as 0.
     */
    public function next(string $table, string $column, string $prefix, int $pad = 3): string
    {
        foreach ([$table, $column] as $name) {
            if (!preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException("Not a table or column name: {$name}");
            }
        }
        $last = (int) $this->db->query(
            "SELECT MAX(CAST(SUBSTRING(`{$column}`, ?) AS UNSIGNED)) FROM `{$table}` WHERE `{$column}` LIKE ?"
                . ($this->db->inTransaction() ? ' FOR UPDATE' : ''),
            [mb_strlen($prefix) + 1, $this->like($prefix) . '%']
        )->fetchColumn();
        return $prefix . str_pad((string) ($last + 1), $pad, '0', STR_PAD_LEFT);
    }

    /**
     * $base if it is free in $table.$column, else $base2, $base3, ... (for
     * names such as usernames, where the plain name is preferred).
     */
    public function free(string $table, string $column, string $base): string
    {
        foreach ([$table, $column] as $name) {
            if (!preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException("Not a table or column name: {$name}");
            }
        }
        $taken = $this->db->query(
            "SELECT `{$column}` FROM `{$table}` WHERE `{$column}` = ? OR `{$column}` LIKE ?",
            [$base, $this->like($base) . '%']
        )->fetchAll(\PDO::FETCH_COLUMN);
        $taken = array_flip(array_map('strtolower', $taken));
        if (!isset($taken[strtolower($base)])) {
            return $base;
        }
        $n = 2;
        while (isset($taken[strtolower($base . $n)])) {
            $n++;
        }
        return $base . $n;
    }

    private function like(string $s): string
    {
        return addcslashes($s, '%_\\');
    }
}
