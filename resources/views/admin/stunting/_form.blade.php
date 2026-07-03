@php
    $isEdit = isset($stunting) && $stunting !== null;

    $currentStatistic = $statistik ?? null;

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
        ! $isEdit
        && $selectedMode !== 'new';
@endphp

<div class="form-section">
    <div class="form-section-title">
        Informasi Puskesmas
    </div>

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

    <div class="form-grid-3">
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
                Pilih 2023, 2024, atau 2025
                untuk membuka data lama.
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

            @error('balita')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="jumlah_stunting"
                class="form-label"
            >
                Jumlah Stunting
                <span class="required">*</span>
            </label>

            <input
                type="number"
                id="jumlah_stunting"
                name="jumlah_stunting"
                class="form-control
                    @error('jumlah_stunting')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'jumlah_stunting',
                    $currentStatistic?->stunting ?? ''
                ) }}"
                min="0"
                required
            >

            <div
                id="stuntingValidationMessage"
                class="error-message"
                style="display: none;"
            >
                Jumlah stunting tidak boleh
                melebihi jumlah balita.
            </div>

            @error('jumlah_stunting')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="wasting"
                class="form-label"
            >
                Jumlah Wasting
            </label>

            <input
                type="number"
                id="wasting"
                name="wasting"
                class="form-control
                    @error('wasting')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'wasting',
                    $currentStatistic?->wasting ?? 0
                ) }}"
                min="0"
            >

            @error('wasting')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label
                for="underweight"
                class="form-label"
            >
                Jumlah Underweight
            </label>

            <input
                type="number"
                id="underweight"
                name="underweight"
                class="form-control
                    @error('underweight')
                        is-invalid
                    @enderror"
                value="{{ old(
                    'underweight',
                    $currentStatistic?->underweight ?? 0
                ) }}"
                min="0"
            >

            @error('underweight')
                <div class="error-message">
                    {{ $message }}
                </div>
            @enderror
        </div>
    </div>
</div>

