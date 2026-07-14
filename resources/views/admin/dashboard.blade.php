<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Dashboard Admin — WebGIS Stunting Tanah Laut
    </title>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>

    <link
        rel="stylesheet"
        href="{{ asset('css/admin-stunting-dashboard.css') }}"
    >
</head>

<body>

    {{-- SIDEBAR --}}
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
                <span class="nav-icon">
                    🏠
                </span>

                Halaman Utama
            </a>

            <a
                href="{{ route('admin.dashboard') }}"
                class="nav-item active"
            >
                <span class="nav-icon">
                    📊
                </span>

                Dashboard
            </a>

            <a
                href="{{ route('admin.stuntings.index') }}"
                class="nav-item"
            >
                <span class="nav-icon">
                    📋
                </span>

                Data Stunting
            </a>

            <a
                href="{{ route('admin.stuntings.import') }}"
                class="nav-item"
            >
                <span class="nav-icon">
                    📥
                </span>

                Import Excel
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
                <span class="nav-icon">
                    🚪
                </span>

                Logout
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <span>
                    👤
                </span>

                <span>
                    {{ auth()->user()?->username
                        ?? auth()->user()?->name
                        ?? 'Admin' }}
                </span>
            </div>
        </div>
    </aside>

    {{-- MAIN --}}
    <div class="main">

        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="topbar-title">
                Dashboard Admin
            </div>

            <div class="topbar-right">

                {{-- PILIH TAHUN --}}
                <div class="topbar-filter-group">
                    <label for="globalTahun">
                        Tahun Data
                    </label>

                    <select
                        class="filter-select"
                        id="globalTahun"
                    >
                        @foreach ($tahunTersedia as $tahun)
                            <option
                                value="{{ $tahun }}"
                                @selected(
                                    (int) $tahun
                                    === (int) $tahunAktif
                                )
                            >
                                {{ $tahun }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- DARK MODE --}}
                <button
                    type="button"
                    class="btn-sm"
                    id="themeBtn"
                    aria-label="Ubah tema"
                >
                    🌙
                </button>

                <a
                    href="{{ route('logout') }}"
                    class="btn-sm btn-logout"
                >
                    Logout
                </a>
            </div>
        </header>

        {{-- CONTENT --}}
        <main class="content">

            {{-- KPI --}}
            <div class="kpi-grid">

                {{-- ZONA MERAH --}}
                <div class="kpi red">
                    <div class="kpi-icon">
                        🔴
                    </div>

                    <div
                        class="kpi-val"
                        id="kpiZonaMerah"
                    >
                        —
                    </div>

                    <div class="kpi-label">
                        Zona Merah (&gt;10%)
                    </div>

                    <div
                        class="kpi-sub up"
                        id="kpiZonaMerahSub"
                    >
                        —
                    </div>
                </div>

                {{-- ZONA KUNING --}}
                <div class="kpi yellow">
                    <div class="kpi-icon">
                        🟡
                    </div>

                    <div
                        class="kpi-val"
                        id="kpiZonaKuning"
                    >
                        —
                    </div>

                    <div class="kpi-label">
                        Zona Kuning (5–10%)
                    </div>

                    <div
                        class="kpi-sub neutral"
                        id="kpiZonaKuningSub"
                    >
                        —
                    </div>
                </div>

                {{-- ZONA HIJAU --}}
                <div class="kpi green">
                    <div class="kpi-icon">
                        🟢
                    </div>

                    <div
                        class="kpi-val"
                        id="kpiZonaHijau"
                    >
                        —
                    </div>

                    <div class="kpi-label">
                        Zona Hijau (&lt;5%)
                    </div>

                    <div
                        class="kpi-sub down"
                        id="kpiZonaHijauSub"
                    >
                        —
                    </div>
                </div>

                {{-- PREVALENSI KABUPATEN --}}
                <div class="kpi blue">
                    <div class="kpi-icon">
                        📍
                    </div>

                    <div
                        class="kpi-val"
                        id="kpiPrev"
                    >
                        —
                    </div>

                    <div class="kpi-label">
                        Prevalensi Kabupaten
                    </div>

                    <div
                        class="kpi-sub neutral"
                        id="kpiPrevSub"
                    >
                        —
                    </div>
                </div>
            </div>
{{-- TREN PREVALENSI TAHUNAN --}}
<div
    class="chart-card"
    style="margin-bottom: 1.25rem;"
