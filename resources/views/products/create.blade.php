@extends('layouts.app')
@section('title', 'Add product')

@section('content')
<x-page-header title="Add product" />
<div class="max-w-4xl">@include('products._form')</div>
@endsection
