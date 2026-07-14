@extends('layouts.admin-stunting')

@section('title', 'Import Excel Data Stunting')

@section('page-title', 'Import Excel')

@section('topbar-actions')
    <a
        href="{{ route('admin.stuntings.index') }}"
        class="btn"
    >
        ← Kembali ke Data
    </a>
@endsection

@push('styles')
    <style>
        .import-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(280px, .7fr);
            gap: 1rem;
            align-items: start;
        }

        .upload-box {
            padding: 1.2rem;
            border: 1.5px dashed var(--border);
            border-radius: 10px;
            background: var(--bg);
        }

        .upload-box input[type="file"] {
            cursor: pointer;
        }

        .steps {
            padding-left: 1.2rem;
            color: var(--muted);
        }

        .steps li {
            margin-bottom: .65rem;
        }

        .locked-years {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-top: .75rem;
        }

        .import-actions {
            margin-top: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
        }

        @media (max-width: 850px) {
            .import-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    <div class="import-layout">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">
                        Unggah Data Stunting
                    </div>

                    <div class="card-subtitle">
                        File akan memperbarui tabel lokasi Puskesmas dan
                        statistik tahunan secara otomatis.
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="alert alert-success">
                    <strong>Tahun yang dapat diimport:</strong>

                    <div class="locked-years">
                        @foreach ($tahunTersedia as $tahun)
                            @if (! in_array(
                                (int) $tahun,
                                $tahunTerkunci,
                                true
                            ))
                                <span class="badge badge-green">
                                    {{ $tahun }}
                                </span>
                            @endif
                        @endforeach
                    </div>

                    <div style="margin-top: .65rem;">
                        Belum ada tahun yang dibutuhkan?
                        <a href="{{ route('admin.stuntings.index') }}">
                            Tambahkan tahun terlebih dahulu
                        </a>.
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.stuntings.import.store') }}"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <div class="upload-box">
                        <div class="form-group">
                            <label
                                for="file_excel"
                                class="form-label"
                            >
                                File Excel
                                <span class="required">*</span>
                            </label>

                            <input
                                type="file"
                                name="file_excel"
                                id="file_excel"
                                class="form-control @error('file_excel') is-invalid @enderror"
                                accept=".xlsx,.xls,.csv"
                                required
                            >

                            <div class="form-help">
                                Format yang didukung: XLSX, XLS, dan CSV.
                                Ukuran maksimal 10 MB.
                            </div>

                            @error('file_excel')
                                @if (is_array($message))
                                    @foreach ($message as $item)
                                        <div class="error-message">
                                            {{ $item }}
                                        </div>
                                    @endforeach
                                @else
                                    <div class="error-message">
                                        {{ $message }}
                                    </div>
                                @endif
                            @enderror
                        </div>
                    </div>

                    <div class="import-actions">
                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            📥 Import Sekarang
                        </button>

                        <a
                            href="{{ route('admin.stuntings.import.template', ['tahun' => $tahunTemplate]) }}"
                            class="btn"
                        >
                            ⬇ Download Template
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">
                        Cara Import
                    </div>

                    <div class="card-subtitle">
                        Ikuti urutan berikut agar data terbaca dengan benar.
                    </div>
                </div>
            </div>

            <div class="card-body">
                <ol class="steps">
                    <li>
                        Download template Excel yang telah disediakan.
                    </li>
                    <li>
                        Isi satu baris untuk satu Puskesmas pada satu tahun.
                    </li>
                    <li>
                        Jangan mengubah nama atau urutan kolom pada template.
                    </li>
                    <li>
                        Hapus baris contoh, simpan file, lalu unggah kembali.
                    </li>
                    <li>
                        Prevalensi dihitung otomatis oleh sistem dari jumlah
                        stunting dibagi jumlah balita.
                    </li>
                </ol>

                <div class="alert alert-error" style="margin: 1rem 0 0;">
                    <strong>Tahun historis tidak dapat diubah:</strong>

                    <div class="locked-years">
                        @foreach ($tahunTerkunci as $tahun)
                            <span class="badge badge-neutral">
                                🔒 {{ $tahun }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection