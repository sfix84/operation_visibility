<?php

namespace Database\Factories;

use App\Models\Keyword;
use App\Models\SerpSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

class SerpSnapshotFactory extends Factory
{
    protected $model = SerpSnapshot::class;

    public function definition(): array
    {
        return [
            'keyword_id' => Keyword::factory(),
            'snapshot_date' => now()->toDateString(),
            'fetched_at' => now(),
            'total_results' => fake()->numberBetween(10000, 5000000),
        ];
    }

    /**
     * Factory State: Für ein bestimmtes Datum
     */
    public function forDate(string $date): static
    {
        return $this->state(fn (array $attributes) => [
            'snapshot_date' => $date,
            'fetched_at' => $date . ' 03:00:00',
        ]);
    }

    /**
     * Factory State: Gestern
     */
    public function yesterday(): static
    {
        return $this->state(fn (array $attributes) => [
            'snapshot_date' => now()->subDay()->toDateString(),
            'fetched_at' => now()->subDay()->setTime(3, 0, 0),
        ]);
    }
}