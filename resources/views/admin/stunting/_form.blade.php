@php
    $isEdit = isset($stunting) && $stunting !== null;

    $currentStatistic = $statistik ?? null;

    $identityLocked = (bool) (
        $identityLocked ?? false
    );

    $availableYears = collect(
        $tahunOptions ?? [now()->year]
    )
        ->map(fn ($tahun) => (int) $tahun)
        ->unique()
        ->sortDesc()
        ->values();

    $selectedYear = (int) old(
        'tahun',
        request(
            'tahun',
            $defaultYear
                ?? $currentStatistic?->tahun
                ?? $availableYears->first()
                ?? now()->year
        )
    );

    $selectedMode = old(
        'mode_puskesmas',
        ''
    );

    $selectedPuskesmasId = old(
        'puskesmas_id',
        ''
    );

    $identityReadonly =
        $identityLocked
        || (
            ! $isEdit
            && $selectedMode !== 'new'
        );
    $indicatorSections = [
        [
            'key' => 'bbu',
            'title' => 'Indikator BB/U',
            'subtitle' => 'Berat badan menurut umur',
            'fields' => [
                ['name' => 'bbu_sk', 'label' => 'Berat Badan Sangat Kurang'],
                ['name' => 'bbu_k', 'label' => 'Berat Badan Kurang'],
                ['name' => 'bbu_n', 'label' => 'Berat Badan Normal'],
                ['name' => 'bbu_rl', 'label' => 'Risiko Berat Badan Lebih'],
            ],
        ],
        [
            'key' => 'tbu',
            'title' => 'Indikator TB/U',
            'subtitle' => 'Tinggi badan menurut umur',
            'fields' => [
                ['name' => 'tbu_sp', 'label' => 'Sangat Pendek'],
                ['name' => 'tbu_p', 'label' => 'Pendek'],
                ['name' => 'tbu_n', 'label' => 'Normal'],
                ['name' => 'tbu_t', 'label' => 'Tinggi'],
            ],
        ],
        [
            'key' => 'bbtb',
            'title' => 'Indikator BB/TB',
            'subtitle' => 'Berat badan menurut tinggi badan',
            'fields' => [
                ['name' => 'bbtb_gb', 'label' => 'Gizi Buruk'],
                ['name' => 'bbtb_gk', 'label' => 'Gizi Kurang'],
                ['name' => 'bbtb_n', 'label' => 'Normal'],
                ['name' => 'bbtb_gl', 'label' => 'Gizi Lebih'],
                ['name' => 'bbtb_ob', 'label' => 'Obesitas'],
            ],
        ],
    ];

    $indicatorFieldNames = collect($indicatorSections)
        ->flatMap(
            fn (array $section) =>
                collect($section['fields'])->pluck('name')
        )
        ->values();
@endphp

