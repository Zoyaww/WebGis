<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tahunData = StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->values();

        /*
         * Gunakan tahun terbaru yang benar-benar memiliki data.
         * Jika data terakhir 2025, halaman tidak membuka 2026 kosong.
         */
        $tahunDefault = (int) (
            $tahunData->first() ?? now()->year
        );

        $tahunTersedia = $tahunData
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $tahunAktif = $request->integer(
            'tahun',
            $tahunDefault
        );

        if (! $tahunTersedia->contains($tahunAktif)) {
            $tahunAktif = $tahunDefault;
        }

        $stuntings = Stunting::query()
            ->with([
                'statistics' => fn ($query) =>
                    $query->where('tahun', $tahunAktif),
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
            'stunting' => null,
            'statistik' => null,
            'statisticsByYear' => collect(),

            'puskesmasOptions' =>
                $this->getPuskesmasOptions(),

            'tahunOptions' =>
                $this->getTahunOptions(),

            'defaultYear' =>
                $this->getDefaultYear(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated =
            $this->validateCreateRequest($request);

        DB::transaction(function () use ($validated) {
            /*
             * Pilih Puskesmas yang sudah ada.
             */
            if (
                $validated['mode_puskesmas']
                === 'existing'
            ) {
                $puskesmas = Stunting::query()
                    ->findOrFail(
                        $validated['puskesmas_id']
                    );
            } else {
                /*
                 * Tambah Puskesmas baru.
                 */
                $puskesmas = Stunting::create([
                    'nama' =>
                        $validated['nama'],

                    'desa' =>
                        $validated['desa'],

                    'kecamatan' =>
                        $validated['kecamatan'],

                    'latitude' =>
                        $validated['latitude'],

                    'longitude' =>
                        $validated['longitude'],

                    'status' => 'Normal',
                ]);
            }

            /*
             * Jika data tahun sudah ada, perbarui.
             * Jika belum ada, buat data baru.
             */
            StuntingStatistic::updateOrCreate(
                [
                    'nama_puskesmas' =>
                        $puskesmas->nama,

                    'tahun' =>
                        $validated['tahun'],
                ],
                [
                    'kecamatan' =>
                        $puskesmas->kecamatan,

                    'balita' =>
                        $validated['balita'],

                    'stunting' =>
                        $validated['jumlah_stunting'],

                    'wasting' =>
                        $validated['wasting'] ?? 0,

                    'underweight' =>
                        $validated['underweight'] ?? 0,
                ]
            );

            $this->syncLatestStatus(
                $puskesmas->fresh()
            );
        });

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $validated['tahun'],
            ])
            ->with(
                'success',
                'Data Puskesmas dan statistik berhasil disimpan.'
            );
    }

    public function edit(Stunting $stunting): View
    {
        $statisticsByYear =
            StuntingStatistic::query()
                ->whereRaw(
                    'UPPER(TRIM(nama_puskesmas)) = ?',
                    [
                        $this->puskesmasKey(
                            $stunting->nama
                        ),
                    ]
                )
                ->orderBy('tahun')
                ->get()
                ->keyBy(
                    fn (StuntingStatistic $item) =>
                        (string) $item->tahun
                );

        $statistik = $statisticsByYear
            ->sortKeysDesc()
            ->first();

        return view('admin.stunting.edit', [
            'stunting' => $stunting,

            'statistik' =>
                $statistik,

            'statisticsByYear' =>
                $statisticsByYear,

            'puskesmasOptions' =>
                $this->getPuskesmasOptions(),

            'tahunOptions' =>
                $this->getTahunOptions(),

            'defaultYear' => (int) (
                $statistik?->tahun
                ?? $this->getDefaultYear()
            ),
        ]);
    }

    public function update(
        Request $request,
        Stunting $stunting
    ): RedirectResponse {
        $validated =
            $this->validateUpdateRequest(
                $request,
                $stunting
            );

        DB::transaction(function () use (
            $validated,
            $stunting
        ) {
            $namaLama = $stunting->nama;

            $stunting->update([
                'nama' =>
                    $validated['nama'],

                'desa' =>
                    $validated['desa'],

                'kecamatan' =>
                    $validated['kecamatan'],

                'latitude' =>
                    $validated['latitude'],

                'longitude' =>
                    $validated['longitude'],
            ]);

            /*
             * Jika nama Puskesmas berubah,
             * nama di tabel statistik ikut diperbarui.
             */
            StuntingStatistic::query()
                ->whereRaw(
                    'UPPER(TRIM(nama_puskesmas)) = ?',
                    [
                        $this->puskesmasKey(
                            $namaLama
                        ),
                    ]
                )
                ->update([
                    'nama_puskesmas' =>
                        $stunting->nama,

                    'kecamatan' =>
                        $stunting->kecamatan,
                ]);

            StuntingStatistic::updateOrCreate(
                [
                    'nama_puskesmas' =>
                        $stunting->nama,

                    'tahun' =>
                        $validated['tahun'],
                ],
                [
                    'kecamatan' =>
                        $stunting->kecamatan,

                    'balita' =>
                        $validated['balita'],

                    'stunting' =>
                        $validated['jumlah_stunting'],

                    'wasting' =>
                        $validated['wasting'] ?? 0,

                    'underweight' =>
                        $validated['underweight'] ?? 0,
                ]
            );

            $this->syncLatestStatus(
                $stunting->fresh()
            );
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
            StuntingStatistic::query()
                ->whereRaw(
                    'UPPER(TRIM(nama_puskesmas)) = ?',
                    [
                        $this->puskesmasKey(
                            $stunting->nama
                        ),
                    ]
                )
                ->delete();

            $stunting->delete();
        });

        return redirect()
            ->route('admin.stuntings.index')
            ->with(
                'success',
                'Data Puskesmas beserta statistik tahunannya berhasil dihapus.'
            );
    }

    private function validateCreateRequest(
        Request $request
    ): array {
        $this->normalizeIdentityInput($request);

        $mode = $request
            ->string('mode_puskesmas')
            ->toString();

        $rules = array_merge(
            $this->statisticRules(),
            [
                'mode_puskesmas' => [
                    'required',
                    Rule::in([
                        'existing',
                        'new',
                    ]),
                ],

                'puskesmas_id' => [
                    Rule::requiredIf(
                        $mode === 'existing'
                    ),
                    'nullable',
                    'integer',
                    'exists:stuntings,id',
                ],
            ]
        );

        if ($mode === 'new') {
            $rules = array_merge(
                $rules,
                $this->identityRules()
            );
        }

        return $request->validate(
            $rules,
            $this->validationMessages()
        );
    }

    private function validateUpdateRequest(
        Request $request,
        Stunting $stunting
    ): array {
        $this->normalizeIdentityInput($request);

        return $request->validate(
            array_merge(
                $this->identityRules($stunting),
                $this->statisticRules()
            ),
            $this->validationMessages()
        );
    }

    private function identityRules(
        ?Stunting $stunting = null
    ): array {
        return [
            'nama' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'stuntings',
                    'nama'
                )->ignore(
                    $stunting?->id
                ),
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
        ];
    }

    private function statisticRules(): array
    {
        return [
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
        ];
    }

    private function validationMessages(): array
    {
        return [
            'mode_puskesmas.required' =>
                'Pilih Puskesmas yang sudah ada atau Tambah Puskesmas Baru.',

            'mode_puskesmas.in' =>
                'Pilihan Puskesmas tidak valid.',

            'puskesmas_id.required' =>
                'Silakan pilih salah satu Puskesmas.',

            'puskesmas_id.exists' =>
                'Puskesmas yang dipilih tidak ditemukan.',

            'nama.required' =>
                'Nama Puskesmas wajib diisi.',

            'nama.unique' =>
                'Nama Puskesmas tersebut sudah terdaftar.',

            'desa.required' =>
                'Desa/Kelurahan wajib diisi.',

            'kecamatan.required' =>
                'Kecamatan wajib diisi.',

            'jumlah_stunting.lte' =>
                'Jumlah stunting tidak boleh melebihi jumlah balita.',

            'wasting.lte' =>
                'Jumlah wasting tidak boleh melebihi jumlah balita.',

            'underweight.lte' =>
                'Jumlah underweight tidak boleh melebihi jumlah balita.',
        ];
    }

    private function normalizeIdentityInput(
        Request $request
    ): void {
        if ($request->filled('nama')) {
            $request->merge([
                'nama' =>
                    $this->normalizePuskesmasName(
                        (string) $request->input('nama')
                    ),
            ]);
        }

        foreach (
            ['desa', 'kecamatan']
            as $field
        ) {
            if (! $request->filled($field)) {
                continue;
            }

            $value = preg_replace(
                '/\s+/',
                ' ',
                trim(
                    (string) $request->input($field)
                )
            );

            $request->merge([
                $field =>
                    mb_strtoupper(
                        (string) $value
                    ),
            ]);
        }
    }

    private function normalizePuskesmasName(
        string $nama
    ): string {
        $nama = preg_replace(
            '/^puskesmas\s+/i',
            '',
            trim($nama)
        );

        $nama = preg_replace(
            '/\s+/',
            ' ',
            (string) $nama
        );

        return mb_strtoupper(
            trim((string) $nama)
        );
    }

    private function puskesmasKey(
        ?string $nama
    ): string {
        return $this->normalizePuskesmasName(
            (string) $nama
        );
    }

    private function getDefaultYear(): int
    {
        return (int) (
            StuntingStatistic::query()
                ->max('tahun')
            ?? now()->year
        );
    }

    private function getTahunOptions(): array
    {
        return StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(
                fn ($tahun) =>
                    (int) $tahun
            )
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function getPuskesmasOptions(): array
    {
        $statistikPerPuskesmas =
            StuntingStatistic::query()
                ->orderBy('tahun')
                ->get()
                ->groupBy(
                    fn (
                        StuntingStatistic $item
                    ) =>
                        $this->puskesmasKey(
                            $item->nama_puskesmas
                        )
                );

        return Stunting::query()
            ->orderBy('nama')
            ->get()
            ->map(function (
                Stunting $puskesmas
            ) use (
                $statistikPerPuskesmas
            ) {
                $nama =
                    $this->normalizePuskesmasName(
                        $puskesmas->nama
                    );

                $daftarStatistik =
                    $statistikPerPuskesmas
                        ->get(
                            $this->puskesmasKey($nama),
                            collect()
                        );

                return [
                    'id' =>
                        $puskesmas->id,

                    'nama' =>
                        $nama,

                    'label' =>
                        'Puskesmas ' . $nama,

                    'desa' =>
                        $puskesmas->desa,

                    'kecamatan' =>
                        $puskesmas->kecamatan,

                    'latitude' =>
                        $puskesmas->latitude,

                    'longitude' =>
                        $puskesmas->longitude,

                    'statistics' =>
                        $daftarStatistik
                            ->keyBy(
                                fn (
                                    StuntingStatistic $item
                                ) =>
                                    (string) $item->tahun
                            )
                            ->map(
                                fn (
                                    StuntingStatistic $item
                                ) => [
                                    'tahun' =>
                                        (int) $item->tahun,

                                    'balita' =>
                                        (int) $item->balita,

                                    'stunting' =>
                                        (int) $item->stunting,

                                    'wasting' =>
                                        (int) $item->wasting,

                                    'underweight' =>
                                        (int) $item->underweight,

                                    'prevalence' =>
                                        (float) $item->prevalence,

                                    'status' =>
                                        $item->status,
                                ]
                            )
                            ->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function syncLatestStatus(
        Stunting $stunting
    ): void {
        $latestStatistic =
            StuntingStatistic::query()
                ->whereRaw(
                    'UPPER(TRIM(nama_puskesmas)) = ?',
                    [
                        $this->puskesmasKey(
                            $stunting->nama
                        ),
                    ]
                )
                ->orderByDesc('tahun')
                ->first();

        $stunting->updateQuietly([
            'status' =>
                $latestStatistic?->status
                ?? 'Normal',
        ]);
    }
}