<?php

namespace Database\Factories;

use App\Models\Keyword;
use Illuminate\Database\Eloquent\Factories\Factory;

class KeywordFactory extends Factory
{
    protected $model = Keyword::class;

    public function definition(): array
    {
        $searchTerms = [
            'pizza bestellen',
            'italienisches restaurant',
            'webdesign agentur',
            'seo dienstleistung',
            'online marketing',
            'bäckerei',
            'frisches brot',
            'handwerker notdienst',
            'rechtsanwalt',
            'steuerberater',
        ];

        return [
            'keyword' => fake()->randomElement($searchTerms) . ' ' . fake()->city(),
            'location_code' => '2276', // Deutschland
            'language_code' => 'de',
            'search_engine' => 'google',
        ];
    }


    /**
     * Factory State: Spezifisches Keyword
     */
    public function withKeyword(string $keyword): static
    {
        return $this->state(fn (array $attributes) => [
            'keyword' => $keyword,
        ]);
    }

    /**
     * Factory State: Englisches Keyword
     */
    public function english(): static
    {
        return $this->state(fn (array $attributes) => [
            'keyword' => fake()->words(3, true) . ' ' . fake()->city(),
            'location_code' => '2840', // USA
            'language_code' => 'en',
        ]);
    }
}