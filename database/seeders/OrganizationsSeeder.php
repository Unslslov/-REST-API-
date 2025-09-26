<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Building;
use App\Models\Organization;
use App\Models\OrganizationPhone;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrganizationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingBuilding = Building::first();
        $existingActivity = Activity::first();

        if ($existingBuilding && $existingActivity) {
            $organization = Organization::factory()->create([
                'building_id' => $existingBuilding->id,
            ]);

            // Привязываем вид деятельности
            $organization->activities()->attach($existingActivity->id);

            // Добавляем телефон
            OrganizationPhone::factory()->create([
                'organization_id' => $organization->id,
            ]);
        }

    }
}
