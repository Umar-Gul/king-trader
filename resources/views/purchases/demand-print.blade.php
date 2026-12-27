<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $list->title }} | Demand list</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 24px; font-family: Arial, Helvetica, sans-serif; color: #0f172a; background: #f1f5f9; font-size: 13px; }
    .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 28px 32px; border: 1px solid #e2e8f0; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #0f172a; padding-bottom: 12px; }
    .brand { font-size: 18px; font-weight: 700; }
    .doc { text-align: right; }
    .doc h1 { margin: 0 0 4px; font-size: 16px; letter-spacing: .06em; text-transform: uppercase; }
    .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px 16px; margin: 14px 0; }
    .meta span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }
    .meta strong { font-size: 13px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #94a3b8; padding: 6px 7px; vertical-align: top; }
    th { background: #e2e8f0; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; text-align: left; }
    .num { text-align: right; white-space: nowrap; }
    .c { text-align: center; }
    .sku { font-size: 10px; color: #64748b; }
    .total td { font-weight: 700; background: #f8fafc; }
    .note { margin-top: 10px; font-size: 11px; color: #64748b; }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 48px; }
    .sign div { border-top: 1px solid #0f172a; padding-top: 6px; font-size: 12px; }
    .toolbar { max-width: 900px; margin: 0 auto 12px; text-align: right; }
    .toolbar button { padding: 8px 14px; font-size: 13px; cursor: pointer; background: #0f172a; color: #fff; border: 0; border-radius: 6px; }
    .empty { text-align: center; color: #64748b; padding: 24px; }
    @media print {
        body { background: #fff; padding: 0; }
        .sheet { border: 0; padding: 0; max-width: none; }
        .toolbar { display: none; }
        @page { size: A4; margin: 12mm; }
        tr { page-break-inside: avoid; }
    }
</style>
</head>
<body>
@php $grand = 0; @endphp

<div class="toolbar"><button type="button" onclick="window.print()">Print or save as PDF</button></div>

<div class="sheet">
    <div class="head">
        <div class="brand">King Trader Surgical Supplier</div>
        <div class="doc">
            <h1>Demand list</h1>
            <div>Ref: DL-{{ str_pad((string) $list->id, 5, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    <div class="meta">
        <div><span>List</span><strong>{{ $list->title }}</strong></div>
        <div><span>Date</span><strong>{{ now()->format('d M Y') }}</strong></div>
        <div><span>Products</span><strong>{{ $items->count() }}</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="c" style="width: 48px;">S.No</th>
                <th>Trade name</th>
                <th>Unit</th>
                <th class="num">Required unit qty</th>
                <th class="num">Required pack qty</th>
                <th class="num">Last paid (Rs)</th>
                <th class="num">Current cost (Rs)</th>
                <th class="num">Line total (Rs)</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($items as $n => $item)
            @php
                $p = $item->product;
                $cost = (float) $p->purchase_price;
                $line = \App\Services\DemandPricing::lineTotal($item->quantity, $item->pack_qty, $cost);
                $grand += $line;
            @endphp
            <tr>
                <td class="c">{{ $n + 1 }}</td>
                <td>
                    {{ $p->name }}
                    @if ($p->sku)<div class="sku">{{ $p->sku }}</div>@endif
                </td>
                <td>{{ $p->unit }}</td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ $item->pack_qty ?? '—' }}</td>
                <td class="num">{{ isset($lastPaid[$p->id]) ? number_format($lastPaid[$p->id], 2) : 'New' }}</td>
                <td class="num">{{ number_format($cost, 2) }}</td>
                <td class="num">{{ number_format($line, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">No products on this list yet.</td></tr>
        @endforelse
        </tbody>
        @if ($items->isNotEmpty())
        <tfoot>
            <tr class="total">
                <td colspan="7" class="num">Estimated total at current cost</td>
                <td class="num">{{ number_format($grand, 2) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>

    <p class="note">Current cost is the purchase price in the product list. Last paid is the price on the most recent posted purchase. "New" means the product has not been bought before.</p>

    <div class="sign">
        <div>Prepared by</div>
        <div>Approved by</div>
    </div>
</div>
</body>
</html>