>
    <div class="chart-header">
        <div>
            <div
                class="chart-title"
                id="trendChartTitle"
            >
                Tren Prevalensi Stunting Tahunan
            </div>

            <div
                class="chart-sub"
                id="trendChartSub"
            >
                Memuat tren seluruh tahun...
            </div>
        </div>

        <div
            class="chart-badge"
            id="trendChartBadge"
        >
            Tahunan
        </div>
    </div>

    <div
        class="chart-wrap"
        style="height: 320px;"
    >
        <canvas id="chartTrendTahunan"></canvas>
    </div>
</div>
            {{-- GRAFIK UTAMA --}}
            
            <div class="chart-grid-top">

                {{-- PREVALENSI PER PUSKESMAS --}}
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div
                                class="chart-title"
                                id="prevalenceChartTitle"
                            >
                                Prevalensi Stunting per Puskesmas
                            </div>

                            <div
                                class="chart-sub"
                                id="prevalenceChartSub"
                            >
                                Memuat data grafik...
                            </div>
                        </div>

                        <div
                            class="chart-badge"
                            id="prevalenceChartBadge"
                        >
                            {{ $tahunAktif }}
                        </div>
                    </div>

                    <div
                        class="chart-wrap"
                        style="height: 320px;"
                    >
                        <canvas id="chartPrevalensi"></canvas>
                    </div>
                </div>

                {{-- MASALAH GIZI --}}
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">
                                Masalah Gizi — Total Kabupaten
                            </div>

                            <div
                                class="chart-sub"
                                id="masalahGiziSub"
                            >
                                Tahun {{ $tahunAktif }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="chart-wrap"
                        style="height: 320px;"
                    >
                        <canvas id="chartMasalah"></canvas>
                    </div>
                </div>
            </div>

            {{-- DIAGRAM STATUS GIZI --}}
            <div class="chart-grid-bottom">

                {{-- BB/U --}}
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">
                                BB/U — Berat Badan/Umur
                            </div>

                            <div
                                class="chart-sub"
                                id="bbuSub"
                            >
                                Distribusi status gizi ·
                                {{ $tahunAktif }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="chart-wrap"
                        style="height: 240px;"
                    >
                        <canvas id="chartBBU"></canvas>
                    </div>
                </div>

                {{-- TB/U --}}
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">
                                TB/U — Tinggi Badan/Umur
                            </div>

                            <div
                                class="chart-sub"
                                id="tbuSub"
                            >
                                Distribusi status gizi ·
                                {{ $tahunAktif }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="chart-wrap"
                        style="height: 240px;"
                    >
                        <canvas id="chartTBU"></canvas>
                    </div>
                </div>

                {{-- BB/TB --}}
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">
                                BB/TB — Berat Badan/Tinggi Badan
                            </div>

                            <div
                                class="chart-sub"
                                id="bbtbSub"
                            >
                                Distribusi status gizi ·
                                {{ $tahunAktif }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="chart-wrap"
                        style="height: 240px;"
                    >
                        <canvas id="chartBBTB"></canvas>
                    </div>
                </div>
            </div>

            {{-- TABEL RANKING --}}
            <div class="table-card">
                <div class="table-head">
                    <div>
                        <div class="table-head-title">
                            Ranking Puskesmas —
                            Prevalensi Stunting
                        </div>

                        <div
                            class="table-head-sub"
                            id="rankingSub"
                        >
                            Diurutkan dari tertinggi ·
                            {{ $tahunAktif }}
                        </div>
                    </div>
                </div>

                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>
                                    #
                                </th>

                                <th>
                                    Puskesmas
                                </th>

                                <th>
                                    Kecamatan
                                </th>

                                <th class="c">
                                    Balita
                                </th>

                                <th class="c">
                                    Stunting
                                </th>

                                <th class="c">
                                    Wasting
                                </th>

                                <th class="c">
                                    Underweight
                                </th>

                                <th class="c">
                                    Prevalensi
                                </th>

                                <th class="c">
                                    Status
                                </th>
                            </tr>
                        </thead>

                        <tbody id="rankingBody">
                            <tr>
                                <td
                                    colspan="9"
                                    class="c"
                                >
                                    Memuat data...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    {{-- DATA DARI CONTROLLER --}}
   {{-- DATA DARI CONTROLLER --}}
@php
    $dashboardPayload = [
        'data' => $dashboardData ?? [],
        'years' => collect($tahunTersedia ?? [])
            ->map(fn ($tahun) => (int) $tahun)
            ->values()
            ->all(),
        'defaultYear' => (int) ($tahunAktif ?? now()->year),
    ];
@endphp

<script>
    window.stuntingDashboard = {{ Illuminate\Support\Js::from($dashboardPayload) }};
</script>

<script src="{{ asset('js/admin-stunting-dashboard.js') }}"></script>

</body>

</html>