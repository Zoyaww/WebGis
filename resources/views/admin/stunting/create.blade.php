@extends('layouts.admin-stunting')

@section('title', 'Tambah Data Stunting')

@section('page-title', 'Tambah Data Stunting')

@section('topbar-actions')
    <a
        href="{{ route('admin.stuntings.index') }}"
        class="btn"
    >
        ← Kembali
    </a>
@endsection

@section('content')
    <div
        class="card"
        style="max-width: 980px;"
    >
        <div class="card-header">
            <div>
                <div class="card-title">
                    Tambah atau Perbarui Statistik Puskesmas
                </div>

                <div class="card-subtitle">
                    Pilih Puskesmas yang sudah tersedia
                    atau tambahkan Puskesmas baru.
                    Data 2023–2025 dapat dibuka
                    melalui pilihan Tahun Data.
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
                    href="{{ route('admin.stuntings.index') }}"
                    class="btn"
                >
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection