<?php

namespace Database\Factories;

use App\Models\Ranking;
use App\Models\SerpSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

class RankingFactory extends Factory
{
    protected $model = Ranking::class;

    public function definition(): array
    {
        $domain = fake()->domainName();
        $url = 'https://' . $domain . '/' . fake()->slug();

        return [
            'serp_snapshot_id' => SerpSnapshot::factory(),
            'position' => fake()->numberBetween(1, 100),
            'url' => $url,
            'domain' => $domain,
            'title' => fake()->sentence(6),
            'description' => fake()->sentence(15),
            'type' => 'organic',
            'extra_data' => null,
        ];
    }

    /**
     * Factory State: Für eine bestimmte Position
     */
    public function position(int $position): static
    {
        return $this->state(fn (array $attributes) => [
            'position' => $position,
        ]);
    }

    /**
     * Factory State: Featured Snippet
     */
    public function featuredSnippet(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'featured_snippet',
            'extra_data' => [
                'snippet_type' => 'paragraph',
                'highlighted_text' => fake()->sentence(20),
            ],
        ]);
    }

    /**
     * Factory State: Für eine bestimmte Domain
     */
    public function forDomain(string $domain): static
    {
        return $this->state(fn (array $attributes) => [
            'domain' => $domain,
            'url' => 'https://' . $domain . '/' . fake()->slug(),
        ]);
    }
}