<div class="form-section">
    <div class="form-section-title">
        Hasil Otomatis
    </div>

    <div class="form-grid">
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
                Rumus: jumlah stunting ÷
                jumlah balita × 100%.
                Server menghitung ulang saat disimpan.
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">
                Status
            </label>

            <div
                id="statusPreview"
                class="preview-box preview-normal"
            >
                🟢 Normal
            </div>

            <div class="form-help">
                &gt;10% Stunting,
                5–10% Stunting Sedang,
                &lt;5% Normal.
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {
        const isEdit =
            @json($isEdit);

        const hasOldInput =
            @json(session()->hasOldInput());

        const puskesmasOptions =
            @json($puskesmasOptions ?? []);

        const statisticsByYear =
            @json($statisticsByYear ?? []);

        const puskesmasSelector =
            document.getElementById(
                'puskesmas_selector'
            );

        const puskesmasIdInput =
            document.getElementById(
                'puskesmas_id'
            );

        const modeInput =
            document.getElementById(
                'mode_puskesmas'
            );

        const namaInput =
            document.getElementById('nama');

        const desaInput =
            document.getElementById('desa');

        const kecamatanInput =
            document.getElementById('kecamatan');

        const latitudeInput =
            document.getElementById('latitude');

        const longitudeInput =
            document.getElementById('longitude');

        const yearInput =
            document.getElementById('tahun');

        const balitaInput =
            document.getElementById('balita');

        const stuntingInput =
            document.getElementById(
                'jumlah_stunting'
            );

        const wastingInput =
            document.getElementById('wasting');

        const underweightInput =
            document.getElementById(
                'underweight'
            );

        const prevalencePreview =
            document.getElementById(
                'prevalencePreview'
            );

        const statusPreview =
            document.getElementById(
                'statusPreview'
            );

        const stuntingValidationMessage =
            document.getElementById(
                'stuntingValidationMessage'
            );

        function setIdentityReadonly(
            readonly
        ) {
            [
                namaInput,
                desaInput,
                kecamatanInput,
                latitudeInput,
                longitudeInput,
            ].forEach(function (input) {
                input.readOnly = readonly;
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
            stuntingInput.value = '';
            wastingInput.value = 0;
            underweightInput.value = 0;

            calculatePreview();
        }

        function findPuskesmas(id) {
            return puskesmasOptions.find(
                function (item) {
                    return String(item.id)
                        === String(id);
                }
            ) ?? null;
        }

        function fillIdentity(puskesmas) {
            namaInput.value =
                puskesmas?.nama ?? '';

            desaInput.value =
                puskesmas?.desa ?? '';

            kecamatanInput.value =
                puskesmas?.kecamatan ?? '';

            latitudeInput.value =
                puskesmas?.latitude ?? '';

            longitudeInput.value =
                puskesmas?.longitude ?? '';
        }

        function fillStatistic(statistic) {
            balitaInput.value =
                statistic?.balita ?? '';

            stuntingInput.value =
                statistic?.stunting ?? '';

            wastingInput.value =
                statistic?.wasting ?? 0;

            underweightInput.value =
                statistic?.underweight ?? 0;

            calculatePreview();
        }

        function selectedPuskesmas() {
            if (
                !puskesmasSelector
                || !puskesmasSelector.value
                || puskesmasSelector.value
                    === '__new__'
            ) {
                return null;
            }

            return findPuskesmas(
                puskesmasSelector.value
            );
        }

        function loadStatisticByYear() {
            const year =
                String(yearInput.value);

            if (isEdit) {
                const statistic =
                    statisticsByYear[year]
                    ?? null;

                if (statistic) {
                    fillStatistic(statistic);
                } else {
                    clearStatistic();
                }

                return;
            }

            const puskesmas =
                selectedPuskesmas();

            if (!puskesmas) {
                if (
                    modeInput?.value !== 'new'
                ) {
                    clearStatistic();
                }

                return;
            }

            const statistic =
                puskesmas.statistics?.[year]
                ?? null;

            if (statistic) {
                fillStatistic(statistic);
            } else {
                clearStatistic();
            }
        }

        function activateExistingPuskesmas(
            id,
            loadStatistic = true
        ) {
            const puskesmas =
                findPuskesmas(id);

            if (!puskesmas) {
                modeInput.value = '';
                puskesmasIdInput.value = '';

                setIdentityReadonly(true);
                clearIdentity();
                clearStatistic();

                return;
            }

            modeInput.value = 'existing';

            puskesmasIdInput.value =
                puskesmas.id;

            setIdentityReadonly(true);
            fillIdentity(puskesmas);

            if (loadStatistic) {
                loadStatisticByYear();
            }
        }

        function activateNewPuskesmas(
            clearFields = true
        ) {
            modeInput.value = 'new';
            puskesmasIdInput.value = '';

            setIdentityReadonly(false);

            if (clearFields) {
                clearIdentity();
                clearStatistic();
            }

            namaInput.focus();
        }

        function calculatePreview() {
            const balita =
                Number(balitaInput.value)
                || 0;

            const stunting =
                Number(stuntingInput.value)
                || 0;

            const invalid =
                stunting > balita;

            stuntingInput.setCustomValidity(
                invalid
                    ? 'Jumlah stunting tidak boleh melebihi jumlah balita.'
                    : ''
            );

            stuntingValidationMessage
                .style.display =
                    invalid
                        ? 'block'
                        : 'none';

            const prevalence =
                balita > 0 && !invalid
                    ? (
                        stunting
                        / balita
                    ) * 100
                    : 0;

            prevalencePreview.value =
                `${prevalence.toFixed(2)}%`;

            statusPreview.classList.remove(
                'preview-normal',
                'preview-medium',
                'preview-high'
            );

            if (invalid) {
                statusPreview.textContent =
                    '⚠️ Data tidak valid';

                statusPreview.classList.add(
                    'preview-high'
                );
            } else if (prevalence > 10) {
                statusPreview.textContent =
                    '🔴 Stunting';

                statusPreview.classList.add(
                    'preview-high'
                );
            } else if (prevalence >= 5) {
                statusPreview.textContent =
                    '🟡 Stunting Sedang';

                statusPreview.classList.add(
                    'preview-medium'
                );
            } else {
                statusPreview.textContent =
                    '🟢 Normal';

                statusPreview.classList.add(
                    'preview-normal'
                );
            }
        }

        balitaInput.addEventListener(
            'input',
            calculatePreview
        );

        stuntingInput.addEventListener(
            'input',
            calculatePreview
        );

        yearInput.addEventListener(
            'change',
            loadStatisticByYear
        );

        if (puskesmasSelector) {
            puskesmasSelector
                .addEventListener(
                    'change',
                    function () {
                        if (
                            this.value
                            === '__new__'
                        ) {
                            activateNewPuskesmas(
                                true
                            );
                        } else {
                            activateExistingPuskesmas(
                                this.value,
                                true
                            );
                        }
                    }
                );
        }

        if (
            !isEdit
            && puskesmasSelector
        ) {
            if (
                modeInput.value === 'new'
            ) {
                puskesmasSelector.value =
                    '__new__';

                activateNewPuskesmas(false);
            } else if (
                puskesmasIdInput.value
            ) {
                puskesmasSelector.value =
                    puskesmasIdInput.value;

                activateExistingPuskesmas(
                    puskesmasIdInput.value,
                    !hasOldInput
                );
            } else {
                setIdentityReadonly(true);
            }
        }

        if (
            isEdit
            && !hasOldInput
        ) {
            loadStatisticByYear();
        }

        calculatePreview();
    }
);
</script>
@endpush