<div class="form-section">
    <div class="form-section-title">
        Informasi Puskesmas
    </div>

    @if($isEdit && $identityLocked)
        <div class="alert alert-error">
            <strong>Identitas Puskesmas dikunci.</strong>
            Puskesmas ini mempunyai data historis tahun 2023–2025,
            sehingga nama, wilayah, dan koordinat tidak dapat diubah.
            Statistik tahun {{ $selectedYear }} tetap dapat diperbarui.
        </div>
    @endif

    @unless($isEdit)
        <div
            class="form-group"
            style="margin-bottom: 1rem;"
        >
            <label
                for="puskesmas_selector"
                class="form-label"
            >
                Pilih Puskesmas
                <span class="required">*</span>
            </label>

            <select
                id="puskesmas_selector"
                class="form-control
                    @error('puskesmas_id')
                        is-invalid
                    @enderror
                    @error('mode_puskesmas')
                        is-invalid
                    @enderror"
                required
            >
                <option value="">
                    -- Pilih Puskesmas yang Sudah Ada --
                </option>

                @foreach(
                    ($puskesmasOptions ?? [])
                    as $option
                )
                    <option
                        value="{{ $option['id'] }}"
                        {{
                            (string) $selectedPuskesmasId
                            === (string) $option['id']
                                ? 'selected'
                                : ''
                        }}
                    >
                        {{ $option['label'] }}
                        — Desa/Kelurahan
                        {{ $option['desa'] }}
                        — Kecamatan
                        {{ $option['kecamatan'] }}
                    </option>
                @endforeach

                <option
                    value="__new__"
                    {{
                        $selectedMode === 'new'
                            ? 'selected'
                            : ''
                    }}
                >
                    + Tambah Puskesmas Baru
                </option>
            </select>

            <input
                type="hidden"
                id="mode_puskesmas"
                name="mode_puskesmas"
                value="{{ $selectedMode }}"
            >

            <input
                type="hidden"
                id="puskesmas_id"
                name="puskesmas_id"
                value="{{ $selectedPuskesmasId }}"
            >

            <div class="form-help">
                Pilih Puskesmas lama agar
                Desa/Kelurahan, Kecamatan,
                koordinat, dan data tahunannya
                terisi otomatis.
            </div>

            @error('mode_puskesmas')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror

            @error('puskesmas_id')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>
    @endunless

    <div class="form-grid">
        <div class="form-group">
            <label
                for="nama"
                class="form-label"
            >
                Nama Puskesmas
                <span class="required">*</span>
            </label>

            <input
                type="text"
                id="nama"
                name="nama"
                class="form-control
                    @error('nama')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'nama',
                    $stunting->nama ?? ''
                ) }}"
                placeholder="Contoh: BATAKAN"
                {{ $identityReadonly ? 'readonly' : '' }}
                required
            >

            <div class="form-help">
                Isi tanpa awalan “Puskesmas”.
                Contoh: BATAKAN.
            </div>

            @error('nama')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="desa"
                class="form-label"
            >
                Desa/Kelurahan
                <span class="required">*</span>
            </label>

            <input
                type="text"
                id="desa"
                name="desa"
                class="form-control
                    @error('desa')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'desa',
                    $stunting->desa ?? ''
                ) }}"
                placeholder="Contoh: BATAKAN"
                {{ $identityReadonly ? 'readonly' : '' }}
                required
            >

            @error('desa')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="kecamatan"
                class="form-label"
            >
                Kecamatan
                <span class="required">*</span>
            </label>

            <input
                type="text"
                id="kecamatan"
                name="kecamatan"
                class="form-control
                    @error('kecamatan')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'kecamatan',
                    $stunting->kecamatan ?? ''
                ) }}"
                placeholder="Contoh: PANYIPATAN"
                {{ $identityReadonly ? 'readonly' : '' }}
                required
            >

            @error('kecamatan')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="latitude"
                class="form-label"
            >
                Latitude
                <span class="required">*</span>
            </label>

            <input
                type="number"
                id="latitude"
                name="latitude"
                class="form-control
                    @error('latitude')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'latitude',
                    $stunting->latitude ?? ''
                ) }}"
                placeholder="-3.797..."
                min="-90"
                max="90"
                step="any"
                {{ $identityReadonly ? 'readonly' : '' }}
                required
            >

            @error('latitude')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="longitude"
                class="form-label"
            >
                Longitude
                <span class="required">*</span>
            </label>

            <input
                type="number"
                id="longitude"
                name="longitude"
                class="form-control
                    @error('longitude')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'longitude',
                    $stunting->longitude ?? ''
                ) }}"
                placeholder="114.7..."
                min="-180"
                max="180"
                step="any"
                {{ $identityReadonly ? 'readonly' : '' }}
                required
            >

            @error('longitude')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>
    </div>
</div>


