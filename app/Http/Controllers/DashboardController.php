<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /*
         * Ambil lokasi Puskesmas beserta koordinat.
         */
        $locations = Stunting::query()
            ->select([
                'nama',
                'desa',
                'kecamatan',
                'latitude',
                'longitude',
            ])
            ->get()
            ->keyBy(function (Stunting $location): string {
                return $this->normalizeName($location->nama);
            });

        /*
         * Ambil seluruh statistik tahunan.
         */
        $statistics = StuntingStatistic::query()
            ->orderBy('tahun')
            ->orderBy('nama_puskesmas')
            ->get();

        /*
         * Susun data berdasarkan tahun untuk JavaScript peta.
         */
        $mapData = $statistics
            ->groupBy('tahun')
            ->map(function ($rows) use ($locations): array {
                return $rows
                    ->map(function (
                        StuntingStatistic $row
                    ) use ($locations): array {
                        $location = $locations->get(
                            $this->normalizeName(
                                $row->nama_puskesmas
                            )
                        );

                        $balita = (int) $row->balita;
                        $jumlahStunting = (int) $row->stunting;

                        $prevalence = $balita > 0
                            ? round(
                                ($jumlahStunting / $balita) * 100,
                                2
                            )
                            : (float) $row->prevalence;

                        return [
                            'nama' => $row->nama_puskesmas,

                            'desa' => $location?->desa,

                            'kecamatan' => $location?->kecamatan
                                ?? $row->kecamatan,

                            'latitude' => $location?->latitude !== null
                                ? (float) $location->latitude
                                : null,

                            'longitude' => $location?->longitude !== null
                                ? (float) $location->longitude
                                : null,

                            'tahun' => (int) $row->tahun,
                            'balita' => $balita,
                            'stunting' => $jumlahStunting,
                            'wasting' => (int) $row->wasting,
                            'underweight' => (int) $row->underweight,
                            'prevalence' => $prevalence,

                            // BB/U
                            'bbu_sk' => (int) $row->bbu_sk,
                            'bbu_k' => (int) $row->bbu_k,
                            'bbu_n' => (int) $row->bbu_n,
                            'bbu_rl' => (int) $row->bbu_rl,

                            // TB/U
                            'tbu_sp' => (int) $row->tbu_sp,
                            'tbu_p' => (int) $row->tbu_p,
                            'tbu_n' => (int) $row->tbu_n,
                            'tbu_t' => (int) $row->tbu_t,

                            // BB/TB
                            'bbtb_gb' => (int) $row->bbtb_gb,
                            'bbtb_gk' => (int) $row->bbtb_gk,
                            'bbtb_n' => (int) $row->bbtb_n,
                            'bbtb_gl' => (int) $row->bbtb_gl,
                            'bbtb_ob' => (int) $row->bbtb_ob,
                        ];
                    })
                    ->values()
                    ->all();
            })
            ->all();

        /*
         * Ambil daftar tahun yang tersedia.
         */
        $tahunTersedia = array_map(
            'intval',
            array_keys($mapData)
        );

        rsort($tahunTersedia);

        $tahunTerbaru = $tahunTersedia[0]
            ?? now()->year;

        $tahunAktif = $request->integer(
            'tahun',
            $tahunTerbaru
        );

        if (
            ! empty($tahunTersedia)
            && ! in_array(
                $tahunAktif,
                $tahunTersedia,
                true
            )
        ) {
            $tahunAktif = $tahunTerbaru;
        }

        return view('dashboard', [
            'mapData' => $mapData,
            'tahunAktif' => $tahunAktif,
            'tahunTersedia' => $tahunTersedia,
        ]);
    }

    private function normalizeName(string $name): string
    {
        $name = preg_replace(
            '/^PUSKESMAS\s+/i',
            '',
            trim($name)
        ) ?? $name;

        $name = str_replace(
            ['-', '_'],
            ' ',
            $name
        );

        $name = preg_replace(
            '/\s+/',
            ' ',
            $name
        ) ?? $name;

        return mb_strtoupper(trim($name));
    }
}