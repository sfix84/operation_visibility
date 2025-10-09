<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Keyword;
use App\Models\RankingSummary;
use Illuminate\Database\Eloquent\Factories\Factory;

class RankingSummaryFactory extends Factory
{
    protected $model = RankingSummary::class;

    public function definition(): array
    {
        $position = fake()->numberBetween(1, 100);
        $domain = fake()->domainName();

        return [
            'client_id' => Client::factory(),
            'keyword_id' => Keyword::factory(),
            'snapshot_date' => now()->toDateString(),
            'position' => $position,
            'url' => 'https://' . $domain,
            'position_change' => fake()->numberBetween(-10, 10),
        ];
    }

    /**
     * Factory State: Nicht in Top 100
     */
    public function notInTop100(): static
    {
        return $this->state(fn (array $attributes) => [
            'position' => null,
            'url' => null,
            'position_change' => null,
        ]);
    }

    /**
     * Factory State: Verbessert
     */
    public function improved(int $improvement = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'position_change' => $improvement,
        ]);
    }

    /**
     * Factory State: Verschlechtert
     */
    public function worsened(int $decline = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'position_change' => -$decline,
        ]);
    }

    /**
     * Factory State: Für ein bestimmtes Datum
     */
    public function forDate(string $date): static
    {
        return $this->state(fn (array $attributes) => [
            'snapshot_date' => $date,
        ]);
    }
}