<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin – @yield('title', __('layout.admin_controlpanel')) | Företagskatalogen</title>

    <link href="/assets/vendor/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">

    {{-- Outfit (Regular + Medium) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500&display=swap" rel="stylesheet">

    <style>
        :root {
            --admin-sidebar: #1e2a3a;
            --brand-blue:    #112E5E;
            --brand-yellow:  #E6B30F;
        }
        body  {
            background: #f0f2f5;
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 400;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', system-ui, sans-serif;
            font-weight: 500;
        }
        .sidebar {
            min-height: 100vh;
            background: var(--admin-sidebar);
            width: 240px;
            position: fixed;
            top: 0; left: 0;
            overflow-y: auto;
            z-index: 1000;
        }
        .sidebar .brand {
            font-weight: 500;
            color: var(--brand-yellow);
            font-size: 1.1rem;
            padding: 1.25rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
            font-size: .9rem;
            padding: .5rem 1rem;
            border-radius: .25rem;
            margin: .125rem .5rem;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,.1);
            color: #fff;
        }
        .sidebar .nav-section {
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: rgba(255,255,255,.35);
            padding: 1rem 1rem .25rem;
        }
        .main-content {
            margin-left: 240px;
            padding: 1.5rem;
        }
        .topbar {
            background: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: .75rem 1.5rem;
            margin: -1.5rem -1.5rem 1.5rem;
        }
        .badge-premium {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #1a1a1a;
            font-weight: 700;
        }
        .badge-highlighted {
            background: var(--brand-blue);
            color: #fff;
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- ── Sidebar ─────────────────────────────────────────────────────────── --}}
<aside class="sidebar">
    <div class="brand">
        <img src="/images/logo2.png" alt="Logo" style="height:45px; width:auto;">
    </div>

    <nav class="mt-2">
        <div class="nav-section">{{ __('layout.admin_overview') }}</div>
        <a href="{{ route('admin.dashboard') }}"
           class="nav-link @if(request()->routeIs('admin.dashboard')) active @endif">
            <i class="bi bi-speedometer2 me-2"></i>{{ __('layout.admin_dashboard') }}
        </a>

        <div class="nav-section">{{ __('layout.admin_catalog') }}</div>
        <a href="{{ route('admin.companies.index') }}"
           class="nav-link @if(request()->routeIs('admin.companies.*')) active @endif">
            <i class="bi bi-buildings me-2"></i>{{ __('layout.admin_companies') }}
        </a>
        <a href="{{ route('admin.leads.index') }}"
           class="nav-link @if(request()->routeIs('admin.leads.*')) active @endif">
            <i class="bi bi-inbox me-2"></i>{{ __('layout.admin_leads') }}
        </a>

        <div class="nav-section">{{ __('layout.admin_cms') }}</div>
        <a href="{{ route('admin.pages.index') }}"
           class="nav-link @if(request()->routeIs('admin.pages.*')) active @endif">
            <i class="bi bi-file-text me-2"></i>{{ __('layout.admin_pages') }}
        </a>
        <a href="{{ route('admin.settings.edit') }}"
           class="nav-link @if(request()->routeIs('admin.settings.*')) active @endif">
            <i class="bi bi-sliders me-2"></i>{{ __('layout.admin_settings') }}
        </a>

        <div class="nav-section">{{ __('layout.admin_system') }}</div>
        <a href="{{ route('admin.imports.index') }}"
           class="nav-link @if(request()->routeIs('admin.imports.*')) active @endif">
            <i class="bi bi-upload me-2"></i>{{ __('layout.admin_imports') }}
        </a>
        <div class="nav-section mt-4">{{ __('layout.admin_web') }}</div>
        <a href="{{ route('home') }}" target="_blank" class="nav-link">
            <i class="bi bi-box-arrow-up-right me-2"></i>{{ __('layout.admin_view_site') }}
        </a>

        <div class="nav-section mt-4">{{ __('layout.admin_account') }}</div>
        <div class="px-3 mb-1 small text-white-50">
            <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
        </div>
    </nav>
</aside>

{{-- ── Main content ────────────────────────────────────────────────────── --}}
<div class="main-content">
    {{-- Top bar --}}
    <div class="topbar d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-semibold text-muted">@yield('title', __('layout.admin_controlpanel'))</h6>
        <div class="d-flex align-items-center gap-2">
            {{-- Language switcher --}}
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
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
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle"></i>
                    <span>{{ Auth::user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width:180px">
                    <li><span class="dropdown-item-text small text-muted">{{ Auth::user()->email }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item @if(request()->routeIs('admin.profile')) active @endif" href="{{ route('admin.profile') }}"><i class="bi bi-person me-2"></i>{{ __('layout.admin_profile') }}</a></li>
                    <li>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>{{ __('layout.admin_logout') }}
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Flash --}}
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
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>{{ __('layout.errors_heading') }}</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @yield('content')
</div>

<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg  = form.getAttribute('data-confirm');
    if (!msg) return;
    e.preventDefault();
    Swal.fire({
        title: msg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '{{ __('admin.swal_confirm') }}',
        cancelButtonText: '{{ __('admin.swal_cancel') }}',
    }).then(function (result) {
        if (result.isConfirmed) {
            form.removeAttribute('data-confirm');
            form.submit();
        }
    });
});

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.ajax-delete-image');
    if (!btn) return;

    var doDelete = function () {
        btn.disabled = true;
        fetch(btn.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-HTTP-Method-Override': 'DELETE',
                'Accept': 'application/json',
            },
        })
            .then(function (res) { if (!res.ok) throw new Error('delete failed'); return res.json(); })
            .then(function () {
                var target = document.querySelector(btn.dataset.target);
                if (target) target.remove();
            })
            .catch(function () {
                btn.disabled = false;
                Swal.fire({
                    toast: true, position: 'top-end', icon: 'error', showConfirmButton: false, timer: 2500,
                    text: '{{ __('admin.toggle_failed') }}',
                });
            });
    };

    var msg = btn.dataset.confirm;
    if (!msg) { doDelete(); return; }

    Swal.fire({
        title: msg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '{{ __('admin.swal_confirm') }}',
        cancelButtonText: '{{ __('admin.swal_cancel') }}',
    }).then(function (result) {
        if (result.isConfirmed) doDelete();
    });
});
</script>
@stack('scripts')
</body>
</html>
