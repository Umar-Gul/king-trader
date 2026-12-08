@php $state = $batch->expiry_state; @endphp
@if ($state === 'none')
    <span class="text-slate-400">No expiry</span>
@else
    <span class="whitespace-nowrap">{{ $batch->expiry_date->format('d M Y') }}</span>
    @if ($state === 'expired')
        <span class="badge badge-red ml-1">Expired</span>
    @elseif ($state === 'near')
        <span class="badge badge-amber ml-1">{{ (int) today()->diffInDays($batch->expiry_date) }} days left</span>
    @endif
@endif
