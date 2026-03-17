@extends('layouts.admin')

@section('title', 'Redigera: ' . $page->title)

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.pages.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Tillbaka
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Redigera sida</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.pages.update', $page) }}">
            @csrf
            @method('PUT')
            @include('admin.pages._form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Spara</button>
                <a href="{{ route('admin.pages.index') }}" class="btn btn-outline-secondary">Avbryt</a>
            </div>
        </form>
    </div>
</div>
@endsection
