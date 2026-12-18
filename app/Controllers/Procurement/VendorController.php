<?php

declare(strict_types=1);

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Services\Procurement\VendorService;
use Core\Container;

class VendorController extends BaseController
{
    private VendorService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(VendorService::class);
    }

    /**
     * Display the index page with list of vendors and stats
     */
    public function index(): void
    {
        $this->requireAuth();

        $filters = [
            'status' => $this->request->get('status', ''),
            'search' => $this->request->get('search', ''),
        ];

        $this->view('procurement/vendors/index', [
            'vendors'   => $this->service->listVendors($filters),
            'stats'     => $this->service->getStats(),
            'filters'   => $filters,
            'dropdowns' => $this->service->getDropdownData(),
        ]);
    }

    /**
     * Show the create form
     */
    public function create(): void
    {
        $this->requireAuth();

        $this->view('procurement/vendors/create', [
            'dropdowns' => $this->service->getDropdownData(),
        ]);
    }

    /**
     * Store a newly created vendor
     */
    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();

        $errors = $this->validate([
            'vendor_name' => 'required',
            'vendor_code' => 'required',
        ], $data);

        $problem = $errors ? 'Vendor name and vendor code are required.' : $this->vendorProblem($data);
        if ($problem !== null) {
            $_SESSION['error_message'] = $problem;
            $this->redirect('procurement/vendors/create');
            return;
        }

        try {
            $this->service->createVendor($data);
            $_SESSION['success_message'] = "Vendor {$data['vendor_name']} added.";
            $this->redirect('procurement/vendors');
        } catch (\Throwable $e) {
            error_log('[vendors] create failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The vendor could not be saved.';
            $this->redirect('procurement/vendors/create');
        }
    }

    /**
     * Show the edit form pre-filled with vendor data
     */
    public function edit(int $vendorId): void
    {
        $this->requireAuth();

        $vendor = $this->service->getVendor($vendorId);
        if (!$vendor) {
            $this->redirect('procurement/vendors');
            return;
        }

        $this->view('procurement/vendors/edit', [
            'vendor'    => $vendor,
            'dropdowns' => $this->service->getDropdownData(),
        ]);
    }

    /**
     * Update an existing vendor
     */
    public function update(int $vendorId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $vendor = $this->service->getVendor($vendorId);
        if (!$vendor) {
            $this->redirect('procurement/vendors');
            return;
        }

        $data = $this->request->all();

        $errors = $this->validate([
            'vendor_name' => 'required',
            'vendor_code' => 'required',
        ], $data);

        $problem = $errors ? 'Vendor name and vendor code are required.' : $this->vendorProblem($data, $vendorId);
        if ($problem !== null) {
            $_SESSION['error_message'] = $problem;
            $this->redirect("procurement/vendors/{$vendorId}/edit");
            return;
        }

        try {
            $this->service->updateVendor($vendorId, $data);
            $_SESSION['success_message'] = "Vendor {$data['vendor_name']} updated.";
            $this->redirect('procurement/vendors');
        } catch (\Throwable $e) {
            error_log('[vendors] update failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The vendor could not be saved.';
            $this->redirect("procurement/vendors/{$vendorId}/edit");
        }
    }

    /**
     * Delete a vendor (only if no purchase orders exist)
     */
    public function destroy(int $vendorId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            if ($this->service->deleteVendor($vendorId)) {
                $_SESSION['success_message'] = 'Vendor deleted.';
            } else {
                $_SESSION['error_message'] = 'That vendor no longer exists.';
            }
        } catch (\RuntimeException $e) {
            // Has purchase orders
            $_SESSION['error_message'] = $e->getMessage() . ' Set the vendor to Inactive instead.';
        } catch (\Throwable $e) {
            error_log('[vendors] delete failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The vendor could not be deleted.';
        }

        $this->redirect('procurement/vendors');
    }

    /**
     * Import vendors from Excel file
     */
    public function import(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $file = $_FILES['excel_file'] ?? null;
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $this->importResult(false, 'No file uploaded.', 400);
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $this->importResult(false, 'The file did not upload completely. Please try again.', 400);
        } elseif (!in_array($extension, ['xlsx', 'xls'], true)) {
            $this->importResult(false, 'Please upload a valid Excel file (.xlsx or .xls).', 400);
        } else {
            try {
                $result = $this->service->importVendors($file['tmp_name']);
                $this->importResult(true, "Import complete. Added: {$result['imported']}, updated: {$result['updated']}.");
            } catch (\RuntimeException $e) {
                // Problems with the file's rows; nothing was saved
                $this->importResult(false, $e->getMessage() . ' Nothing was imported.', 422);
            } catch (\Throwable $e) {
                error_log('[vendors] import failed: ' . $e->getMessage());
                $this->importResult(false, 'The import failed; nothing was imported.', 500);
            }
        }
    }

    /** The import dialog posts a plain form: report on the list page (JSON for scripts). */
    private function importResult(bool $ok, string $message, int $status = 200): void
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json') || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            $this->json(['success' => $ok, 'message' => $message], $status);
            return;
        }
        $_SESSION[$ok ? 'success_message' : 'error_message'] = $message;
        $this->redirect('procurement/vendors');
    }

    /** Why $data cannot be saved (a status the table does not take, a code in use), or null */
    private function vendorProblem(array $data, ?int $vendorId = null): ?string
    {
        if (!in_array($data['status'] ?? 'active', ['active', 'inactive', 'blacklisted'], true)) {
            return 'Status must be Active, Inactive or Blacklisted.';
        }
        $where = ['vendor_code' => trim((string) $data['vendor_code'])];
        if ($vendorId !== null) {
            $where['vendor_id[!]'] = $vendorId;
        }
        if ($this->db->has('vendors', $where)) {
            return "Vendor code {$where['vendor_code']} is already used by another vendor.";
        }
        return null;
    }

    /**
     * Download vendor import Excel template
     */
    public function downloadTemplate(): void
    {
        $this->requireAuth();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Vendors Template');

        $headers = [
            'Vendor Code (Required)',
            'Vendor Name (Required)',
            'Company Name',
            'Category',
            'Contact Person',
            'Email',
            'Phone',
            'Address',
            'City',
            'Province',
            'Postal Code',
            'Country',
            'Payment Terms',
            'Lead Time (Days)',
            'Tax ID',
            'Status (active/inactive/blacklisted)'
        ];

        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }

        $headerRange = 'A1:P1';
        $styleArray = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4A6FDC'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ]
        ];
        $sheet->getStyle($headerRange)->applyFromArray($styleArray);

        $exampleRow = [
            'VND-001', 'Acme Fabrics Inc.', 'Acme Fabrics LLC', 'Fabric',
            'John Smith', 'john@acmefabrics.com', '+123456789',
            '123 Industrial Way, Sector 4', 'Dhaka', 'Dhaka Division', '1207',
            'Bangladesh', 'Net 30', '15', 'TX-9876543', 'active'
        ];

        foreach ($exampleRow as $colIndex => $value) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '2', $value);
        }

        foreach (range(1, 16) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="vendors_import_template.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
}
