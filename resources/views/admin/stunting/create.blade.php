@extends('layouts.admin-stunting')

@section('title', 'Tambah Data Stunting')

@section('page-title', 'Tambah Data Stunting')

@section('topbar-actions')
    <a
        href="{{ route('admin.stuntings.index', ['tahun' => $defaultYear]) }}"
        class="btn"
    >
        ← Kembali
    </a>
@endsection

@section('content')
    <div
        class="card"
        style="max-width: 1180px;"
    >
        <div class="card-header">
            <div>
                <div class="card-title">
                    Tambah atau Perbarui Statistik Puskesmas
                </div>

                <div class="card-subtitle">
                    Pilih Puskesmas yang sudah tersedia
                    atau tambahkan Puskesmas baru.
                    CRUD manual hanya tersedia untuk tahun 2026
                    dan setelahnya. Tahun 2023–2025 tetap terkunci.
                </div>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('admin.stuntings.store') }}"
        >
            @csrf

            <div class="card-body">
                @include('admin.stunting._form', [
                    'stunting' => null,

                    'statistik' =>
                        $statistik ?? null,

                    'statisticsByYear' =>
                        $statisticsByYear ?? collect(),

                    'puskesmasOptions' =>
                        $puskesmasOptions ?? [],

                    'tahunOptions' =>
                        $tahunOptions ?? [],

                    'defaultYear' =>
                        $defaultYear ?? now()->year,

                    'identityLocked' => false,
                ])
            </div>

            <div class="card-footer">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    💾 Simpan Data
                </button>

                <a
                    href="{{ route('admin.stuntings.index', ['tahun' => $defaultYear]) }}"
                    class="btn"
                >
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection