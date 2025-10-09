<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientKeyword;
use App\Models\Keyword;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientKeywordFactory extends Factory
{
    protected $model = ClientKeyword::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'keyword_id' => Keyword::factory(),
            'is_active' => true,
        ];
    }

    /**
     * Factory State: Inaktiv
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}