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
<style>
    .fav-spotlight-card {
        border: 1px solid #eef0f3;
        border-radius: .9rem;
        overflow: hidden;
        background: #fff;
        display: flex;
        flex-direction: column;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .fav-spotlight-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0,91,154,.12);
        border-color: rgba(0,91,154,.25);
    }
    .fav-spotlight-cover {
        height: 100px;
        position: relative;
        background: linear-gradient(135deg, var(--brand-blue), var(--brand-dark));
    }
    .fav-spotlight-cover .spotlight-icon {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.35);
        font-size: 2.1rem;
    }
    .fav-spotlight-logo {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: #fff;
        border: 3px solid #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,.15);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: var(--brand-blue);
        overflow: hidden;
        margin-top: -26px;
        margin-left: 1rem;
        position: relative;
        z-index: 2;
    }
    .fav-spotlight-logo img { width: 100%; height: 100%; object-fit: contain; }
    .fav-meta i { color: var(--brand-blue); }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var list  = window.Favorites ? window.Favorites.getAll() : [];
    var grid  = document.getElementById('favoritesGrid');
    var empty = document.getElementById('favoritesEmpty');

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function initials(name) {
        var words = String(name || '').trim().split(/\s+/);
        return (words[0] ? words[0][0] : '') + (words[1] ? words[1][0] : '');
    }

    function render() {
        if (!list.length) {
            grid.innerHTML = '';
            empty.classList.remove('d-none');
            return;
        }
        empty.classList.add('d-none');

        grid.innerHTML = list.map(function (c) {
            var logo = c.logo
                ? '<img src="' + esc(c.logo) + '" alt="' + esc(c.name) + '">'
                : esc(initials(c.name).toUpperCase());

            var meta = '';
            if (c.industry) {
                meta += '<i class="bi bi-briefcase me-1"></i>' + esc(c.industry);
            }
            if (c.city) {
                meta += (meta ? '<br>' : '') + '<i class="bi bi-geo-alt me-1"></i>' + esc(c.city);
            }

            return '<div class="col-md-6 col-lg-4" data-fav-slug="' + esc(c.slug) + '">' +
                '<div class="fav-spotlight-card h-100">' +
                    '<div class="fav-spotlight-cover">' +
                        '<div class="spotlight-icon"><i class="bi bi-building"></i></div>' +
                    '</div>' +
                    '<div class="fav-spotlight-logo">' + logo + '</div>' +
                    '<div class="p-3 pt-2 d-flex flex-column flex-grow-1">' +
                        '<a href="/foretag/' + esc(c.slug) + '" class="text-decoration-none">' +
                            '<h6 class="fw-semibold mb-1 text-dark text-truncate">' + esc(c.name) + '</h6>' +
                        '</a>' +
                        (meta ? '<div class="small text-muted mb-2 fav-meta">' + meta + '</div>' : '') +
                        '<div class="d-flex gap-2 mt-auto">' +
                            '<a href="/foretag/' + esc(c.slug) + '" class="btn btn-sm btn-primary flex-fill">{{ __('favorites.view_profile') }}</a>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" data-remove-fav title="{{ __('favorites.remove_btn') }}">' +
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
