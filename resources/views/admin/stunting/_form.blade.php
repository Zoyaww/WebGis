@php
    $currentStatistic = $statistik ?? null;

    $selectedYear = (int) old(
        'tahun',
        request(
            'tahun',
            $currentStatistic?->tahun ?? now()->year
        )
    );
@endphp

<div class="form-section">
    <div class="form-section-title">
        Informasi Puskesmas
    </div>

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
                class="form-control @error('nama') is-invalid @enderror"
                value="{{ old('nama', $stunting->nama ?? '') }}"
                placeholder="Contoh: Puskesmas Pelaihari"
                required
            >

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
                class="form-control @error('desa') is-invalid @enderror"
                value="{{ old('desa', $stunting->desa ?? '') }}"
                placeholder="Nama desa atau kelurahan"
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
                class="form-control @error('kecamatan') is-invalid @enderror"
                value="{{ old('kecamatan', $stunting->kecamatan ?? '') }}"
                placeholder="Nama kecamatan"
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
                class="form-control @error('latitude') is-invalid @enderror"
                value="{{ old('latitude', $stunting->latitude ?? '') }}"
                placeholder="-3.797..."
                min="-90"
                max="90"
                step="any"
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
                class="form-control @error('longitude') is-invalid @enderror"
                value="{{ old('longitude', $stunting->longitude ?? '') }}"
                placeholder="114.7..."
                min="-180"
                max="180"
                step="any"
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

            <input
                type="number"
                id="tahun"
                name="tahun"
                class="form-control @error('tahun') is-invalid @enderror"
                value="{{ $selectedYear }}"
                min="2000"
                max="{{ now()->year + 1 }}"
                required
            >

            <div class="form-help">
                Tahun berubah otomatis mengikuti kalender.
                Saat ini maksimal {{ now()->year + 1 }}.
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
                class="form-control @error('balita') is-invalid @enderror"
                value="{{ old('balita', $currentStatistic?->balita ?? '') }}"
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
                class="form-control @error('jumlah_stunting') is-invalid @enderror"
                value="{{ old(
                    'jumlah_stunting',
                    $currentStatistic?->stunting ?? ''
                ) }}"
                min="0"
                required
            >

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
                class="form-control @error('wasting') is-invalid @enderror"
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
                class="form-control @error('underweight') is-invalid @enderror"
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
                Rumus: jumlah stunting ÷ jumlah balita × 100%.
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
                Status hanya ditampilkan sebagai preview.
                Backend tetap menghitung ulang saat data disimpan.
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        const statisticsByYear = @json($statisticsByYear ?? []);

        const hasOldInput = @json(session()->hasOldInput());

        const yearInput =
            document.getElementById('tahun');

        const balitaInput =
            document.getElementById('balita');

        const stuntingInput =
            document.getElementById('jumlah_stunting');

        const wastingInput =
            document.getElementById('wasting');

        const underweightInput =
            document.getElementById('underweight');

        const prevalencePreview =
            document.getElementById('prevalencePreview');

        const statusPreview =
            document.getElementById('statusPreview');

        function calculatePreview() {
            const balita =
                Number(balitaInput.value) || 0;

            const stunting =
                Number(stuntingInput.value) || 0;

            const prevalence = balita > 0
                ? (stunting / balita) * 100
                : 0;

            prevalencePreview.value =
                `${prevalence.toFixed(2)}%`;

            statusPreview.classList.remove(
                'preview-normal',
                'preview-medium',
                'preview-high'
            );

            if (prevalence > 10) {
                statusPreview.textContent =
                    '🔴 Stunting';

                statusPreview.classList.add(
                    'preview-high'
                );

                return;
            }

            if (prevalence >= 5) {
                statusPreview.textContent =
                    '🟡 Stunting Sedang';

                statusPreview.classList.add(
                    'preview-medium'
                );

                return;
            }

            statusPreview.textContent =
                '🟢 Normal';

            statusPreview.classList.add(
                'preview-normal'
            );
        }

        function fillStatistic(statistic) {
            balitaInput.value =
                statistic?.balita ?? 0;

            stuntingInput.value =
                statistic?.stunting ?? 0;

            wastingInput.value =
                statistic?.wasting ?? 0;

            underweightInput.value =
                statistic?.underweight ?? 0;

            calculatePreview();
        }

        function loadStatisticByYear() {
            const selectedYear =
                String(yearInput.value);

            const statistic =
                statisticsByYear[selectedYear] ?? null;

            fillStatistic(statistic);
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

        yearInput.addEventListener(
            'input',
            loadStatisticByYear
        );

        if (!hasOldInput) {
            const selectedYear =
                String(yearInput.value);

            if (statisticsByYear[selectedYear]) {
                fillStatistic(
                    statisticsByYear[selectedYear]
                );
            }
        }

        calculatePreview();
    </script>
@endpush