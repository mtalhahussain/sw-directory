@extends('layouts.app')

@section('title', $page->meta_title ?? $page->title)
@section('meta_description', $page->meta_description ?? $page->excerpt)

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="fw-bold mb-4">{{ $page->title }}</h1>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    {!! $page->content !!}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
