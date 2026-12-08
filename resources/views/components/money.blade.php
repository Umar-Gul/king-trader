@props(['value' => 0])
<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>{{ config('kingtrader.currency') }} {{ number_format((float) $value, 2) }}</span>
