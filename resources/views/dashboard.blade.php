<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>
        WebGIS Stunting Tanah Laut
    </title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/user-stunting-map.css') }}"
    >
</head>

<body>

    {{-- NAVBAR --}}
    <header class="navbar">
        <div class="navbar-inner">

            <a
                href="{{ route('home') }}"
                class="brand"
            >
                <span class="brand-mark">
                    ✦
                </span>

                <span>
                    <strong>
                        WebGIS Stunting
                    </strong>

                    <small>
                        Kabupaten Tanah Laut
                    </small>
                </span>
            </a>

         <div class="navbar-actions">
    @auth
        @if (strtolower((string) auth()->user()->role) === 'admin')
            <a
                href="{{ route('admin.dashboard') }}"
                class="button button-secondary"
            >
                Dashboard Admin
            </a>
        @endif

        <span class="navbar-user">
            👤
            {{ auth()->user()->username
                ?? auth()->user()->name
                ?? 'Admin' }}
        </span>

        <a
            href="{{ route('logout') }}"
            class="button button-danger"
        >
            Logout
        </a>
    @else
        <a
            href="{{ route('login') }}"
            class="button button-secondary"
        >
            Login Admin
        </a>
    @endauth

    <button
        type="button"
        class="button button-secondary button-icon"
        id="themeButton"
        aria-label="Ubah tema"
        title="Ubah tema"
    >
        🌙
    </button>
