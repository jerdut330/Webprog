@extends('layouts.app')
@section('title', $item->title.' · Offcut')
@section('content')
    <h1>{{ $item->title }}</h1>
    <p>{{ $item->description }}</p>
    @includeIf('exchange.item')
    @includeIf('reuse.item')
    @includeIf('admin.report')
@endsection
