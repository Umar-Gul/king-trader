@extends('layouts.app')
@section('title', 'Demand lists')

@section('content')
<x-page-header title="Demand lists" subtitle="Medicines and supplies you plan to buy. Prices are shown, so you know them before you buy.">
    <form method="POST" action="{{ route('demand-lists.store') }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <input name="title" maxlength="120" placeholder="Name this list (optional)" class="input w-64">
        <button type="submit" class="btn btn-gold">+ New demand list</button>
    </form>
</x-page-header>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>List</th>
                    <th class="num">Products</th>
                    <th>Last changed</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($lists as $list)
                <tr>
                    <td class="font-medium">{{ $list->title }}</td>
                    <td class="num">{{ $list->items_count }}</td>
                    <td>{{ $list->updated_at->format('d M Y, H:i') }}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('demand-lists.show', $list) }}" class="btn btn-outline btn-sm">Open</a>
                        <a href="{{ route('purchases.quick', ['demand' => $list->id]) }}" class="btn btn-gold btn-sm">Buy these now</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-6 py-12 text-center">
                        <p class="font-medium text-slate-700">No demand lists yet</p>
                        <p class="mt-1 text-sm text-slate-500">Create one, then add the products you need to buy.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
