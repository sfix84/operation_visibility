<?php

namespace Database\Factories;

use App\Models\Keyword;
use Illuminate\Database\Eloquent\Factories\Factory;

class KeywordFactory extends Factory
{
    protected $model = Keyword::class;

    /**
     * Liste von realistischen SEO Keywords für verschiedene Branchen
     */
    private array $keywordTemplates = [
        // Local Business
        '{service} in {city}',
        '{service} {city}',
        'beste {service} {city}',
        '{service} near me',
        
        // E-Commerce
        '{product} kaufen',
        '{product} online bestellen',
        'günstige {product}',
        '{product} vergleich',
        
        // Informational
        'was ist {topic}',
        'wie funktioniert {topic}',
        '{topic} anleitung',
        '{topic} tipps',
    ];
    
    private array $services = [
        'Zahnarzt', 'Friseur', 'Restaurant', 'Pizza', 'Steuerberater', 
        'Rechtsanwalt', 'Immobilienmakler', 'Fitnessstudio', 'Yoga Studio',
        'Autowerkstatt', 'Elektriker', 'Klempner', 'Maler', 'Architekt'
    ];
    
    private array $products = [
        'Laptop', 'Smartphone', 'Kopfhörer', 'Kamera', 'Drucker',
        'Sofa', 'Schreibtisch', 'Stuhl', 'Lampe', 'Teppich',
        'Schuhe', 'Jacke', 'Rucksack', 'Koffer', 'Uhr'
    ];
    
    private array $topics = [
        'SEO', 'Laravel', 'Vue.js', 'Marketing', 'Social Media',
        'Fotografie', 'Fitness', 'Ernährung', 'Meditation', 'Python'
    ];
    
    private array $cities = [
        'Berlin', 'Hamburg', 'München', 'Köln', 'Frankfurt',
        'Stuttgart', 'Düsseldorf', 'Dortmund', 'Essen', 'Leipzig'
    ];

    public function definition(): array
    {
        // Zufälliges Template wählen
        $template = $this->faker->randomElement($this->keywordTemplates);
        
        // Platzhalter ersetzen
        $keyword = str_replace(
            ['{service}', '{product}', '{topic}', '{city}'],
            [
                $this->faker->randomElement($this->services),
                $this->faker->randomElement($this->products),
                $this->faker->randomElement($this->topics),
                $this->faker->randomElement($this->cities)
            ],
            $template
        );
        
        return [
            'keyword' => strtolower($keyword),
            'location_code' => 2276, // Deutschland
            'language_code' => 'de',
            'search_engine' => 'google',
        ];
    }
}