@php
    $biz = \App\Models\Setting::business();
    $cur = config('kingtrader.currency');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $sale->invoice_no }} | {{ $biz['name'] }}</title>
<style>
    @page { size: A4; margin: 0; }
    html, body { margin: 0; background: #e9ecef; }
    .toolbar { display: flex; gap: 8px; justify-content: center; padding: 12px; font-family: "Segoe UI", Arial, sans-serif; }
    .toolbar a, .toolbar button { border: 1px solid #0f1f4b; background: #fff; color: #0f1f4b; padding: 8px 16px; border-radius: 6px; font: 600 13px "Segoe UI", Arial, sans-serif; text-decoration: none; cursor: pointer; }
    .toolbar button { background: #b36b00; border-color: #b36b00; color: #fff; }

    .page { position: relative; container-type: inline-size; width: min(100%, 1086px); margin: 0 auto; background: #f7f8f7; font-family: "Open Sans", "Noto Sans", "Segoe UI", Arial, sans-serif; color: #0f1f4b; }
    .page img { display: block; width: 100%; height: auto; }
    .hdr { margin: 0; }

    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 2.2cqw; margin: 2cqw 4.88cqw 0; }
    .box { position: relative; background: #fff; border: .1cqw solid #e8c46a; border-radius: .6cqw; padding: 1.6cqw 2cqw; font-size: 1.35cqw; min-height: 9cqw; }
    .box h2 { margin: 0 0 .8cqw; font-size: 2.6cqw; font-weight: 800; letter-spacing: .1cqw; color: #0f1f4b; }
    .box .kv { display: grid; grid-template-columns: 9cqw 1fr; row-gap: .35cqw; }
    .box .kv b { font-weight: 600; color: #0f1f4b; }
    .tag { display: inline-block; background: linear-gradient(90deg, #b36b00, #e2a93b); color: #fff; font-weight: 700; font-size: 1.2cqw; letter-spacing: .15cqw; padding: .5cqw 2.2cqw; border-radius: .6cqw .6cqw 0 0; margin: -1.6cqw 0 1cqw -2cqw; }
    .name { margin: 0; font-size: 1.8cqw; font-weight: 700; }
    .sub { margin: .3cqw 0 0; font-size: 1.35cqw; color: #334155; }

    .card { margin: 2cqw 4.88cqw 0; border-radius: .6cqw .6cqw 0 0; overflow: hidden; background: #fbfcfd; border: .1cqw solid #e2e8f0; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 1.29cqw; }
    col.a { width: 8%; } col.b { width: 46%; } col.c { width: 12%; } col.d { width: 17%; } col.e { width: 17%; }
    thead th { background: #0f1f4b; color: #f5c96b; font-weight: 700; font-size: 1.3cqw; padding: 1.1cqw .8cqw; text-align: center; border-left: .09cqw solid #22386e; }
    thead th:first-child { border-left: 0; }
    thead th.l { text-align: left; padding-left: 2.35cqw; }
    td { height: 1.858cqw; padding: 0 .8cqw; line-height: 1.1; border-left: .09cqw solid #d5dde8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    td:first-child { border-left: 0; }
    tbody tr:nth-child(even) td { background: #edf2f8; }
    td.c { text-align: center; }
    td.n { padding-left: 2.35cqw; }
    td.r { text-align: right; padding-right: 2.2cqw; font-variant-numeric: tabular-nums; }

    .foot { display: grid; grid-template-columns: 1fr 1.05fr; gap: 2cqw; margin: 2.2cqw 4.88cqw 0; align-items: stretch; }
    .notes { background: #fff; border: .1cqw solid #e8c46a; border-radius: .6cqw; padding: 1.6cqw 2cqw; font-size: 1.35cqw; align-self: start; }
    .notes h3 { margin: 0 0 .8cqw; font-size: 1.6cqw; font-weight: 800; color: #b36b00; }
    .notes ul { margin: 0; padding-left: 2cqw; color: #0f1f4b; }
    .notes li { margin: .3cqw 0; }
    .note-extra { margin-top: 1cqw; color: #334155; }

    .totals { position: relative; border-radius: .6cqw; overflow: hidden; background: #0f1f4b; color: #fff; font-size: 1.35cqw; }
    .totals .row { display: flex; justify-content: space-between; align-items: center; gap: 2cqw; padding: 1.2cqw 2.2cqw; }
    .totals .row b { font-size: 2cqw; font-weight: 800; font-variant-numeric: tabular-nums; }
    .totals .row span { font-weight: 600; letter-spacing: .1cqw; }
    .totals .due { background: linear-gradient(90deg, #e9c25f, #f6d98a); color: #0f1f4b; }
    .totals .due b { font-size: 2.1cqw; }
    .totals .meta-line { display: flex; justify-content: space-between; padding: .6cqw 2.2cqw; background: #f1f5f9; color: #334155; font-size: 1.2cqw; }

    .stamp { position: absolute; top: 34cqw; left: 16cqw; transform: rotate(-24deg); font: 700 6cqw Arial, sans-serif; color: rgba(185,28,28,.18); border: .5cqw solid rgba(185,28,28,.18); padding: .4cqw 2.4cqw; pointer-events: none; }
    .footer-band { margin-top: 3cqw; }

    @media print {
        html, body { background: #fff; }
        .toolbar { display: none !important; }
        .page { width: 100%; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('sales.show', $sale) }}">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>

<div class="page">
    @if ($sale->isVoid())<div class="stamp">CANCELLED</div>@endif

    <img class="hdr" src="{{ asset('images/invoice/header.jpg') }}" alt="{{ $biz['name'] }} header">

    <div class="meta">
        <div class="box">
            <h2>INVOICE</h2>
            <div class="kv">
                <b>Invoice No</b><span>{{ $sale->invoice_no }}</span>
                <b>Date</b><span>{{ $sale->invoice_date->format('d M Y') }}</span>
                @if ($sale->due_date)<b>Due date</b><span>{{ $sale->due_date->format('d M Y') }}</span>@endif
            </div>
        </div>
        <div class="box">
            <span class="tag">BILL TO</span>
            <p class="name">{{ $sale->customer->name }}</p>
            @if ($sale->customer->address)<p class="sub">{{ $sale->customer->address }}</p>@endif
            @if ($sale->customer->city)<p class="sub">{{ $sale->customer->city }}</p>@endif
            @if ($sale->customer->phone)<p class="sub">Tel: {{ $sale->customer->phone }}</p>@endif
        </div>
    </div>

    <div class="card">
        <table>
            <colgroup><col class="a"><col class="b"><col class="c"><col class="d"><col class="e"></colgroup>
            <thead>
                <tr><th>S.#</th><th class="l">Description</th><th>Qty</th><th>Unit Price ({{ $cur }})</th><th>Total ({{ $cur }})</th></tr>
            </thead>
            <tbody>
            @foreach ($sale->items as $i => $item)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td class="n">{{ $item->product->name }}@if ((float) $item->discount_pct > 0) <small>(-{{ rtrim(rtrim(number_format($item->discount_pct, 2), '0'), '.') }}%)</small>@endif</td>
                    <td class="c">{{ number_format($item->quantity) }}</td>
                    <td class="r">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="r">{{ number_format($item->total, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="foot">
        <div class="notes">
            <h3>NOTES</h3>
            <ul>
                <li>All prices are in {{ $cur }}.</li>
                <li>Goods once sold will not be returned.</li>
            </ul>
            @if ($sale->notes)<p class="note-extra"><strong>Note:</strong> {{ $sale->notes }}</p>@endif
        </div>
        <div class="totals">
            <div class="row"><span>SUBTOTAL</span><b>{{ number_format($sale->subtotal, 2) }}</b></div>
            @if ((float) $sale->discount > 0)
                <div class="meta-line"><span>Discount</span><span>- {{ number_format($sale->discount, 2) }}</span></div>
            @endif
            @if ((float) $sale->returned > 0)
                <div class="meta-line"><span>Returns credited</span><span>- {{ number_format($sale->returned, 2) }}</span></div>
            @endif
            <div class="row due"><span>TOTAL DUE</span><b>{{ $cur }} {{ number_format($sale->total, 2) }}</b></div>
            <div class="meta-line"><span>Paid</span><span>{{ number_format($sale->paid, 2) }}</span></div>
            <div class="meta-line"><span>Balance due on this invoice</span><span>{{ number_format(max($sale->due, 0), 2) }}</span></div>
        </div>
    </div>

    <img class="footer-band" src="{{ asset('images/invoice/footer.jpg') }}" alt="Phone, thank you note and address">
</div>
</body>
</html>
