@extends('layouts.admin-stunting')

@section('title', 'Data Stunting')

@section('page-title', 'Data Stunting')

@section('topbar-actions')
    @unless($tahunDikunci)
        <a
            href="{{ route('admin.stuntings.create', [
                'tahun' => $tahunAktif,
            ]) }}"
            class="btn btn-primary"
        >
            ＋ Tambah Data
        </a>
    @endunless

    <a
        href="{{ route('admin.stuntings.import.template', [
            'tahun' => $tahunAktif,
        ]) }}"
        class="btn"
    >
        ⬇ Template Excel
    </a>

    <a
        href="{{ route('admin.stuntings.import') }}"
        class="btn"
    >
        📥 Import Excel
    </a>
@endsection


@push('styles')
    <style>
        .year-manager {
            margin-bottom: 1rem;
        }

        .year-manager-form {
            display: flex;
            align-items: flex-end;
            gap: .65rem;
            flex-wrap: wrap;
        }

        .year-manager-form .form-group {
            min-width: 180px;
        }

        .year-list {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-top: .85rem;
        }
    </style>
@endpush

@section('content')
    <div class="card year-manager">
        <div class="card-header">
            <div>
                <div class="card-title">
                    Tambah Tahun Data
                </div>

                <div class="card-subtitle">
                    Tambahkan tahun baru seperti 2027, 2028, dan seterusnya
                    sebelum mengimport data Excel.
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('admin.stunting-years.store') }}"
                class="year-manager-form"
            >
                @csrf

                <div class="form-group">
                    <label
                        for="tahun_baru"
                        class="form-label"
                    >
                        Tahun Baru
                    </label>

                    <input
                        type="number"
                        name="tahun_baru"
                        id="tahun_baru"
                        class="form-control @error('tahun_baru') is-invalid @enderror"
                        value="{{ old('tahun_baru', $tahunBerikutnya) }}"
                        min="2026"
                        max="2100"
                        required
                    >

                    @error('tahun_baru')
                        <div class="error-message">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    ＋ Tambah Tahun
                </button>
            </form>
        </div>

        <div class="card-body">
            <div class="form-help">
                Tahun yang sudah tersedia:
            </div>

            <div class="year-list">
                @foreach ($tahunTersedia as $tahun)
                    <a
                        href="{{ route('admin.stuntings.index', ['tahun' => $tahun]) }}"
                        class="badge {{ (int) $tahun === (int) $tahunAktif
                            ? 'badge-green'
                            : 'badge-neutral' }}"
                        style="text-decoration: none;"
                    >
                        @if (in_array(
                            (int) $tahun,
                            $tahunTerkunci,
                            true
                        ))
                            🔒
                        @endif

                        {{ $tahun }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div
        class="alert {{ $tahunDikunci
            ? 'alert-error'
            : 'alert-success' }}"
    >
        @if ($tahunDikunci)
            <strong>Data historis terkunci.</strong>
            Tahun {{ $tahunAktif }} hanya dapat dilihat dan tidak dapat
            diedit, dihapus, atau ditimpa melalui import Excel.
        @else
            <strong>Data tahun {{ $tahunAktif }} dapat dikelola.</strong>
            Admin dapat menggunakan Tambah, Edit, Hapus, atau Import Excel.
            Penghapusan hanya berlaku untuk data pada tahun yang sedang dipilih.
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    Data Puskesmas
                </div>

                <div class="card-subtitle">
                    Statistik stunting berdasarkan tahun yang dipilih.
                    Tahun terkunci: {{ implode(', ', $tahunTerkunci) }}.
                </div>
            </div>

            <div class="filter-row">
                <form
                    method="GET"
                    action="{{ route('admin.stuntings.index') }}"
                    class="filter-group"
                >
                    <label for="tahunFilter">
                        Tahun Data
                    </label>

                    <select
                        id="tahunFilter"
                        name="tahun"
                        class="filter-select"
                        onchange="this.form.submit()"
                    >
                        @foreach ($tahunTersedia as $tahun)
                            <option
                                value="{{ $tahun }}"
                                @selected(
                                    (int) $tahun ===
                                    (int) $tahunAktif
                                )
                            >
                                {{ $tahun }}
                                @if (in_array(
                                    (int) $tahun,
                                    $tahunTerkunci,
                                    true
                                ))
                                    — Terkunci
                                @endif
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="filter-group">
                    <label for="searchInput">
                        Cari Puskesmas
                    </label>

                    <input
                        type="search"
                        id="searchInput"
                        class="search-input"
                        placeholder="Cari nama atau kecamatan..."
                    >
                </div>
            </div>
        </div>

        <div class="table-scroll">
            <table id="stuntingTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Puskesmas</th>
                        <th>Desa</th>
                        <th>Kecamatan</th>
                        <th class="text-center">Tahun</th>
                        <th class="text-center">Balita</th>
                        <th class="text-center">Stunting</th>
                        <th class="text-center">Wasting</th>
                        <th class="text-center">Underweight</th>
                        <th class="text-center">Prevalensi</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Pengelolaan</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stuntings as $index => $item)
                        @php
                            $statistik =
                                $item->statistics->first();

                            $status =
                                $statistik?->status;
                        @endphp

                        <tr>
                            <td>
                                {{ $stuntings->firstItem() + $index }}
                            </td>

                            <td>
                                <strong>
                                    {{ $item->nama }}
                                </strong>
                            </td>

                            <td>
                                {{ $item->desa }}
                            </td>

                            <td>
                                {{ $item->kecamatan }}
                            </td>

                            <td class="text-center">
                                {{ $tahunAktif }}
                            </td>

                            <td class="text-center">
                                {{ $statistik
                                    ? number_format(
                                        $statistik->balita,
                                        0,
                                        ',',
                                        '.'
                                    )
                                    : '—' }}
                            </td>

                            <td class="text-center">
                                {{ $statistik
                                    ? number_format(
                                        $statistik->stunting,
                                        0,
                                        ',',
                                        '.'
                                    )
                                    : '—' }}
                            </td>

                            <td class="text-center">
                                {{ $statistik
                                    ? number_format(
                                        $statistik->wasting,
                                        0,
                                        ',',
                                        '.'
                                    )
                                    : '—' }}
                            </td>

                            <td class="text-center">
                                {{ $statistik
                                    ? number_format(
                                        $statistik->underweight,
                                        0,
                                        ',',
                                        '.'
                                    )
                                    : '—' }}
                            </td>

                            <td class="text-center">
                                {{ $statistik
                                    ? number_format(
                                        $statistik->prevalence,
                                        2,
                                        ',',
                                        '.'
                                    ) . '%'
                                    : '—' }}
                            </td>

                            <td class="text-center">
                                @if (! $statistik)
                                    <span class="badge badge-neutral">
                                        Belum ada data
                                    </span>
                                @elseif ($status === 'Sangat Tinggi')
                                    <span class="badge badge-red">
                                        🔴 Sangat Tinggi
                                    </span>
                                @elseif ($status === 'Tinggi')
                                    <span class="badge badge-orange">
                                        🟠 Tinggi
                                    </span>
                                @elseif ($status === 'Sedang')
                                    <span class="badge badge-yellow">
                                        🟡 Sedang
                                    </span>
                                @elseif ($status === 'Rendah')
                                    <span class="badge badge-green">
                                        🟢 Rendah
                                    </span>
                                @else
                                    <span class="badge badge-blue">
                                        🔵 Sangat Rendah
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                @if ($tahunDikunci)
                                    <span class="badge badge-neutral">
                                        🔒 Terkunci
                                    </span>
                                @else
                                    <div class="action-buttons">
                                        <a
                                            href="{{ route(
                                                'admin.stuntings.edit',
                                                [
                                                    'stunting' => $item,
                                                    'tahun' => $tahunAktif,
                                                ]
                                            ) }}"
                                            class="btn"
                                        >
                                            {{ $statistik
                                                ? '✏️ Edit'
                                                : '＋ Isi Data' }}
                                        </a>

                                        @if ($statistik)
                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'admin.stuntings.destroy',
                                                    $item
                                                ) }}"
                                                onsubmit="
                                                    return confirm(
                                                        'Hapus data {{ addslashes($item->nama) }} tahun {{ $tahunAktif }}? Data tahun lainnya tidak ikut terhapus.'
                                                    );
                                                "
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <input
                                                    type="hidden"
                                                    name="tahun"
                                                    value="{{ $tahunAktif }}"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger"
                                                >
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="12"
                                class="empty-state"
                            >
                                Belum ada data Puskesmas untuk tahun
                                {{ $tahunAktif }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stuntings->hasPages())
            <div class="pagination-wrapper">
                {{ $stuntings->links() }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        const searchInput =
            document.getElementById('searchInput');

        const tableRows = Array.from(
            document.querySelectorAll(
                '#stuntingTable tbody tr'
            )
        );

        searchInput.addEventListener(
            'input',
            function () {
                const keyword =
                    searchInput.value
                        .trim()
                        .toLowerCase();

                tableRows.forEach(function (row) {
                    const text =
                        row.textContent.toLowerCase();

                    row.style.display =
                        text.includes(keyword)
                            ? ''
                            : 'none';
                });
            }
        );
    </script>
@endpush