<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', config('app.description', 'Svensk företagskatalog'))">
    <meta name="keywords"    content="@yield('meta_keywords', 'företag, organisationsnummer, bolag, Sverige')">
    <title>@yield('title', config('app.name', 'Företagskatalogen')) – Svensk Företagskatalog</title>

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --brand-blue:   #005B9A;
            --brand-yellow: #FFCD00;
            --brand-dark:   #1A1A2E;
        }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f8f9fa;
            color: #212529;
        }
        .navbar-brand {
            font-weight: 700;
            color: var(--brand-yellow) !important;
            letter-spacing: .5px;
        }
        .navbar {
            background: var(--brand-blue) !important;
        }
        .navbar .nav-link        { color: rgba(255,255,255,.85) !important; }
        .navbar .nav-link:hover  { color: #fff !important; }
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
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <i class="bi bi-building me-1"></i>Företagskatalogen
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMain"
                aria-controls="navMain" aria-expanded="false" aria-label="Meny">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('companies.*')) active @endif"
                       href="{{ route('companies.index') }}">
                        <i class="bi bi-search me-1"></i>Sök Företag
                    </a>
                </li>
            </ul>

            {{-- Search bar --}}
            <form class="d-flex" method="GET" action="{{ route('companies.index') }}" role="search">
                <div class="input-group input-group-sm">
                    <input class="form-control"
                           type="search" name="q"
                           placeholder="Företagsnamn, org.nr, ort…"
                           value="{{ request('q') }}"
                           aria-label="Sök företag">
                    <button class="btn btn-warning" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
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
<main class="py-4">
    @yield('content')
</main>

{{-- ── Footer ──────────────────────────────────────────────────────────── --}}
<footer class="py-5 mt-5">
    <div class="container">
        <div class="row g-4">

            {{-- Brand column --}}
            <div class="col-lg-4">
                <h5 class="text-white fw-bold mb-3">
                    <i class="bi bi-building me-1"></i>Företagskatalogen
                </h5>
                <p class="small">
                    Sveriges kompletta företagskatalog. Sök bland tusentals företag,
                    se ekonomisk information och hitta kontaktuppgifter.
                </p>
            </div>

            {{-- Footer pages (CMS) --}}
            <div class="col-lg-4 offset-lg-4">
                <h6 class="text-white mb-3">Information</h6>
                <ul class="list-unstyled small">
                    @foreach(\App\Models\Page::published()->footer()->get() as $footerPage)
                    <li class="mb-1">
                        <a href="{{ route('pages.show', $footerPage->slug) }}">
                            {{ $footerPage->title }}
                        </a>
                    </li>
                    @endforeach
                    <li class="mb-1"><a href="{{ route('companies.index') }}">Sök Företag</a></li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary mt-4">
        <div class="row">
            <div class="col text-center small">
                &copy; {{ date('Y') }} Företagskatalogen. Alla rättigheter förbehållna.
            </div>
        </div>
    </div>
</footer>

{{-- Bootstrap 5 JS --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmZ7BgaKDguf7LFEAke14i1x27Ci"
        crossorigin="anonymous"></script>

@stack('scripts')
</body>
</html>
