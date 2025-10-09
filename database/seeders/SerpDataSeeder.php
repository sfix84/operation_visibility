<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Keyword;
use App\Models\SerpSnapshot;
use App\Models\Ranking;
use Illuminate\Support\Facades\DB;

class SerpDataSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic SERP data.
     * 
     * Erstellt:
     * - 200 Keywords
     * - Für jedes Keyword 1-3 Snapshots (verschiedene Daten)
     * - Pro Snapshot: ~100-120 Rankings mit verschiedenen SERP-Typen
     * 
     * Gesamt: ~20,000 - 40,000 Ranking-Datensätze
     */
    public function run(): void
    {
        $this->command->info('🚀 Starte SERP Data Seeder...');
        $this->command->newLine();
        
        // Performance: Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Alte Daten löschen (optional)
        if ($this->command->confirm('Möchtest du alte Daten löschen?', true)) {
            $this->command->info('🗑️  Lösche alte Daten...');
            Ranking::truncate();
            SerpSnapshot::truncate();
            Keyword::truncate();
        }
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        // 200 Keywords erstellen
        $this->command->info('📝 Erstelle 200 Keywords...');
        $bar = $this->command->getOutput()->createProgressBar(200);
        $bar->start();
        
        $created = 0;
        $attempts = 0;
        $maxAttempts = 500; // Maximale Versuche
        
        while ($created < 200 && $attempts < $maxAttempts) {
            $attempts++;
            
            try {
                $keyword = Keyword::factory()->create();
                
                // Für jedes Keyword 1-3 Snapshots (verschiedene Tage)
                $snapshotCount = rand(1, 3);
                
                for ($s = 0; $s < $snapshotCount; $s++) {
                    $snapshot = SerpSnapshot::factory()->create([
                        'keyword_id' => $keyword->id,
                        'snapshot_date' => now()->subDays(rand(0, 90)),
                    ]);
                    
                    // Erstelle eine komplette SERP
                    $this->createCompleteSerpForSnapshot($snapshot);
                }
                
                $created++;
                $bar->advance();
                
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // Duplikat gefunden - einfach überspringen und nochmal versuchen
                continue;
            }
        }
        
        $bar->finish();
        $this->command->newLine(2);
        
        // Statistik ausgeben
        $this->printStatistics();
    }

    /**
     * Erstellt eine komplette, realistische SERP für einen Snapshot
     */
    private function createCompleteSerpForSnapshot(SerpSnapshot $snapshot): void
    {
        $rankings = [];
        $position = 1;
        
        // 1. Find Results On (Position 1) - Optional
        if (rand(0, 100) < 30) { // 30% Chance
            $rankings[] = $this->createRanking($snapshot->id, $position++, 'find_results_on');
        }
        
        // 2. Local Pack (Position 2-4) - Häufig bei lokalen Suchanfragen
        if (rand(0, 100) < 60) { // 60% Chance
            for ($i = 0; $i < 3; $i++) {
                $rankings[] = $this->createRanking($snapshot->id, $position++, 'local_pack');
            }
        }
        
        // 3. Erste organische Ergebnisse (Position ~5-10)
        for ($i = 0; $i < rand(5, 7); $i++) {
            $rankings[] = $this->createRanking($snapshot->id, $position++, 'organic');
        }
        
        // 4. People Also Ask (Position ~11)
        if (rand(0, 100) < 70) { // 70% Chance
            $rankings[] = $this->createRanking($snapshot->id, $position++, 'people_also_ask');
        }
        
        // 5. Weitere organische Ergebnisse (bis Position ~80-100)
        $remainingOrganics = rand(80, 95) - $position;
        
        for ($i = 0; $i < $remainingOrganics; $i++) {
            // Ab und zu ein SERP-Feature einstreuen
            if ($i % 15 == 0 && rand(0, 100) < 40) {
                $rankings[] = $this->createRanking($snapshot->id, $position++, 'perspectives');
            } else {
                $rankings[] = $this->createRanking($snapshot->id, $position++, 'organic');
            }
        }
        
        // 6. Knowledge Graph (rechte Seite - keine absolute Position)
        if (rand(0, 100) < 40) { // 40% Chance
            $rankings[] = $this->createRanking($snapshot->id, 1, 'knowledge_graph');
        }
        
        // 7. Related Searches (ganz am Ende)
        $rankings[] = $this->createRanking($snapshot->id, $position++, 'related_searches');
        
        // Batch Insert für Performance
        Ranking::insert($rankings);
        
        // Update total_results im Snapshot
        $snapshot->update(['total_results' => count($rankings)]);
    }

    /**
     * Erstellt ein einzelnes Ranking-Array (für Batch Insert)
     */
    private function createRanking(int $snapshotId, int $position, string $type): array
    {
        // Konvertiere snake_case zu camelCase für Factory-Methoden
        $factoryMethod = str_replace('_', '', ucwords($type, '_'));
        $factoryMethod = lcfirst($factoryMethod);
        
        $ranking = Ranking::factory()->{$factoryMethod}()->make([
            'serp_snapshot_id' => $snapshotId,
            'position' => $position,
        ]);
        
        // Update rank_absolute in extra_data
        $extraData = $ranking->extra_data;
        $extraData['rank_absolute'] = $position;
        $ranking->extra_data = $extraData;
        
        return [
            'serp_snapshot_id' => $ranking->serp_snapshot_id,
            'position' => $ranking->position,
            'url' => $ranking->url,
            'domain' => $ranking->domain,
            'title' => $ranking->title,
            'description' => $ranking->description,
            'type' => $ranking->type,
            'extra_data' => json_encode($ranking->extra_data),
        ];
    }

    /**
     * Gibt Statistiken aus
     */
    private function printStatistics(): void
    {
        $keywords = Keyword::count();
        $snapshots = SerpSnapshot::count();
        $rankings = Ranking::count();
        $organicRankings = Ranking::where('type', 'organic')->count();
        
        $this->command->info('✅ Fertig!');
        $this->command->newLine();
        $this->command->table(
            ['Typ', 'Anzahl'],
            [
                ['Keywords', number_format($keywords)],
                ['SERP Snapshots', number_format($snapshots)],
                ['Gesamt Rankings', number_format($rankings)],
                ['Davon Organic', number_format($organicRankings)],
                ['Ø Rankings pro Snapshot', number_format($rankings / max($snapshots, 1), 1)],
            ]
        );
        
        $this->command->newLine();
        $this->command->info('📊 SERP-Typen Verteilung:');
        
        $types = Ranking::select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->orderByDesc('count')
            ->get();
        
        foreach ($types as $type) {
            $percentage = ($type->count / $rankings) * 100;
            $this->command->line(sprintf(
                '  • %-20s %6d (%5.1f%%)',
                $type->type,
                $type->count,
                $percentage
            ));
        }
    }
}