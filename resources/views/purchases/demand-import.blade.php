@extends('layouts.app')
@section('title', 'Import hospital sheet')

@section('content')
<x-page-header title="Import hospital demand sheet" subtitle="Upload the sheet as CSV. You see a check first, and nothing is saved until you confirm.">
    <a href="{{ route('demand-lists.show', $list) }}" class="btn btn-outline">Back to {{ $list->title }}</a>
</x-page-header>

@if (session('error'))
    <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('demand-lists.import.store', $list) }}" enctype="multipart/form-data" class="card card-body mb-4">
    @csrf
    <label for="sheet" class="label">Demand sheet (CSV)</label>
    <div class="flex flex-wrap items-center gap-3">
        <input id="sheet" type="file" name="file" accept=".csv,text/csv" required class="input max-w-md">
        <button type="submit" class="btn btn-primary">Check file</button>
        <a href="{{ route('demand-lists.import.template', $list) }}" class="btn btn-outline">Download CSV template</a>
    </div>
    <p class="hint">Needed columns: <strong>Trade Name</strong> and <strong>Required Unit Qty</strong>. Optional: <strong>Required Pack Qty</strong>. S.No is ignored. In Excel use Save As &gt; CSV (Comma delimited).</p>
    @error('file')<p class="field-error">{{ $message }}</p>@enderror
</form>

@if ($preview)
    @php
        $blocked = count($preview['errors']) > 0;
        $grand = array_sum(array_column($preview['matched'], 'line'));
    @endphp

    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Ready to import</p>
            <p class="mt-1 text-2xl font-semibold text-navy-800">{{ count($preview['matched']) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Not in product list</p>
            <p class="mt-1 text-2xl font-semibold {{ count($preview['unmatched']) ? 'text-amber-700' : 'text-navy-800' }}">{{ count($preview['unmatched']) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Problems to fix</p>
            <p class="mt-1 text-2xl font-semibold {{ $blocked ? 'text-rose-700' : 'text-navy-800' }}">{{ count($preview['errors']) }}</p>
        </div>
    </div>

    @if ($blocked)
        <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-semibold">Nothing can be imported until these are fixed:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($preview['errors'] as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($preview['unmatched'])
        <div class="card mb-4 overflow-hidden">
            <div class="border-b border-amber-200 bg-amber-50 p-4">
                <h2 class="text-base font-semibold text-amber-900">Not found in the product list (will not be imported)</h2>
                <p class="mt-1 text-sm text-amber-800">These are only reported. They are not created. Add them on the Products screen if needed, then upload the sheet again.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th class="num">Row</th>
                            <th>Name in sheet</th>
                            <th class="num">Unit qty</th>
                            <th class="num">Pack qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['unmatched'] as $u)
                            <tr>
                                <td class="num">{{ $u['row'] }}</td>
                                <td>{{ $u['name'] }}</td>
                                <td class="num">{{ $u['qty'] }}</td>
                                <td class="num">{{ $u['pack'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($preview['matched'])
        <div class="card mb-4 overflow-hidden">
            <div class="border-b border-slate-200 p-4">
                <h2 class="text-base font-semibold text-navy-900">Ready to import</h2>
                <p class="mt-1 text-sm text-slate-500">The quantities below replace what the list has now for these products. Other products on the list stay as they are.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th class="num">Row</th>
                            <th>Product</th>
                            <th class="num">Unit qty (list now → new)</th>
                            <th class="num">Pack qty</th>
                            <th class="num">Current cost (Rs)</th>
                            <th class="num">Line total (Rs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['matched'] as $m)
                            <tr>
                                <td class="num">{{ $m['row'] }}</td>
                                <td>
                                    <div class="font-medium text-navy-800">{{ $m['name'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $m['sku'] }}</div>
                                </td>
                                <td class="num">{{ $m['old'] ?? '—' }} → {{ $m['qty'] }}</td>
                                <td class="num">{{ $m['pack'] ?? '—' }}</td>
                                <td class="num">{{ number_format($m['cost'], 2) }}</td>
                                <td class="num font-medium">{{ number_format($m['line'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4">
                <p class="text-sm font-semibold text-navy-800">Estimated total at current cost: Rs {{ number_format($grand, 2) }}</p>
                <form method="POST" action="{{ route('demand-lists.import.commit', $list) }}">
                    @csrf
                    <button type="submit" class="btn btn-gold" @disabled($blocked)>Import {{ count($preview['matched']) }} product(s)</button>
                </form>
            </div>
        </div>
    @elseif (! $blocked)
        <p class="text-sm text-slate-600">None of the names in this sheet match a product in the list, so there is nothing to import.</p>
    @endif
@endif
@endsection
