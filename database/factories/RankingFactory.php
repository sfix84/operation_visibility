<?php

namespace Database\Factories;

use App\Models\Ranking;
use App\Models\SerpSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

class RankingFactory extends Factory
{
    protected $model = Ranking::class;

    private array $tlds = ['com', 'de', 'org', 'net', 'io', 'co.uk'];
    
    private array $businessTypes = [
        'Restaurant', 'Cafe', 'Bar', 'Hotel', 'Fitness Studio',
        'Yoga Center', 'Spa', 'Salon', 'Boutique', 'Store'
    ];

    public function definition(): array
    {
        return [
            'serp_snapshot_id' => SerpSnapshot::factory(),
            'position' => 1,
            'url' => $this->faker->url(),
            'domain' => $this->faker->domainName(),
            'title' => $this->faker->sentence(6),
            'description' => $this->faker->paragraph(2),
            'type' => 'organic',
            'extra_data' => $this->generateOrganicExtraData(),
        ];
    }

    /**
     * Organic Result State
     */
    public function organic(): static
    {
        return $this->state(function (array $attributes) {
            $domain = $this->faker->domainName();
            $url = 'https://' . $domain;
            $title = $this->faker->company() . ' - ' . $this->faker->words(3, true);
            
            return [
                'url' => $url,
                'domain' => $domain,
                'title' => $title,
                'description' => $this->faker->paragraph(2),
                'type' => 'organic',
                'extra_data' => $this->generateOrganicExtraData($domain, $url, $title),
            ];
        });
    }

    /**
     * Local Pack State
     */
    public function localPack(): static
    {
        return $this->state(function (array $attributes) {
            $businessName = $this->faker->company() . ' ' . $this->faker->randomElement($this->businessTypes);
            $street = $this->faker->streetAddress();
            
            return [
                'url' => null,
                'domain' => null,
                'title' => $businessName,
                'description' => $street . "\n" . $this->faker->randomElement([
                    'Dine-in · Takeaway · Delivery',
                    'Walk-ins welcome · Reservations',
                    'Open now · Closes at ' . $this->faker->time('g:i A'),
                ]),
                'type' => 'local_pack',
                'extra_data' => $this->generateLocalPackExtraData($businessName, $street),
            ];
        });
    }

