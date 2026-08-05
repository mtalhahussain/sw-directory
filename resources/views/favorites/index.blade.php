@extends('layouts.app')

@section('title', __('favorites.page_title'))

@section('content')
<div class="container py-4">
    <h1 class="fw-bold mb-4"><i class="bi bi-heart-fill text-danger me-2"></i>{{ __('favorites.heading') }}</h1>

    <div id="favoritesEmpty" class="text-center py-5 d-none">
        <i class="bi bi-heart display-1 text-muted mb-3 d-block"></i>
        <p class="text-muted mb-3">{{ __('favorites.empty_message') }}</p>
        <a href="{{ route('companies.index') }}" class="btn btn-primary">{{ __('favorites.browse_cta') }}</a>
    </div>

    <div id="favoritesGrid" class="row g-3"></div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var list  = window.Favorites ? window.Favorites.getAll() : [];
    var grid  = document.getElementById('favoritesGrid');
    var empty = document.getElementById('favoritesEmpty');

    function render() {
        if (!list.length) {
            grid.innerHTML = '';
            empty.classList.remove('d-none');
            return;
        }
        empty.classList.add('d-none');

        grid.innerHTML = list.map(function (c) {
            var logo = c.logo
                ? '<img src="' + c.logo + '" class="rounded" style="width:48px;height:48px;object-fit:contain;" alt="">'
                : '<div class="rounded bg-light d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;"><i class="bi bi-building text-muted fs-5"></i></div>';

            return '<div class="col-md-6 col-lg-4" data-fav-slug="' + c.slug + '">' +
                '<div class="card h-100 shadow-sm border-0">' +
                    '<div class="card-body">' +
                        '<div class="d-flex align-items-start gap-2 mb-2">' +
                            logo +
                            '<div class="overflow-hidden">' +
                                '<h6 class="mb-0 fw-semibold text-truncate">' + c.name + '</h6>' +
                                (c.city ? '<small class="text-muted"><i class="bi bi-geo-alt me-1"></i>' + c.city + '</small>' : '') +
                            '</div>' +
                        '</div>' +
                        (c.industry ? '<div class="small text-muted mb-2 text-truncate">' + c.industry + '</div>' : '') +
                        '<div class="d-flex gap-2">' +
                            '<a href="/foretag/' + c.slug + '" class="btn btn-sm btn-primary flex-fill">{{ __('favorites.view_profile') }}</a>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" data-remove-fav>' +
                                '<i class="bi bi-trash"></i>' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    render();

    grid.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-fav]');
        if (!btn) return;
        var col = btn.closest('[data-fav-slug]');
        var slug = col.dataset.favSlug;
        window.Favorites.remove(slug);
        window.Favorites.updateBadge();
        list = list.filter(function (c) { return c.slug !== slug; });
        render();
    });
});
</script>
@endpush
