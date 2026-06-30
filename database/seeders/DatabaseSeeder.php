<?php

namespace Database\Seeders;

use App\Models\Stunting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $stuntingLocations = [
            ['nama' => 'Ahmad', 'desa' => 'Angsau', 'kecamatan' => 'Pelaihari', 'latitude' => -3.7961, 'longitude' => 114.7824, 'status' => 'Stunting'],
            ['nama' => 'Siti', 'desa' => 'Pabahanan', 'kecamatan' => 'Pelaihari', 'latitude' => -3.7902, 'longitude' => 114.7765, 'status' => 'Normal'],
            ['nama' => 'Budi', 'desa' => 'Tanjung Dewa', 'kecamatan' => 'Panyipatan', 'latitude' => -3.8601, 'longitude' => 114.7002, 'status' => 'Stunting'],
            ['nama' => 'Rina', 'desa' => 'Kurau', 'kecamatan' => 'Kurau', 'latitude' => -3.5234, 'longitude' => 114.6210, 'status' => 'Normal'],
            ['nama' => 'Fajar', 'desa' => 'Bentok Darat', 'kecamatan' => 'Bati-Bati', 'latitude' => -3.5958, 'longitude' => 114.7425, 'status' => 'Stunting'],
            ['nama' => 'Dewi', 'desa' => 'Tambang Ulang', 'kecamatan' => 'Tambang Ulang', 'latitude' => -3.6855, 'longitude' => 114.8033, 'status' => 'Normal'],
            ['nama' => 'Ani', 'desa' => 'Asam-Asam', 'kecamatan' => 'Jorong', 'latitude' => -3.9044, 'longitude' => 115.0045, 'status' => 'Stunting'],
            ['nama' => 'Rizky', 'desa' => 'Takisung', 'kecamatan' => 'Takisung', 'latitude' => -3.7200, 'longitude' => 114.6800, 'status' => 'Stunting Sedang'],
            ['nama' => 'Hana', 'desa' => 'Bajuin', 'kecamatan' => 'Bajuin', 'latitude' => -3.8200, 'longitude' => 114.8500, 'status' => 'Stunting Sedang'],
            ['nama' => 'Dimas', 'desa' => 'Batakan', 'kecamatan' => 'Bati-Bati', 'latitude' => -3.6300, 'longitude' => 114.7600, 'status' => 'Stunting Sedang'],
        ];

        foreach ($stuntingLocations as $location) {
            Stunting::query()->updateOrCreate(
                [
                    'nama' => $location['nama'],
                    'desa' => $location['desa'],
                    'kecamatan' => $location['kecamatan'],
                ],
                $location
            );
        }

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@webgis.test',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $this->call(StuntingStatisticSeeder::class);
    }
}
