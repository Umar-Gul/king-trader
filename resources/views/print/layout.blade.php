@php $biz = \App\Models\Setting::business(); $cur = config('kingtrader.currency'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | {{ $biz['name'] }}</title>
<style>
    @page { size: A4; margin: 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e8ecf3; color: #14213d; font: 12px/1.45 'Segoe UI', Arial, sans-serif; }
    .toolbar { display: flex; gap: 8px; justify-content: center; padding: 12px; }
    .toolbar a, .toolbar button { border: 1px solid #0a1c38; background: #fff; color: #0a1c38; padding: 8px 16px; border-radius: 6px; font: 600 13px 'Segoe UI', Arial, sans-serif; text-decoration: none; cursor: pointer; }
    .toolbar button { background: #c9a227; border-color: #c9a227; }
    .sheet { position: relative; width: 210mm; min-height: 277mm; margin: 0 auto 24px; padding: 12mm; background: #fff; box-shadow: 0 2px 12px rgba(10,28,56,.15); }
    .head { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 12px; border-bottom: 3px solid #c9a227; }
    .brand { display: flex; gap: 12px; align-items: center; }
    .logo { width: 46px; height: 46px; border-radius: 6px; background: #0a1c38; color: #ebcc55; font: 700 20px Arial, sans-serif; display: flex; align-items: center; justify-content: center; }
    .brand h1 { margin: 0; font-size: 19px; color: #0a1c38; }
    .brand p, .doc p { margin: 1px 0; color: #475569; }
    .doc { text-align: right; }
    .doc h2 { margin: 0 0 4px; font-size: 21px; letter-spacing: .5px; color: #0a1c38; }
    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 14px 0; }
    .box { border: 1px solid #d5dbe7; border-radius: 6px; padding: 8px 10px; }
    .box h3 { margin: 0 0 4px; font-size: 11px; color: #64748b; font-weight: 600; }
    .box p { margin: 1px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 4px; }
    th { background: #0a1c38; color: #f3e08e; text-align: left; padding: 6px 8px; font-size: 11px; }
    td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .r { text-align: right; font-variant-numeric: tabular-nums; }
    .totals { margin: 12px 0 0 auto; width: 280px; }
    .totals div { display: flex; justify-content: space-between; padding: 4px 8px; }
    .totals .grand { background: #0a1c38; color: #fff; font-weight: 700; font-size: 14px; border-radius: 4px; margin: 4px 0; }
    .totals .due { font-weight: 700; color: #b91c1c; }
    .note { margin-top: 14px; color: #475569; }
    .sign { position: absolute; left: 12mm; right: 12mm; bottom: 12mm; }
    .sign .row { display: flex; justify-content: space-between; gap: 24px; margin-top: 26px; }
    .sign .row span { flex: 1; border-top: 1px solid #14213d; padding-top: 4px; text-align: center; color: #475569; }
    .terms { font-size: 10.5px; color: #64748b; }
    .stamp { position: absolute; top: 90mm; left: 40mm; transform: rotate(-24deg); font: 700 64px Arial, sans-serif; color: rgba(185,28,28,.18); border: 6px solid rgba(185,28,28,.18); padding: 4px 24px; pointer-events: none; }
    @media print { body { background: #fff; } .no-print { display: none !important; } .sheet { margin: 0; box-shadow: none; width: auto; min-height: 0; height: 275mm; padding: 0; } .sign { left: 0; right: 0; bottom: 0; } }
</style>
</head>
<body>
<div class="toolbar no-print">
    <a href="@yield('back')">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>
<div class="sheet">
    @yield('stamp')
    <div class="head">
        <div class="brand">
            <div class="logo">KT</div>
            <div>
                <h1>{{ $biz['name'] }}</h1>
                @if ($biz['address'])<p>{{ $biz['address'] }}</p>@endif
                <p>@if ($biz['phone']) Tel: {{ $biz['phone'] }} @endif @if ($biz['email']) &nbsp; {{ $biz['email'] }} @endif</p>
                @if ($biz['tax_no'])<p>NTN / Tax no: {{ $biz['tax_no'] }}</p>@endif
            </div>
        </div>
        <div class="doc">
            <h2>@yield('doc_title')</h2>
            @yield('doc_meta')
        </div>
    </div>

    @yield('body')

    <div class="sign">
        <p class="terms">{{ $biz['terms'] }}</p>
        <div class="row"><span>Prepared by</span><span>Received by</span><span>Authorised signature</span></div>
    </div>
</div>
</body>
</html>
