<?php

namespace App\Http\Controllers;

use App\Models\StuntingStatistic;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $statistics = StuntingStatistic::query()
            ->orderBy('tahun')
            ->orderBy('nama_puskesmas')
            ->get();

        $dashboardData = $statistics
            ->groupBy('tahun')
            ->map(function ($rows): array {
                return $rows
                    ->map(function (StuntingStatistic $row): array {
                        return [
                            'nama' => $row->nama_puskesmas,
                            'kecamatan' => $row->kecamatan,
                            'balita' => (int) $row->balita,

                            'bbu_sk' => (int) $row->bbu_sk,
                            'bbu_k' => (int) $row->bbu_k,
                            'bbu_n' => (int) $row->bbu_n,
                            'bbu_rl' => (int) $row->bbu_rl,

                            'tbu_sp' => (int) $row->tbu_sp,
                            'tbu_p' => (int) $row->tbu_p,
                            'tbu_n' => (int) $row->tbu_n,
                            'tbu_t' => (int) $row->tbu_t,

                            'bbtb_gb' => (int) $row->bbtb_gb,
                            'bbtb_gk' => (int) $row->bbtb_gk,
                            'bbtb_n' => (int) $row->bbtb_n,
                            'bbtb_gl' => (int) $row->bbtb_gl,
                            'bbtb_ob' => (int) $row->bbtb_ob,

                            'stunting' => (int) $row->stunting,
                            'wasting' => (int) $row->wasting,
                            'uw' => (int) $row->underweight,
                            'prev' => (float) $row->prevalence,
                        ];
                    })
                    ->values()
                    ->all();
            })
            ->all();

        $tahunUrut = array_map(
            'intval',
            array_keys($dashboardData)
        );

        sort($tahunUrut);

        $tahunTersedia = array_reverse($tahunUrut);

        $tahunTerbaru = $tahunTersedia[0]
            ?? now()->year;

        $tahunAktif = $request->integer(
            'tahun',
            $tahunTerbaru
        );

        if (
            ! empty($tahunTersedia)
            && ! in_array($tahunAktif, $tahunTersedia, true)
        ) {
            $tahunAktif = $tahunTerbaru;
        }

        return view('admin.dashboard', [
            'dashboardData' => $dashboardData,
            'tahunAktif' => $tahunAktif,
            'tahunTersedia' => $tahunTersedia,
            'tahunUrut' => $tahunUrut,
        ]);
    }
}