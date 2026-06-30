@extends('layouts.admin-stunting')

@section('title', 'Data Stunting')

@section('page-title', 'Data Stunting')

@section('topbar-actions')
    <a
        href="{{ route('admin.stuntings.create', [
            'tahun' => $tahunAktif,
        ]) }}"
        class="btn btn-primary"
    >
        ＋ Tambah Data
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    Data Puskesmas
                </div>

                <div class="card-subtitle">
                    Statistik stunting berdasarkan tahun yang dipilih.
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
                        <th class="text-center">Aksi</th>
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
                                @if (!$statistik)
                                    <span class="badge badge-neutral">
                                        Belum ada data
                                    </span>
                                @elseif ($status === 'Stunting')
                                    <span class="badge badge-red">
                                        🔴 Stunting
                                    </span>
                                @elseif ($status === 'Stunting Sedang')
                                    <span class="badge badge-yellow">
                                        🟡 Sedang
                                    </span>
                                @else
                                    <span class="badge badge-green">
                                        🟢 Normal
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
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
                                        ✏️ Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route(
                                            'admin.stuntings.destroy',
                                            $item
                                        ) }}"
                                        onsubmit="
                                            return confirm(
                                                'Hapus Puskesmas {{ addslashes($item->nama) }} beserta seluruh statistik tahunannya?'
                                            );
                                        "
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-danger"
                                        >
                                            🗑️ Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="12"
                                class="empty-state"
                            >
                                Belum ada data Puskesmas.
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