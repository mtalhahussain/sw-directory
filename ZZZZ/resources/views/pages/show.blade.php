@extends('layouts.app')

@section('title', $page->localized('meta_title') ?? $page->localized('title'))
@section('meta_description', $page->localized('meta_description') ?? $page->localized('excerpt'))

@section('content')
<div class="container">
    <h1 class="fw-bold mb-4">{{ $page->localized('title') }}</h1>
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            {!! $page->localized('content') !!}
        </div>
    </div>
</div>
@endsection
