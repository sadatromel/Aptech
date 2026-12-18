<?php

declare(strict_types=1);

namespace App\Controllers\Commercial;

use App\Controllers\BaseController;
use App\Services\Commercial\LcException;
use App\Services\Commercial\LcService;
use Core\Container;

/**
 * Commercial > Letters of Credit: export L/Cs, the back-to-back L/Cs opened
 * against them, their bills and maturities. Permissions: view_, create_
 * (record an export L/C, open a back-to-back L/C) and edit_letters_of_credit
 * (amend, cancel, bills: record, accept, refuse, pay).
 */
class LetterOfCreditController extends BaseController
{
    private function service(): LcService
    {
        return Container::get(LcService::class);
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    private function can(): array
    {
        return [
            'create' => $this->auth->can('create_letters_of_credit'),
            'edit' => $this->auth->can('edit_letters_of_credit'),
        ];
    }

    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    public function index(): void
    {
        $this->requirePermission('view_letters_of_credit');
        $this->requireAuth();
        $filters = [
            'type' => (string) $this->request->get('type', ''),
            'status' => (string) $this->request->get('status', ''),
            'q' => trim((string) $this->request->get('q', $this->request->get('search', ''))),
        ];
        $svc = $this->service();
        $this->view('commercial/letters_of_credit/index', [
            'lcs' => $svc->list($filters),
            'stats' => $svc->stats(),
            'filters' => $filters,
            'buyers' => $this->db->query('SELECT buyer_id, buyer_name FROM buyers ORDER BY buyer_name')->fetchAll(\PDO::FETCH_ASSOC),
            'banks' => $this->banks(),
            'types' => LcService::EXPORT_TYPES,
            'terms' => LcService::TERMS,
            'today' => $this->today(),
            'can' => $this->can(),
        ]);
    }

    /** Records an export L/C (the register's form). */
    public function store(): void
    {
        $this->requirePermission('create_letters_of_credit');
        $this->verifyCsrf();
        $this->requireAuth();
        $this->reply(function () {
            $id = $this->service()->createExport($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Export L/C recorded.';
            return ['lc_id' => $id];
        });
    }

    public function show(int $id): void
    {
        $this->requirePermission('view_letters_of_credit');
        $this->requireAuth();
        $svc = $this->service();
        $lc = $svc->find($id);
        if (!$lc) {
            $this->redirect('/commercial/letters-of-credit');
            return;
        }
        $this->view('commercial/letters_of_credit/show', [
            'lc' => $lc,
            'types' => LcService::EXPORT_TYPES,
            'terms' => LcService::TERMS,
            'today' => $this->today(),
            'debit_accounts' => $lc['is_btb'] ? $this->debitAccounts() : [],
            'default_debit' => $lc['is_btb'] ? $svc->defaultDebitAccount($id) : null,
            'bank_accounts' => $lc['is_btb'] ? $this->bankAccounts() : [],
            // Bills in another currency are converted: base currency and the table's rate as the default
            'base' => $svc->baseCurrency(),
            'table_rate' => $svc->tableRate((string) $lc['currency']),
            'can' => $this->can(),
        ]);
    }

    /** The form to open a back-to-back L/C: choose the export L/C and supplier; their bookings are listed. */
    public function createBtb(): void
    {
        $this->requirePermission('create_letters_of_credit');
        $this->requireAuth();
        $svc = $this->service();
        $masterId = (int) $this->request->get('master_id', 0);
        $vendorId = (int) $this->request->get('vendor_id', 0);
        $master = $masterId ? $svc->find($masterId) : null;
        if ($master && $master['is_btb']) {
            $master = null;
        }
        $this->view('commercial/letters_of_credit/btb_form', [
            'masters' => $svc->openMasters(),
            'master' => $master,
            'vendor_id' => $vendorId,
            'vendors' => $this->db->query("SELECT vendor_id, vendor_name, vendor_type FROM vendors WHERE status = 'active' ORDER BY vendor_name")->fetchAll(\PDO::FETCH_ASSOC),
            'bookings' => $master && $vendorId ? $svc->eligibleBookings($vendorId, (string) $master['currency']) : [],
            'banks' => $this->banks(),
            'terms' => LcService::TERMS,
            'today' => $this->today(),
        ]);
    }

    public function storeBtb(): void
    {
        $this->requirePermission('create_letters_of_credit');
        $this->verifyCsrf();
        $this->requireAuth();
        $this->reply(function () {
            $id = $this->service()->openBtb($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Back-to-back L/C opened.';
            return ['lc_id' => $id];
        });
    }

    public function amend(int $id): void
    {
        $this->act($id, fn ($svc) => $svc->amend($id, $this->request->all(), $this->userId()), 'Amendment recorded.');
    }

    public function cancel(int $id): void
    {
        $this->act($id, fn ($svc) => $svc->cancel($id, (string) $this->request->input('cancel_reason', ''), $this->userId()), 'L/C cancelled.');
    }

    public function storeBill(int $id): void
    {
        $this->act($id, fn ($svc) => $svc->recordBill($id, $this->request->all(), $this->userId()), 'Bill recorded: accept or refuse it once the documents are checked.');
    }

    public function acceptBill(int $billId): void
    {
        $this->act($this->lcOfBill($billId), function ($svc) use ($billId) {
            $maturity = $svc->acceptBill($billId, $this->request->all(), $this->userId());
            return 'Bill accepted; it matures on ' . date('d-M-Y', strtotime($maturity)) . '. The payable is posted to the ledger.';
        }, '');
    }

    public function refuseBill(int $billId): void
    {
        $this->act($this->lcOfBill($billId), fn ($svc) => $svc->refuseBill($billId, (string) $this->request->input('refuse_reason', ''), $this->userId()), 'Documents refused.');
    }

    public function payBill(int $billId): void
    {
        $back = (string) $this->request->input('back', '');
        $this->act($this->lcOfBill($billId), function ($svc) use ($billId) {
            $r = $svc->payBill($billId, $this->request->all(), $this->userId());
            return "Payment posted ({$r['voucher']})"
                . (abs($r['fx']) >= 0.01 ? '; exchange ' . ($r['fx'] > 0 ? 'loss ' : 'gain ') . number_format(abs($r['fx']), 2) . ' posted to 4400' : '')
                . ($r['outstanding'] > 0 ? '; ' . number_format($r['outstanding'], 2) . ' still due.' : '.');
        }, '', $back === 'maturities' ? '/commercial/letters-of-credit/maturities' : null);
    }

    /** Accepted bills to pay, by maturity. */
    public function maturities(): void
    {
        $this->requirePermission('view_letters_of_credit');
        $this->requireAuth();
        $svc = $this->service();
        $bills = $svc->maturities();
        $rates = [];
        foreach (array_unique(array_column($bills, 'currency')) as $cur) {
            $rates[$cur] = $svc->tableRate((string) $cur);
        }
        $this->view('commercial/letters_of_credit/maturities', [
            'bills' => $bills,
            'base' => $svc->baseCurrency(),
            'table_rates' => $rates,
            'bank_accounts' => $this->bankAccounts(),
            'today' => $this->today(),
            'can' => $this->can(),
        ]);
    }

    // ------------------------------------------------------------------

    /** A form post on one L/C (needs edit_letters_of_credit): runs it, flashes the outcome, back to the L/C. */
    private function act(int $lcId, callable $work, string $done, ?string $back = null): void
    {
        $this->requirePermission('edit_letters_of_credit');
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $message = $work($this->service());
            $_SESSION['success_message'] = is_string($message) && $message !== '' ? $message : $done;
        } catch (LcException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect($back ?? ($lcId ? '/commercial/letters-of-credit/' . $lcId : '/commercial/letters-of-credit'));
    }

    /** A JSON form (data-json-form): {success, ...} or {success: false, message}. */
    private function reply(callable $work): void
    {
        try {
            $this->json(['success' => true] + $work());
        } catch (LcException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Nothing was saved: ' . $this->dbErrorMessage($e)], 500);
        }
    }

    private function lcOfBill(int $billId): int
    {
        return (int) $this->db->query('SELECT lc_id FROM btb_lc_bills WHERE bill_id = ?', [$billId])->fetchColumn();
    }

    private function banks(): array
    {
        return $this->db->query("SELECT bank_name, branch_name FROM bank_information WHERE status = 'Active' ORDER BY bank_name")->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Accounts a bill can be booked to: inventory (12xx) and expenses */
    private function debitAccounts(): array
    {
        return $this->db->query(
            "SELECT account_id, account_code, account_name FROM chart_of_accounts
              WHERE status = 'active' AND (account_code LIKE '12%' OR account_type = 'Expense') ORDER BY account_code"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Accounts a bill can be paid from: the bank accounts */
    private function bankAccounts(): array
    {
        return $this->db->query(
            "SELECT account_id, account_code, account_name FROM chart_of_accounts
              WHERE status = 'active' AND account_name LIKE '%Bank%' AND account_type IN ('Current Asset', 'Asset') ORDER BY account_code"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}
