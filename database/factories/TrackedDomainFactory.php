<?php

namespace Database\Factories;

use App\Models\ClientKeyword;
use App\Models\TrackedDomain;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrackedDomainFactory extends Factory
{
    protected $model = TrackedDomain::class;

    public function definition(): array
    {
        $domain = fake()->domainName();

        return [
            'client_keyword_id' => ClientKeyword::factory(),
            'domain' => $domain,
            'is_primary' => false,
            'is_active' => true,
        ];
    }

    /**
     * Factory State: Primäre Domain
     */
    public function primary(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_primary' => true,
        ]);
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

    /**
     * Factory State: Mit www-Variante
     */
    public function withWww(): static
    {
        return $this->state(fn (array $attributes) => [
            'domain' => 'www.' . $attributes['domain'],
        ]);
    }
}