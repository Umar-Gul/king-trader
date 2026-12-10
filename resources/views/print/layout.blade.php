@php $biz = \App\Models\Setting::business(); $cur = config('kingtrader.currency'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | {{ $biz['name'] }}</title>
<style>
    @page { size: A4; margin: 0; }
    html, body { margin: 0; background: #e9ecef; }
    .toolbar { display: flex; gap: 8px; justify-content: center; padding: 12px; font-family: "Segoe UI", Arial, sans-serif; }
    .toolbar a, .toolbar button { border: 1px solid #0f1f4b; background: #fff; color: #0f1f4b; padding: 8px 16px; border-radius: 6px; font: 600 13px "Segoe UI", Arial, sans-serif; text-decoration: none; cursor: pointer; }
    .toolbar button { background: #b36b00; border-color: #b36b00; color: #fff; }

    /* A4 sheet: the design is drawn at 1086px wide; every size below is relative to the sheet width */
    .page { position: relative; container-type: inline-size; width: min(100%, 1086px); aspect-ratio: 2172 / 2510; margin: 0 auto; background: #f7f8f7; font-family: "Open Sans", "Noto Sans", "Segoe UI", Arial, sans-serif; color: #0f1f4b; display: flex; flex-direction: column; }
    .page .hdr { display: block; width: 100%; height: auto; flex: none; }
    .page .footer-band { display: block; width: 100%; height: auto; margin-top: auto; flex: none; }

    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 2.2cqw; margin: 2cqw 4.88cqw 0; }
    .box { position: relative; background: #fff; border: .1cqw solid #e8c46a; border-radius: .6cqw; padding: 2cqw 2.2cqw; font-size: 1.6cqw; min-height: 12cqw; }
    .box h2 { margin: 0 0 1.2cqw; font-size: 3cqw; font-weight: 800; letter-spacing: .1cqw; color: #0f1f4b; }
    .box .kv { display: grid; grid-template-columns: 11cqw 1fr; row-gap: .9cqw; }
    .box .kv b { font-weight: 600; color: #0f1f4b; }
    .box p { margin: .3cqw 0 0; }
    .tag { display: inline-block; background: linear-gradient(90deg, #b36b00, #e2a93b); color: #fff; font-weight: 700; font-size: 1.2cqw; letter-spacing: .15cqw; padding: .5cqw 2.2cqw; border-radius: .6cqw .6cqw 0 0; margin: -1.6cqw 0 1cqw -2cqw; }
    .name { margin: 0; font-size: 2.1cqw; font-weight: 700; }
    .sub { margin: .3cqw 0 0; font-size: 1.35cqw; color: #334155; }

    .card { margin: 2cqw 4.88cqw 0; border-radius: .6cqw .6cqw 0 0; overflow: hidden; background: #fbfcfd; border: .1cqw solid #e2e8f0; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 1.5cqw; }
    col.a { width: 8%; } col.b { width: 46%; } col.c { width: 12%; } col.d { width: 17%; } col.e { width: 17%; }
    thead th { background: #0f1f4b; color: #f5c96b; font-weight: 700; font-size: 1.3cqw; padding: 1.1cqw .8cqw; text-align: center; border-left: .09cqw solid #22386e; }
    thead th:first-child { border-left: 0; }
    thead th.l { text-align: left; padding-left: 2.35cqw; }
    td { height: 3.05cqw; padding: 0 .8cqw; line-height: 1.1; border-left: .09cqw solid #d5dde8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    td:first-child { border-left: 0; }
    tbody tr:nth-child(even) td { background: #edf2f8; }
    td.c { text-align: center; }
    td.n { padding-left: 2.35cqw; }
    td.r, th.r { text-align: right; padding-right: 2.2cqw; font-variant-numeric: tabular-nums; }
    td small { color: #64748b; }

    .foot { display: grid; grid-template-columns: 39fr 57fr; gap: 3.9cqw; margin: 2.2cqw 4.88cqw 0; align-items: start; }
    .notes { background: #fff; border: .1cqw solid #e8c46a; border-radius: .6cqw; padding: 1.8cqw 2.2cqw 2cqw; font-size: 1.45cqw; }
    .notes h3 { display: flex; align-items: center; gap: 1.2cqw; margin: 0 0 1.4cqw; font-size: 2.3cqw; font-weight: 800; color: #c98a1b; letter-spacing: .05cqw; }
    .notes h3 .ico svg { width: 3.4cqw; height: 3.4cqw; display: block; }
    .notes ul { margin: 0; padding-left: 2.2cqw; color: #1e3a8a; }
    .notes li { margin: .45cqw 0; }
    .note-extra { margin: 1cqw 0 0; color: #334155; }
    .notes .paylines { margin-top: 2cqw; padding-top: 1.4cqw; border-top: .1cqw solid #f0dca4; font-size: 1.35cqw; color: #334155; }
    .notes .paylines div { display: flex; justify-content: space-between; padding: .4cqw 0; }
    .notes .paylines div span:last-child { font-weight: 700; color: #0f1f4b; font-variant-numeric: tabular-nums; }

    .totals { display: flex; flex-direction: column; gap: .5cqw; font-size: 1.35cqw; }
    .totals .ico svg { width: 3.8cqw; height: 3.8cqw; display: block; flex: none; }
    .totals .row { display: flex; align-items: center; gap: 1.8cqw; padding: .3cqw 2.6cqw .3cqw 3.8cqw; background: #0f1f4b; color: #fff; clip-path: polygon(14% 0, 100% 0, 100% 100%, 0 100%); }
    .totals .row .lbl { flex: 1; font-size: 1.9cqw; white-space: nowrap; font-weight: 600; letter-spacing: .1cqw; }
    .totals .row b { font-size: 2.9cqw; font-weight: 800; font-variant-numeric: tabular-nums; }
    .totals .due { background: linear-gradient(90deg, #e6bd55, #f8dc8e); color: #0f1f4b; padding: 1.45cqw 2.6cqw 1.45cqw 3.8cqw; clip-path: polygon(14% 0, 100% 0, 100% 100%, 0 100%); }
    .totals .due .lbl { font-size: 2.4cqw; font-weight: 700; white-space: nowrap; }
    .totals .due b { font-size: 3.2cqw; font-weight: 800; }
    .totals .due .sep { display: block; width: .1cqw; height: 3.6cqw; background: rgba(15,31,75,.55); margin: 0 1.6cqw 0 .4cqw; }
    .totals .meta-line { display: flex; justify-content: space-between; padding: .6cqw 2.6cqw; background: #f1f5f9; color: #334155; font-size: 1.25cqw; }

    .note { margin: 2cqw 4.88cqw 0; color: #334155; font-size: 1.3cqw; }
    .stamp { position: absolute; top: 34cqw; left: 16cqw; transform: rotate(-24deg); font: 700 6cqw Arial, sans-serif; color: rgba(185,28,28,.18); border: .5cqw solid rgba(185,28,28,.18); padding: .4cqw 2.4cqw; pointer-events: none; z-index: 2; }

    @media print {
        html, body { background: #fff; }
        .toolbar { display: none !important; }
        .page { width: 100%; }
    }
</style>
</head>
<body>
<div class="toolbar no-print">
    <a href="@yield('back')">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>

<div class="page">
    @yield('stamp')

    <img class="hdr" src="{{ asset('images/invoice/header.jpg') }}" alt="{{ $biz['name'] }} header">

    <div class="meta">
        <div class="box">
            <h2>@yield('doc_title')</h2>
            @hasSection('doc_kv')
                <div class="kv">@yield('doc_kv')</div>
            @else
                @yield('doc_meta')
            @endif
        </div>
        @hasSection('bill_to')
            <div class="box">
                <span class="tag">@yield('bill_tag', 'BILL TO')</span>
                @yield('bill_to')
            </div>
        @endif
    </div>

    @yield('body')

    @yield('foot')

    <img class="footer-band" src="{{ asset('images/invoice/footer.jpg') }}" alt="Phone, thank you note and address">
</div>
</body>
</html>
