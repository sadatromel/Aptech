<?php

declare(strict_types=1);

namespace App\Controllers\Commercial;

use App\Controllers\BaseController;
use App\Models\Quotation;
use App\Models\Customer;
use App\Models\QuotationLine;
use App\Services\Commercial\SalesOrderException;
use App\Services\Commercial\SalesOrderService;
use Core\Container;
use Exception;

class QuotationController extends BaseController
{
    public function index(): void
    {
        $this->requirePermission('view_quotations');
        $this->requireAuth();

        $quotations = $this->db->select('quotations q', [
            '[>]customers c' => ['q.customer_id' => 'customer_id']
        ], [
            'q.*',
            'c.customer_name',
            'c.customer_code'
        ], [
            'ORDER' => ['q.quotation_date' => 'DESC']
        ]);

        $this->view('commercial/quotations/index', ['quotations' => $quotations]);
    }

    public function create(): void
    {
        $this->requirePermission('create_quotations');
        $this->requireAuth();

        $customerModel = new Customer();
        $this->view('commercial/quotations/create', [
            'customers' => $customerModel->all(),
            // A preview: the number is given when the quotation is saved
            'next_quotation_no' => $this->nextQuotationNo(),
        ]);
    }

    /** Q<year>-<sequence>, one past the highest used this year (a count collides after a delete) */
    private function nextQuotationNo(): string
    {
        $prefix = 'Q' . date('Y') . '-';
        $last = $this->db->query(
            'SELECT MAX(CAST(SUBSTRING(quotation_no, ?) AS UNSIGNED)) FROM quotations WHERE quotation_no LIKE ?',
            [strlen($prefix) + 1, $prefix . '%']
        )->fetchColumn();
        return $prefix . str_pad((string) (((int) $last) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function store(): void
    {
        $this->requirePermission('create_quotations');
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        [$customerId, $lines, $validUntil, $errors] = $this->validated($data);
        if ($errors) {
            $first = reset($errors);
            $this->json(['success' => false, 'message' => reset($first), 'errors' => $errors], 422);
            return;
        }

        $total = 0.0;
        foreach ($lines as [, $qty, $price]) {
            $total += $qty * $price;
        }
        $total = round($total, 2);

        try {
            $this->db->beginTransaction();
            $quotationNo = $this->nextQuotationNo();
            $quotationId = (new Quotation())->create([
                'quotation_no' => $quotationNo,
                'customer_id' => $customerId,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $validUntil,
                'reference_no' => $data['reference_no'] ?? null,
                'attention_to' => $data['attention_to'] ?? null,
                'subject' => $data['subject'] ?? null,
                'terms_conditions' => $data['terms_conditions'] ?? null,
                'currency' => ($data['currency'] ?? '') ?: 'USD',
                'status' => 'draft',
                'total_amount' => $total,
                'grand_total' => $total, // no tax or discount on the form yet
                'created_by' => $this->auth->user()['user_id'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $lineModel = new QuotationLine();
            foreach ($lines as $n => [$style, $qty, $price, $item]) {
                $lineModel->create([
                    'quotation_id' => $quotationId,
                    'line_number' => $n + 1,
                    'style_no' => $style,
                    'description' => $item['description'] ?? '',
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_percent' => (float) ($item['discount_percent'] ?? 0),
                    'discount_amount' => (float) ($item['discount_amount'] ?? 0),
                    'delivery_date' => !empty($item['delivery_date']) ? $item['delivery_date'] : null,
                    'remarks' => $item['remarks'] ?? '',
                ]);
            }

            $this->db->commit();
            $this->json([
                'success' => true,
                'message' => "Quotation {$quotationNo} created",
                'quotation_id' => $quotationId,
            ]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->json([
                'success' => false,
                'message' => 'Failed to create quotation: ' . $this->dbErrorMessage($e),
            ], 500);
        }
    }

    public function show(int $id): void
    {
        $this->requirePermission('view_quotations');
        $this->requireAuth();

        $quotationModel = new Quotation();
        // Since find() uses simple select *, and we want joins, use DB wrapper or custom model method
        // Sticking to DB wrapper for joins for view data
        $quotation = $this->db->get('quotations q', [
            '[>]customers c' => ['q.customer_id' => 'customer_id']
        ], [
            'q.*',
            'c.customer_name',
            'c.customer_code',
            'c.address as customer_address',
            'c.email as customer_email'
        ], ['q.quotation_id' => $id]);

        if (!$quotation) {
            $this->redirect('/commercial/quotations');
            return;
        }
        
        $lines = $quotationModel->getLines($id);

        $this->view('commercial/quotations/show', [
            'quotation' => $quotation,
            'lines' => $lines,
            'salesOrder' => $this->db->query(
                "SELECT so_id, so_no, status FROM sales_orders WHERE quotation_id = ? AND status <> 'cancelled' LIMIT 1",
                [$id]
            )->fetch(\PDO::FETCH_ASSOC) ?: null,
            'mayEdit' => $this->auth->isAdmin() || $this->auth->can('edit_quotations'),
            'mayOrder' => $this->auth->isAdmin() || $this->auth->can('create_sales_orders'),
        ]);
    }
    
    /** The quotation form, filled in; only a draft can be edited. */
    public function edit(int $id): void
    {
        $this->requirePermission('edit_quotations');
        $this->requireAuth();

        $quotation = $this->db->get('quotations', '*', ['quotation_id' => $id]);
        if (!$quotation) {
            $this->redirect('/commercial/quotations');
            return;
        }
        if ($quotation['status'] !== 'draft') {
            $_SESSION['error_message'] = "Quotation {$quotation['quotation_no']} is {$quotation['status']}: only a draft can be edited.";
            $this->redirect('/commercial/quotations/' . $id);
            return;
        }
        $this->view('commercial/quotations/create', [
            'customers' => (new Customer())->all(),
            'quotation' => $quotation,
            'lines' => (new Quotation())->getLines($id),
        ]);
    }

    /** Saves a draft quotation's header and replaces its lines. */
    public function update(int $id): void
    {
        $this->requirePermission('edit_quotations');
        $this->verifyCsrf();
        $this->requireAuth();

        $quotation = $this->db->get('quotations', '*', ['quotation_id' => $id]);
        if (!$quotation) {
            $this->json(['success' => false, 'message' => 'Quotation not found.'], 404);
            return;
        }
        if ($quotation['status'] !== 'draft') {
            $this->json(['success' => false, 'message' => "Quotation {$quotation['quotation_no']} is {$quotation['status']}: only a draft can be edited. Nothing was changed."], 409);
            return;
        }
        $data = $this->request->all();
        [$customerId, $lines, $validUntil, $errors] = $this->validated($data);
        if ($errors) {
            $first = reset($errors);
            $this->json(['success' => false, 'message' => reset($first), 'errors' => $errors], 422);
            return;
        }
        $total = round(array_sum(array_map(fn ($l) => $l[1] * $l[2], $lines)), 2);

        try {
            $this->db->beginTransaction();
            $this->db->update('quotations', [
                'customer_id' => $customerId,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $validUntil,
                'reference_no' => $data['reference_no'] ?? $quotation['reference_no'],
                'attention_to' => $data['attention_to'] ?? $quotation['attention_to'],
                'subject' => $data['subject'] ?? $quotation['subject'],
                'terms_conditions' => $data['terms_conditions'] ?? $quotation['terms_conditions'],
                'currency' => ($data['currency'] ?? '') ?: $quotation['currency'],
                'total_amount' => $total,
                'grand_total' => $total,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['quotation_id' => $id]);
            $this->db->delete('quotation_lines', ['quotation_id' => $id]);
            $lineModel = new QuotationLine();
            foreach ($lines as $n => [$style, $qty, $price, $item]) {
                $lineModel->create([
                    'quotation_id' => $id,
                    'line_number' => $n + 1,
                    'style_no' => $style,
                    'description' => $item['description'] ?? '',
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_percent' => (float) ($item['discount_percent'] ?? 0),
                    'discount_amount' => (float) ($item['discount_amount'] ?? 0),
                    'delivery_date' => !empty($item['delivery_date']) ? $item['delivery_date'] : null,
                    'remarks' => $item['remarks'] ?? '',
                ]);
            }
            $this->db->commit();
            \App\Services\AuditLog::record('update_quotation', 'quotation', $id, "{$quotation['quotation_no']}: " . count($lines) . ' line(s), total ' . number_format($total, 2));
            $this->json(['success' => true, 'message' => "Quotation {$quotation['quotation_no']} updated", 'quotation_id' => $id]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->json(['success' => false, 'message' => 'Failed to update the quotation: ' . $this->dbErrorMessage($e)], 500);
        }
    }

    /**
     * Checks a submitted quotation: [customer id, lines [style, qty, price, raw], valid until, errors].
     * Lines with neither a style nor a quantity (an empty extra row) are skipped.
     */
    private function validated(array $data): array
    {
        $lines = [];
        foreach ((array) ($data['lines'] ?? []) as $item) {
            $style = trim((string) ($item['style_no'] ?? ''));
            $qty = (float) ($item['quantity'] ?? 0);
            if ($style === '' && $qty <= 0) {
                continue;
            }
            $lines[] = [$style, $qty, (float) ($item['unit_price'] ?? 0), $item];
        }

        $errors = [];
        $customerId = (int) ($data['customer_id'] ?? 0);
        if ($customerId <= 0 || !$this->db->has('customers', ['customer_id' => $customerId])) {
            $errors['customer_id'] = ['Choose the customer.'];
        }
        if (empty($data['quotation_date'])) {
            $errors['quotation_date'] = ['Enter the quotation date.'];
        }
        if (!$lines) {
            $errors['lines'] = ['Add at least one line with a style number and a quantity.'];
        }
        foreach ($lines as $i => [$style, $qty, $price]) {
            if ($style === '' || $qty <= 0 || $price < 0) {
                $errors['lines'] = ['Line ' . ($i + 1) . ': enter the style number, a quantity above 0 and a unit price.'];
                break;
            }
        }
        $validUntil = ($data['valid_until'] ?? $data['valid_date'] ?? '') ?: null;
        if ($validUntil !== null && !empty($data['quotation_date']) && $validUntil < $data['quotation_date']) {
            $errors['valid_until'] = ['The quotation cannot expire before its date.'];
        }
        return [$customerId, $lines, $validUntil, $errors];
    }
    public function destroy(int $id): void
    {
        $this->requirePermission('delete_quotations');
        $this->verifyCsrf();
        $this->requireAuth();

        $onOrder = $this->db->query('SELECT so_no FROM sales_orders WHERE quotation_id = ? LIMIT 1', [$id])->fetchColumn();
        if ($onOrder !== false) {
            $this->json(['success' => false, 'message' => "This quotation is on sales order {$onOrder}: it cannot be deleted."], 409);
            return;
        }

        try {
            // Lines first, then the quotation, together
            $this->db->beginTransaction();
            $this->db->delete('quotation_lines', ['quotation_id' => $id]);
            $deleted = $this->db->delete('quotations', ['quotation_id' => $id]);
            $this->db->commit();

            if (!$deleted) {
                $this->json(['success' => false, 'message' => 'That quotation no longer exists.'], 404);
                return;
            }
            $this->json(['success' => true, 'message' => 'Quotation deleted.']);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->json(['success' => false, 'message' => $this->dbErrorMessage($e)], 500);
        }
    }

    /** Send, accept, reject or reopen (form post from the quotation page). */
    public function status(int $id): void
    {
        $this->requirePermission('edit_quotations');
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $_SESSION['success_message'] = Container::get(SalesOrderService::class)
                ->moveQuotation($id, (string) $this->request->input('status_action', ''), (int) ($this->auth->user()['user_id'] ?? 0));
        } catch (SalesOrderException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('[quotation] ' . $e->getMessage());
            $_SESSION['error_message'] = 'The quotation could not be changed.';
        }
        $this->redirect("commercial/quotations/{$id}");
    }
}
