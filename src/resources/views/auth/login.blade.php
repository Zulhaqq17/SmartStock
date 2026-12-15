<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | SmartStock ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --erp-cream: #F9F4EC;
            --erp-wheat: #EADBC8;
            --erp-wheat-soft: #F3E9DC;
            --erp-terracotta: #C25E3A;
            --erp-terracotta-hover: #A64B2B;
            --erp-coffee: #3B2314;
            --erp-coffee-deep: #2A180D;
            --erp-coffee-muted: #6F5647;
            --erp-white: #FFFFFF;
        }

        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--erp-cream);
            color: var(--erp-coffee);
        }

        .erp-split {
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }

        /* Left Brand / ERP Panel */
        .erp-brand-panel {
            flex: 0 0 46%;
            background-color: var(--erp-coffee);
            background-image:
                linear-gradient(
                    160deg,
                    rgba(42, 24, 13, 0.84) 0%,
                    rgba(59, 35, 20, 0.78) 55%,
                    rgba(42, 24, 13, 0.90) 100%
                ),
                url("{{ asset('images/bakery-warehouse.jpg') }}");
            background-size: cover;
            background-position: center;
            color: var(--erp-white);
            padding: 3rem 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            border-right: 4px solid var(--erp-terracotta);
        }

        /* Subtle architectural grid lines */
        .erp-brand-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(234, 219, 200, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(234, 219, 200, 0.04) 1px, transparent 1px);
            background-size: 48px 48px;
            pointer-events: none;
        }

        .erp-brand-content {
            position: relative;
            z-index: 1;
        }

        .erp-eyebrow {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--erp-wheat);
            border: 1px solid rgba(234, 219, 200, 0.28);
            background-color: rgba(255, 255, 255, 0.04);
            padding: 0.3rem 0.7rem;
            border-radius: 4px;
        }

        .erp-headline {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.22;
            letter-spacing: -0.02em;
            color: var(--erp-white);
        }

        .erp-subcopy {
            color: var(--erp-wheat);
            font-size: 0.96rem;
            line-height: 1.6;
            max-width: 440px;
        }

        .erp-feature-list {
            border-top: 1px solid rgba(234, 219, 200, 0.18);
            padding-top: 1.5rem;
            margin-top: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }

        .erp-feature-item {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
        }

        .erp-feature-icon {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: rgba(194, 94, 58, 0.22);
            border: 1px solid rgba(194, 94, 58, 0.5);
            color: var(--erp-wheat);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .erp-feature-title {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--erp-white);
            margin-bottom: 0.1rem;
        }

        .erp-feature-desc {
            font-size: 0.8rem;
            color: rgba(234, 219, 200, 0.78);
            margin: 0;
        }

        .erp-brand-footer {
            position: relative;
            z-index: 1;
            font-size: 0.78rem;
            color: rgba(234, 219, 200, 0.7);
            border-top: 1px solid rgba(234, 219, 200, 0.15);
            padding-top: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Right Form Panel */
        .erp-form-panel {
            flex: 1;
            background-color: var(--erp-cream);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.5rem;
        }

        .erp-form-wrapper {
            width: 100%;
            max-width: 440px;
        }

        .erp-form-card {
            background-color: var(--erp-white);
            border: 1px solid var(--erp-wheat);
            border-radius: 10px;
            padding: 2.25rem 2.25rem 2rem;
            box-shadow: 0 10px 30px rgba(59, 35, 20, 0.06);
        }

        .erp-form-title {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--erp-coffee);
            letter-spacing: -0.015em;
        }

        .erp-form-subtitle {
            font-size: 0.88rem;
            color: var(--erp-coffee-muted);
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--erp-coffee);
            margin-bottom: 0.4rem;
        }

        .form-control {
            border: 1px solid #D9C7B2;
            border-radius: 6px;
            padding: 0.62rem 0.85rem;
            font-size: 0.92rem;
            color: var(--erp-coffee);
            background-color: var(--erp-white);
        }

        .form-control:focus {
            border-color: var(--erp-terracotta);
            box-shadow: 0 0 0 0.2rem rgba(194, 94, 58, 0.18);
        }

        .erp-password-toggle {
            border: 1px solid #D9C7B2;
            border-left: 0;
            background-color: var(--erp-cream);
            color: var(--erp-coffee-muted);
            font-size: 0.8rem;
            font-weight: 500;
            padding: 0 0.85rem;
        }

        .erp-password-toggle:hover {
            background-color: var(--erp-wheat-soft);
            color: var(--erp-coffee);
        }

        .form-check-input:checked {
            background-color: var(--erp-terracotta);
            border-color: var(--erp-terracotta);
        }

        .form-check-input:focus {
            border-color: var(--erp-terracotta);
            box-shadow: 0 0 0 0.2rem rgba(194, 94, 58, 0.18);
        }

        .btn-erp-primary {
            background-color: var(--erp-terracotta);
            border-color: var(--erp-terracotta);
            color: var(--erp-white);
            font-weight: 600;
            font-size: 0.92rem;
            padding: 0.68rem 1rem;
            border-radius: 6px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-erp-primary:hover,
        .btn-erp-primary:focus {
            background-color: var(--erp-terracotta-hover);
            border-color: var(--erp-terracotta-hover);
            color: var(--erp-white);
        }

        .erp-dev-box {
            background-color: var(--erp-wheat-soft);
            border: 1px solid var(--erp-wheat);
            border-radius: 8px;
            padding: 0.9rem 1rem;
            margin-top: 1.25rem;
            font-size: 0.8rem;
            color: var(--erp-coffee);
        }

        .erp-dev-pill {
            display: inline-block;
            background-color: var(--erp-white);
            border: 1px solid #D9C7B2;
            color: var(--erp-coffee);
            border-radius: 5px;
            padding: 0.25rem 0.55rem;
            font-size: 0.76rem;
            font-weight: 500;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .erp-dev-pill:hover {
            border-color: var(--erp-terracotta);
            background-color: var(--erp-cream);
        }

        @media (max-width: 991.98px) {
            .erp-split {
                flex-direction: column;
            }
            .erp-brand-panel {
                flex: none;
                padding: 2rem 1.5rem;
                border-right: 0;
                border-bottom: 4px solid var(--erp-terracotta);
            }
            .erp-feature-list {
                display: none;
            }
            .erp-brand-footer {
                margin-top: 1.25rem;
            }
            .erp-form-card {
                padding: 1.75rem 1.35rem;
            }
        }
    </style>
</head>
<body>

<div class="erp-split">
    {{-- Left Panel: Corporate ERP Identity --}}
    <aside class="erp-brand-panel">
        <div class="erp-brand-content">
            <div class="d-flex align-items-center gap-2 mb-4">
                <svg width="34" height="34" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="32" height="32" rx="7" fill="#C25E3A"/>
                    <path d="M10 13.5L18 9L26 13.5V22.5L18 27L10 22.5V13.5Z" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
                    <path d="M10 13.5L18 18L26 13.5M18 18V27" stroke="#EADBC8" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
                <div>
                    <div class="fw-bold fs-5 lh-1 text-white">SmartStock</div>
                    <div style="font-size: 0.68rem; letter-spacing: 0.12em; color: #EADBC8;" class="text-uppercase mt-1">
                        Inventory &amp; Expiry ERP
                    </div>
                </div>
            </div>

            <span class="erp-eyebrow mb-3">Food Manufacturing Operations</span>
            <h1 class="erp-headline mb-3">
                Precision stock &amp; expiry control across every batch.
            </h1>
            <p class="erp-subcopy mb-0">
                Centralized inventory governance built to minimize raw-material spoilage, enforce FEFO dispatch, and keep production lines supplied.
            </p>

            <div class="erp-feature-list">
                <div class="erp-feature-item">
                    <div class="erp-feature-icon">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/>
                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">FEFO Batch Governance</div>
                        <p class="erp-feature-desc">Automated First-Expired-First-Out prioritization and near-expiry alerts.</p>
                    </div>
                </div>

                <div class="erp-feature-item">
                    <div class="erp-feature-icon">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                            <path d="M2 2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1z"/>
                            <path d="M5 4.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 3a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0 3a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">Auditable Stock Ledger</div>
                        <p class="erp-feature-desc">Traceable receiving, production usage, and role-based access control.</p>
                    </div>
                </div>

                <div class="erp-feature-item">
                    <div class="erp-feature-icon">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                            <path d="M0 0h1v15h15v1H0zm14.817 3.113a.5.5 0 0 1 .07.704l-4.5 5.5a.5.5 0 0 1-.74.037L7.06 6.767l-3.656 5.027a.5.5 0 0 1-.808-.588l4-5.5a.5.5 0 0 1 .758-.06l2.609 2.61 4.15-5.073a.5.5 0 0 1 .704-.07"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">AI Spoilage &amp; Reorder Insights</div>
                        <p class="erp-feature-desc">7-day demand forecasting with automated reorder recommendations.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="erp-brand-footer">
            <span>SmartStock Manufacturing Suite</span>
            <span>BITU 3923 &middot; Group K27</span>
        </div>
    </aside>

    {{-- Right Panel: Login Form --}}
    <main class="erp-form-panel">
        <div class="erp-form-wrapper">
            <div class="erp-form-card">
                <div class="mb-4">
                    <h2 class="erp-form-title mb-1">Sign in to your account</h2>
                    <p class="erp-form-subtitle mb-0">Enter your work credentials to access SmartStock.</p>
                </div>

                @if (session('success'))
                    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Work Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control"
                            placeholder="name@company.com"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="password" class="form-label">Password</label>
                            {{-- TODO (Module 1): "Forgot password?" link goes here --}}
                        </div>
                        <div class="input-group">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="btn erp-password-toggle" id="togglePassword" aria-label="Show password">
                                Show
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox" id="remember" name="remember" class="form-check-input" {{ old('remember') ? 'checked' : '' }}>
                            <label for="remember" class="form-check-label small" style="color: var(--erp-coffee-muted);">
                                Keep me signed in
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-erp-primary w-100">
                        Sign in to Workspace
                    </button>
                </form>
            </div>

            @if (app()->environment('local'))
                <div class="erp-dev-box">
                    <div class="fw-semibold mb-1">Development Quick-Fill <span class="fw-normal text-muted">(password: <code>password</code>)</span></div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="erp-dev-pill" data-dev-email="manager@dev.local">Manager</button>
                        <button type="button" class="erp-dev-pill" data-dev-email="warehouse@dev.local">Warehouse Staff</button>
                        <button type="button" class="erp-dev-pill" data-dev-email="production@dev.local">Production Worker</button>
                    </div>
                </div>
            @endif

            <p class="text-center small mt-3 mb-0" style="color: var(--erp-coffee-muted);">
                Authorized personnel only
        </div>
    </main>
</div>

<script>
    (function () {
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
            });
        }

        document.querySelectorAll('[data-dev-email]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('email').value = btn.getAttribute('data-dev-email');
                if (passwordInput) {
                    passwordInput.value = 'password';
                }
            });
        });
    })();
</script>
</body>
</html>