</div>
     
    </header>

    <main class="page-container">

        {{-- HERO --}}
        <section class="hero">
            <div class="hero-copy">
                <span class="hero-eyebrow">
                    Sistem Informasi Geografis Kesehatan
                </span>

                <h1>
                    Pantau Stunting, Dukung Tumbuh Kembang
                    Anak Tanah Laut
                </h1>

                <p>
                    Gunakan peta interaktif untuk melihat persebaran
                    prevalensi stunting pada setiap Puskesmas. Pilih
                    tahun, klik penanda lokasi, lalu data lengkapnya
                    akan langsung tampil pada bagian informasi di
                    bawah peta.
                </p>

                <div class="hero-actions">
                    <a
                        href="#mapSection"
                        class="button button-light"
                    >
                        Jelajahi Peta
                        <span>↓</span>
                    </a>

                    <span class="hero-note">
                        Data ditampilkan berdasarkan tahun yang tersedia
                    </span>
                </div>
            </div>

            <div
                class="hero-visual"
                aria-hidden="true"
            >
                <div class="hero-orbit orbit-one"></div>
                <div class="hero-orbit orbit-two"></div>

                <div class="hero-pin">
                    📍
                </div>
            </div>
        </section>

        {{-- SUMMARY --}}
        <section
            class="summary-grid"
            aria-label="Ringkasan data"
        >
            <article class="summary-card">
                <div class="summary-icon summary-icon-blue">
                    🏥
                </div>

                <div>
                    <span class="summary-label">
                        Puskesmas Terdata
                    </span>

                    <strong
                        class="summary-value"
                        id="summaryPuskesmas"
                    >
                        —
                    </strong>

                    <small
                        class="summary-caption"
                        id="summaryPuskesmasCaption"
                    >
                        Tahun —
                    </small>
                </div>
            </article>

            <article class="summary-card">
                <div class="summary-icon summary-icon-purple">
                    👶
                </div>

                <div>
                    <span class="summary-label">
                        Total Balita
                    </span>

                    <strong
                        class="summary-value"
                        id="summaryBalita"
                    >
                        —
                    </strong>

                    <small class="summary-caption">
                        Data yang dianalisis
                    </small>
                </div>
            </article>

            <article class="summary-card">
                <div class="summary-icon summary-icon-red">
                    📊
                </div>

                <div>
                    <span class="summary-label">
                        Prevalensi Kabupaten
                    </span>

                    <strong
                        class="summary-value"
                        id="summaryPrevalence"
                    >
                        —
                    </strong>

                    <small class="summary-caption">
                        Stunting ÷ balita
                    </small>
                </div>
            </article>

            <article class="summary-card">
                <div class="summary-icon summary-icon-yellow">
                    ⚠️
                </div>

                <div>
                    <span class="summary-label">
                        Prioritas Tinggi
                    </span>

                    <strong
                        class="summary-value"
                        id="summaryPriority"
                    >
                        —
                    </strong>

                    <small class="summary-caption">
                        Kategori tinggi/sangat tinggi (≥20%)
                    </small>
                </div>
            </article>
        </section>

        {{-- MAP --}}
        <section
            class="map-card"
            id="mapSection"
        >
            <div class="map-toolbar">
                <div>
                    <span class="section-kicker">
                        Peta Interaktif
                    </span>

                    <h2>
                        Persebaran Stunting per Puskesmas
                    </h2>

                    <p>
                        Klik marker untuk memfokuskan tabel dan
                        detail status gizi.
                    </p>
                </div>

                <div class="map-controls">
                    <label
                        class="control-group"
                        for="yearFilter"
                    >
                        <span>
                            Tahun Data
                        </span>

                        <select
                            id="yearFilter"
                            class="select-control"
                        >
                            @forelse ($tahunTersedia as $tahun)
                                <option
                                    value="{{ $tahun }}"
                                    @selected(
                                        (int) $tahun ===
                                        (int) $tahunAktif
                                    )
                                >
                                    {{ $tahun }}
                                </option>
                            @empty
                                <option value="{{ now()->year }}">
                                    {{ now()->year }}
                                </option>
                            @endforelse
                        </select>
                    </label>

                    <button
                        type="button"
                        class="button button-secondary"
                        id="myLocationButton"
                    >
                        📍 Lokasi Saya
                    </button>

                    <button
                        type="button"
                        class="button button-secondary"
                        id="resetMapButton"
                    >
                        ↻ Reset Peta
                    </button>
                </div>
            </div>

            <div class="map-legend">
                <span>
                    <i class="legend-dot legend-red"></i>
                    Sangat Tinggi (≥30%)
                </span>

                <span>
                    <i class="legend-dot legend-orange"></i>
                    Tinggi (20–&lt;30%)
                </span>

                <span>
                    <i class="legend-dot legend-yellow"></i>
                    Sedang (10–&lt;20%)
                </span>

                <span>
                    <i class="legend-dot legend-green"></i>
                    Rendah (2,5–&lt;10%)
                </span>

                <span>
                    <i class="legend-dot legend-blue"></i>
                    Sangat Rendah (&lt;2,5%)
                </span>
            </div>

            <div
                id="map"
                aria-label="Peta persebaran stunting"
            ></div>

            <div class="map-footer">
                <span id="mapStatus">
                    Memuat data lokasi...
                </span>

                <span>
                    Sumber peta: OpenStreetMap
                </span>
            </div>
        </section>

        {{-- LOKASI TERPILIH --}}
        <section
            class="selection-card"
            id="selectionCard"
        >
            <div class="selection-icon">
                📍
            </div>

            <div class="selection-copy">
                <span class="section-kicker">
                    Lokasi Terpilih
                </span>

                <h2 id="selectedLocationTitle">
                    Belum ada Puskesmas yang dipilih
                </h2>

                <p id="selectedLocationDescription">
                    Klik marker pada peta. Tabel di bawah akan
                    langsung menampilkan data lokasi tersebut.
                </p>
            </div>

            <button
                type="button"
                class="button button-secondary"
                id="showAllButton"
                hidden
            >
                Tampilkan Semua
            </button>
        </section>

        {{-- DATA RINGKAS --}}
        <section
            class="data-card"
            id="dataSection"
        >
            <div class="data-header">
                <div>
                    <span class="section-kicker">
                        Data Ringkas
                    </span>

                    <h2 id="tableTitle">
                        Data Stunting per Puskesmas
                    </h2>

                    <p id="tableDescription">
                        Menampilkan seluruh lokasi pada tahun
                        yang dipilih.
                    </p>
                </div>

                <div class="table-controls">
                    <label
                        class="control-group"
                        for="zoneFilter"
                    >
                        <span>
                            Status
                        </span>

                        <select
                            id="zoneFilter"
                            class="select-control"
                        >
                            <option value="all">
                                Semua Status
                            </option>

                            <option value="very-high">
                                Sangat Tinggi
                            </option>

                            <option value="high">
                                Tinggi
                            </option>

                            <option value="medium">
                                Sedang
                            </option>

                            <option value="low">
                                Rendah
                            </option>

                            <option value="very-low">
                                Sangat Rendah
                            </option>
                        </select>
                    </label>

                    <label
                        class="control-group"
                        for="searchInput"
                    >
                        <span>
                            Cari
                        </span>

                        <input
                            type="search"
                            id="searchInput"
                            class="input-control"
                            placeholder="Nama atau kecamatan..."
                        >
                    </label>
                </div>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Puskesmas</th>
                            <th>Kecamatan</th>
                            <th class="text-center">Tahun</th>
                            <th class="text-center">Balita</th>
                            <th class="text-center">Stunting</th>
                            <th class="text-center">Wasting</th>
                            <th class="text-center">Underweight</th>
                            <th class="text-center">Prevalensi</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>

                    <tbody id="dataTableBody">
                        <tr>
                            <td
                                colspan="9"
                                class="empty-cell"
                            >
                                Memuat data...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- DETAIL STATUS GIZI --}}
        <section
            class="nutrition-card"
            id="nutritionDetail"
            hidden
        >
            <div class="nutrition-header">
                <div>
                    <span class="section-kicker">
                        Detail Status Gizi
                    </span>

                    <h2 id="nutritionTitle">
                        Detail Puskesmas
                    </h2>

                    <p id="nutritionDescription">
                        Rincian indikator BB/U, TB/U, dan BB/TB.
                    </p>
                </div>
            </div>

            <div class="nutrition-grid">

                {{-- BB/U --}}
                <article class="nutrition-group">
                    <div class="nutrition-group-heading">
                        <span class="nutrition-group-icon group-red">
                            BB/U
                        </span>

                        <div>
                            <h3>
                                Berat Badan Menurut Umur
                            </h3>

                            <p>
                                Kondisi berat badan anak berdasarkan umur.
                            </p>
                        </div>
                    </div>

                    <div class="metric-grid">
                        <div class="metric-item">
                            <span>Sangat Kurang</span>
                            <strong id="detailBbuSk">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Kurang</span>
                            <strong id="detailBbuK">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Normal</span>
                            <strong id="detailBbuN">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Risiko Lebih</span>
                            <strong id="detailBbuRl">—</strong>
                        </div>
                    </div>
                </article>

                {{-- TB/U --}}
                <article class="nutrition-group">
                    <div class="nutrition-group-heading">
                        <span class="nutrition-group-icon group-blue">
                            TB/U
                        </span>

                        <div>
                            <h3>
                                Tinggi Badan Menurut Umur
                            </h3>

                            <p>
                                Pertumbuhan tinggi badan anak berdasarkan umur.
                            </p>
                        </div>
                    </div>

                    <div class="metric-grid">
                        <div class="metric-item">
                            <span>Sangat Pendek</span>
                            <strong id="detailTbuSp">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Pendek</span>
                            <strong id="detailTbuP">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Normal</span>
                            <strong id="detailTbuN">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Tinggi</span>
                            <strong id="detailTbuT">—</strong>
                        </div>
                    </div>
                </article>

                {{-- BB/TB --}}
                <article class="nutrition-group">
                    <div class="nutrition-group-heading">
                        <span class="nutrition-group-icon group-green">
                            BB/TB
                        </span>

                        <div>
                            <h3>
                                Berat Badan Menurut Tinggi Badan
                            </h3>

                            <p>
                                Proporsi berat badan terhadap tinggi badan.
                            </p>
                        </div>
                    </div>

                    <div class="metric-grid">
                        <div class="metric-item">
                            <span>Gizi Buruk</span>
                            <strong id="detailBbtbGb">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Gizi Kurang</span>
                            <strong id="detailBbtbGk">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Normal</span>
                            <strong id="detailBbtbN">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Gizi Lebih</span>
                            <strong id="detailBbtbGl">—</strong>
                        </div>

                        <div class="metric-item">
                            <span>Obesitas</span>
                            <strong id="detailBbtbOb">—</strong>
                        </div>
                    </div>
                </article>

            </div>
        </section>

        {{-- PANDUAN --}}
        <section class="guide-section">
            <div class="guide-heading">
                <span class="section-kicker">
                    Panduan Singkat
                </span>

                <h2>
                    Cara Menggunakan WebGIS
                </h2>

                <p>
                    Temukan informasi dalam tiga langkah sederhana.
                </p>
            </div>

            <div class="guide-grid">
                <article class="guide-card">
                    <span class="guide-number">
                        01
                    </span>

                    <h3>
                        Pilih Tahun
                    </h3>

                    <p>
                        Tentukan tahun data untuk memperbarui
                        peta, ringkasan, dan tabel secara bersamaan.
                    </p>
                </article>

                <article class="guide-card">
                    <span class="guide-number">
                        02
                    </span>

                    <h3>
                        Klik Marker
                    </h3>

                    <p>
                        Pilih marker Puskesmas untuk memfokuskan
                        tabel pada lokasi tersebut.
                    </p>
                </article>

                <article class="guide-card">
                    <span class="guide-number">
                        03
                    </span>

                    <h3>
                        Baca Detail
                    </h3>

                    <p>
                        Lihat prevalensi, jumlah kasus, dan rincian
                        status gizi pada bagian bawah halaman.
                    </p>
                </article>
            </div>
        </section>

    </main>

    <footer class="footer">
        <div>
            <strong>
                WebGIS Stunting Kabupaten Tanah Laut
            </strong>

            <span>
                Informasi geografis untuk mendukung
                pemantauan kesehatan balita.
            </span>
        </div>

        <span>
            © {{ now()->year }}
        </span>
    </footer>

    {{-- DATA DARI CONTROLLER --}}
   @php
    $mapConfig = [
        'data' => $mapData,
        'years' => $tahunTersedia,
        'defaultYear' => $tahunAktif,
        'geojsonUrl' => asset('geojson/tanah_laut.geojson'),
    ];
@endphp

<script>
    window.userStuntingMap = {{ Illuminate\Support\Js::from($mapConfig) }};
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<script src="{{ asset('js/user-stunting-map.js') }}"></script>
</body>

</html>