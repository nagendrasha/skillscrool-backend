<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Moderation') — SkillScroll Admin</title>
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --surface-alt: #0b1220;
            --border: #334155;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .brand { font-weight: 700; font-size: 1.1rem; color: #fff; }
        .brand span { color: var(--accent); }
        .container { max-width: 1200px; margin: 0 auto; padding: 1.5rem; }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .stat {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1rem;
        }
        .stat .label { font-size: 0.8rem; color: var(--muted); text-transform: uppercase; }
        .stat .value { font-size: 1.75rem; font-weight: 700; margin-top: 0.25rem; }
        .tabs { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; }
        .tab {
            padding: 0.45rem 0.9rem;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--surface-alt);
            color: var(--text);
            font-size: 0.875rem;
        }
        .tab.active { background: var(--accent); color: #0f172a; border-color: var(--accent); font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            text-align: left;
            padding: 0.75rem 0.6rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
            vertical-align: top;
        }
        th { color: var(--muted); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .badge {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-pending { background: rgba(245, 158, 11, 0.2); color: #fcd34d; }
        .badge-approved { background: rgba(34, 197, 94, 0.2); color: #86efac; }
        .badge-rejected { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
        .badge-removed { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }
        .btn {
            display: inline-block;
            padding: 0.45rem 0.85rem;
            border-radius: 6px;
            border: none;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            color: #fff;
        }
        .btn-approve { background: #16a34a; }
        .btn-reject { background: #dc2626; }
        .btn-remove { background: #475569; }
        .btn-primary { background: var(--accent); color: #0f172a; }
        .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
        input[type="text"], input[type="email"], input[type="password"], textarea {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--surface-alt);
            color: var(--text);
            font-size: 0.9rem;
        }
        .alert { padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; }
        .alert-success { background: rgba(34, 197, 94, 0.15); border: 1px solid #16a34a; color: #bbf7d0; }
        .alert-error { background: rgba(239, 68, 68, 0.15); border: 1px solid #dc2626; color: #fecaca; }
        .muted { color: var(--muted); font-size: 0.85rem; }
        .inline-form { display: inline; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 0.4rem; }
        .pagination { display: flex; gap: 0.5rem; margin-top: 1rem; align-items: center; }
    </style>
</head>
<body>
    @auth
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:1.25rem;">
            <a href="{{ route('admin.videos.index') }}" class="brand">Skill<span>Scroll</span> Admin</a>
            <nav style="display:flex;gap:1rem;font-size:0.9rem;">
                <a href="{{ route('admin.videos.index') }}" style="color:{{ request()->routeIs('admin.videos.*') ? 'var(--accent)' : 'var(--muted)' }};">Moderation</a>
                <a href="{{ route('admin.ads.index') }}" style="color:{{ request()->routeIs('admin.ads.*') ? 'var(--accent)' : 'var(--muted)' }};">Ads &amp; AdMob</a>
            </nav>
        </div>
        <div style="display:flex;align-items:center;gap:1rem;">
            <span class="muted">{{ auth()->user()->name }} ({{ auth()->user()->email }})</span>
            <form method="POST" action="{{ route('admin.logout') }}" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-ghost">Logout</button>
            </form>
        </div>
    </header>
    @endauth

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
