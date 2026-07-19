<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title', 'Admin WebGIS Stunting')
    </title>

    <style>
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg: #f4f6fb;
            --card: #ffffff;
            --border: #e3e8f0;
            --text: #18202e;
            --muted: #64748b;

            --red: #e53e3e;
            --red-soft: #fff0f0;

            --orange: #ea580c;
            --orange-soft: #fff7ed;

            --yellow: #d69e2e;
            --yellow-soft: #fffbeb;

            --green: #15803d;
            --green-soft: #f0fff4;

            --blue: #2563eb;
            --blue-soft: #eff6ff;

            --sidebar: #1e2a3b;
        }

        html.dark {
            --bg: #0d1117;
            --card: #161b27;
            --border: #293347;
            --text: #e2e8f0;
            --muted: #94a3b8;

            --red-soft: #2d1515;
            --orange-soft: #321b0e;
            --yellow-soft: #2a1f00;
            --green-soft: #0f2318;
            --blue-soft: #0f1e3d;

            --sidebar: #111827;
        }

        body {
            min-height: 100vh;
            display: flex;

            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.5;

            color: var(--text);
            background: var(--bg);

            transition:
                background .2s,
                color .2s;
        }

        a {
            color: inherit;
        }

        button,
        input,
        select {
            font: inherit;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;

            width: 220px;

            display: flex;
            flex-direction: column;

            color: #ffffff;
            background: var(--sidebar);
        }

        .sidebar-brand {
            padding: 1.25rem;

            border-bottom: 1px solid rgba(255, 255, 255, .08);
        }

        .sidebar-brand-name {
            font-size: .95rem;
            font-weight: 700;
        }

        .sidebar-brand-sub {
            margin-top: .15rem;

            font-size: .72rem;
            color: rgba(255, 255, 255, .45);
        }

        .sidebar-nav {
            flex: 1;

            padding: .75rem;
        }

        .nav-section-label {
            padding: .6rem .5rem .3rem;

            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;

            color: rgba(255, 255, 255, .3);
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: .6rem;

            margin-bottom: .15rem;
            padding: .55rem .75rem;

            border-radius: 6px;

            color: rgba(255, 255, 255, .65);
            font-size: .85rem;
            font-weight: 500;
            text-decoration: none;

            transition: .15s;
        }

        .nav-item:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, .08);
        }

        .nav-item.active {
            color: #ffffff;
            background: var(--blue);
        }

        .nav-icon {
            width: 20px;

            text-align: center;
        }

        .sidebar-footer {
            padding: .75rem;

            border-top: 1px solid rgba(255, 255, 255, .08);
        }

        .sidebar-user {
            display: flex;
            align-items: center;
            gap: .6rem;

            padding: .5rem .75rem;

            color: rgba(255, 255, 255, .6);
            font-size: .8rem;
        }

        /* MAIN */

        .main {
            flex: 1;

            min-width: 0;
            min-height: 100vh;
            margin-left: 220px;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;

            min-height: 58px;
            padding: .75rem 1.5rem;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;

            background: var(--card);
            border-bottom: 1px solid var(--border);
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 700;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .content {
            padding: 1.5rem;
        }

        /* BUTTON */

        .btn {
            min-height: 36px;
            padding: .42rem .9rem;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;

            border: 1px solid var(--border);
            border-radius: 6px;

            color: var(--text);
            background: var(--card);

            font-size: .82rem;
            font-weight: 600;
            text-decoration: none;

            cursor: pointer;
            transition: .15s;
        }

        .btn:hover {
            background: var(--bg);
        }

        .btn-primary {
            color: #ffffff;
            background: var(--blue);
            border-color: var(--blue);
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-danger {
            color: #ffffff;
            background: var(--red);
            border-color: var(--red);
        }

        .btn-danger:hover {
            background: #c53030;
        }

        /* ALERT */

        .alert {
            margin-bottom: 1rem;
            padding: .8rem 1rem;

            border-radius: 8px;

            font-size: .86rem;
        }

        .alert-success {
            color: #166534;
            background: #dcfce7;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            color: #991b1b;
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        html.dark .alert-success {
            color: #86efac;
            background: #052e16;
            border-color: #166534;
        }

        html.dark .alert-error {
            color: #fca5a5;
            background: #450a0a;
            border-color: #991b1b;
        }

        .alert ul {
            margin-top: .35rem;
            padding-left: 1.2rem;
        }

        /* CARD */

        .card {
            overflow: hidden;

            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .card-header {
            min-height: 58px;
            padding: .9rem 1.2rem;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            flex-wrap: wrap;

            border-bottom: 1px solid var(--border);
        }

        .card-title {
            font-size: .95rem;
            font-weight: 700;
        }

        .card-subtitle {
            margin-top: .15rem;

            color: var(--muted);
            font-size: .76rem;
        }

        .card-body {
            padding: 1.3rem;
        }

        .card-footer {
            padding: 1rem 1.3rem;

            display: flex;
            align-items: center;
            gap: .75rem;

            background: var(--bg);
            border-top: 1px solid var(--border);
        }

        /* FORM */

        .form-section {
            margin-bottom: 1.75rem;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .form-section-title {
            margin-bottom: 1rem;
            padding-bottom: .55rem;

            color: var(--muted);
            border-bottom: 1px solid var(--border);

            font-size: .75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .7px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .form-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: .35rem;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-label {
            font-size: .82rem;
            font-weight: 600;
        }

        .required {
            color: var(--red);
        }

        .form-control {
            width: 100%;
            min-height: 40px;
            padding: .55rem .8rem;

            color: var(--text);
            background: var(--bg);

            border: 1.5px solid var(--border);
            border-radius: 7px;

            transition: .15s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        .form-control[readonly] {
            cursor: not-allowed;
            opacity: .85;
        }

        .form-control.is-invalid {
            border-color: var(--red);
        }

        .form-help {
            color: var(--muted);
            font-size: .73rem;
        }

        .error-message {
            color: var(--red);
            font-size: .75rem;
        }

        /* STATUS PREVIEW */

        .preview-box {
            min-height: 40px;
            padding: .55rem .8rem;

            display: flex;
            align-items: center;

            border: 1.5px solid var(--border);
            border-radius: 7px;

            font-weight: 700;
        }

        .preview-very-low {
            color: var(--blue);
            background: var(--blue-soft);
            border-color: #93c5fd;
        }

        .preview-low {
            color: var(--green);
            background: var(--green-soft);
            border-color: #86efac;
        }

        .preview-medium {
            color: #92400e;
            background: var(--yellow-soft);
            border-color: #fde68a;
        }

        .preview-high {
            color: var(--orange);
            background: var(--orange-soft);
            border-color: #fdba74;
        }

        .preview-very-high,
        .preview-invalid {
            color: #b91c1c;
            background: var(--red-soft);
            border-color: #fecaca;
        }

        /* FILTER */

        .filter-row {
            display: flex;
            align-items: flex-end;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: .25rem;
        }

        .filter-group label {
            color: var(--muted);
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .filter-select,
        .search-input {
            min-height: 36px;
            padding: .4rem .7rem;

            color: var(--text);
            background: var(--bg);

            border: 1px solid var(--border);
            border-radius: 6px;
        }

        .search-input {
            width: 220px;
        }

        /* TABLE */

        .table-scroll {
            overflow-x: auto;
        }

        table {
            width: 100%;

            border-collapse: collapse;

            font-size: .82rem;
        }

        thead th {
            padding: .6rem .85rem;

            color: var(--muted);
            background: var(--bg);

            border-bottom: 1px solid var(--border);

            font-size: .7rem;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .4px;

            white-space: nowrap;
        }

        tbody td {
            padding: .65rem .85rem;

            border-bottom: 1px solid var(--border);

            white-space: nowrap;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: var(--bg);
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--muted);
        }

        .badge {
            padding: .22rem .6rem;

            display: inline-flex;
            align-items: center;
            gap: .25rem;

            border-radius: 100px;

            font-size: .72rem;
            font-weight: 700;
        }

        .badge-green {
            color: var(--green);
            background: var(--green-soft);
        }

        .badge-blue {
            color: var(--blue);
            background: var(--blue-soft);
        }

        .badge-yellow {
            color: #92400e;
            background: var(--yellow-soft);
        }

        .badge-orange {
            color: var(--orange);
            background: var(--orange-soft);
        }

        .badge-red {
            color: #b91c1c;
            background: var(--red-soft);
        }

        .badge-neutral {
            color: var(--muted);
            background: var(--bg);
        }

        .action-buttons {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
        }

        .action-buttons form {
            margin: 0;
        }

        .empty-state {
            padding: 2rem !important;

            color: var(--muted);
            text-align: center;
        }

        .pagination-wrapper {
            padding: 1rem 1.2rem;

            border-top: 1px solid var(--border);
        }

        @media (max-width: 900px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main {
                margin-left: 0;
            }

            .form-grid,
            .form-grid-3 {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
            }

            .topbar-right {
                flex-wrap: wrap;
                justify-content: flex-end;
            }
        }

        @media (max-width: 600px) {
            .content {
                padding: 1rem;
            }

            .card-body {
                padding: 1rem;
            }

            .search-input {
                width: 100%;
            }

            .filter-row {
                width: 100%;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-name">
                WebGIS Stunting
            </div>

            <div class="sidebar-brand-sub">
                Kabupaten Tanah Laut
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">
                Menu
            </div>

            <a
                href="{{ route('home') }}"
                class="nav-item"
            >
                <span class="nav-icon">🏠</span>
                Halaman Utama
            </a>

            <a
                href="{{ route('admin.dashboard') }}"
                class="nav-item {{ request()->routeIs('admin.dashboard')
                    ? 'active'
                    : '' }}"
            >
                <span class="nav-icon">📊</span>
                Dashboard
            </a>

            <a
                href="{{ route('admin.stuntings.index') }}"
                class="nav-item {{ request()->routeIs('admin.stuntings.*')
                    ? 'active'
                    : '' }}"
            >
                <span class="nav-icon">📋</span>
                Data Stunting
            </a>

            <div
                class="nav-section-label"
                style="margin-top: .75rem;"
            >
                Akun
            </div>

            <a
                href="{{ route('logout') }}"
                class="nav-item"
            >
                <span class="nav-icon">🚪</span>
                Logout
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <span>👤</span>

                <span>
                    {{ auth()->user()?->username
                        ?? auth()->user()?->name
                        ?? 'Admin' }}
                </span>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-title">
                @yield('page-title', 'Data Stunting')
            </div>

            <div class="topbar-right">
                @yield('topbar-actions')

                <button
                    type="button"
                    class="btn"
                    id="themeButton"
                    aria-label="Ubah tema"
                >
                    🌙
                </button>

                <a
                    href="{{ route('logout') }}"
                    class="btn btn-danger"
                >
                    Logout
                </a>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <strong>Ada data yang perlu diperbaiki:</strong>

                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        const themeButton = document.getElementById('themeButton');

        function applyTheme() {
            const savedTheme = localStorage.getItem('theme');

            const systemDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            const dark = savedTheme
                ? savedTheme === 'dark'
                : systemDark;

            document.documentElement.classList.toggle(
                'dark',
                dark
            );

            themeButton.textContent = dark ? '☀️' : '🌙';
        }

        themeButton.addEventListener('click', function () {
            const dark =
                document.documentElement.classList.toggle('dark');

            localStorage.setItem(
                'theme',
                dark ? 'dark' : 'light'
            );

            themeButton.textContent = dark ? '☀️' : '🌙';
        });

        applyTheme();
    </script>

    @stack('scripts')
</body>

</html>