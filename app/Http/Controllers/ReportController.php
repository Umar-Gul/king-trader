<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index()
    {
        $groups = collect(ReportService::REPORTS)->map(fn ($r, $key) => $r + ['key' => $key])->groupBy('group');

        return view('reports.index', ['groups' => $groups]);
    }

    public function show(Request $request, string $report, ReportService $service)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'customer' => ['nullable', 'integer', 'exists:customers,id'],
            'supplier' => ['nullable', 'integer', 'exists:suppliers,id'],
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'in_stock' => ['nullable', 'boolean'],
        ]);

        $data = $service->run($report, $filters);

        if ($request->query('export') === 'csv') {
            return $this->csv($data);
        }

        return view('reports.show', [
            'report' => $data,
            'from' => $filters['from'] ?? today()->startOfMonth()->toDateString(),
            'to' => $filters['to'] ?? today()->toDateString(),
            'categories' => in_array('category', $data['filters']) ? Category::orderBy('name')->get() : collect(),
            'customers' => in_array('customer', $data['filters']) ? Customer::orderBy('name')->get() : collect(),
            'suppliers' => in_array('supplier', $data['filters']) ? Supplier::orderBy('name')->get() : collect(),
        ]);
    }

    private function csv(array $data): StreamedResponse
    {
        $name = $data['key'] . '-' . today()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 correctly
            fputcsv($out, array_column($data['columns'], 'label'));

            foreach ($data['rows'] as $row) {
                fputcsv($out, array_map(fn ($col) => $this->cell($col, $row[$col['key']] ?? null), $data['columns']));
            }

            if ($data['totals']) {
                fputcsv($out, array_map(fn ($col, $i) => $i === 0 ? 'Total' : (isset($data['totals'][$col['key']]) ? number_format($data['totals'][$col['key']], 2, '.', '') : ''), $data['columns'], array_keys($data['columns'])));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function cell(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($col['type']) {
            'money' => number_format((float) $value, 2, '.', ''),
            'int' => (string) (int) $value,
            'pct' => number_format((float) $value, 1, '.', ''),
            'date' => substr((string) $value, 0, 10),
            // Guard against spreadsheet formula injection from user-entered text.
            default => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" . $value : (string) $value,
        };
    }
}
