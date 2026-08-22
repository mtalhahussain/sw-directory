@extends('layouts.admin')

@section('title', __('admin.pages_title'))

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-file-text me-2 text-primary"></i>{{ __('admin.pages_title') }}</span>
        <a href="{{ route('admin.pages.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i>{{ __('admin.new_page') }}
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.page_col_title') }}</th>
                    <th>{{ __('admin.page_col_slug') }}</th>
                    <th>{{ __('admin.page_col_location') }}</th>
                    <th class="text-center">{{ __('admin.page_col_order') }}</th>
                    <th class="text-center">{{ __('admin.page_col_published') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                <tr class="{{ $page->trashed() ? 'table-secondary' : '' }}">
                    <td class="fw-medium">{{ $page->title }}</td>
                    <td class="small text-muted">/sida/{{ $page->slug }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $page->location }}</span></td>
                    <td class="text-center">{{ $page->sort_order }}</td>
                    <td class="text-center">
                        @if($page->is_published)<i class="bi bi-check-circle-fill text-success"></i>
                        @else<i class="bi bi-dash-circle text-muted"></i>@endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @if(!$page->trashed())
                            <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                  data-confirm="{{ __('admin.confirm_delete_page') }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('admin.no_pages') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
