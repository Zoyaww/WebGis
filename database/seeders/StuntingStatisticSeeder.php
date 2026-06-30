<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

class StuntingStatisticSeeder extends Seeder
{
    /**
     * @throws JsonException
     */
    public function run(): void
    {
        $path = database_path('data/stunting_statistics.json');

        $rows = json_decode(
            File::get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $now = now();

        $rows = array_map(function (array $row) use ($now): array {
            return [
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $rows);

        DB::table('stunting_statistics')->upsert(
            $rows,
            ['nama_puskesmas', 'tahun'],
            [
                'kecamatan',
                'balita',
                'bbu_sk',
                'bbu_k',
                'bbu_n',
                'bbu_rl',
                'tbu_sp',
                'tbu_p',
                'tbu_n',
                'tbu_t',
                'bbtb_gb',
                'bbtb_gk',
                'bbtb_n',
                'bbtb_gl',
                'bbtb_ob',
                'stunting',
                'wasting',
                'underweight',
                'prevalence',
                'updated_at',
            ]
        );
    }
}
