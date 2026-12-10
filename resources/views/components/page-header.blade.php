@props(['title', 'subtitle' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2" aria-hidden="true">
            <span class="h-1.5 w-6 rounded-full bg-linear-to-r from-gold-300 to-gold-500"></span>
        </div>
        <h1 class="kt-page-title text-3xl font-bold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1.5 max-w-2xl text-sm text-slate-600">{{ $subtitle }}</p>
        @endif
    </div>
    @if (! $slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
