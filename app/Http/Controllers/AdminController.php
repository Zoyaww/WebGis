<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use App\Models\StuntingYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tahunDariStatistik = StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun);

        $tahunTerdaftar = StuntingYear::query()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun);

        /*
         * Tahun yang ditambahkan admin tetap muncul walaupun data
         * statistik pada tahun tersebut belum diimport.
         */
        $tahunTersedia = $tahunTerdaftar
            ->merge($tahunDariStatistik)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $tahunDefault = (int) (
            $tahunTersedia->first() ?? now()->year
        );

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

        return view('admin.stunting.index', [
            'stuntings' => $stuntings,
            'tahunAktif' => $tahunAktif,
            'tahunTersedia' => $tahunTersedia,
            'tahunBerikutnya' => max(
                (int) now()->year + 1,
                $tahunDefault + 1
            ),
            'tahunDikunci' =>
                StuntingStatistic::isLockedYear(
                    $tahunAktif
                ),
            'tahunTerkunci' =>
                StuntingStatistic::LOCKED_YEARS,
        ]);
    }

    /**
     * Menambahkan pilihan tahun baru, misalnya 2027, 2028, dan seterusnya.
     * Tahun dapat dibuat lebih dahulu sebelum data Excel diimport.
     */
    public function storeYear(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'tahun_baru' => [
                'required',
                'integer',
                'min:2026',
                'max:2100',
                Rule::notIn(
                    StuntingStatistic::LOCKED_YEARS
                ),
                Rule::unique(
                    'stunting_years',
                    'tahun'
                ),
            ],
        ], [
            'tahun_baru.required' =>
                'Tahun baru wajib diisi.',
            'tahun_baru.integer' =>
                'Tahun harus berupa angka bulat.',
            'tahun_baru.min' =>
                'Tahun baru minimal 2026.',
            'tahun_baru.max' =>
                'Tahun baru maksimal 2100.',
            'tahun_baru.not_in' =>
                'Tahun 2023–2025 merupakan data historis terkunci.',
            'tahun_baru.unique' =>
                'Tahun tersebut sudah tersedia.',
        ]);

        $tahun = (int) $validated['tahun_baru'];

        StuntingYear::query()->create([
            'tahun' => $tahun,
        ]);

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $tahun,
            ])
            ->with(
                'success',
                "Tahun {$tahun} berhasil ditambahkan. Silakan import data Excel untuk tahun tersebut."
            );
    }

    /**
     * Form tambah manual dinonaktifkan.
     * Admin diarahkan menggunakan fitur Import Excel.
     */
    public function create(): RedirectResponse
    {
        return redirect()
            ->route('admin.stuntings.import')
            ->with(
                'warning',
                'Input manual telah dinonaktifkan. Silakan tambahkan data melalui Import Excel.'
            );
    }

    /**
     * Penyimpanan manual dinonaktifkan agar seluruh data baru
     * masuk melalui proses validasi Import Excel.
     */
    public function store(Request $request): RedirectResponse
    {
        return redirect()
            ->route('admin.stuntings.import')
            ->with(
                'warning',
                'Penyimpanan manual tidak tersedia. Silakan gunakan Import Excel.'
            );
    }

    /**
     * Edit hanya diperbolehkan untuk tahun selain 2023–2025.
     * Walaupun tombol edit di tampilan dapat disembunyikan,
     * pemeriksaan tetap dilakukan di controller agar URL langsung aman.
     */
    public function edit(
        Request $request,
        Stunting $stunting
    ): View|RedirectResponse {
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

        $tahunTerbaru = (int) (
            $statisticsByYear
                ->sortKeysDesc()
                ->first()?->tahun
            ?? $this->getDefaultYear()
        );

        $tahunAktif = $request->integer(
            'tahun',
            $tahunTerbaru
        );

        if (
            StuntingStatistic::isLockedYear(
                $tahunAktif
            )
        ) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $tahunAktif,
                ])
                ->with(
                    'warning',
                    "Data tahun {$tahunAktif} dikunci dan tidak dapat diedit."
                );
        }

        $statistik = $statisticsByYear->get(
            (string) $tahunAktif
        );

        return view('admin.stunting.edit', [
            'stunting' => $stunting,
            'statistik' => $statistik,
            'statisticsByYear' => $statisticsByYear,
            'puskesmasOptions' =>
                $this->getPuskesmasOptions(),
            'tahunOptions' =>
                $this->getTahunOptions(),
            'defaultYear' => $tahunAktif,
        ]);
    }

    public function update(
        Request $request,
        Stunting $stunting
    ): RedirectResponse {
        $tahun = $request->integer('tahun');

        if (
            StuntingStatistic::isLockedYear(
                $tahun
            )
        ) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $tahun,
                ])
                ->with(
                    'warning',
                    "Data tahun {$tahun} dikunci dan tidak dapat diperbarui."
                );
        }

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
                'nama' => $validated['nama'],
                'desa' => $validated['desa'],
                'kecamatan' => $validated['kecamatan'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);

            /*
             * Jika nama Puskesmas berubah, nama pada tabel statistik
             * ikut diselaraskan. Data jumlah pada tahun terkunci
             * tidak diubah oleh proses ini.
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

    /**
     * Penghapusan manual dinonaktifkan karena satu Puskesmas dapat
     * mempunyai data historis tahun 2023–2025 yang harus dipertahankan.
     */
    public function destroy(
        Stunting $stunting
    ): RedirectResponse {
        return redirect()
            ->route('admin.stuntings.index')
            ->with(
                'warning',
                'Penghapusan manual dinonaktifkan untuk menjaga data historis.'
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
                'max:2100',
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
        $tahunStatistik = StuntingStatistic::query()
            ->select('tahun')
            ->distinct()
            ->pluck('tahun');

        return StuntingYear::query()
            ->pluck('tahun')
            ->merge($tahunStatistik)
            ->push((int) now()->year)
            ->map(fn ($tahun) => (int) $tahun)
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