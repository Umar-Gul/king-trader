@props(['title', 'money' => null, 'value' => null, 'icon' => 'cube', 'tone' => 'navy', 'href' => null, 'sub' => null])
@php
    $tones = [
        'navy' => 'bg-navy-800 text-gold-300',
        'gold' => 'bg-gold-100 text-gold-700',
        'red' => 'bg-red-50 text-red-600',
        'amber' => 'bg-amber-50 text-amber-700',
        'green' => 'bg-emerald-50 text-emerald-700',
    ];
    $display = $money !== null ? config('kingtrader.currency') . ' ' . number_format((float) $money, 2) : $value;
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="card flex items-center gap-4 p-4 {{ $href ? 'hover:border-gold-400 transition-colors' : '' }}">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $tones[$tone] ?? $tones['navy'] }}">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm text-slate-500">{{ $title }}</span>
        <span class="block truncate text-xl font-semibold tabular-nums text-navy-900">{{ $display }}</span>
        @if ($sub)
            <span class="block text-xs text-slate-500">{{ $sub }}</span>
        @endif
    </span>
</{{ $tag }}>
