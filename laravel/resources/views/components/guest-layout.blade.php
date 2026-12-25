<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Sign In' }} — {{ config('app.name', 'Academics ERP') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #F6F7F9; color: #182230; -webkit-font-smoothing: antialiased; }
        h1, h2, h3, .brand { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.025em; }
        .ac-input { display: block; width: 100%; border: 1px solid #E5E8ED; border-radius: 10px; padding: 10px 14px; font-size: .9rem; background: #fff; transition: border-color .15s, box-shadow .15s; }
        .ac-input::placeholder { color: #98A2B3; text-transform: none; }
        .ac-input:focus { outline: none; border-color: #315EAA; box-shadow: 0 0 0 4px rgba(49,94,170,.12); }
        .ac-label { display: block; font-size: .8rem; font-weight: 600; color: #182230; margin-bottom: 6px; }
        .ac-pw { position: relative; }
        .ac-pw .ac-input { padding-right: 44px; }
        .ac-pw-toggle { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border-radius: 8px; color: #667085; display: grid; place-items: center; transition: background .15s, color .15s; }
        .ac-pw-toggle:hover { background: #F2F4F7; color: #14243B; }
        .ac-pw-toggle:focus-visible { outline: 2px solid #315EAA; outline-offset: 1px; }
        .ac-submit { width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px; padding: 11px 16px; border-radius: 10px; font-size: .9rem; font-weight: 600; color: #fff; background: #14243B; transition: background .18s, box-shadow .18s, transform .18s; }
        .ac-submit:hover { background: #315EAA; box-shadow: 0 6px 16px -4px rgba(49,94,170,.4); transform: translateY(-1px); }
    </style>
    <style>
        body.ac-signin {background:radial-gradient(ellipse at 18% 28%,#503e0e 0,transparent 44%),radial-gradient(ellipse at 95% 100%,#44340d,transparent 48%),#101113}
        .ac-signin .brand,.ac-signin>div>p a {color:#fff}
        .ac-signin .brand span,.ac-signin .ac-submit {background:#ffd132;color:#151515}
        .ac-signin .brand i,.ac-signin form h1 {color:#151515}
        .ac-signin .ac-submit:hover {background:#f4bf0c}
        .ac-signin form input:focus {border-color:#b58100;box-shadow:0 0 0 3px #ffc71433}
    </style>
</head>
<body class="{{ request()->routeIs('login') ? 'ac-signin' : '' }} min-h-screen flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-6">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-[#14243B] font-extrabold text-xl brand" aria-label="Academics home">
            <span class="w-10 h-10 rounded-xl bg-[#14243B] text-white inline-flex items-center justify-center shadow-sm">
                <i class="fas fa-graduation-cap text-[#2FC3BC]"></i>
            </span>
            Academics
        </a>
    </div>
    <div class="sm:mx-auto w-full sm:max-w-lg">
        <div class="bg-white py-8 px-5 sm:px-10 shadow-[0_16px_32px_-8px_rgba(16,24,40,.10)] border border-[#E5E8ED] rounded-2xl">
            {{ $slot }}
        </div>
        <p class="text-center text-xs text-slate-500 mt-6">
            <a href="{{ route('home') }}" class="text-[#315EAA] font-medium hover:underline">&larr; Back to Website</a>
            <span class="mx-1.5">&middot;</span>
            <a href="{{ route('schools.directory') }}" class="text-[#315EAA] font-medium hover:underline">Schools Directory</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        });
    </script>
</body>
</html>
