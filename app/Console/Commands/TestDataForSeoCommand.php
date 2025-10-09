<?php

namespace App\Console\Commands;

use App\Services\DataForSeoService;
use App\Models\Keyword;
use App\Models\SerpSnapshot;
use App\Models\Ranking;
use Illuminate\Console\Command;
use Carbon\Carbon;

/**
 * Test-Command zum Ausprobieren der DataForSEO API
 * 
 * Ausführen mit: php artisan test:dataforseo "seo agentur"
 */
class TestDataForSeoCommand extends Command
{
    protected $signature = 'test:dataforseo {keyword : Das Keyword zum Testen}';
    
    protected $description = 'Testet die DataForSEO API mit einem Keyword';
    
    public function handle(DataForSeoService $dataForSeo)
    {
        $keyword = $this->argument('keyword');
        
        $this->info("🔍 Hole Daten für Keyword: {$keyword}");
        $this->newLine();
        
        // Schritt 1 & 2: Daten von der API holen
        $serpData = $dataForSeo->getSerpData($keyword);
        
        if (!$serpData) {
            $this->error('❌ Fehler beim Abrufen der Daten!');
            $this->info('💡 Tipp: Prüfe deine Zugangsdaten in der .env Datei');
            return 1;
        }
        
        $this->info("✅" .  count($serpData) . "Ergebnisse gefunden!");
        $this->newLine();
        
        // Die ersten 10 Ergebnisse anzeigen
        $this->info("📊 Top 10 Rankings:");
        $this->newLine();
        
        foreach (array_slice($serpData, 0, 10) as $index => $item) {
            $position = $item['rank_group'] ?? ($index + 1);
            $url = $item['url'] ?? 'N/A';
            $title = $item['title'] ?? 'Kein Titel';
            
            // Kürze den Titel, falls zu lang
            $shortTitle = strlen($title) > 60 
                ? substr($title, 0, 60) . '...' 
                : $title;
            
            $this->line("#{$position} - {$shortTitle}");
            $this->line("    🔗 {$url}");
            $this->newLine();
        }
        
        // Optional: Soll ich die Daten in der DB speichern?
        if ($this->confirm('💾 Möchtest du diese Daten in der Datenbank speichern?', false)) {
            $this->saveToDatabaseExample($keyword, $serpData);
        }
        
        $this->info('✨ Fertig!');
        
        return 0;
    }
    
    /**
     * Beispiel: So würdest du die Daten in deiner DB speichern
     */
    private function saveToDatabaseExample(string $keywordText, array $serpData): void
    {
        $this->info('💾 Speichere in Datenbank...');
        
        // 1. Keyword finden oder erstellen
        $keyword = Keyword::firstOrCreate([
            'keyword' => $keywordText,
            'location_code' => 2276,
            'language_code' => 'de',
            'search_engine' => 'google',
        ]);
        
        // 2. SERP Snapshot erstellen (= "Wir haben heute Daten geholt")
        $snapshot = SerpSnapshot::create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => Carbon::today(),
            'fetched_at' => now(),
            'total_results' => count($serpData),
        ]);
        
        // 3. Alle Rankings speichern
        foreach ($serpData as $item) {
            Ranking::create([
                'serp_snapshot_id' => $snapshot->id,
                'position' => $item['rank_group'] ?? $item['rank_absolute'] ?? 0,
                'url' => $item['url'] ?? null,
                'domain' => $item['domain'] ?? null,
                'title' => $item['title'] ?? null,
                'description' => $item['description'] ?? null,
                'type' => $item['type'] ?? 'organic',
                'extra_data' => $item,  // Alle Rohdaten als JSON
            ]);
        }
        
        $this->info("✅ {$snapshot->total_results} Rankings gespeichert!");
    }
}