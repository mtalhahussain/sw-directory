<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('auth.page_title') }}</title>

    <link href="/assets/vendor/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">

    <style>
        :root {
            --brand-dark:   #1e2a3a;
            --brand-yellow: #FFCD00;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: #0f1923;
            font-family: 'Segoe UI', system-ui, sans-serif;
            overflow: hidden;
        }

        /* ── Left decorative panel ─────────────────────────────────────── */
        .left-panel {
            flex: 0 0 45%;
            background: linear-gradient(145deg, #1e2a3a 0%, #0f1923 60%, #162032 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,205,0,.12) 0%, transparent 70%);
            top: -80px; left: -80px;
        }
        .left-panel::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,205,0,.08) 0%, transparent 70%);
            bottom: -60px; right: -60px;
        }

        .brand-logo {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--brand-yellow);
            letter-spacing: -.5px;
            position: relative;
            z-index: 1;
        }
        .brand-logo span {
            color: #fff;
        }

        .brand-tagline {
            color: rgba(255,255,255,.5);
            font-size: .95rem;
            margin-top: .5rem;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .left-stats {
            margin-top: 3rem;
            display: flex;
            gap: 2rem;
            position: relative;
            z-index: 1;
        }
        .stat-box {
            text-align: center;
        }
        .stat-box .num {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--brand-yellow);
        }
        .stat-box .lbl {
            font-size: .75rem;
            color: rgba(255,255,255,.4);
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .divider-v {
            width: 1px;
            background: rgba(255,255,255,.1);
        }

        /* ── Right login form ──────────────────────────────────────────── */
        .right-panel {
            flex: 1;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            border-radius: 2rem 0 0 2rem;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
        }

        .login-card h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--brand-dark);
            margin-bottom: .25rem;
        }

        .login-card .subtitle {
            color: #8a94a6;
            font-size: .9rem;
            margin-bottom: 2rem;
        }

        .form-label {
            font-size: .83rem;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: .35rem;
        }

        .form-control {
            border: 1.5px solid #e2e8f0;
            border-radius: .6rem;
            padding: .7rem 1rem;
            font-size: .95rem;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-control:focus {
            border-color: var(--brand-yellow);
            box-shadow: 0 0 0 3px rgba(255,205,0,.2);
        }
        .form-control.is-invalid {
            border-color: #fc8181;
        }

        .input-group-text {
            border: 1.5px solid #e2e8f0;
            border-right: none;
            border-radius: .6rem 0 0 .6rem;
            background: #f8fafc;
            color: #8a94a6;
        }
        .input-group .form-control {
            border-left: none;
            border-radius: 0 .6rem .6rem 0;
        }
        .input-group:focus-within .input-group-text {
            border-color: var(--brand-yellow);
        }
        .input-group:focus-within .form-control {
            border-color: var(--brand-yellow);
            box-shadow: 0 0 0 3px rgba(255,205,0,.2);
        }

        .btn-login {
            background: var(--brand-dark);
            color: #fff;
            border: none;
            border-radius: .6rem;
            padding: .75rem;
            font-size: 1rem;
            font-weight: 600;
            width: 100%;
            transition: background .2s, transform .1s;
            position: relative;
            overflow: hidden;
        }
        .btn-login:hover {
            background: #29384f;
        }
        .btn-login:active {
            transform: scale(.98);
        }
        .btn-login .arrow {
            display: inline-block;
            transition: transform .2s;
        }
        .btn-login:hover .arrow {
            transform: translateX(4px);
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        .form-check-input:checked {
            background-color: var(--brand-dark);
            border-color: var(--brand-dark);
        }
        .form-check-label {
            font-size: .85rem;
            color: #4a5568;
        }

        .alert-danger {
            border-radius: .6rem;
            font-size: .875rem;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: #fff7e0;
            color: #b7791f;
            border: 1px solid #f6d860;
            border-radius: 2rem;
            padding: .3rem .85rem;
            font-size: .78rem;
            font-weight: 600;
            margin-bottom: 1.75rem;
        }

        /* ── Responsive ────────────────────────────────────────────────── */
        @media (max-width: 768px) {
            .left-panel { display: none; }
            .right-panel {
                border-radius: 0;
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>

{{-- Left decorative panel --}}
<div class="left-panel">
    <div class="brand-logo"><i class="bi bi-buildings"></i> Företags<span>katalogen</span></div>
    <div class="brand-tagline">{{ __('auth.platform_tag') }}</div>

    <div class="left-stats mt-4">
        <div class="stat-box">
            <div class="num"><i class="bi bi-shield-check" style="font-size:1.4rem"></i></div>
            <div class="lbl">{{ __('auth.secure') }}</div>
        </div>
        <div class="divider-v"></div>
        <div class="stat-box">
            <div class="num"><i class="bi bi-speedometer2" style="font-size:1.4rem"></i></div>
            <div class="lbl">{{ __('auth.fast') }}</div>
        </div>
        <div class="divider-v"></div>
        <div class="stat-box">
            <div class="num"><i class="bi bi-database" style="font-size:1.4rem"></i></div>
            <div class="lbl">{{ __('auth.data') }}</div>
        </div>
    </div>
</div>

{{-- Right login panel --}}
<div class="right-panel">
    <div class="login-card">

        <div class="admin-badge">
            <i class="bi bi-shield-lock-fill"></i> {{ __('auth.portal_badge') }}
        </div>

        <h1>{{ __('auth.welcome') }}</h1>
        <p class="subtitle">{{ __('auth.subtitle') }}</p>

        @if(session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            {{ session('error') }}
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            {{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label">{{ __('auth.email') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="admin@example.com"
                        required
                        autofocus
                    >
                </div>
            </div>

            {{-- Password --}}
            <div class="mb-3">
                <label for="password" class="form-label">{{ __('auth.password') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••"
                        required
                    >
                </div>
            </div>

            {{-- Remember + submit --}}
            <div class="remember-row">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">{{ __('auth.remember_me') }}</label>
                </div>
            </div>

            <button type="submit" class="btn-login">
                {{ __('auth.sign_in') }} <span class="arrow">→</span>
            </button>
        </form>

    </div>
</div>

<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
</body>
</html>
