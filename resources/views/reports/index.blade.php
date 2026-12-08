@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<x-page-header title="Reports" subtitle="Every report can be printed or exported to Excel (CSV)." />

@foreach ($groups as $group => $reports)
    <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-500 first:mt-0">{{ $group }}</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $r)
            <a href="{{ route('reports.show', $r['key']) }}" class="card flex gap-4 p-4 transition-colors hover:border-gold-400">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-navy-800 text-gold-300"><x-icon :name="$r['icon']" class="h-6 w-6" /></span>
                <span>
                    <span class="block font-semibold text-navy-900">{{ $r['title'] }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $r['desc'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
@endforeach
@endsection
