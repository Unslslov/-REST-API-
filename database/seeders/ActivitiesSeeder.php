<?php

namespace Database\Seeders;

use App\Models\Activity;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ActivitiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $activities = [
            ['name' => 'Розничная торговля'],
            ['name' => 'Услуги'],
            ['name' => 'Образование'],
            ['name' => 'Здравоохранение'],
        ];

        foreach ($activities as $activityData) {
            $activity = Activity::create($activityData);

            if ($activity->name === 'Услуги') {
                $subActivities = [
                    ['name' => 'Ремонт техники', 'parent_id' => $activity->id],
                    ['name' => 'Косметология', 'parent_id' => $activity->id],
                ];
                foreach ($subActivities as $subActivityData) {
                    Activity::create($subActivityData);
                }
            }
        }
    }
}
