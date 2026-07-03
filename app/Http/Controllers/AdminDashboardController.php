<?php

namespace App\Http\Controllers;

use App\Models\StuntingStatistic;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Daftar tahun yang benar-benar memiliki data
        |--------------------------------------------------------------------------
        */

        $tahunTersedia = StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun): int => (int) $tahun)
            ->values();

        /*
         * Jika database masih kosong, tampilkan tahun berjalan.
         */
        if ($tahunTersedia->isEmpty()) {
            $tahunTersedia = collect([
                (int) now()->year,
            ]);
        }

        /*
         * Tahun default adalah tahun data terbaru.
         *
         * Contoh:
         * Data terakhir 2025, maka dashboard membuka 2025,
         * bukan otomatis membuka 2026 yang masih kosong.
         */
        $tahunTerbaru = (int) $tahunTersedia->first();

        $tahunAktif = $request->integer(
            'tahun',
            $tahunTerbaru
        );

        /*
         * Jika tahun dari URL tidak tersedia,
         * kembali ke tahun data terbaru.
         */
        if (! $tahunTersedia->contains($tahunAktif)) {
            $tahunAktif = $tahunTerbaru;
        }

        /*
        |--------------------------------------------------------------------------
        | Ambil seluruh data berdasarkan tahun yang tersedia
        |--------------------------------------------------------------------------
        |
        | Semua tahun tetap dikirim agar dropdown tahun dapat berganti
        | tanpa melakukan reload halaman.
        |
        */

        $statistics = StuntingStatistic::query()
            ->whereIn('tahun', $tahunTersedia)
            ->orderBy('tahun')
            ->orderBy('nama_puskesmas')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Bentuk data dashboard
        |--------------------------------------------------------------------------
        */

        $dashboardData = $statistics
            ->groupBy(
                fn (StuntingStatistic $row): string =>
                    (string) $row->tahun
            )
            ->map(function (Collection $rows): array {
                return $rows
                    ->map(function (StuntingStatistic $row): array {
                        $balita = max(
                            0,
                            (int) $row->balita
                        );

                        $stunting = max(
                            0,
                            (int) $row->stunting
                        );

                        /*
                         * Prevalensi dashboard dihitung ulang.
                         *
                         * Rumus:
                         * jumlah stunting ÷ jumlah balita × 100
                         *
                         * Nilai prevalence dari database tidak langsung
                         * dipercaya agar tidak terjadi manipulasi.
                         */
                        $prevalensi = $balita > 0
                            ? round(
                                ($stunting / $balita) * 100,
                                2
                            )
                            : 0;

                        return [
                            'nama' => $this->formatNamaPuskesmas(
                                $row->nama_puskesmas
                            ),

                            'kecamatan' => trim(
                                (string) $row->kecamatan
                            ),

                            'balita' => $balita,

                            /*
                             * BB/U
                             */
                            'bbu_sk' => max(
                                0,
                                (int) $row->bbu_sk
                            ),

                            'bbu_k' => max(
                                0,
                                (int) $row->bbu_k
                            ),

                            'bbu_n' => max(
                                0,
                                (int) $row->bbu_n
                            ),

                            'bbu_rl' => max(
                                0,
                                (int) $row->bbu_rl
                            ),

                            /*
                             * TB/U
                             */
                            'tbu_sp' => max(
                                0,
                                (int) $row->tbu_sp
                            ),

                            'tbu_p' => max(
                                0,
                                (int) $row->tbu_p
                            ),

                            'tbu_n' => max(
                                0,
                                (int) $row->tbu_n
                            ),

                            'tbu_t' => max(
                                0,
                                (int) $row->tbu_t
                            ),

                            /*
                             * BB/TB
                             */
                            'bbtb_gb' => max(
                                0,
                                (int) $row->bbtb_gb
                            ),

                            'bbtb_gk' => max(
                                0,
                                (int) $row->bbtb_gk
                            ),

                            'bbtb_n' => max(
                                0,
                                (int) $row->bbtb_n
                            ),

                            'bbtb_gl' => max(
                                0,
                                (int) $row->bbtb_gl
                            ),

                            'bbtb_ob' => max(
                                0,
                                (int) $row->bbtb_ob
                            ),

                            /*
                             * Masalah gizi utama
                             */
                            'stunting' => $stunting,

                            'wasting' => max(
                                0,
                                (int) $row->wasting
                            ),

                            'uw' => max(
                                0,
                                (int) $row->underweight
                            ),

                            /*
                             * Prevalensi hasil perhitungan server
                             */
                            'prev' => $prevalensi,
                        ];
                    })
                    ->values()
                    ->all();
            })
            ->all();

        return view('admin.dashboard', [
            'dashboardData' => $dashboardData,
            'tahunAktif' => $tahunAktif,
            'tahunTersedia' => $tahunTersedia,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format nama Puskesmas
    |--------------------------------------------------------------------------
    |
    | Database boleh menyimpan:
    | BATAKAN
    |
    | Tampilan dashboard menjadi:
    | Puskesmas BATAKAN
    |
    */

    private function formatNamaPuskesmas(
        ?string $nama
    ): string {
        $nama = trim((string) $nama);

        if ($nama === '') {
            return 'Puskesmas Tanpa Nama';
        }

        if (preg_match('/^puskesmas\s+/i', $nama)) {
            return $nama;
        }

        return 'Puskesmas ' . $nama;
    }
}