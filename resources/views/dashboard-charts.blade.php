@php
    $cur = config('kingtrader.currency');
    $money = fn ($v) => $cur . ' ' . number_format((float) $v, 2);
    $moneyShort = fn ($v) => $cur . ' ' . number_format((float) $v, 0);
    $pctTxt = fn ($part, $whole) => $whole > 0 ? number_format($part / $whole * 100, 1) . '%' : '—';
    $short = fn ($v) => abs($v) >= 1000000 ? number_format($v / 1000000, 1) . 'M' : (abs($v) >= 1000 ? number_format($v / 1000, 0) . 'k' : number_format($v, 0));

    $trendRows = collect($trend)->values();
    $n = max(1, $trendRows->count());
    $labelEvery = $n <= 7 ? 1 : ($n <= 31 ? 5 : 15);
    $maxTrend = max(1, (float) $trendRows->max('sales'), (float) $trendRows->max('purchases'));
    $W = 960; $H = 300; $L = 60; $R = 12; $T = 14; $B = 28;
    $plotW = $W - $L - $R; $plotH = $H - $T - $B;
    $xAt = fn ($i) => $n > 1 ? $L + $i * $plotW / ($n - 1) : $L + $plotW / 2;
    $yAt = fn ($v) => $T + $plotH * (1 - $v / $maxTrend);
    $line = fn ($key) => $trendRows->map(fn ($d, $i) => round($xAt($i), 1) . ',' . round($yAt($d[$key]), 1))->implode(' ');
    $salesLine = $line('sales');
    $purchLine = $line('purchases');
    $area = $salesLine . ' ' . round($xAt($n - 1), 1) . ',' . ($T + $plotH) . ' ' . round($xAt(0), 1) . ',' . ($T + $plotH);
    $step = $n > 1 ? $plotW / ($n - 1) : $plotW;
    $totalSales = $trendRows->sum('sales');
    $totalPurch = $trendRows->sum('purchases');

    $trendTips = $trendRows->map(fn ($d) => json_encode(['title' => $d['label'], 'rows' => [
        ['Sales', $money($d['sales'])],
        ['Purchases', $money($d['purchases'])],
        ['Gross profit', $money($d['profit'])],
        ['Margin', $pctTxt($d['profit'], $d['revenue'])],
    ]]))->all();

    // Daily gross profit. The axis includes zero so losses sit below the baseline.
    $profitMax = max(0, (float) $trendRows->max('profit'));
    $profitMin = min(0, (float) $trendRows->min('profit'));
    if ($profitMax == 0.0 && $profitMin == 0.0) {
        $profitMax = 1.0;
    }
    $span = $profitMax - $profitMin;
    $yP = fn ($v) => $T + $plotH * ($profitMax - $v) / $span;
    $zeroY = round($yP(0), 1);
    $barW = max(2, min(22, $step * 0.6));
    $totRevenue = (float) $trendRows->sum('revenue');
    $totCost = (float) $trendRows->sum('cost');
    $totProfit = round($totRevenue - $totCost, 2);
    $profitTips = $trendRows->map(fn ($d) => json_encode(['title' => $d['label'], 'rows' => [
        ['Net sales', $money($d['revenue'])],
        ['Cost of goods', $money($d['cost'])],
        ['Gross profit', $money($d['profit'])],
        ['Margin', $pctTxt($d['profit'], $d['revenue'])],
    ]]))->all();

    // Stock value by category.
    $mix = collect($categoryMix)->values();
    $mixTotal = (float) $mix->sum('value');
    $palette = ['#0f1f4b', '#b36b00', '#2c6e9b', '#0f766e', '#7c3aed', '#94a3b8'];
    $segments = [];
    $acc = 0;
    foreach ($mix as $i => $m) {
        $pct = $mixTotal > 0 ? $m['value'] / $mixTotal * 100 : 0;
        $segments[] = [
            'name' => $m['name'], 'value' => $m['value'], 'pct' => $pct,
            'color' => $palette[$i % count($palette)], 'offset' => 25 - $acc,
            'tip' => json_encode(['title' => $m['name'], 'rows' => [
                ['Stock value', $moneyShort($m['value'])],
                ['Share of stock', number_format($pct, 1) . '%'],
            ]]),
        ];
        $acc += $pct;
    }

    // Top products this month.
    $topTotal = (float) collect($topProducts)->sum('amount');
    $top = collect($topProducts)->values()->map(fn ($p) => $p + [
        'tip' => json_encode(['title' => $p['name'], 'rows' => [
            ['Sales this month', $moneyShort($p['amount'])],
            ['Units sold', number_format($p['qty'])],
            ['Share of top five', $pctTxt($p['amount'], $topTotal)],
        ]]),
    ]);
    $topMax = max(1, (float) $top->max('amount'));
