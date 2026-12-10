@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<x-page-header title="Reports" subtitle="Every report can be printed or exported to Excel (CSV)." />

@foreach ($groups as $group => $reports)
    <h2 class="kt-section mb-4 mt-8 first:mt-0">{{ $group }}</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $r)
            <a href="{{ route('reports.show', $r['key']) }}" class="card card-lift flex gap-4 p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-navy-600 to-navy-900 text-gold-200 shadow-lg shadow-navy-900/40"><x-icon :name="$r['icon']" class="h-6 w-6" /></span>
                <span>
                    <span class="block font-semibold text-navy-900">{{ $r['title'] }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $r['desc'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
@endforeach
@endsection
