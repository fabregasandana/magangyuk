<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Terjadi Kesalahan') | MagangYuk</title>
    <style>
        :root {
            --ink: #10182b;
            --muted: #5b6b8c;
            --primary: #0b5ed7;
            --primary-soft: #e8f0fe;
            --surface: #ffffff;
            --page: linear-gradient(180deg, #eef4fd 0%, #f7faff 60%, #ffffff 100%);
        }

        * { box-sizing: border-box; margin: 0; }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--page);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .error-shell {
            width: 100%;
            max-width: 560px;
            text-align: center;
        }

        .error-logo {
            width: 84px;
            height: 88px;
            margin: 0 auto 22px;
            display: grid;
            place-items: center;
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 18px 40px -22px rgba(11, 94, 215, 0.55);
        }

        .error-logo img {
            width: 62px;
            height: 66px;
            object-fit: contain;
        }

        .error-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            background: var(--primary-soft);
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .error-badge::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .error-code {
            margin: 18px 0 6px;
            font-size: clamp(72px, 16vw, 120px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.05em;
            background: linear-gradient(140deg, var(--primary), #123a75);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .error-title {
            font-size: clamp(20px, 4vw, 26px);
            font-weight: 800;
            margin-bottom: 10px;
        }

        .error-copy {
            color: var(--muted);
            font-size: 0.95rem;
            line-height: 1.65;
            max-width: 420px;
            margin: 0 auto 28px;
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        .error-actions a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 14px;
            font-size: 0.92rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .error-actions a:hover { transform: translateY(-1px); }

        .error-actions .primary {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 14px 30px -14px rgba(11, 94, 215, 0.6);
        }

        .error-actions .ghost {
            background: #fff;
            color: var(--ink);
            border: 1px solid #dbe4f3;
        }

        .error-foot {
            margin-top: 34px;
            font-size: 0.78rem;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <main class="error-shell">
        <div class="error-logo">
            <img src="{{ asset('images/kominfo-mark.png') }}" alt="Logo Kominfo">
        </div>

        <span class="error-badge">@yield('badge', 'MagangYuk 2026')</span>

        <p class="error-code">@yield('code')</p>

        <h1 class="error-title">@yield('title-text', 'Terjadi kesalahan')</h1>

        <p class="error-copy">@yield('message')</p>

        <div class="error-actions">
            <a class="primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">
                ← Kembali
            </a>
            <a class="ghost" href="{{ auth()->check() ? url('/') : route('login') }}">
                {{ auth()->check() ? 'Beranda' : 'Halaman Masuk' }}
            </a>
        </div>

        <p class="error-foot">© {{ date('Y') }} MagangYuk — Kementerian Komunikasi dan Digital</p>
    </main>
</body>
</html>