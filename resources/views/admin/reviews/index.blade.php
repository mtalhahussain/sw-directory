@extends('layouts.admin')

@section('title', __('admin.reviews_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">{{ __('admin.reviews_title') }}</h5>
    <div class="btn-group btn-group-sm">
        <a href="{{ route('admin.reviews.index', ['filter' => 'pending']) }}"
           class="btn btn-outline-primary @if($filter === 'pending') active @endif">{{ __('admin.reviews_filter_pending') }}</a>
        <a href="{{ route('admin.reviews.index', ['filter' => 'approved']) }}"
           class="btn btn-outline-primary @if($filter === 'approved') active @endif">{{ __('admin.reviews_filter_approved') }}</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    @if($reviews->count())
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.reviews_col_company') }}</th>
                    <th>{{ __('admin.reviews_col_author') }}</th>
                    <th>{{ __('admin.reviews_col_rating') }}</th>
                    <th>{{ __('admin.reviews_col_comment') }}</th>
                    <th>{{ __('admin.reviews_col_date') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($reviews as $review)
                <tr>
                    <td>{{ $review->company->company_name }}</td>
                    <td>{{ $review->author_name }}</td>
                    <td>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                    <td class="text-truncate" style="max-width:300px;">{{ $review->comment }}</td>
                    <td class="small text-muted">{{ $review->created_at->format('Y-m-d') }}</td>
                    <td class="text-end text-nowrap">
                        @if(!$review->is_approved)
                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="d-inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">
                                <i class="bi bi-check-lg"></i> {{ __('admin.reviews_approve_btn') }}
                            </button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="d-inline"
                              data-confirm="{{ __('admin.reviews_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $reviews->links() }}</div>
    @else
    <div class="card-body text-muted text-center py-5">
        <i class="bi bi-chat-square-text fs-3 d-block mb-2 opacity-25"></i>
        {{ __('admin.reviews_empty') }}
    </div>
    @endif
</div>
@endsection