<div class="form-section">
    <div class="form-section-title">
        Statistik Tahunan
    </div>

    <div class="form-grid">
        <div class="form-group">
            <label
                for="tahun"
                class="form-label"
            >
                Tahun Data
                <span class="required">*</span>
            </label>

            <select
                id="tahun"
                name="tahun"
                class="form-control
                    @error('tahun')
                        is-invalid
                    @enderror"
                required
            >
                @foreach($availableYears as $tahun)
                    <option
                        value="{{ $tahun }}"
                        {{
                            $selectedYear === $tahun
                                ? 'selected'
                                : ''
                        }}
                    >
                        {{ $tahun }}

                        @if($tahun === now()->year)
                            — Tahun berjalan
                        @endif
                    </option>
                @endforeach
            </select>

            <div class="form-help">
                CRUD hanya tersedia untuk tahun 2026 dan setelahnya.
                Tahun 2023–2025 tetap dalam mode hanya-baca.
            </div>

            @error('tahun')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="balita"
                class="form-label"
            >
                Jumlah Balita
                <span class="required">*</span>
            </label>

            <input
                type="number"
                id="balita"
                name="balita"
                class="form-control
                    @error('balita')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'balita',
                    $currentStatistic?->balita ?? ''
                ) }}"
                min="0"
                required
            >

            <div class="form-help">
                Menjadi batas maksimum total pada setiap kelompok indikator.
            </div>

            @error('balita')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>
    </div>
</div>

<div class="form-section">
    <div class="form-section-title">
        Data Antropometri
    </div>

    <div class="form-help" style="margin-bottom: 1rem;">
        Isi kategori BB/U, TB/U, dan BB/TB. Total setiap kelompok boleh
        lebih kecil dari jumlah balita apabila pengukuran belum lengkap,
        tetapi tidak boleh melebihi jumlah balita.
    </div>

    <div class="indicator-stack">
        @foreach($indicatorSections as $section)
            <details
                class="indicator-card"
                open
            >
                <summary>
                    <span>
                        <strong>{{ $section['title'] }}</strong>
                        <small>{{ $section['subtitle'] }}</small>
                    </span>

                    <span
                        id="{{ $section['key'] }}TotalBadge"
                        class="indicator-badge"
                    >
                        Total: 0
                    </span>
                </summary>

                <div class="indicator-body">
                    <div class="form-grid-3">
                        @foreach($section['fields'] as $field)
                            <div class="form-group">
                                <label
                                    for="{{ $field['name'] }}"
                                    class="form-label"
                                >
                                    {{ $field['label'] }}
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="number"
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    class="form-control indicator-input
                                        @error($field['name'])
                                            is-invalid
                                        @enderror"
                                    value="{{ old(
                                        $field['name'],
                                        $currentStatistic?->{$field['name']} ?? 0
                                    ) }}"
                                    min="0"
                                    required
                                >

                                @error($field['name'])
                                    <div class="error-message">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div
                        id="{{ $section['key'] }}ValidationMessage"
                        class="indicator-total"
                    >
                        Total {{ $section['title'] }}: 0 dari 0 balita.
                    </div>
                </div>
            </details>
        @endforeach
    </div>
</div>

