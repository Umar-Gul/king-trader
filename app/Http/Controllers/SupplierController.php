<?php

namespace App\Http\Controllers;

use App\Models\Supplier;

class SupplierController extends PartyController
{
    protected function model(): string
    {
        return Supplier::class;
    }

    protected function type(): string
    {
        return 'supplier';
    }
}
