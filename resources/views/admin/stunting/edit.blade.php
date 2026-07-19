@extends('layouts.admin-stunting')

@section('title', 'Edit Data Stunting')

@section('page-title', 'Edit Data Stunting')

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
                    Edit Puskesmas
                    {{ $stunting->nama }}
                </div>

                <div class="card-subtitle">
                    Statistik tahun 2026 dan setelahnya dapat diedit.
                    Tahun 2023–2025 tetap terkunci. Prevalensi dan status
                    dihitung otomatis oleh sistem.
                </div>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route(
                'admin.stuntings.update',
                $stunting
            ) }}"
        >
            @csrf
            @method('PUT')

            <div class="card-body">
                @include('admin.stunting._form', [
                    'stunting' =>
                        $stunting,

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

                    'identityLocked' =>
                        $identityLocked ?? false,
                ])
            </div>

            <div class="card-footer">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    💾 Simpan Perubahan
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