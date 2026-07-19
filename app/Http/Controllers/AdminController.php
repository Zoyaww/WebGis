<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use App\Models\StuntingYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
     * Menampilkan form CRUD untuk tahun 2026 dan setelahnya.
     */
    public function create(
        Request $request
    ): View|RedirectResponse {
        $tahunOptions = $this->getTahunOptions();

        $defaultYear = $request->integer(
            'tahun',
            (int) ($tahunOptions[0] ?? now()->year)
        );

        if (
            StuntingStatistic::isLockedYear($defaultYear)
        ) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $defaultYear,
                ])
                ->with(
                    'warning',
                    "Data tahun {$defaultYear} dikunci dan tidak dapat ditambah atau diubah."
                );
        }

        if (! in_array($defaultYear, $tahunOptions, true)) {
            $defaultYear = (int) (
                $tahunOptions[0] ?? now()->year
            );
        }

        return view('admin.stunting.create', [
            'stunting' => null,
            'statistik' => null,
            'statisticsByYear' => collect(),
            'puskesmasOptions' =>
                $this->getPuskesmasOptions(),
            'tahunOptions' => $tahunOptions,
            'defaultYear' => $defaultYear,
            'identityLocked' => false,
        ]);
    }

    public function store(
        Request $request
    ): RedirectResponse {
        $tahun = $request->integer('tahun');

        if (StuntingStatistic::isLockedYear($tahun)) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $tahun,
                ])
                ->with(
                    'warning',
                    "Data tahun {$tahun} dikunci dan tidak dapat ditambah atau diubah."
                );
        }

        $validated =
            $this->validateCreateRequest($request);

        DB::transaction(function () use ($validated) {
            if (
                $validated['mode_puskesmas']
                === 'existing'
            ) {
                $puskesmas = Stunting::query()
                    ->findOrFail(
                        $validated['puskesmas_id']
                    );
            } else {
                $puskesmas = Stunting::create([
                    'nama' => $validated['nama'],
                    'desa' => $validated['desa'],
                    'kecamatan' =>
                        $validated['kecamatan'],
                    'latitude' =>
                        $validated['latitude'],
                    'longitude' =>
                        $validated['longitude'],
                    'status' => 'Normal',
                ]);
            }

            StuntingStatistic::updateOrCreate(
                [
                    'nama_puskesmas' =>
                        $puskesmas->nama,
                    'tahun' => $validated['tahun'],
                ],
                array_merge(
                    [
                        'kecamatan' =>
                            $puskesmas->kecamatan,
                    ],
                    $this->statisticPayload($validated)
                )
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

    public function edit(
        Request $request,
        Stunting $stunting
    ): View|RedirectResponse {
        $semuaStatistik =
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
                ->get();

        $statisticsByYear = $semuaStatistik
            ->reject(
                fn (StuntingStatistic $item) =>
                    StuntingStatistic::isLockedYear(
                        (int) $item->tahun
                    )
            )
            ->keyBy(
                fn (StuntingStatistic $item) =>
                    (string) $item->tahun
            );

        $tahunOptions = $this->getTahunOptions();

        $tahunTerbaru = (int) (
            $statisticsByYear
                ->sortKeysDesc()
                ->first()?->tahun
            ?? $tahunOptions[0]
            ?? now()->year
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

        if (! in_array($tahunAktif, $tahunOptions, true)) {
            return redirect()
                ->route('admin.stuntings.index')
                ->with(
                    'warning',
                    'Tahun yang dipilih belum tersedia.'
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
            'tahunOptions' => $tahunOptions,
            'defaultYear' => $tahunAktif,
            'identityLocked' =>
                $this->hasLockedHistory($stunting),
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

        $identityLocked =
            $this->hasLockedHistory($stunting);

        if ($identityLocked) {
            /*
             * Identitas Puskesmas dipakai bersama oleh semua tahun.
             * Jika mempunyai riwayat 2023–2025, identitasnya tidak
             * boleh berubah agar tampilan data historis tetap utuh.
             */
            $validated['nama'] = $stunting->nama;
            $validated['desa'] = $stunting->desa;
            $validated['kecamatan'] =
                $stunting->kecamatan;
            $validated['latitude'] =
                $stunting->latitude;
            $validated['longitude'] =
                $stunting->longitude;
        }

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
             * Hanya statistik tahun 2026 dan setelahnya yang boleh
             * mengikuti perubahan identitas Puskesmas.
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
                ->whereNotIn(
                    'tahun',
                    StuntingStatistic::LOCKED_YEARS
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
                    'tahun' => $validated['tahun'],
                ],
                array_merge(
                    [
                        'kecamatan' =>
                            $stunting->kecamatan,
                    ],
                    $this->statisticPayload($validated)
                )
            );

            $this->syncLatestStatus(
                $stunting->fresh()
            );
        });

        $message = $identityLocked
            ? 'Statistik berhasil diperbarui. Identitas Puskesmas tetap dikunci karena mempunyai data historis 2023–2025.'
            : 'Data Puskesmas dan statistik berhasil diperbarui.';

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $validated['tahun'],
            ])
            ->with('success', $message);
    }

    /**
     * Menghapus statistik untuk satu tahun saja.
     * Data tahun 2023–2025 tidak pernah ikut terhapus.
     */
    public function destroy(
        Request $request,
        Stunting $stunting
    ): RedirectResponse {
        $validated = $request->validate([
            'tahun' => [
                'required',
                'integer',
                'min:2026',
                'max:2100',
            ],
        ]);

        $tahun = (int) $validated['tahun'];

        if (StuntingStatistic::isLockedYear($tahun)) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $tahun,
                ])
                ->with(
                    'warning',
                    "Data tahun {$tahun} dikunci dan tidak dapat dihapus."
                );
        }

        $statistik = StuntingStatistic::query()
            ->whereRaw(
                'UPPER(TRIM(nama_puskesmas)) = ?',
                [
                    $this->puskesmasKey(
                        $stunting->nama
                    ),
                ]
            )
            ->where('tahun', $tahun)
            ->first();

        if (! $statistik) {
            return redirect()
                ->route('admin.stuntings.index', [
                    'tahun' => $tahun,
                ])
                ->with(
                    'warning',
                    "Data {$stunting->nama} tahun {$tahun} tidak ditemukan."
                );
        }

        DB::transaction(function () use (
            $stunting,
            $statistik
        ) {
            $statistik->delete();

            $masihMemilikiStatistik =
                StuntingStatistic::query()
                    ->whereRaw(
                        'UPPER(TRIM(nama_puskesmas)) = ?',
                        [
                            $this->puskesmasKey(
                                $stunting->nama
                            ),
                        ]
                    )
                    ->exists();

            if ($masihMemilikiStatistik) {
                $this->syncLatestStatus(
                    $stunting->fresh()
                );
            } else {
                $stunting->delete();
            }
        });

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $tahun,
            ])
            ->with(
                'success',
                "Data {$stunting->nama} tahun {$tahun} berhasil dihapus. Data tahun lainnya tetap aman."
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

        $validated = $request->validate(
            $rules,
            $this->validationMessages()
        );

        $this->validateIndicatorTotals($validated);

        return $validated;
    }

    private function validateUpdateRequest(
        Request $request,
        Stunting $stunting
    ): array {
        $this->normalizeIdentityInput($request);

        $validated = $request->validate(
            array_merge(
                $this->identityRules($stunting),
                $this->statisticRules()
            ),
            $this->validationMessages()
        );

        $this->validateIndicatorTotals($validated);

        return $validated;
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
        $indicatorRule = [
            'required',
            'integer',
            'min:0',
            'lte:balita',
        ];

        return [
            'tahun' => [
                'required',
                'integer',
                'min:2026',
                'max:2100',
                Rule::notIn(
                    StuntingStatistic::LOCKED_YEARS
                ),
                Rule::exists(
                    'stunting_years',
                    'tahun'
                ),
            ],

            'balita' => [
                'required',
                'integer',
                'min:0',
            ],

            'bbu_sk' => $indicatorRule,
            'bbu_k' => $indicatorRule,
            'bbu_n' => $indicatorRule,
            'bbu_rl' => $indicatorRule,

            'tbu_sp' => $indicatorRule,
            'tbu_p' => $indicatorRule,
            'tbu_n' => $indicatorRule,
            'tbu_t' => $indicatorRule,

            'bbtb_gb' => $indicatorRule,
            'bbtb_gk' => $indicatorRule,
            'bbtb_n' => $indicatorRule,
            'bbtb_gl' => $indicatorRule,
            'bbtb_ob' => $indicatorRule,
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

            'tahun.min' =>
                'CRUD manual hanya tersedia mulai tahun 2026.',

            'tahun.not_in' =>
                'Data tahun 2023–2025 dikunci dan tidak dapat diubah.',

            'tahun.exists' =>
                'Tahun belum tersedia. Tambahkan tahun terlebih dahulu.',

            '*.lte' =>
                'Nilai indikator tidak boleh melebihi jumlah balita.',
        ];
    }

    /**
     * Memastikan total setiap kelompok indikator tidak melebihi
     * jumlah balita. Total boleh lebih kecil apabila pengukuran
     * antropometri belum lengkap untuk seluruh balita.
     */
    private function validateIndicatorTotals(
        array $validated
    ): void {
        $balita = (int) $validated['balita'];

        $groups = [
            'bbu_rl' => [
                'label' => 'BB/U',
                'fields' => [
                    'bbu_sk',
                    'bbu_k',
                    'bbu_n',
                    'bbu_rl',
                ],
            ],
            'tbu_t' => [
                'label' => 'TB/U',
                'fields' => [
                    'tbu_sp',
                    'tbu_p',
                    'tbu_n',
                    'tbu_t',
                ],
            ],
            'bbtb_ob' => [
                'label' => 'BB/TB',
                'fields' => [
                    'bbtb_gb',
                    'bbtb_gk',
                    'bbtb_n',
                    'bbtb_gl',
                    'bbtb_ob',
                ],
            ],
        ];

        $errors = [];

        foreach ($groups as $errorField => $group) {
            $total = collect($group['fields'])
                ->sum(
                    fn (string $field) =>
                        (int) ($validated[$field] ?? 0)
                );

            if ($total > $balita) {
                $errors[$errorField] =
                    "Total indikator {$group['label']} ({$total}) tidak boleh melebihi jumlah balita ({$balita}).";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(
                $errors
            );
        }
    }

    /**
     * Nilai stunting, wasting, dan underweight selalu dihitung
     * oleh server dari kategori antropometri, bukan dipercaya
     * langsung dari input browser.
     */
    private function statisticPayload(
        array $validated
    ): array {
        return [
            'balita' => (int) $validated['balita'],

            'bbu_sk' => (int) $validated['bbu_sk'],
            'bbu_k' => (int) $validated['bbu_k'],
            'bbu_n' => (int) $validated['bbu_n'],
            'bbu_rl' => (int) $validated['bbu_rl'],

            'tbu_sp' => (int) $validated['tbu_sp'],
            'tbu_p' => (int) $validated['tbu_p'],
            'tbu_n' => (int) $validated['tbu_n'],
            'tbu_t' => (int) $validated['tbu_t'],

            'bbtb_gb' => (int) $validated['bbtb_gb'],
            'bbtb_gk' => (int) $validated['bbtb_gk'],
            'bbtb_n' => (int) $validated['bbtb_n'],
            'bbtb_gl' => (int) $validated['bbtb_gl'],
            'bbtb_ob' => (int) $validated['bbtb_ob'],

            'stunting' =>
                (int) $validated['tbu_sp']
                + (int) $validated['tbu_p'],

            'wasting' =>
                (int) $validated['bbtb_gb']
                + (int) $validated['bbtb_gk'],

            'underweight' =>
                (int) $validated['bbu_sk']
                + (int) $validated['bbu_k'],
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
            $this->getTahunOptions()[0]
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
            ->reject(
                fn (int $tahun) =>
                    StuntingStatistic::isLockedYear(
                        $tahun
                    )
            )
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

                                    'bbu_sk' =>
                                        (int) $item->bbu_sk,
                                    'bbu_k' =>
                                        (int) $item->bbu_k,
                                    'bbu_n' =>
                                        (int) $item->bbu_n,
                                    'bbu_rl' =>
                                        (int) $item->bbu_rl,

                                    'tbu_sp' =>
                                        (int) $item->tbu_sp,
                                    'tbu_p' =>
                                        (int) $item->tbu_p,
                                    'tbu_n' =>
                                        (int) $item->tbu_n,
                                    'tbu_t' =>
                                        (int) $item->tbu_t,

                                    'bbtb_gb' =>
                                        (int) $item->bbtb_gb,
                                    'bbtb_gk' =>
                                        (int) $item->bbtb_gk,
                                    'bbtb_n' =>
                                        (int) $item->bbtb_n,
                                    'bbtb_gl' =>
                                        (int) $item->bbtb_gl,
                                    'bbtb_ob' =>
                                        (int) $item->bbtb_ob,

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

    private function hasLockedHistory(
        Stunting $stunting
    ): bool {
        return StuntingStatistic::query()
            ->whereRaw(
                'UPPER(TRIM(nama_puskesmas)) = ?',
                [
                    $this->puskesmasKey(
                        $stunting->nama
                    ),
                ]
            )
            ->whereIn(
                'tahun',
                StuntingStatistic::LOCKED_YEARS
            )
            ->exists();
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