@endphp

<style>
    .kt-hit { fill: transparent; cursor: pointer; outline: none; transition: fill .15s ease; }
    .kt-hit:hover, .kt-hit:focus-visible { fill: rgba(15, 31, 75, .06); }
    .kt-col:hover .kt-bar, .kt-col:focus-within .kt-bar { filter: brightness(1.12); }
    .kt-seg { cursor: pointer; outline: none; transition: stroke-width .15s ease; }
    .kt-seg:hover, .kt-seg:focus-visible { stroke-width: 5; }
    .kt-row { cursor: default; outline: none; transition: background-color .15s ease; }
    .kt-row:hover, .kt-row:focus-visible { background-color: #f8fafc; }
</style>

<section aria-labelledby="charts-heading" class="mt-8 space-y-3">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 id="charts-heading" class="kt-rise text-xs font-semibold uppercase tracking-wider text-slate-500" style="--d:0ms">Trends and mix</h2>

        <nav aria-label="Chart period" class="kt-rise inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-medium" style="--d:0ms">
            @foreach ([7, 30, 90] as $p)
                <a href="{{ request()->fullUrlWithQuery(['period' => $p]) }}"
                   class="rounded-md px-3 py-1.5 transition {{ $period === $p ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-600 hover:text-navy-900' }}"
                   @if ($period === $p) aria-current="page" @endif>{{ $p }} days</a>
            @endforeach
        </nav>
    </div>

    <div class="space-y-6">
        {{-- Sales vs purchases --}}
        <div class="kt-rise card p-5" style="--d:60ms">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="card-title">Sales vs purchases</h3>
                    <p class="text-xs text-slate-500">Last {{ $period }} days</p>
                </div>
                <dl class="flex flex-wrap gap-4 text-xs">
                    <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background:#0f1f4b" aria-hidden="true"></span><dt class="text-slate-500">Sales</dt><dd class="font-semibold tabular-nums text-navy-900">{{ $moneyShort($totalSales) }}</dd></div>
                    <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background:#b36b00" aria-hidden="true"></span><dt class="text-slate-500">Purchases</dt><dd class="font-semibold tabular-nums text-navy-900">{{ $moneyShort($totalPurch) }}</dd></div>
                </dl>
            </div>

            <div class="mt-4">
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" style="display:block;width:100%;height:auto" role="img" aria-label="Line chart of daily sales and purchases for the last {{ $period }} days">
                    <defs>
                        <linearGradient id="kt-area" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0f1f4b" stop-opacity="0.18"/>
                            <stop offset="100%" stop-color="#0f1f4b" stop-opacity="0"/>
                        </linearGradient>
                    </defs>

                    @for ($k = 0; $k <= 4; $k++)
                        @php $gy = $T + $plotH * $k / 4; $gv = $maxTrend * (1 - $k / 4); @endphp
                        <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="{{ $L - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $short($gv) }}</text>
                    @endfor

                    <polygon points="{{ $area }}" fill="url(#kt-area)" class="kt-fade"/>
                    <polyline points="{{ $salesLine }}" fill="none" stroke="#0f1f4b" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" pathLength="1" class="kt-draw"/>
                    <polyline points="{{ $purchLine }}" fill="none" stroke="#b36b00" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" pathLength="1" class="kt-draw" style="animation-delay:.25s"/>

                    @foreach ($trendRows as $i => $d)
                        @if ($i % $labelEvery === 0 || $i === $n - 1)
                            <text x="{{ round($xAt($i), 1) }}" y="{{ $H - 6 }}" text-anchor="middle" font-size="11" fill="#64748b">{{ $d['label'] }}</text>
                        @endif
                        <rect class="kt-hit" x="{{ round($xAt($i) - $step / 2, 1) }}" y="{{ $T }}" width="{{ round($step, 1) }}" height="{{ $plotH }}"
                              tabindex="0" role="img" aria-label="{{ $d['label'] }}: sales {{ $money($d['sales']) }}, purchases {{ $money($d['purchases']) }}"
                              data-tip="{{ $trendTips[$i] }}"/>
                    @endforeach
                </svg>
            </div>
        </div>

        {{-- Gross profit per day --}}
        <div class="kt-rise card p-5" style="--d:180ms">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="card-title">Gross profit by day</h3>
                    <p class="text-xs text-slate-500">Last {{ $period }} days · net sales less cost of goods</p>
                </div>
                <dl class="flex flex-wrap gap-4 text-xs">
                    <div><dt class="text-slate-500">Net sales</dt><dd class="font-semibold tabular-nums text-navy-900">{{ $moneyShort($totRevenue) }}</dd></div>
                    <div><dt class="text-slate-500">Cost of goods</dt><dd class="font-semibold tabular-nums text-navy-900">{{ $moneyShort($totCost) }}</dd></div>
                    <div><dt class="text-slate-500">Gross profit</dt><dd class="font-semibold tabular-nums {{ $totProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $moneyShort($totProfit) }}</dd></div>
                    <div><dt class="text-slate-500">Margin</dt><dd class="font-semibold tabular-nums text-navy-900">{{ $pctTxt($totProfit, $totRevenue) }}</dd></div>
                </dl>
            </div>

            <div class="mt-4">
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" style="display:block;width:100%;height:auto" role="img" aria-label="Bar chart of daily gross profit for the last {{ $period }} days">
                    @for ($k = 0; $k <= 4; $k++)
                        @php $gy = $T + $plotH * $k / 4; $gv = $profitMax - $span * $k / 4; @endphp
                        <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="{{ $L - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $short($gv) }}</text>
                    @endfor
                    <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $zeroY }}" y2="{{ $zeroY }}" stroke="#94a3b8" stroke-width="1"/>

                    @foreach ($trendRows as $i => $d)
                        @php
                            $cx = $xAt($i);
                            $py = round($yP($d['profit']), 1);
                            $bh = max(1, round(abs($py - $zeroY), 1));
                            $by = min($py, $zeroY);
                        @endphp
                        <g class="kt-col">
                            <rect class="kt-bar kt-fade" x="{{ round($cx - $barW / 2, 1) }}" y="{{ $by }}" width="{{ round($barW, 1) }}" height="{{ $bh }}" rx="2"
                                  fill="{{ $d['profit'] >= 0 ? '#0f766e' : '#dc2626' }}" style="animation-delay: {{ min(900, $i * 12) }}ms"/>
                            <rect class="kt-hit" x="{{ round($cx - $step / 2, 1) }}" y="{{ $T }}" width="{{ round($step, 1) }}" height="{{ $plotH }}"
                                  tabindex="0" role="img" aria-label="{{ $d['label'] }}: gross profit {{ $money($d['profit']) }}"
                                  data-tip="{{ $profitTips[$i] }}"/>
                        </g>
                    @endforeach

                    @foreach ($trendRows as $i => $d)
                        @if ($i % $labelEvery === 0 || $i === $n - 1)
                            <text x="{{ round($xAt($i), 1) }}" y="{{ $H - 6 }}" text-anchor="middle" font-size="11" fill="#64748b">{{ $d['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>

            @if ($totRevenue <= 0)
                <p class="mt-2 text-center text-xs text-slate-500">No posted sales in these {{ $period }} days yet.</p>
            @endif
        </div>

    </div>

    <div class="space-y-6">
        {{-- Stock by category --}}
        <div class="kt-rise card flex h-full flex-col p-5" style="--d:140ms">
            <h3 class="card-title">Stock value by category</h3>
            <p class="text-xs text-slate-500">At purchase cost, current stock</p>

            @if ($mixTotal > 0)
                <div class="mt-5 grid items-center gap-8 md:grid-cols-2">
                <div class="flex justify-center">
                    <div class="relative h-56 w-56">
                        <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90" role="img" aria-label="Donut chart of stock value by category">
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="4"/>
                            @foreach ($segments as $s)
                                <circle class="kt-seg" cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $s['color'] }}" stroke-width="4"
                                    pathLength="100" stroke-dasharray="{{ round($s['pct'], 2) }} {{ round(100 - $s['pct'], 2) }}"
                                    stroke-dashoffset="{{ round($s['offset'], 2) }}"
                                    tabindex="0" role="img" aria-label="{{ $s['name'] }}: {{ $moneyShort($s['value']) }}, {{ number_format($s['pct'], 1) }}%"
                                    data-tip="{{ $s['tip'] }}"/>
                            @endforeach
                        </svg>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-xs text-slate-500">Total</span>
                            <span class="text-lg font-semibold tabular-nums text-navy-900">{{ $short($mixTotal) }}</span>
                        </div>
                    </div>
                </div>
                <ul class="space-y-3 text-sm">
                    @foreach ($segments as $s)
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $s['color'] }}" aria-hidden="true"></span>
                                <span class="truncate text-slate-700">{{ $s['name'] }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-4 tabular-nums">
                                <span class="text-slate-500">{{ $moneyShort($s['value']) }}</span>
                                <span class="w-14 text-right font-semibold text-navy-900">{{ number_format($s['pct'], 1) }}%</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
                </div>
            @else
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No stock on hand yet.</div>
            @endif
        </div>
        {{-- Top products this month --}}
        <div class="kt-rise card flex h-full flex-col p-5" style="--d:220ms">
            <div>
                <h3 class="card-title">Top products by sales</h3>
                <p class="text-xs text-slate-500">{{ $monthLabel }}</p>
            </div>

            @if ($top->count())
                <ol class="mt-5 space-y-3">
                    @foreach ($top as $i => $p)
                        <li class="kt-row -mx-1 rounded-lg px-1 py-1" tabindex="0" data-tip="{{ $p['tip'] }}">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-gold-300">{{ $i + 1 }}</span>
                                    <span class="truncate font-medium text-navy-900">{{ $p['name'] }}</span>
                                </span>
                                <span class="shrink-0 tabular-nums text-slate-600">{{ $moneyShort($p['amount']) }}</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="kt-grow h-full rounded-full {{ $i === 0 ? 'bg-gold-500' : 'bg-navy-800' }}" style="width: {{ round($p['amount'] / $topMax * 100, 1) }}%; animation-delay: {{ 300 + $i * 90 }}ms"></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="mt-5 rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No sales this month yet.</div>
            @endif
        </div>
    </div>
</section>

{{-- Hover tooltip: one shared box, filled from each element's data-tip. Text is set with textContent, never as HTML. --}}
<template id="kt-tip-title"><div class="mb-1.5 font-semibold text-gold-300"></div></template>
<template id="kt-tip-row"><div class="flex justify-between gap-6"><span class="text-slate-300"></span><span class="font-semibold tabular-nums"></span></div></template>
<div id="kt-tip" role="tooltip" class="pointer-events-none fixed left-0 top-0 z-50 min-w-40 max-w-xs rounded-xl bg-navy-900 px-3.5 py-2.5 text-xs text-white opacity-0 shadow-xl transition-opacity duration-150"></div>

<script>
    (function () {
        if (window.ktTipReady) { return; }
        window.ktTipReady = true;

        var tip = document.getElementById('kt-tip');
        var titleTpl = document.getElementById('kt-tip-title');
        var rowTpl = document.getElementById('kt-tip-row');
        if (!tip || !titleTpl || !rowTpl) { return; }
        document.body.appendChild(tip);

        function fill(data) {
            tip.textContent = '';
            var t = titleTpl.content.firstElementChild.cloneNode(true);
            t.textContent = data.title || '';
            tip.appendChild(t);
            (data.rows || []).forEach(function (r) {
                var row = rowTpl.content.firstElementChild.cloneNode(true);
                row.children[0].textContent = r[0];
                row.children[1].textContent = r[1];
                tip.appendChild(row);
            });
        }

        function place(x, y) {
            var w = tip.offsetWidth, h = tip.offsetHeight, gap = 14;
            var left = x + gap;
            if (left + w > window.innerWidth - 8) { left = x - w - gap; }
            var top = y + gap;
            if (top + h > window.innerHeight - 8) { top = y - h - gap; }
            tip.style.transform = 'translate(' + Math.max(8, left) + 'px,' + Math.max(8, top) + 'px)';
        }

        function show(el, x, y) {
            var data;
            try { data = JSON.parse(el.getAttribute('data-tip')); } catch (e) { return; }
            fill(data);
            tip.style.opacity = '1';
            place(x, y);
        }

        function hide() { tip.style.opacity = '0'; }

        function target(e) {
            return e.target && e.target.closest ? e.target.closest('[data-tip]') : null;
        }

        document.addEventListener('pointerover', function (e) {
            var el = target(e);
            if (el) { show(el, e.clientX, e.clientY); }
        });
        document.addEventListener('pointermove', function (e) {
            if (tip.style.opacity === '1' && target(e)) { place(e.clientX, e.clientY); }
        });
        document.addEventListener('pointerout', function (e) {
            var el = target(e);
            if (el && !el.contains(e.relatedTarget)) { hide(); }
        });
        document.addEventListener('focusin', function (e) {
            var el = target(e);
            if (el) {
                var r = el.getBoundingClientRect();
                show(el, r.left + r.width / 2, r.top);
            }
        });
        document.addEventListener('focusout', hide);
        window.addEventListener('scroll', hide, { passive: true });
    })();
</script>
