<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StuntingStatistic extends Model
{
    use HasFactory;

    /**
     * Data historis yang tidak boleh diubah dari halaman admin.
     */
    public const LOCKED_YEARS = [
        2023,
        2024,
        2025,
    ];

    protected $fillable = [
        'nama_puskesmas',
        'kecamatan',
        'tahun',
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
    ];

    protected $appends = [
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'balita' => 'integer',

            'bbu_sk' => 'integer',
            'bbu_k' => 'integer',
            'bbu_n' => 'integer',
            'bbu_rl' => 'integer',

            'tbu_sp' => 'integer',
            'tbu_p' => 'integer',
            'tbu_n' => 'integer',
            'tbu_t' => 'integer',

            'bbtb_gb' => 'integer',
            'bbtb_gk' => 'integer',
            'bbtb_n' => 'integer',
            'bbtb_gl' => 'integer',
            'bbtb_ob' => 'integer',

            'stunting' => 'integer',
            'wasting' => 'integer',
            'underweight' => 'integer',
            'prevalence' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(
            function (
                StuntingStatistic $statistic
            ) {
                $balita = max(
                    0,
                    (int) $statistic->balita
                );

                $stunting = max(
                    0,
                    (int) $statistic->stunting
                );

                /*
                 * Prevalensi tidak diambil dari form.
                 * Server selalu menghitung ulang.
                 */
                $statistic->prevalence =
                    $balita > 0
                        ? round(
                            ($stunting / $balita) * 100,
                            2
                        )
                        : 0;
            }
        );
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn () =>
                self::statusFromPrevalence(
                    (float) $this->prevalence
                )
        );
    }

    public static function isLockedYear(int $year): bool
    {
        return in_array(
            $year,
            self::LOCKED_YEARS,
            true
        );
    }

    /**
     * Klasifikasi tingkat kepentingan kesehatan masyarakat WHO.
     *
     * < 2,5%       : Sangat Rendah
     * 2,5% - <10%  : Rendah
     * 10% - <20%   : Sedang
     * 20% - <30%   : Tinggi
     * >= 30%       : Sangat Tinggi
     */
    public static function statusFromPrevalence(
        float $prevalence
    ): string {
        if ($prevalence >= 30) {
            return 'Sangat Tinggi';
        }

        if ($prevalence >= 20) {
            return 'Tinggi';
        }

        if ($prevalence >= 10) {
            return 'Sedang';
        }

        if ($prevalence >= 2.5) {
            return 'Rendah';
        }

        return 'Sangat Rendah';
    }
}
