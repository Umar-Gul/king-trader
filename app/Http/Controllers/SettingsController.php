<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['biz' => Setting::business()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:80'],
            'business_email' => ['nullable', 'email', 'max:150'],
            'business_tax_no' => ['nullable', 'string', 'max:60'],
            'invoice_terms' => ['nullable', 'string', 'max:600'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return redirect()->route('settings.edit')->with('success', 'Business information saved. New invoices will use it.');
    }
}
