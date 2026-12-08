<?php

namespace App\Http\Controllers;

use App\Models\Customer;

class CustomerController extends PartyController
{
    protected function model(): string
    {
        return Customer::class;
    }

    protected function type(): string
    {
        return 'customer';
    }

    protected function extraRules(): array
    {
        return ['credit_limit' => ['required', 'numeric', 'min:0', 'max:99999999999']];
    }
}
