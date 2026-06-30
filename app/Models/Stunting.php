<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stunting extends Model
{
    protected $fillable = [
        'nama',
        'desa',
        'kecamatan',
        'latitude',
        'longitude',
        'status',
    ];

    public function statistics(): HasMany
    {
        return $this->hasMany(
            StuntingStatistic::class,
            'nama_puskesmas',
            'nama'
        );
    }
}