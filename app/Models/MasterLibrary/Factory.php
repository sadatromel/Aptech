<?php

declare(strict_types=1);

namespace App\Models\MasterLibrary;

use Core\Model;

class Factory extends Model
{
    protected string $table = 'factories';
    protected string $primaryKey = 'factory_id';
    
    // Must match the columns of factories: keys not listed here are dropped on
    // save, and listed keys that are not columns make the INSERT fail.
    protected array $fillable = [
        'factory_code',
        'factory_name',
        'address',
        'city',
        'country',
        'status',
        'created_at'
    ];
}
