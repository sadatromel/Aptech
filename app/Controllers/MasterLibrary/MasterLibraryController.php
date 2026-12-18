<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;

class MasterLibraryController extends BaseController
{
    public function index(): void
    {
        $this->requirePermission('view_master_library_dashboard');
        $this->view('master_library/dashboard');
    }
}
