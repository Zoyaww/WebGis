<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Http\Controllers\AdminDashboardController;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tahunTersedia = StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $tahunAktif = $request->integer(
            'tahun',
            (int) $tahunTersedia->first()
        );

        if (! $tahunTersedia->contains($tahunAktif)) {
            $tahunAktif = (int) $tahunTersedia->first();
        }

        $stuntings = Stunting::query()
            ->with([
                'statistics' => function ($query) use ($tahunAktif) {
                    $query->where('tahun', $tahunAktif);
                },
            ])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.stunting.index', compact(
            'stuntings',
            'tahunAktif',
            'tahunTersedia'
        ));
    }

    public function create(): View
    {
        return view('admin.stunting.create', [
            'statistik' => null,
            'statisticsByYear' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request);

        DB::transaction(function () use ($validated) {
            $puskesmas = Stunting::create([
                'nama' => $validated['nama'],
                'desa' => $validated['desa'],
                'kecamatan' => $validated['kecamatan'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],

                // Akan diperbarui otomatis setelah statistik dibuat.
                'status' => 'Normal',
            ]);

            $puskesmas->statistics()->create([
                'kecamatan' => $validated['kecamatan'],
                'tahun' => $validated['tahun'],
                'balita' => $validated['balita'],
                'stunting' => $validated['jumlah_stunting'],
                'wasting' => $validated['wasting'] ?? 0,
                'underweight' => $validated['underweight'] ?? 0,
            ]);

            $this->syncLatestStatus($puskesmas);
        });

        return redirect()
            ->route('admin.stuntings.index')
            ->with(
                'success',
                'Data Puskesmas dan statistik berhasil ditambahkan.'
            );
    }

    public function edit(Stunting $stunting): View
    {
        $statisticsByYear = $stunting
            ->statistics()
            ->orderBy('tahun')
            ->get()
            ->keyBy('tahun');

        $statistik = $statisticsByYear
            ->sortKeysDesc()
            ->first();

        return view('admin.stunting.edit', compact(
            'stunting',
            'statistik',
            'statisticsByYear'
        ));
    }

    public function update(
        Request $request,
        Stunting $stunting
    ): RedirectResponse {
        $validated = $this->validateRequest(
            $request,
            $stunting
        );

        DB::transaction(function () use (
            $validated,
            $stunting
        ) {
            $namaLama = $stunting->nama;

            $stunting->update([
                'nama' => $validated['nama'],
                'desa' => $validated['desa'],
                'kecamatan' => $validated['kecamatan'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);

            /*
             * Karena tabel statistik lama masih menggunakan nama
             * Puskesmas sebagai penghubung, perbarui nama ketika
             * nama Puskesmas diubah.
             */
            StuntingStatistic::query()
                ->where('nama_puskesmas', $namaLama)
                ->update([
                    'nama_puskesmas' => $validated['nama'],
                    'kecamatan' => $validated['kecamatan'],
                ]);

            StuntingStatistic::updateOrCreate(
                [
                    'nama_puskesmas' => $validated['nama'],
                    'tahun' => $validated['tahun'],
                ],
                [
                    'kecamatan' => $validated['kecamatan'],
                    'balita' => $validated['balita'],
                    'stunting' => $validated['jumlah_stunting'],
                    'wasting' => $validated['wasting'] ?? 0,
                    'underweight' => $validated['underweight'] ?? 0,
                ]
            );

            $this->syncLatestStatus($stunting->fresh());
        });

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $validated['tahun'],
            ])
            ->with(
                'success',
                'Data Puskesmas dan statistik berhasil diperbarui.'
            );
    }

    public function destroy(
        Stunting $stunting
    ): RedirectResponse {
        DB::transaction(function () use ($stunting) {
            $stunting
                ->statistics()
                ->delete();

            $stunting->delete();
        });

        return redirect()
            ->route('admin.stuntings.index')
            ->with(
                'success',
                'Data Puskesmas berhasil dihapus.'
            );
    }

    private function validateRequest(
        Request $request,
        ?Stunting $stunting = null
    ): array {
        return $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',

                Rule::unique('stuntings', 'nama')
                    ->ignore($stunting?->id),
            ],

            'desa' => [
                'required',
                'string',
                'max:100',
            ],

            'kecamatan' => [
                'required',
                'string',
                'max:100',
            ],

            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            /*
             * Tidak hardcode 2025.
             * Tahun sekarang dan tahun berikutnya otomatis diperbolehkan.
             */
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:' . (now()->year + 1),
            ],

            'balita' => [
                'required',
                'integer',
                'min:0',
            ],

            'jumlah_stunting' => [
                'required',
                'integer',
                'min:0',
                'lte:balita',
            ],

            'wasting' => [
                'nullable',
                'integer',
                'min:0',
                'lte:balita',
            ],

            'underweight' => [
                'nullable',
                'integer',
                'min:0',
                'lte:balita',
            ],
        ], [
            'jumlah_stunting.lte' =>
                'Jumlah stunting tidak boleh melebihi jumlah balita.',

            'wasting.lte' =>
                'Jumlah wasting tidak boleh melebihi jumlah balita.',

            'underweight.lte' =>
                'Jumlah underweight tidak boleh melebihi jumlah balita.',
        ]);
    }

    private function syncLatestStatus(
        Stunting $stunting
    ): void {
        $latestStatistic = $stunting
            ->statistics()
            ->orderByDesc('tahun')
            ->first();

        $status = $latestStatistic?->status ?? 'Normal';

        $stunting->updateQuietly([
            'status' => $status,
        ]);
    }
}