<div class="form-section">
    <div class="form-section-title">
        Hasil Otomatis
    </div>

    <div class="form-grid-3">
        <div class="form-group">
            <label
                for="underweight"
                class="form-label"
            >
                Total Underweight
            </label>

            <input
                type="number"
                id="underweight"
                name="underweight"
                class="form-control"
                value="{{ old(
                    'underweight',
                    $currentStatistic?->underweight ?? 0
                ) }}"
                readonly
            >

            <div class="form-help">
                BB sangat kurang + BB kurang.
            </div>
        </div>

        <div class="form-group">
            <label
                for="jumlah_stunting"
                class="form-label"
            >
                Total Stunting
            </label>

            <input
                type="number"
                id="jumlah_stunting"
                name="jumlah_stunting"
                class="form-control"
                value="{{ old(
                    'jumlah_stunting',
                    $currentStatistic?->stunting ?? 0
                ) }}"
                readonly
            >

            <div class="form-help">
                Sangat pendek + pendek.
            </div>
        </div>

        <div class="form-group">
            <label
                for="wasting"
                class="form-label"
            >
                Total Wasting
            </label>

            <input
                type="number"
                id="wasting"
                name="wasting"
                class="form-control"
                value="{{ old(
                    'wasting',
                    $currentStatistic?->wasting ?? 0
                ) }}"
                readonly
            >

            <div class="form-help">
                Gizi buruk + gizi kurang.
            </div>
        </div>

        <div class="form-group">
            <label
                for="prevalencePreview"
                class="form-label"
            >
                Prevalensi Stunting
            </label>

            <input
                type="text"
                id="prevalencePreview"
                class="form-control"
                value="0.00%"
                readonly
            >

            <div class="form-help">
                Total stunting ÷ jumlah balita × 100%.
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">
                Status
            </label>

            <div
                id="statusPreview"
                class="preview-box preview-very-low"
            >
                🔵 Sangat Rendah
            </div>

            <div class="form-help">
                &lt;2,5% Sangat Rendah, 2,5–&lt;10% Rendah, 10–&lt;20% Sedang, 20–&lt;30% Tinggi, dan ≥30% Sangat Tinggi.
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .indicator-stack {
        display: grid;
        gap: .85rem;
    }

    .indicator-card {
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: var(--card);
    }

    .indicator-card summary {
        padding: .85rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        cursor: pointer;
        list-style: none;
        background: var(--bg);
    }

    .indicator-card summary::-webkit-details-marker {
        display: none;
    }

    .indicator-card summary small {
        margin-top: .15rem;
        display: block;
        color: var(--muted);
        font-size: .72rem;
        font-weight: 400;
    }

    .indicator-body {
        padding: 1rem;
        border-top: 1px solid var(--border);
    }

    .indicator-badge {
        padding: .25rem .65rem;
        flex-shrink: 0;
        border-radius: 999px;
        color: var(--muted);
        background: var(--card);
        font-size: .72rem;
        font-weight: 700;
    }

    .indicator-badge.is-invalid {
        color: #b91c1c;
        background: var(--red-soft);
    }

    .indicator-total {
        margin-top: .75rem;
        padding: .55rem .7rem;
        border-radius: 6px;
        color: var(--muted);
        background: var(--bg);
        font-size: .76rem;
        font-weight: 600;
    }

    .indicator-total.is-invalid {
        color: #b91c1c;
        background: var(--red-soft);
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {
        const isEdit = @json($isEdit);
        const hasOldInput = @json(session()->hasOldInput());
        const puskesmasOptions = @json($puskesmasOptions ?? []);
        const statisticsByYear = @json($statisticsByYear ?? []);
        const indicatorFieldNames = @json($indicatorFieldNames);

        const puskesmasSelector =
            document.getElementById('puskesmas_selector');
        const puskesmasIdInput =
            document.getElementById('puskesmas_id');
        const modeInput =
            document.getElementById('mode_puskesmas');
        const namaInput = document.getElementById('nama');
        const desaInput = document.getElementById('desa');
        const kecamatanInput = document.getElementById('kecamatan');
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const yearInput = document.getElementById('tahun');
        const balitaInput = document.getElementById('balita');
        const stuntingInput = document.getElementById('jumlah_stunting');
        const wastingInput = document.getElementById('wasting');
        const underweightInput = document.getElementById('underweight');
        const prevalencePreview =
            document.getElementById('prevalencePreview');
        const statusPreview =
            document.getElementById('statusPreview');

        const indicatorInputs = Object.fromEntries(
            indicatorFieldNames.map(function (name) {
                return [name, document.getElementById(name)];
            })
        );

        const indicatorGroups = {
            bbu: ['bbu_sk', 'bbu_k', 'bbu_n', 'bbu_rl'],
            tbu: ['tbu_sp', 'tbu_p', 'tbu_n', 'tbu_t'],
            bbtb: ['bbtb_gb', 'bbtb_gk', 'bbtb_n', 'bbtb_gl', 'bbtb_ob'],
        };

        function numberValue(input) {
            return Math.max(0, Number(input?.value || 0));
        }

        function setIdentityReadonly(readonly) {
            [
                namaInput,
                desaInput,
                kecamatanInput,
                latitudeInput,
                longitudeInput,
            ].forEach(function (input) {
                if (input) {
                    input.readOnly = readonly;
                }
            });
        }

        function clearIdentity() {
            namaInput.value = '';
            desaInput.value = '';
            kecamatanInput.value = '';
            latitudeInput.value = '';
            longitudeInput.value = '';
        }

        function clearStatistic() {
            balitaInput.value = '';

            indicatorFieldNames.forEach(function (name) {
                indicatorInputs[name].value = 0;
            });

            calculatePreview();
        }

        function findPuskesmas(id) {
            return puskesmasOptions.find(
                function (item) {
                    return String(item.id) === String(id);
                }
            ) ?? null;
        }

        function fillIdentity(puskesmas) {
            namaInput.value = puskesmas?.nama ?? '';
            desaInput.value = puskesmas?.desa ?? '';
            kecamatanInput.value = puskesmas?.kecamatan ?? '';
            latitudeInput.value = puskesmas?.latitude ?? '';
            longitudeInput.value = puskesmas?.longitude ?? '';
        }

        function fillStatistic(statistic) {
            balitaInput.value = statistic?.balita ?? '';

            indicatorFieldNames.forEach(function (name) {
                indicatorInputs[name].value =
                    statistic?.[name] ?? 0;
            });

            calculatePreview();
        }

        function selectedPuskesmas() {
            if (
                !puskesmasSelector
                || !puskesmasSelector.value
                || puskesmasSelector.value === '__new__'
            ) {
                return null;
            }

            return findPuskesmas(puskesmasSelector.value);
        }

        function loadStatisticByYear() {
            const year = String(yearInput.value);

            if (isEdit) {
                const statistic = statisticsByYear[year] ?? null;
                statistic
                    ? fillStatistic(statistic)
                    : clearStatistic();
                return;
            }

            const puskesmas = selectedPuskesmas();

            if (!puskesmas) {
                if (modeInput?.value !== 'new') {
                    clearStatistic();
                }
                return;
            }

            const statistic = puskesmas.statistics?.[year] ?? null;
            statistic
                ? fillStatistic(statistic)
                : clearStatistic();
        }

        function activateExistingPuskesmas(
            id,
            loadStatistic = true
        ) {
            const puskesmas = findPuskesmas(id);

            if (!puskesmas) {
                modeInput.value = '';
                puskesmasIdInput.value = '';
                setIdentityReadonly(true);
                clearIdentity();
                clearStatistic();
                return;
            }

            modeInput.value = 'existing';
            puskesmasIdInput.value = puskesmas.id;
            setIdentityReadonly(true);
            fillIdentity(puskesmas);

            if (loadStatistic) {
                loadStatisticByYear();
            }
        }

        function activateNewPuskesmas(clearFields = true) {
            modeInput.value = 'new';
            puskesmasIdInput.value = '';
            setIdentityReadonly(false);

            if (clearFields) {
                clearIdentity();
                clearStatistic();
            }

            namaInput.focus();
        }

        function groupTotal(groupName) {
            return indicatorGroups[groupName].reduce(
                function (total, name) {
                    return total + numberValue(indicatorInputs[name]);
                },
                0
            );
        }

        function updateGroupStatus(
            groupName,
            label,
            total,
            balita
        ) {
            const invalid = total > balita;
            const badge = document.getElementById(
                `${groupName}TotalBadge`
            );
            const message = document.getElementById(
                `${groupName}ValidationMessage`
            );
            const lastFieldName =
                indicatorGroups[groupName].at(-1);
            const lastInput = indicatorInputs[lastFieldName];

            badge.textContent = `Total: ${total}`;
            badge.classList.toggle('is-invalid', invalid);
            message.classList.toggle('is-invalid', invalid);

            if (invalid) {
                message.textContent =
                    `Total ${label} (${total}) melebihi jumlah balita (${balita}).`;
                lastInput.setCustomValidity(
                    `Total ${label} tidak boleh melebihi jumlah balita.`
                );
            } else {
                const belumTerukur = Math.max(0, balita - total);
                message.textContent = belumTerukur > 0
                    ? `Total ${label}: ${total} dari ${balita} balita. Belum tercatat: ${belumTerukur}.`
                    : `Total ${label}: ${total} dari ${balita} balita.`;
                lastInput.setCustomValidity('');
            }

            return invalid;
        }

        function calculatePreview() {
            const balita = numberValue(balitaInput);
            const bbuTotal = groupTotal('bbu');
            const tbuTotal = groupTotal('tbu');
            const bbtbTotal = groupTotal('bbtb');

            const underweight =
                numberValue(indicatorInputs.bbu_sk)
                + numberValue(indicatorInputs.bbu_k);
            const stunting =
                numberValue(indicatorInputs.tbu_sp)
                + numberValue(indicatorInputs.tbu_p);
            const wasting =
                numberValue(indicatorInputs.bbtb_gb)
                + numberValue(indicatorInputs.bbtb_gk);

            underweightInput.value = underweight;
            stuntingInput.value = stunting;
            wastingInput.value = wasting;

            const invalidBbu = updateGroupStatus(
                'bbu',
                'BB/U',
                bbuTotal,
                balita
            );
            const invalidTbu = updateGroupStatus(
                'tbu',
                'TB/U',
                tbuTotal,
                balita
            );
            const invalidBbtb = updateGroupStatus(
                'bbtb',
                'BB/TB',
                bbtbTotal,
                balita
            );
            const invalid = invalidBbu || invalidTbu || invalidBbtb;

            const prevalence =
                balita > 0 && !invalid
                    ? (stunting / balita) * 100
                    : 0;

            prevalencePreview.value = `${prevalence.toFixed(2)}%`;
            statusPreview.classList.remove(
                'preview-very-low',
                'preview-low',
                'preview-medium',
                'preview-high',
                'preview-very-high',
                'preview-invalid'
            );

            if (invalid) {
                statusPreview.textContent = '⚠️ Data tidak valid';
                statusPreview.classList.add('preview-invalid');
            } else if (prevalence >= 30) {
                statusPreview.textContent = '🔴 Sangat Tinggi';
                statusPreview.classList.add('preview-very-high');
            } else if (prevalence >= 20) {
                statusPreview.textContent = '🟠 Tinggi';
                statusPreview.classList.add('preview-high');
            } else if (prevalence >= 10) {
                statusPreview.textContent = '🟡 Sedang';
                statusPreview.classList.add('preview-medium');
            } else if (prevalence >= 2.5) {
                statusPreview.textContent = '🟢 Rendah';
                statusPreview.classList.add('preview-low');
            } else {
                statusPreview.textContent = '🔵 Sangat Rendah';
                statusPreview.classList.add('preview-very-low');
            }
        }

        balitaInput.addEventListener('input', calculatePreview);

        indicatorFieldNames.forEach(function (name) {
            indicatorInputs[name].addEventListener(
                'input',
                calculatePreview
            );
        });

        yearInput.addEventListener(
            'change',
            loadStatisticByYear
        );

        if (puskesmasSelector) {
            puskesmasSelector.addEventListener(
                'change',
                function () {
                    if (this.value === '__new__') {
                        activateNewPuskesmas(true);
                    } else {
                        activateExistingPuskesmas(
                            this.value,
                            true
                        );
                    }
                }
            );
        }

        if (!isEdit && puskesmasSelector) {
            if (modeInput.value === 'new') {
                puskesmasSelector.value = '__new__';
                activateNewPuskesmas(false);
            } else if (puskesmasIdInput.value) {
                puskesmasSelector.value = puskesmasIdInput.value;
                activateExistingPuskesmas(
                    puskesmasIdInput.value,
                    !hasOldInput
                );
            } else {
                setIdentityReadonly(true);
            }
        }

        if (isEdit && !hasOldInput) {
            loadStatisticByYear();
        }

        calculatePreview();
    }
);
</script>