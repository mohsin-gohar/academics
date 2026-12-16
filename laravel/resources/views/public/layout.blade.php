<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Academics — Modern Multi-School ERP Platform')</title>
    <meta name="description" content="@yield('meta_description', 'Academics — modern multi-tenant school management platform for admissions, attendance, courses, fee ledgers, HR, library, transport, and parent communication.')">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #14243B; --primary-blue: #315EAA; --accent-teal: #168F8A;
            --bg-light: #F6F7F9; --text-main: #182230; --text-secondary: #667085; --border: #E5E8ED;
            --shadow-sm: 0 1px 2px rgba(16,24,40,.05);
            --shadow-md: 0 4px 12px -2px rgba(16,24,40,.08), 0 2px 4px -2px rgba(16,24,40,.04);
            --shadow-lg: 0 16px 32px -8px rgba(16,24,40,.12);
            --radius: 14px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 96px; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg-light); color: var(--text-main); line-height: 1.6; margin: 0; overflow-x: hidden; -webkit-font-smoothing: antialiased; }
        h1, h2, h3, h4, h5, h6, .brand-font { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.025em; color: var(--primary); }
        a { text-decoration: none; }
        section[id], [id].anchor { scroll-margin-top: 96px; }
        :focus-visible { outline: 2px solid var(--primary-blue); outline-offset: 2px; border-radius: 6px; }

        .ac-container { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        .ac-section { padding: 64px 0; }
        .ac-section-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 28px; }
        .ac-section-head h2 { font-size: clamp(1.45rem, 2.6vw, 1.85rem); font-weight: 800; margin: 0 0 4px; }
        .ac-section-head p { margin: 0; font-size: .92rem; color: var(--text-secondary); }
        .ac-eyebrow { display: inline-flex; align-items: center; gap: 8px; padding: 5px 12px; border-radius: 999px; background: #EEF4FF; color: var(--primary-blue); font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }

        /* Navigation */
        .ac-nav { position: sticky; top: 0; z-index: 1030; background: rgba(255,255,255,.92); backdrop-filter: saturate(180%) blur(12px); border-bottom: 1px solid var(--border); }
        .ac-nav-inner { height: 72px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .ac-brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1.15rem; color: var(--primary); }
        .ac-brand:hover { color: var(--primary); }
        .ac-brand-icon { width: 38px; height: 38px; border-radius: 10px; background: var(--primary); display: grid; place-items: center; box-shadow: var(--shadow-sm); }
        .ac-nav-links { display: flex; align-items: center; gap: 4px; }
        .ac-nav-links a { font-size: .9rem; font-weight: 500; color: var(--text-secondary); padding: 8px 12px; border-radius: 8px; transition: color .15s, background .15s; }
        .ac-nav-links a:hover { color: var(--primary); background: var(--bg-light); }
        .ac-nav-links a.active { color: var(--primary); font-weight: 600; background: #EEF4FF; }
        .ac-nav-actions { display: flex; align-items: center; gap: 8px; }
        .ac-menu-btn { display: none; width: 42px; height: 42px; border: 1px solid var(--border); border-radius: 10px; background: #fff; color: var(--primary); }
        .ac-mobile-menu { display: none; border-top: 1px solid var(--border); background: #fff; padding: 12px 20px 18px; }
        .ac-mobile-menu.open { display: block; }
        .ac-mobile-menu a.link { display: block; padding: 11px 4px; color: var(--text-main); font-weight: 500; border-bottom: 1px solid var(--border); }
        .ac-mobile-menu .ac-mobile-cta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 14px; }

        /* Buttons */
        .ac-btn-primary, .ac-btn-outline { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 10px; padding: 10px 18px; font-size: .9rem; font-weight: 600; line-height: 1.2; white-space: nowrap; transition: background .18s, border-color .18s, color .18s, box-shadow .18s, transform .18s; cursor: pointer; }
        .ac-btn-primary { background: var(--primary); color: #fff; border: 1px solid var(--primary); box-shadow: var(--shadow-sm); }
        .ac-btn-primary:hover { background: var(--primary-blue); border-color: var(--primary-blue); color: #fff; box-shadow: var(--shadow-md); transform: translateY(-1px); }
        .ac-btn-primary:active, .ac-btn-outline:active { transform: translateY(0); }
        .ac-btn-outline { background: #fff; color: var(--primary); border: 1px solid var(--border); }
        .ac-btn-outline:hover { border-color: var(--primary); color: var(--primary); background: var(--bg-light); }
        .ac-btn-lg { padding: 13px 22px; font-size: .95rem; }
        .ac-btn-sm { padding: 7px 14px; font-size: .82rem; }
        .ac-btn-icon { width: 42px; padding: 10px 0; }

        /* Cards */
        .ac-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; height: 100%; box-shadow: var(--shadow-sm); transition: box-shadow .2s, transform .2s, border-color .2s; }
        .ac-card-hover:hover { box-shadow: var(--shadow-lg); transform: translateY(-3px); border-color: #D5DAE1; }
        .ac-card-flex { display: flex; flex-direction: column; }
        .ac-card-flex .ac-card-footer { margin-top: auto; }
        .ac-avatar { width: 50px; height: 50px; border-radius: 12px; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 1.02rem; flex-shrink: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        .ac-code { font-size: .7rem; letter-spacing: .1em; text-transform: uppercase; font-weight: 700; color: var(--text-secondary); }
        .ac-stats { display: flex; flex-wrap: wrap; gap: 6px 18px; font-size: .82rem; color: var(--text-secondary); padding: 12px 0; border-top: 1px solid var(--border); }
        .ac-stats span { white-space: nowrap; }
        .ac-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        /* Forms */
        .form-control, .form-select { border-color: var(--border); border-radius: 10px; padding: 10px 14px; font-size: .92rem; line-height: 1.5; height: 44px; transition: border-color .15s, box-shadow .15s; }
        textarea.form-control { height: auto; }
        .form-select { padding-right: 38px; appearance: none !important; -webkit-appearance: none !important; -moz-appearance: none !important; background-repeat: no-repeat; background-position: right 12px center; background-size: 14px 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(49,94,170,.12); }
        .form-control::placeholder { color: #98A2B3; }
        .form-label { font-size: .84rem; font-weight: 600; color: var(--text-main); margin-bottom: 6px; }

        /* Footer */
        .ac-footer { background: #fff; border-top: 1px solid var(--border); padding: 56px 0 28px; margin-top: 72px; }
        .ac-footer a { color: var(--text-secondary); transition: color .15s; }
        .ac-footer a:hover { color: var(--primary); }
        .ac-footer h6 { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 14px; }

        @media (max-width: 991.98px) {
            .ac-nav-links, .ac-nav-actions .d-desktop { display: none !important; }
            .ac-menu-btn { display: inline-grid; place-items: center; }
            .ac-section { padding: 48px 0; }
        }
        @media (max-width: 575.98px) {
            .ac-container { padding: 0 16px; }
            .ac-card { padding: 20px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; scroll-behavior: auto !important; } }
    </style>
    @stack('styles')
</head>
<body>
    <header class="ac-nav">
        <div class="ac-container ac-nav-inner">
            <a href="{{ route('home') }}" class="ac-brand brand-font" aria-label="Academics home">
                <span class="ac-brand-icon"><i class="fas fa-graduation-cap" style="color:#2FC3BC;"></i></span>
                <span>Academics</span>
            </a>

            <nav class="ac-nav-links" aria-label="Primary">
                <a href="{{ route('home') }}#features">Features</a>
                <a href="{{ route('schools.directory') }}" class="{{ request()->routeIs('schools.directory') ? 'active' : '' }}">Schools Directory</a>
                <a href="{{ route('public.events') }}" class="{{ request()->routeIs('public.events') ? 'active' : '' }}">Events</a>
                <a href="{{ route('public.contact') }}" class="{{ request()->routeIs('public.contact') ? 'active' : '' }}">Contact</a>
            </nav>

            <div class="ac-nav-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="ac-btn-primary d-desktop"><i class="fas fa-chart-pie"></i> Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="ac-btn-outline d-desktop">Sign In</a>
                    <a href="{{ route('register') }}" class="ac-btn-primary d-desktop">Start Free Month</a>
                @endauth
                <button type="button" class="ac-menu-btn" id="acMenuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="acMobileMenu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
        <div class="ac-mobile-menu" id="acMobileMenu">
            <a class="link" href="{{ route('home') }}#features">Features</a>
            <a class="link" href="{{ route('schools.directory') }}">Schools Directory</a>
            <a class="link" href="{{ route('public.events') }}">Events</a>
            <a class="link" href="{{ route('public.contact') }}">Contact</a>
            <div class="ac-mobile-cta">
                @auth
                    <a href="{{ route('dashboard') }}" class="ac-btn-primary" style="grid-column: span 2;"><i class="fas fa-chart-pie"></i> Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="ac-btn-outline">Sign In</a>
                    <a href="{{ route('register') }}" class="ac-btn-primary">Free Trial</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="ac-footer">
        <div class="ac-container">
            <div class="row g-4 pb-4 border-bottom">
                <div class="col-lg-4">
                    <a href="{{ route('home') }}" class="ac-brand brand-font mb-2">
                        <span class="ac-brand-icon"><i class="fas fa-graduation-cap" style="color:#2FC3BC;"></i></span>
                        <span>Academics</span>
                    </a>
                    <p class="small mt-3 mb-0" style="color: var(--text-secondary); max-width: 340px;">
                        Enterprise multi-school ERP for admissions, attendance, fee ledgers, HR, library, transport, and parent engagement.
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h6>Platform</h6>
                    <ul class="list-unstyled small mb-0 d-grid gap-2">
                        <li><a href="{{ route('home') }}#features">Capabilities</a></li>
                        <li><a href="{{ route('schools.directory') }}">Schools Directory</a></li>
                        <li><a href="{{ route('public.events') }}">Academic Events</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <h6>Get Started</h6>
                    <ul class="list-unstyled small mb-0 d-grid gap-2">
                        <li><a href="{{ route('register') }}">Register Your School</a></li>
                        <li><a href="{{ route('login') }}">Portal Sign In</a></li>
                        <li><a href="{{ route('public.contact') }}">Contact Sales</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Security & Isolation</h6>
                    <p class="small mb-0" style="color: var(--text-secondary);">10-role RBAC, strict per-school data isolation, offline fee audit trails, and encrypted sessions.</p>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 small" style="color: var(--text-secondary);">
                <span>&copy; {{ date('Y') }} Academics ERP. Built for modern educational institutions.</span>
                <a href="mailto:support@academics.app"><i class="fas fa-envelope me-1"></i> support@academics.app</a>
            </div>
        </div>
    </footer>

    <script nonce="{{ \App\Support\Csp::nonce() }}">
        (function () {
            var btn = document.getElementById('acMenuBtn'), menu = document.getElementById('acMobileMenu');
            if (!btn || !menu) return;
            btn.addEventListener('click', function () {
                var open = menu.classList.toggle('open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
                btn.innerHTML = open ? '<i class="fas fa-xmark"></i>' : '<i class="fas fa-bars"></i>';
            });
            menu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { menu.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); btn.innerHTML = '<i class="fas fa-bars"></i>'; }); });
        })();
    </script>
    @include('partials.app-behaviors')
    @stack('scripts')
</body>
</html>
