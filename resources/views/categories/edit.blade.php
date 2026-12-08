@extends('layouts.app')
@section('title', 'Edit category')

@section('content')
<x-page-header title="Edit category">
    <a href="{{ route('categories.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form method="POST" action="{{ route('categories.update', $category) }}" class="card card-body max-w-xl space-y-4">
    @csrf @method('PUT')
    <div>
        <label for="name" class="label">Name</label>
        <input id="name" name="name" value="{{ old('name', $category->name) }}" required class="input @error('name') input-error @enderror">
        @error('name') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="label">Description</label>
        <input id="description" name="description" value="{{ old('description', $category->description) }}" class="input">
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $category->is_active))> Active
    </label>
    <button type="submit" class="btn btn-gold">Save changes</button>
</form>
@endsection
