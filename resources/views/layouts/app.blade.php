<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', config('app.description', __('companies.meta_desc')))">
    <meta name="keywords"    content="@yield('meta_keywords', 'företag, organisationsnummer, bolag, Sverige')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <title>@yield('title', config('app.name', __('layout.brand'))) – Svensk Företagskatalog</title>

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Outfit (Regular + Medium) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-blue:   #112E5E;
            --brand-yellow: #E6B30F;
            --brand-dark:   #1A1A2E;
        }
        body {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 400;
            background: #f8f9fa;
            color: #212529;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main { flex: 1 0 auto; }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 500;
        }
        .navbar {
            background: #fff !important;
            border-bottom: 1px solid #eef0f3;
        }
        .navbar .nav-link {
            color: #33415c !important;
            font-weight: 500;
            font-size: .92rem;
        }
        .navbar .nav-link:hover  { color: var(--brand-dark) !important; }
        .navbar .nav-favorite {
            color: #6c7a94 !important;
            font-weight: 500;
            font-size: .9rem;
        }
        .navbar .nav-favorite:hover { color: var(--brand-dark) !important; }
        .navbar .btn-lang {
            border-color: #dde2ea;
            color: #33415c;
        }
        .badge-premium {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #1a1a1a;
            font-weight: 700;
            font-size: .7rem;
        }
        .badge-highlighted {
            background: var(--brand-blue);
            color: #fff;
        }
        footer {
            background: var(--brand-dark);
            color: #adb5bd;
        }
        footer a { color: #6ea8fe; text-decoration: none; }
        footer a:hover { color: #fff; text-decoration: underline; }
    </style>

    @stack('styles')
</head>
<body>

{{-- ── Navbar ─────────────────────────────────────────────────────────── --}}
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container">
        <a class="navbar-brand me-5" href="{{ route('home') }}">
            <img src="{{ asset('images/logo1.png') }}" alt="{{ __('layout.brand') }}" style="height:60px; width:auto;">
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMain"
                aria-controls="navMain" aria-expanded="false" aria-label="{{ __('layout.toggle_menu') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('companies.index') }}">{{ __('layout.search_companies') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('pages.show', 'om-oss') }}">{{ __('layout.nav_about') }}</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('layout.nav_for_companies') }}
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="{{ route('pages.show', 'for-foretag') }}">
                                {{ __('layout.nav_for_companies') }}
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-3 me-3">
                <li class="nav-item">
                    <a class="nav-link nav-favorite" href="{{ route('favorites.index') }}">
                        <i class="bi bi-heart me-1"></i>{{ __('layout.nav_favorites') }}
                        <span class="badge rounded-pill bg-danger d-none" id="favoritesCount" style="font-size:.65rem; vertical-align:top;"></span>
                    </a>
                </li>
            </ul>

            {{-- Language switcher --}}
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary btn-lang dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-translate me-1"></i>{{ app()->getLocale() === 'sv' ? 'SV' : 'EN' }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item @if(app()->getLocale()==='sv') active @endif"
                           href="{{ route('language.switch', 'sv') }}">
                        🇸🇪 {{ __('layout.lang_sv') }}
                    </a></li>
                    <li><a class="dropdown-item @if(app()->getLocale()==='en') active @endif"
                           href="{{ route('language.switch', 'en') }}">
                        🇬🇧 {{ __('layout.lang_en') }}
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

{{-- ── Flash messages ──────────────────────────────────────────────────── --}}
@if(session('success') || session('error') || session('warning'))
<div class="container mt-3">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
</div>
@endif

{{-- ── Main content ────────────────────────────────────────────────────── --}}
<main class="@yield('main_class', 'pt-4 pb-5')">
    @yield('content')
</main>

{{-- ── Footer ──────────────────────────────────────────────────────────── --}}
<footer class="py-5 mt-5">
    <div class="container">
        <div class="row g-4">

            {{-- Brand column --}}
            <div class="col-lg-4">
                <h5 class="text-white fw-bold mb-3">
                    <img src="{{ asset('images/logo2.png') }}" alt="{{ __('layout.brand') }}" style="height:50px; width:auto;">
                </h5>
                <p class="small">
                    {{ __('layout.footer_tagline') }}
                </p>
            </div>

            {{-- Footer pages (CMS) --}}
            <div class="col-lg-4 offset-lg-4">
                <h6 class="text-white mb-3">{{ __('layout.footer_info') }}</h6>
                <ul class="list-unstyled small">
                    @foreach(\App\Models\Page::published()->footer()->get() as $footerPage)
                    <li class="mb-1">
                        <a href="{{ route('pages.show', $footerPage->slug) }}">
                            {{ $footerPage->localized('title') }}
                        </a>
                    </li>
                    @endforeach
                    <li class="mb-1"><a href="{{ route('companies.index') }}">{{ __('layout.search_companies') }}</a></li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary mt-4">
        <div class="row">
            <div class="col text-center small">
                &copy; {{ date('Y') }} {{ __('layout.brand') }}. {{ __('layout.footer_copyright') }}
            </div>
        </div>
    </div>
</footer>

{{-- Bootstrap 5 JS --}}
<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="/assets/common-js/favorites.js"></script>

@stack('scripts')
</body>
</html>
