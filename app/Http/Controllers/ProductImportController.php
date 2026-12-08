<?php

namespace App\Http\Controllers;

use App\Services\ProductImportService;
use Illuminate\Http\Request;

class ProductImportController extends Controller
{
    public function index()
    {
        return view('products.import', ['result' => session('import_result')]);
    }

    public function store(Request $request, ProductImportService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [
            'file.mimes' => 'Upload a .csv file. In Excel use Save As > CSV (Comma delimited).',
        ]);

        $result = $service->import($request->file('file')->getRealPath());

        if ($result['errors']) {
            return redirect()->route('products.import')->with('import_result', $result)
                ->with('error', 'Nothing was imported. Fix the rows listed below and upload the file again.');
        }

        return redirect()->route('products.import')->with('import_result', $result)
            ->with('success', $result['created'] . ' product(s) imported' . ($result['stocked'] ? ", {$result['stocked']} with opening stock." : '.'));
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ProductImportService::COLUMNS);
            fputcsv($out, ['Paracetamol 500mg', '', 'Medicines', 'Box', '100', '120', '20', 'yes', 'Example Pharma', '50', 'B-001', now()->addYear()->toDateString(), 'Delete this example row']);
            fclose($out);
        }, 'king-trader-products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
