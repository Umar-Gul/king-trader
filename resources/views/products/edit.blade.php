@extends('layouts.app')
@section('title', 'Edit product')

@section('content')
<x-page-header :title="'Edit ' . $product->name" />
<div class="max-w-4xl">@include('products._form')</div>
@endsection
