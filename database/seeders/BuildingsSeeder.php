<?php

namespace Database\Seeders;

use App\Models\Building;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BuildingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buildings = [
            [
                'address' => 'ул. Ленина, 10, Москва',
                'latitude' => 55.7558,
                'longitude' => 37.6173,
            ],
            [
                'address' => 'пр. Невский, 50, Санкт-Петербург',
                'latitude' => 59.9343,
                'longitude' => 30.3351,
            ],
        ];

        foreach ($buildings as $buildingData) {
            Building::create($buildingData);
        }
    }
}
