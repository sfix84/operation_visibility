<?php

namespace Database\Factories;

use App\Models\SerpSnapshot;
use App\Models\Keyword;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

class SerpSnapshotFactory extends Factory
{
    protected $model = SerpSnapshot::class;

    public function definition(): array
    {
        $snapshotDate = $this->faker->dateTimeBetween('-90 days', 'now');
        
        return [
            'keyword_id' => Keyword::factory(),
            'snapshot_date' => $snapshotDate,
            'fetched_at' => Carbon::instance($snapshotDate)->addMinutes($this->faker->numberBetween(1, 30)),
            'total_results' => $this->faker->numberBetween(80, 120), // Wird später überschrieben
        ];
    }
}