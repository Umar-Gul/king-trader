<?php

namespace App\Http\Controllers;

use App\Services\ProductImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImportController extends Controller
{
    public function index(ProductImportService $service)
    {
        $preview = session('preview_result');
        $token = session('product_import_token');
        if (! $preview && is_string($token) && Str::isUuid($token)) {
            $relativePath = "product-imports/{$token}.csv";
            if (Storage::disk('local')->exists($relativePath)) {
                $data = $service->preview(Storage::disk('local')->path($relativePath));
                $preview = [
                    'new_count' => count($data['clean']),
                    'duplicates' => $data['duplicates'],
                    'errors' => $data['errors'],
                    'warnings' => $data['warnings'],
                ];
            }
        }

        return view('products.import', [
            'result' => session('import_result'), 'preview' => $preview, 'previewToken' => $token,
            'purchaseLines' => session('import_purchase_lines', []),
        ]);
    }

    public function store(Request $request, ProductImportService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [
            'file.mimes' => 'Upload a .csv file. In Excel use Save As > CSV (Comma delimited).',
        ]);

        $oldToken = session('product_import_token');
        if (is_string($oldToken) && Str::isUuid($oldToken)) {
            Storage::disk('local')->delete("product-imports/{$oldToken}.csv");
        }
        $request->session()->forget('product_import_token');

        $token = (string) Str::uuid();
        $relativePath = $request->file('file')->storeAs('product-imports', "{$token}.csv", 'local');
        if (! $relativePath) {
            return back()->with('error', 'The uploaded file could not be saved for review. Try again.');
        }

        $preview = $service->preview(Storage::disk('local')->path($relativePath));
        $summary = [
            'new_count' => count($preview['clean']),
            'duplicates' => $preview['duplicates'],
            'errors' => $preview['errors'],
            'warnings' => $preview['warnings'],
        ];

        if ($preview['errors']) {
            Storage::disk('local')->delete($relativePath);

            return redirect()->route('products.import')->with('preview_result', $summary);
        }

        $request->session()->put('product_import_token', $token);

        return redirect()->route('products.import');
    }

    public function commit(Request $request, ProductImportService $service)
    {
        $token = (string) $request->input('token');
        if (! Str::isUuid($token) || ! hash_equals((string) session('product_import_token'), $token)) {
            return redirect()->route('products.import')->with('error', 'This import preview has expired. Upload the CSV again.');
        }

        $relativePath = "product-imports/{$token}.csv";
        if (! Storage::disk('local')->exists($relativePath)) {
            $request->session()->forget('product_import_token');

            return redirect()->route('products.import')->with('error', 'The reviewed CSV could not be found. Upload it again.');
        }

        $result = $service->import(Storage::disk('local')->path($relativePath));
        Storage::disk('local')->delete($relativePath);
        $request->session()->forget('product_import_token');

        if ($result['errors']) {
            return redirect()->route('products.import')->with('import_result', $result)
                ->with('error', 'Nothing was imported because the file changed or new validation problems were found. Review the rows and upload the CSV again.');
        }

        $skipped = count($result['duplicates']);
        $message = $result['created']
            ? $result['created'] . ' new product(s) imported'
            : 'No new products were added';
        if ($skipped) {
            $message .= '; ' . $skipped . ' duplicate row(s) skipped';
        }
        if ($result['purchase_lines']) {
            $request->session()->put('import_purchase_lines', $result['purchase_lines']);
            $message .= '; ' . count($result['purchase_lines']) . ' product(s) ready for Purchase All';
        } else {
            $request->session()->forget('import_purchase_lines');
        }
        if ($result['prices_updated']) {
            $message .= '; ' . $result['prices_updated'] . ' existing product price(s) updated';
        }

        return redirect()->route('products.import')->with('import_result', $result)
            ->with('success', $message . '.');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ProductImportService::TEMPLATE_COLUMNS);
            fputcsv($out, ['Paracetamol 500mg', '120', '100']);
            fclose($out);
        }, 'king-trader-products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
