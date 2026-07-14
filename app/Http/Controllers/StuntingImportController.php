<?php

namespace App\Http\Controllers;

use App\Models\Stunting;
use App\Models\StuntingStatistic;
use App\Models\StuntingYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class StuntingImportController extends Controller
{
    /**
     * Urutan kolom harus sama dengan template Excel.
     */
    private const COLUMNS = [
        'nama_puskesmas',
        'desa',
        'kecamatan',
        'latitude',
        'longitude',
        'tahun',
        'balita',
        'bbu_sangat_kurang',
        'bbu_kurang',
        'bbu_normal',
        'bbu_risiko_lebih',
        'tbu_sangat_pendek',
        'tbu_pendek',
        'tbu_normal',
        'tbu_tinggi',
        'bbtb_gizi_buruk',
        'bbtb_gizi_kurang',
        'bbtb_normal',
        'bbtb_gizi_lebih',
        'bbtb_obesitas',
        'stunting',
        'wasting',
        'underweight',
    ];

    public function create(): View
    {
        $tahunTersedia = StuntingYear::query()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->values();

        return view('admin.stunting.import', [
            'tahunTerkunci' =>
                StuntingStatistic::LOCKED_YEARS,
            'tahunTersedia' => $tahunTersedia,
            'tahunTemplate' => (int) (
                $tahunTersedia
                    ->reject(
                        fn (int $tahun) =>
                            StuntingStatistic::isLockedYear(
                                $tahun
                            )
                    )
                    ->first()
                ?? now()->year
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file_excel' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240',
            ],
        ], [
            'file_excel.required' =>
                'Silakan pilih file Excel terlebih dahulu.',
            'file_excel.mimes' =>
                'File harus berformat XLSX, XLS, atau CSV.',
            'file_excel.max' =>
                'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load(
                $validated['file_excel']->getPathname()
            );
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_excel' =>
                        'File tidak dapat dibaca. Pastikan file tidak rusak dan menggunakan format Excel yang benar.',
                ]);
        }

        $rows = $spreadsheet
            ->getActiveSheet()
            ->toArray(
                null,
                true,
                true,
                false
            );

        if (count($rows) < 2) {
            return back()->withErrors([
                'file_excel' =>
                    'File belum memiliki baris data. Gunakan template yang tersedia.',
            ]);
        }

        $headers = array_map(
            fn ($header): string =>
                $this->normalizeHeader($header),
            $rows[0]
        );

        $missingHeaders = array_values(
            array_diff(
                self::COLUMNS,
                $headers
            )
        );

        if ($missingHeaders !== []) {
            return back()->withErrors([
                'file_excel' =>
                    'Kolom Excel belum sesuai template. Kolom yang tidak ditemukan: '
                    . implode(', ', $missingHeaders)
                    . '.',
            ]);
        }

        $headerIndexes = [];

        foreach ($headers as $index => $header) {
            if (
                in_array(
                    $header,
                    self::COLUMNS,
                    true
                )
            ) {
                $headerIndexes[$header] = $index;
            }
        }

        $preparedRows = [];
        $errors = [];
        $workbookKeys = [];

        $tahunTerdaftar = StuntingYear::query()
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->all();

        foreach (
            array_slice($rows, 1, null, true)
            as $rowIndex => $row
        ) {
            $excelRow = $rowIndex + 1;

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $data = $this->prepareRow(
                $row,
                $headerIndexes
            );

            $validator = Validator::make(
                $data,
                $this->rowRules(),
                $this->rowMessages()
            );

            if ($validator->fails()) {
                foreach (
                    $validator->errors()->all()
                    as $message
                ) {
                    $errors[] =
                        "Baris {$excelRow}: {$message}";
                }

                continue;
            }

            $year = (int) $data['tahun'];

            if (
                StuntingStatistic::isLockedYear(
                    $year
                )
            ) {
                $errors[] =
                    "Baris {$excelRow}: data tahun {$year} dikunci dan tidak boleh diubah.";

                continue;
            }

            if (! in_array(
                $year,
                $tahunTerdaftar,
                true
            )) {
                $errors[] =
                    "Baris {$excelRow}: tahun {$year} belum ditambahkan. Tambahkan tahun melalui halaman Data Stunting terlebih dahulu.";

                continue;
            }

            $key = $this->normalizePuskesmasName(
                (string) $data['nama_puskesmas']
            ) . '|' . $year;

            if (isset($workbookKeys[$key])) {
                $errors[] =
                    "Baris {$excelRow}: kombinasi Puskesmas dan tahun sama dengan baris {$workbookKeys[$key]}.";

                continue;
            }

            $workbookKeys[$key] = $excelRow;
            $preparedRows[] = $data;
        }

        if ($preparedRows === [] && $errors === []) {
            $errors[] =
                'Tidak ada data yang dapat diimport.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file_excel' => $errors,
            ]);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use (
            $preparedRows,
            &$created,
            &$updated
        ): void {
            foreach ($preparedRows as $row) {
                $name = $this->normalizePuskesmasName(
                    (string) $row['nama_puskesmas']
                );

                $puskesmas = Stunting::query()
                    ->whereRaw(
                        'UPPER(TRIM(nama)) = ?',
                        [$name]
                    )
                    ->first();

                if (! $puskesmas) {
                    $puskesmas = new Stunting();
                    $puskesmas->status = 'Normal';
                }

                $puskesmas->fill([
                    'nama' => $name,
                    'desa' => $this->normalizeText(
                        (string) $row['desa']
                    ),
                    'kecamatan' => $this->normalizeText(
                        (string) $row['kecamatan']
                    ),
                    'latitude' =>
                        (float) $row['latitude'],
                    'longitude' =>
                        (float) $row['longitude'],
                ]);

                $puskesmas->save();

                $statistic = StuntingStatistic::query()
                    ->whereRaw(
                        'UPPER(TRIM(nama_puskesmas)) = ?',
                        [$name]
                    )
                    ->where('tahun', (int) $row['tahun'])
                    ->first();

                if ($statistic) {
                    $updated++;
                } else {
                    $created++;
                    $statistic = new StuntingStatistic();
                    $statistic->nama_puskesmas = $name;
                    $statistic->tahun =
                        (int) $row['tahun'];
                }

                $statistic->fill([
                    'nama_puskesmas' => $name,
                    'kecamatan' => $puskesmas->kecamatan,
                    'balita' => (int) $row['balita'],
                    'bbu_sk' =>
                        (int) $row['bbu_sangat_kurang'],
                    'bbu_k' =>
                        (int) $row['bbu_kurang'],
                    'bbu_n' =>
                        (int) $row['bbu_normal'],
                    'bbu_rl' =>
                        (int) $row['bbu_risiko_lebih'],
                    'tbu_sp' =>
                        (int) $row['tbu_sangat_pendek'],
                    'tbu_p' =>
                        (int) $row['tbu_pendek'],
                    'tbu_n' =>
                        (int) $row['tbu_normal'],
                    'tbu_t' =>
                        (int) $row['tbu_tinggi'],
                    'bbtb_gb' =>
                        (int) $row['bbtb_gizi_buruk'],
                    'bbtb_gk' =>
                        (int) $row['bbtb_gizi_kurang'],
                    'bbtb_n' =>
                        (int) $row['bbtb_normal'],
                    'bbtb_gl' =>
                        (int) $row['bbtb_gizi_lebih'],
                    'bbtb_ob' =>
                        (int) $row['bbtb_obesitas'],
                    'stunting' =>
                        (int) $row['stunting'],
                    'wasting' =>
                        (int) $row['wasting'],
                    'underweight' =>
                        (int) $row['underweight'],
                ]);

                $statistic->save();

                $latestStatistic =
                    StuntingStatistic::query()
                        ->whereRaw(
                            'UPPER(TRIM(nama_puskesmas)) = ?',
                            [$name]
                        )
                        ->orderByDesc('tahun')
                        ->first();

                $puskesmas->updateQuietly([
                    'status' =>
                        $latestStatistic?->status
                        ?? 'Normal',
                ]);
            }
        });

        $total = $created + $updated;
        $latestYear = collect($preparedRows)
            ->max('tahun');

        return redirect()
            ->route('admin.stuntings.index', [
                'tahun' => $latestYear,
            ])
            ->with(
                'success',
                "Import selesai. {$total} baris diproses: {$created} data baru dan {$updated} data diperbarui."
            );
    }

    public function template(Request $request): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Stunting');

        foreach (
            self::COLUMNS
            as $index => $header
        ) {
            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->setCellValue(
                $column . '1',
                $header
            );
        }

        $tahunTersedia = StuntingYear::query()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun);

        $exampleYear = $request->integer(
            'tahun',
            (int) (
                $tahunTersedia
                    ->reject(
                        fn (int $tahun) =>
                            StuntingStatistic::isLockedYear(
                                $tahun
                            )
                    )
                    ->first()
                ?? now()->year
            )
        );

        if (! $tahunTersedia->contains($exampleYear)) {
            $exampleYear = (int) (
                $tahunTersedia->first()
                ?? now()->year
            );
        }

        $example = [
            'CONTOH PUSKESMAS',
            'CONTOH DESA',
            'CONTOH KECAMATAN',
            -3.8000000,
            114.8000000,
            $exampleYear,
            1000,
            10,
            30,
            930,
            30,
            15,
            35,
            945,
            5,
            10,
            40,
            920,
            20,
            10,
            50,
            50,
            40,
        ];

        foreach ($example as $index => $value) {
            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->setCellValue(
                $column . '2',
                $value
            );
        }

        $lastColumn = Coordinate::stringFromColumnIndex(
            count(self::COLUMNS)
        );

        $sheet->getStyle("A1:{$lastColumn}1")
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setARGB('FFFFFFFF');

        $sheet->getStyle("A1:{$lastColumn}1")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FF2563EB');

        $sheet->getStyle("A1:{$lastColumn}2")
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}1");

        foreach (
            range(1, count(self::COLUMNS))
            as $columnIndex
        ) {
            $column = Coordinate::stringFromColumnIndex(
                $columnIndex
            );

            $sheet->getColumnDimension($column)
                ->setAutoSize(true);
        }

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK IMPORT DATA STUNTING'],
            ['1. Isi data pada sheet "Data Stunting" tanpa mengubah nama kolom.'],
            ['2. Satu baris mewakili satu Puskesmas pada satu tahun.'],
            ['3. Tahun harus ditambahkan terlebih dahulu melalui halaman Data Stunting.'],
            ['4. Tahun 2023, 2024, dan 2025 dikunci dan tidak dapat diubah.'],
            ['5. Prevalensi tidak perlu diisi karena dihitung otomatis oleh sistem.'],
            ['6. Hapus baris contoh sebelum melakukan import data sebenarnya.'],
            ['7. Kolom jumlah harus berupa angka bulat nol atau lebih.'],
        ]);

        $guide->getStyle('A1')
            ->getFont()
            ->setBold(true)
            ->setSize(14);
        $guide->getColumnDimension('A')
            ->setWidth(100);
        $guide->getStyle('A1:A8')
            ->getAlignment()
            ->setWrapText(true);

        $spreadsheet->setActiveSheetIndex(0);

        $path = tempnam(
            sys_get_temp_dir(),
            'template-stunting-'
        );

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return response()
            ->download(
                $path,
                "template-import-stunting-{$exampleYear}.xlsx",
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]
            )
            ->deleteFileAfterSend(true);
    }

    private function rowRules(): array
    {
        $integerFields = [
            'balita',
            'bbu_sangat_kurang',
            'bbu_kurang',
            'bbu_normal',
            'bbu_risiko_lebih',
            'tbu_sangat_pendek',
            'tbu_pendek',
            'tbu_normal',
            'tbu_tinggi',
            'bbtb_gizi_buruk',
            'bbtb_gizi_kurang',
            'bbtb_normal',
            'bbtb_gizi_lebih',
            'bbtb_obesitas',
            'stunting',
            'wasting',
            'underweight',
        ];

        $rules = [
            'nama_puskesmas' => [
                'required',
                'string',
                'max:255',
            ],
            'desa' => [
                'required',
                'string',
                'max:100',
            ],
            'kecamatan' => [
                'required',
                'string',
                'max:255',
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
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
        ];

        foreach ($integerFields as $field) {
            $rules[$field] = [
                'required',
                'integer',
                'min:0',
            ];
        }

        foreach (
            ['stunting', 'wasting', 'underweight']
            as $field
        ) {
            $rules[$field][] = 'lte:balita';
        }

        return $rules;
    }

    private function rowMessages(): array
    {
        return [
            'required' =>
                'kolom :attribute wajib diisi.',
            'integer' =>
                'kolom :attribute harus berupa angka bulat.',
            'numeric' =>
                'kolom :attribute harus berupa angka.',
            'min' =>
                'nilai kolom :attribute tidak boleh kurang dari :min.',
            'max' =>
                'nilai kolom :attribute melebihi batas yang diperbolehkan.',
            'between' =>
                'nilai kolom :attribute berada di luar rentang yang diperbolehkan.',
            'lte' =>
                'nilai kolom :attribute tidak boleh melebihi jumlah balita.',
        ];
    }

    private function prepareRow(
        array $row,
        array $headerIndexes
    ): array {
        $data = [];

        foreach (self::COLUMNS as $column) {
            $value = $row[
                $headerIndexes[$column]
            ] ?? null;

            $data[$column] = match ($column) {
                'nama_puskesmas',
                'desa',
                'kecamatan' => trim(
                    (string) $value
                ),

                'latitude',
                'longitude' =>
                    $this->normalizeDecimal($value),

                default =>
                    $this->normalizeInteger($value),
            };
        }

        return $data;
    }

    private function normalizeHeader(mixed $value): string
    {
        $header = mb_strtolower(
            trim((string) $value)
        );

        $header = preg_replace(
            '/[^a-z0-9]+/u',
            '_',
            $header
        ) ?? $header;

        return trim($header, '_');
    }

    private function normalizeInteger(mixed $value): mixed
    {
        if (
            is_int($value)
            || is_float($value)
        ) {
            return (int) $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(
            [' ', '.'],
            '',
            $value
        );

        return preg_match('/^-?\d+$/', $value)
            ? (int) $value
            : $value;
    }

    private function normalizeDecimal(mixed $value): mixed
    {
        if (
            is_int($value)
            || is_float($value)
        ) {
            return (float) $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(',', '.', $value);

        return is_numeric($value)
            ? (float) $value
            : $value;
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (
                $value !== null
                && trim((string) $value) !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    private function normalizePuskesmasName(
        string $name
    ): string {
        $name = preg_replace(
            '/^puskesmas\s+/i',
            '',
            trim($name)
        ) ?? $name;

        return $this->normalizeText($name);
    }

    private function normalizeText(string $value): string
    {
        $value = preg_replace(
            '/\s+/',
            ' ',
            trim($value)
        ) ?? $value;

        return mb_strtoupper($value);
    }
}