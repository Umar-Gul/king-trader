@props(['title', 'money' => null, 'value' => null, 'icon' => 'cube', 'tone' => 'navy', 'href' => null, 'sub' => null, 'spark' => null, 'delta' => null])
@php
    $tones = [
        'navy' => ['bar' => 'from-navy-700 via-navy-600 to-gold-400', 'tile' => 'from-navy-600 to-navy-900 text-gold-200 shadow-navy-900/50', 'glow' => 'bg-navy-500', 'stroke' => '#22336a'],
        'gold' => ['bar' => 'from-gold-300 via-gold-400 to-gold-600', 'tile' => 'from-gold-300 to-gold-500 text-white shadow-gold-600/50', 'glow' => 'bg-gold-400', 'stroke' => '#b36b00'],
        'red' => ['bar' => 'from-red-300 via-red-500 to-red-700', 'tile' => 'from-red-400 to-red-600 text-white shadow-red-600/50', 'glow' => 'bg-red-500', 'stroke' => '#dc2626'],
        'amber' => ['bar' => 'from-amber-200 via-amber-400 to-amber-600', 'tile' => 'from-amber-300 to-amber-500 text-white shadow-amber-500/50', 'glow' => 'bg-amber-400', 'stroke' => '#d97706'],
        'green' => ['bar' => 'from-emerald-300 via-emerald-500 to-emerald-700', 'tile' => 'from-emerald-400 to-emerald-600 text-white shadow-emerald-600/50', 'glow' => 'bg-emerald-400', 'stroke' => '#059669'],
    ];
    $t = $tones[$tone] ?? $tones['navy'];
    $display = $money !== null ? config('kingtrader.currency') . ' ' . number_format((float) $money, 2) : $value;
    $tag = $href ? 'a' : 'div';

    // Sparkline points (viewBox 0 0 100 32)
    $sparkPts = null;
    $sparkArea = null;
    $sid = 'kt-sp-' . \Illuminate\Support\Str::random(6);
    if (!empty($spark) && count($spark) > 1) {
        $vals = collect($spark)->map(fn ($v) => (float) $v)->values();
        $max = max(1, (float) $vals->max());
        $n = $vals->count();
        $sparkPts = $vals->map(fn ($v, $i) => round($i * 100 / ($n - 1), 2) . ',' . round(30 - ($v / $max) * 26, 2))->implode(' ');
        $sparkArea = $sparkPts . ' 100,32 0,32';
    }
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="card card-lift group relative flex min-h-[10.5rem] flex-col overflow-hidden p-5 {{ $href ? 'cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-gold-400' : '' }}">
    <span class="absolute inset-x-0 top-0 h-1 bg-linear-to-r {{ $t['bar'] }}" aria-hidden="true"></span>
    <span class="pointer-events-none absolute -right-12 -top-12 h-32 w-32 rounded-full opacity-20 blur-3xl {{ $t['glow'] }}" aria-hidden="true"></span>

    <div class="flex items-center gap-4">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br shadow-lg ring-1 ring-inset ring-white/30 transition duration-500 ease-out group-hover:-rotate-6 group-hover:scale-110 {{ $t['tile'] }}" aria-hidden="true">
            <x-icon :name="$icon" class="h-6 w-6" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-[11px] font-bold uppercase tracking-[0.14em] text-slate-600">{{ $title }}</p>
            <p class="kt-stat-value mt-0.5 whitespace-nowrap text-2xl font-bold text-navy-950 sm:text-[1.7rem]" data-countup>{{ $display }}</p>
        </div>
    </div>

    @if ($sparkPts)
        <svg viewBox="0 0 100 32" preserveAspectRatio="none" class="mt-3 h-10 w-full" aria-hidden="true">
            <defs>
                <linearGradient id="{{ $sid }}" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stop-color="{{ $t['stroke'] }}" stop-opacity="0.32"/>
                    <stop offset="1" stop-color="{{ $t['stroke'] }}" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <polygon points="{{ $sparkArea }}" fill="url(#{{ $sid }})" class="kt-fade"/>
            <polyline points="{{ $sparkPts }}" fill="none" stroke="{{ $t['stroke'] }}" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" pathLength="1" class="kt-draw"/>
        </svg>
    @endif

    <div class="mt-auto flex min-h-5 items-center justify-between gap-2 pt-2">
        <span class="truncate text-xs font-medium text-slate-500">{{ $sub }}</span>
        @if (!is_null($delta))
            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $delta >= 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-red-50 text-red-700 ring-1 ring-red-200' }}">
                {{ $delta >= 0 ? '▲' : '▼' }} {{ number_format(abs($delta), 1) }}%
            </span>
        @endif
    </div>
</{{ $tag }}>
