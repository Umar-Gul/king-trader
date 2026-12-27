<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order ? 'Order list' : 'Price list' }} | King Trader Surgical Supplier</title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 12px/1.4 'Segoe UI', Arial, sans-serif; color: #14213d; background: #fff; }
        .toolbar { padding: 12px; text-align: center; }
        .toolbar button { background: #c9a227; border: 1px solid #c9a227; color: #0a1c38; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .head { border-bottom: 3px solid #c9a227; padding-bottom: 8px; margin-bottom: 10px; }
        .head h1 { margin: 0; font-size: 18px; color: #0a1c38; }
        .head h2 { margin: 2px 0 0; font-size: 14px; color: #0a1c38; font-weight: 600; }
        .sub { color: #475569; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0a1c38; color: #f3e08e; text-align: left; padding: 6px 8px; font-size: 11px; }
        td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: middle; }
        .r { text-align: right; font-variant-numeric: tabular-nums; }
        .order-cell { width: 90px; border-bottom: 1px solid #14213d; }
        .empty { text-align: center; color: #64748b; padding: 24px; }
        @media print {
            .no-print { display: none !important; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <button type="button" onclick="window.print()">Print</button>
</div>

<div class="head">
    <h1>King Trader Surgical Supplier</h1>
    <h2>{{ $order ? 'Order list' : 'Price list' }}</h2>
    <div class="sub">
        Printed {{ now()->format('d M Y, H:i') }}
        @if ($filters['q'] !== '') · Search: {{ $filters['q'] }} @endif
        @if ($order) · Products out of stock or at or below their alert level @endif
    </div>
</div>

<table>
    <thead>
        <tr>
            <th style="width:50px">S.No</th>
            <th>Product</th>
            <th>Unit</th>
            <th class="r">Wholesale price (Rs)</th>
            <th class="r">Current stock</th>
            <th class="r">Order qty</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($rows as $i => $p)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>
                {{ $p->name }}
                @if ($p->sku) <br><small style="color:#64748b">{{ $p->sku }}</small> @endif
            </td>
            <td>{{ $p->unit }}</td>
            <td class="r">{{ number_format((float) $p->wholesale_price, 2) }}</td>
            <td class="r">{{ number_format((int) ($p->batches_sum_quantity ?? 0)) }}</td>
            <td class="order-cell"></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Nothing to show for these filters.</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
