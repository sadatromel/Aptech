<?php

declare(strict_types=1);

namespace App\Models\MasterLibrary;

use Core\Model;

class Bank extends Model
{
    protected string $table = 'bank_information';
    protected string $primaryKey = 'bank_id';
    
    // Must match the columns of bank_information: keys not listed here are
    // dropped on save, and listed keys that are not columns make the INSERT fail.
    protected array $fillable = [
        'bank_name',
        'account_number',
        'branch_name',
        'swift_code',
        'address',
        'contact_person',
        'phone',
        'email',
        'status',
        'created_at',
        'updated_at'
    ];
}
