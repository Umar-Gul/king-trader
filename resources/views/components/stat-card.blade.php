@props(['title', 'money' => null, 'value' => null, 'icon' => 'cube', 'tone' => 'navy', 'href' => null, 'sub' => null])
@php
    $tones = [
        'navy' => ['bar' => 'bg-navy-800', 'icon' => 'bg-navy-800 text-gold-300'],
        'gold' => ['bar' => 'bg-gold-500', 'icon' => 'bg-gold-100 text-gold-700'],
        'red' => ['bar' => 'bg-red-500', 'icon' => 'bg-red-50 text-red-600'],
        'amber' => ['bar' => 'bg-amber-500', 'icon' => 'bg-amber-50 text-amber-700'],
        'green' => ['bar' => 'bg-emerald-500', 'icon' => 'bg-emerald-50 text-emerald-700'],
    ];
    $t = $tones[$tone] ?? $tones['navy'];
    $display = $money !== null ? config('kingtrader.currency') . ' ' . number_format((float) $money, 2) : $value;
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="card relative flex items-start gap-4 overflow-hidden p-5 {{ $href ? 'transition hover:-translate-y-0.5 hover:border-gold-400 hover:shadow-md focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-gold-400' : '' }}">
    <span class="absolute inset-y-0 left-0 w-1 {{ $t['bar'] }}" aria-hidden="true"></span>
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $t['icon'] }}" aria-hidden="true">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">{{ $title }}</span>
        <span class="mt-1 block truncate text-2xl font-semibold tabular-nums text-navy-900">{{ $display }}</span>
        @if ($sub)
            <span class="mt-0.5 block text-xs text-slate-500">{{ $sub }}</span>
        @endif
    </span>
</{{ $tag }}>