    /**
     * People Also Ask State
     */
    public function peopleAlsoAsk(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'url' => null,
                'domain' => null,
                'title' => null,
                'description' => null,
                'type' => 'people_also_ask',
                'extra_data' => $this->generatePeopleAlsoAskExtraData(),
            ];
        });
    }

    /**
     * Find Results On State
     */
    public function findResultsOn(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'url' => null,
                'domain' => null,
                'title' => null,
                'description' => null,
                'type' => 'find_results_on',
                'extra_data' => $this->generateFindResultsOnExtraData(),
            ];
        });
    }

    /**
     * Related Searches State
     */
    public function relatedSearches(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'url' => null,
                'domain' => null,
                'title' => null,
                'description' => null,
                'type' => 'related_searches',
                'extra_data' => $this->generateRelatedSearchesExtraData(),
            ];
        });
    }

    /**
     * Perspectives State
     */
    public function perspectives(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'url' => null,
                'domain' => null,
                'title' => 'Nearby offers and events',
                'description' => null,
                'type' => 'perspectives',
                'extra_data' => $this->generatePerspectivesExtraData(),
            ];
        });
    }

    /**
     * Knowledge Graph State
     */
    public function knowledgeGraph(): static
    {
        return $this->state(function (array $attributes) {
            $title = $this->faker->words(2, true);
            
            return [
                'url' => null,
                'domain' => null,
                'title' => ucfirst($title),
                'description' => $this->faker->paragraph(3),
                'type' => 'knowledge_graph',
                'extra_data' => $this->generateKnowledgeGraphExtraData($title),
            ];
        });
    }

    // ========================================
    // Extra Data Generators
    // ========================================

    private function generateOrganicExtraData(?string $domain = null, ?string $url = null, ?string $title = null): array
    {
        $domain = $domain ?? $this->faker->domainName();
        $url = $url ?? 'https://' . $domain;
        $title = $title ?? $this->faker->sentence(6);
        
        return [
            'type' => 'organic',
            'rank_group' => 1,
            'rank_absolute' => 1,
            'page' => 1,
            'position' => 'left',
            'domain' => $domain,
            'title' => $title,
            'url' => $url,
            'breadcrumb' => 'https://' . $domain,
            'website_name' => $this->faker->company(),
            'is_image' => $this->faker->boolean(70),
            'is_video' => $this->faker->boolean(10),
            'is_featured_snippet' => false,
            'is_malicious' => false,
            'description' => $this->faker->paragraph(2),
            'highlighted' => $this->faker->words(3),
            'rating' => $this->faker->boolean(30) ? [
                'rating_type' => 'Max5',
                'value' => $this->faker->randomFloat(1, 3.5, 5.0),
                'votes_count' => $this->faker->numberBetween(10, 5000),
                'rating_max' => 5
            ] : null,
        ];
    }

    private function generateLocalPackExtraData(string $businessName, string $address): array
    {
        return [
            'type' => 'local_pack',
            'rank_group' => 1,
            'rank_absolute' => 2,
            'page' => 1,
            'position' => 'left',
            'title' => $businessName,
            'description' => $address . "\nDine-in · Takeaway · Delivery",
            'domain' => null,
            'url' => null,
            'phone' => $this->faker->phoneNumber(),
            'rating' => [
                'rating_type' => 'Max5',
                'value' => $this->faker->randomFloat(1, 3.5, 5.0),
                'votes_count' => $this->faker->numberBetween(50, 2000),
                'rating_max' => 5
            ],
            'cid' => $this->faker->numerify('################'),
        ];
    }

    private function generatePeopleAlsoAskExtraData(): array
    {
        $questions = [
            'What is {topic}?',
            'How does {topic} work?',
            'Why is {topic} important?',
            'When should I use {topic}?',
            'Where can I learn {topic}?',
            'Who invented {topic}?',
        ];
        
        $items = [];
        for ($i = 0; $i < $this->faker->numberBetween(3, 6); $i++) {
            $question = str_replace('{topic}', $this->faker->word(), $this->faker->randomElement($questions));
            $items[] = [
                'type' => 'people_also_ask_element',
                'title' => $question,
                'expanded_element' => [
                    [
                        'type' => 'people_also_ask_expanded_element',
                        'featured_title' => null,
                        'url' => $this->faker->url(),
                        'domain' => $this->faker->domainName(),
                        'title' => $this->faker->sentence(8),
                        'description' => $this->faker->paragraph(2),
                    ]
                ]
            ];
        }
        
        return [
            'type' => 'people_also_ask',
            'rank_group' => 1,
            'rank_absolute' => 7,
            'page' => 1,
            'position' => 'left',
            'items' => $items,
        ];
    }

    private function generateFindResultsOnExtraData(): array
    {
        $sources = ['Tripadvisor', 'Yelp', 'Amazon', 'eBay', 'Facebook', 'Instagram', 'LinkedIn'];
        $items = [];
        
        for ($i = 0; $i < $this->faker->numberBetween(4, 7); $i++) {
            $domain = $this->faker->domainName();
            $items[] = [
                'type' => 'find_results_on_element',
                'title' => $this->faker->sentence(6),
                'domain' => $domain,
                'url' => 'https://' . $domain,
                'source' => $this->faker->randomElement($sources),
            ];
        }
        
        return [
            'type' => 'find_results_on',
            'rank_group' => 1,
            'rank_absolute' => 1,
            'page' => 1,
            'position' => 'left',
            'items' => $items,
        ];
    }

    private function generateRelatedSearchesExtraData(): array
    {
        $searches = [];
        for ($i = 0; $i < 8; $i++) {
            $searches[] = $this->faker->words($this->faker->numberBetween(2, 4), true);
        }
        
        return [
            'type' => 'related_searches',
            'rank_group' => 1,
            'rank_absolute' => 99,
            'page' => 1,
            'position' => 'left',
            'items' => $searches,
        ];
    }

    private function generatePerspectivesExtraData(): array
    {
        $items = [];
        $platforms = ['Instagram', 'Facebook', 'Twitter', 'TikTok', 'YouTube'];
        
        for ($i = 0; $i < $this->faker->numberBetween(5, 10); $i++) {
            $items[] = [
                'type' => 'perspectives_element',
                'title' => $this->faker->sentence(12),
                'url' => $this->faker->url(),
                'domain' => $this->faker->domainName(),
                'source' => $this->faker->company() . ' ' . $this->faker->randomElement($platforms),
                'date' => $this->faker->dateTimeBetween('-30 days', 'now')->format('Y-m-d H:i:s'),
            ];
        }
        
        return [
            'type' => 'perspectives',
            'rank_group' => 1,
            'rank_absolute' => 10,
            'page' => 1,
            'position' => 'left',
            'title' => 'Nearby offers and events',
            'items' => $items,
        ];
    }

    private function generateKnowledgeGraphExtraData(string $title): array
    {
        return [
            'type' => 'knowledge_graph',
            'rank_group' => 1,
            'rank_absolute' => 1,
            'page' => 1,
            'position' => 'right',
            'title' => ucfirst($title),
            'subtitle' => $this->faker->randomElement(['Company', 'Person', 'Place', 'Product', 'Organization']),
            'description' => $this->faker->paragraph(3),
            'items' => [
                [
                    'type' => 'knowledge_graph_row_item',
                    'title' => 'Founded',
                    'data_attrid' => 'founded',
                    'text' => $this->faker->year(),
                ],
                [
                    'type' => 'knowledge_graph_row_item',
                    'title' => 'Headquarters',
                    'data_attrid' => 'headquarters',
                    'text' => $this->faker->city() . ', ' . $this->faker->country(),
                ],
            ],
        ];
    }
}