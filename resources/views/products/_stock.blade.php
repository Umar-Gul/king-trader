@php $status = $product->stock_status; @endphp
<span class="badge {{ ['out' => 'badge-red', 'low' => 'badge-amber', 'ok' => 'badge-green'][$status] }}">
    {{ number_format($product->stock) }} {{ $product->unit }}{{ $status === 'out' ? ' · out' : ($status === 'low' ? ' · low' : '') }}
</span>
