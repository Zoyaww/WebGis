<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stunting_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->timestamps();
        });

        $tahunStatistik = DB::table('stunting_statistics')
            ->select('tahun')
            ->distinct()
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun);

        $tahunAwal = $tahunStatistik
            ->merge([
                2023,
                2024,
                2025,
                (int) now()->year,
            ])
            ->unique()
            ->sort()
            ->values();

        $waktu = now();

        DB::table('stunting_years')->insertOrIgnore(
            $tahunAwal
                ->map(fn (int $tahun) => [
                    'tahun' => $tahun,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ])
                ->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stunting_years');
    }
};