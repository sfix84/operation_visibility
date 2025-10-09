<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Client;
use App\Models\Keyword;
use App\Models\ClientKeyword;
use App\Models\TrackedDomain;
use App\Models\SerpSnapshot;
use App\Models\Ranking;
use App\Models\RankingSummary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    private $keywordTemplates = [
        '%s kaufen',
        '%s online',
        '%s günstig',
        '%s test',
        '%s vergleich',
        'beste %s',
        '%s beratung',
        '%s service',
        '%s anbieter',
        '%s kosten',
    ];
    
    private $industries = [
        'Restaurant', 'Hotel', 'Fitness', 'Rechtsanwalt', 'Steuerberater',
        'Webdesign', 'Marketing', 'Handwerker', 'Bäckerei', 'Friseur',
        'Zahnarzt', 'Physiotherapie', 'Immobilien', 'Versicherung', 'Autowerkstatt',
        'Reinigung', 'Catering', 'Fotograf', 'Architekt', 'Elektriker'
    ];
    
    private $cities = [
        'München', 'Berlin', 'Hamburg', 'Köln', 'Frankfurt', 'Stuttgart',
        'Düsseldorf', 'Dortmund', 'Essen', 'Leipzig', 'Bremen', 'Dresden',
        'Hannover', 'Nürnberg', 'Duisburg', 'Bochum', 'Wuppertal', 'Bielefeld'
    ];

    public function run(): void
    {
        $this->command->info('🚀 Starting comprehensive database seeding...');
        
        // 1. Users
        $this->command->info('👥 Creating 5 users...');
        $this->createUsers();
        
        // 2. Clients
        $this->command->info('🏢 Creating 20 clients...');
        $clients = $this->createClients();
        
        // 3. Keywords
        $this->command->info('🔑 Creating 2000 keywords...');
        $keywords = $this->createKeywords();
        
        // 4. Client-Keyword Relationships (ca. 5000)
        $this->command->info('🔗 Creating client-keyword relationships...');
        $this->createClientKeywordRelationships($clients, $keywords);
        
        // 5. SERP Snapshots (letzte 7 Tage, nur für 30% der Keywords)
        $this->command->info('📸 Creating SERP snapshots (7 days, 30% of keywords)...');
        $this->createSerpSnapshots($keywords);
        
        // 6. Ranking Summaries
        $this->command->info('📊 Creating ranking summaries...');
        $this->createRankingSummaries();
        
        $this->showStatistics();
    }
    
    private function createUsers(): void
    {
        $users = [
            ['name' => 'Admin User', 'email' => 'admin@example.com'],
            ['name' => 'SEO Manager', 'email' => 'seo@example.com'],
            ['name' => 'Account Manager', 'email' => 'account@example.com'],
            ['name' => 'Content Manager', 'email' => 'content@example.com'],
            ['name' => 'Developer', 'email' => 'dev@example.com'],
        ];
        
        foreach ($users as $userData) {
            User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
        }
    }
    
    private function createClients(): array
    {
        $clients = [];
        
        for ($i = 1; $i <= 20; $i++) {
            $industry = fake()->randomElement($this->industries);
            $city = fake()->randomElement($this->cities);
            $name = fake()->company() . ' - ' . $industry . ' ' . $city;
            $domain = strtolower(str_replace([' ', '-', ',', '.'], '', fake()->slug(3))) . '.de';
            
            $clients[] = Client::create([
                'name' => $name,
                'website' => $domain,
            ]);
        }
        
        return $clients;
    }
    
    private function createKeywords(): array
    {
        $keywords = [];
        $uniqueKeywords = [];
        $batchSize = 100;
        $batch = [];
        
        $baseTerms = [
            'SEO', 'Marketing', 'Webdesign', 'Beratung', 'Service', 'Reparatur',
            'Verkauf', 'Vermietung', 'Schulung', 'Training', 'Restaurant', 'Hotel',
            'Fitness', 'Wellness', 'Gesundheit', 'Ernährung', 'Coaching', 'Software',
            'Handwerk', 'Bau', 'Renovierung', 'Sanierung', 'Installation', 'Wartung',
            'Versicherung', 'Finanzierung', 'Kredite', 'Anlage', 'Immobilien', 'Makler',
            'Auto', 'Motorrad', 'Fahrrad', 'Werkstatt', 'Reifen', 'Inspektion',
            'Zahnarzt', 'Arzt', 'Apotheke', 'Krankenhaus', 'Pflege', 'Therapie',
            'Rechtsanwalt', 'Notar', 'Steuerberater', 'Wirtschaftsprüfer', 'Consulting',
            'Fotografie', 'Video', 'Druck', 'Design', 'Werbung', 'Online Shop'
        ];
        
        $count = 0;
        while ($count < 2000) {
            $baseTerm = fake()->randomElement($baseTerms);
            $template = fake()->randomElement($this->keywordTemplates);
            $city = fake()->randomElement($this->cities);
            
            // Varianten: Mit/ohne Stadt
            if (fake()->boolean(70)) {
                $keyword = sprintf($template, $baseTerm) . ' ' . strtolower($city);
            } else {
                $keyword = sprintf($template, $baseTerm);
            }
            
            // Nur unique Keywords
            if (!in_array($keyword, $uniqueKeywords)) {
                $uniqueKeywords[] = $keyword;
                
                $batch[] = [
                    'keyword' => $keyword,
                    'location_code' => '2276',
                    'language_code' => 'de',
                    'search_engine' => 'google',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                $count++;
                
                // Batch insert alle 100 Keywords
                if (count($batch) >= $batchSize) {
                    DB::table('keywords')->insert($batch);
                    $batch = [];
                }
            }
        }
        
        // Restliche Keywords einfügen
        if (!empty($batch)) {
            DB::table('keywords')->insert($batch);
        }
        
        return Keyword::all()->all();
    }
    
    private function createClientKeywordRelationships(array $clients, array $keywords): void
    {
        $totalKeywords = count($keywords);
        $clientKeywordBatch = [];
        $trackedDomainBatch = [];
        
        // Jeder Client bekommt 50-300 Keywords (durchschnittlich 250)
        foreach ($clients as $client) {
            $numKeywords = fake()->numberBetween(50, 300);
            $clientKeywordIds = fake()->randomElements(range(0, $totalKeywords - 1), $numKeywords);
            
            foreach ($clientKeywordIds as $keywordIndex) {
                $keyword = $keywords[$keywordIndex];
                
                // Prüfe ob diese Kombination schon existiert
                $exists = false;
                foreach ($clientKeywordBatch as $ck) {
                    if ($ck['client_id'] == $client->id && $ck['keyword_id'] == $keyword->id) {
                        $exists = true;
                        break;
                    }
                }
                
                if ($exists) continue;
                
                $clientKeywordBatch[] = [
                    'client_id' => $client->id,
                    'keyword_id' => $keyword->id,
                    'is_active' => fake()->boolean(90),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                // Batch insert alle 500
                if (count($clientKeywordBatch) >= 500) {
                    DB::table('client_keywords')->insert($clientKeywordBatch);
                    
                    // TrackedDomains für eingefügte ClientKeywords
                    $this->createTrackedDomainsForBatch($client);
                    
                    $clientKeywordBatch = [];
                }
            }
        }
        
        // Restliche einfügen
        if (!empty($clientKeywordBatch)) {
            DB::table('client_keywords')->insert($clientKeywordBatch);
            $this->createTrackedDomainsForLastBatch();
        }
    }
    
    private function createTrackedDomainsForBatch(Client $client): void
    {
        $recentClientKeywords = ClientKeyword::where('client_id', $client->id)
            ->whereDoesntHave('trackedDomains')
            ->get();
        
        $batch = [];
        
        foreach ($recentClientKeywords as $ck) {
            $numDomains = fake()->numberBetween(1, 5);
            
            for ($i = 0; $i < $numDomains; $i++) {
                $isPrimary = ($i === 0);
                $domain = $isPrimary 
                    ? $client->website 
                    : fake()->domainName();
                
                $batch[] = [
                    'client_keyword_id' => $ck->id,
                    'domain' => $domain,
                    'is_primary' => $isPrimary,
                    'is_active' => fake()->boolean(95),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                if (count($batch) >= 500) {
                    DB::table('tracked_domains')->insert($batch);
                    $batch = [];
                }
            }
        }
        
        if (!empty($batch)) {
            DB::table('tracked_domains')->insert($batch);
        }
    }
    
    private function createTrackedDomainsForLastBatch(): void
    {
        $clientKeywords = ClientKeyword::whereDoesntHave('trackedDomains')->get();
        
        $batch = [];
        
        foreach ($clientKeywords as $ck) {
            $numDomains = fake()->numberBetween(1, 5);
            
            for ($i = 0; $i < $numDomains; $i++) {
                $isPrimary = ($i === 0);
                $domain = $isPrimary 
                    ? $ck->client->website 
                    : fake()->domainName();
                
                $batch[] = [
                    'client_keyword_id' => $ck->id,
                    'domain' => $domain,
                    'is_primary' => $isPrimary,
                    'is_active' => fake()->boolean(95),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                if (count($batch) >= 500) {
                    DB::table('tracked_domains')->insert($batch);
                    $batch = [];
                }
            }
        }
        
        if (!empty($batch)) {
            DB::table('tracked_domains')->insert($batch);
        }
    }
    
    private function createSerpSnapshots(array $keywords): void
    {
        // Nur 30% der Keywords haben aktive Snapshots (600 Keywords)
        $activeKeywords = fake()->randomElements($keywords, 600);
        
        $snapshotBatch = [];
        $rankingBatch = [];
        
        // Letzte 7 Tage
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo)->toDateString();
            $fetchedAt = now()->subDays($daysAgo)->setTime(3, 0, 0);
            
            foreach ($activeKeywords as $keyword) {
                $snapshotId = DB::table('serp_snapshots')->insertGetId([
                    'keyword_id' => $keyword->id,
                    'snapshot_date' => $date,
                    'fetched_at' => $fetchedAt,
                    'total_results' => fake()->numberBetween(10000, 5000000),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // 10-30 Rankings pro Snapshot
                $numRankings = fake()->numberBetween(10, 30);
                $usedPositions = [];
                
                for ($i = 0; $i < $numRankings; $i++) {
                    do {
                        $position = fake()->numberBetween(1, 100);
                    } while (in_array($position, $usedPositions));
                    
                    $usedPositions[] = $position;
                    $domain = fake()->domainName();
                    
                    $rankingBatch[] = [
                        'serp_snapshot_id' => $snapshotId,
                        'position' => $position,
                        'url' => 'https://' . $domain . '/' . fake()->slug(3),
                        'domain' => $domain,
                        'title' => fake()->sentence(6),
                        'description' => fake()->sentence(15),
                        'type' => fake()->randomElement(['organic', 'organic', 'organic', 'ads']),
                    ];
                    
                    // Batch insert alle 1000 Rankings
                    if (count($rankingBatch) >= 1000) {
                        DB::table('rankings')->insert($rankingBatch);
                        $rankingBatch = [];
                    }
                }
            }
            
            $this->command->info("  ✓ Day " . (7 - $daysAgo) . "/7 completed");
        }
        
        // Restliche Rankings einfügen
        if (!empty($rankingBatch)) {
            DB::table('rankings')->insert($rankingBatch);
        }
    }
    
    private function createRankingSummaries(): void
    {
        $clientKeywords = ClientKeyword::with(['trackedDomains'])
            ->whereHas('keyword.serpSnapshots')
            ->get();
        
        $batch = [];
        
        foreach ($clientKeywords as $ck) {
            $primaryDomain = $ck->getPrimaryDomain();
            if (!$primaryDomain) continue;
            
            $snapshots = SerpSnapshot::where('keyword_id', $ck->keyword_id)
                ->orderBy('snapshot_date')
                ->get();
            
            $previousPosition = null;
            
            foreach ($snapshots as $snapshot) {
                $ranking = Ranking::where('serp_snapshot_id', $snapshot->id)
                    ->where('domain', $primaryDomain->domain)
                    ->first();
                
                $position = $ranking ? $ranking->position : null;
                $url = $ranking ? $ranking->url : null;
                $positionChange = null;
                
                if ($previousPosition !== null && $position !== null) {
                    $positionChange = $previousPosition - $position;
                }
                
                $batch[] = [
                    'client_id' => $ck->client_id,
                    'keyword_id' => $ck->keyword_id,
                    'snapshot_date' => $snapshot->snapshot_date,
                    'position' => $position,
                    'url' => $url,
                    'position_change' => $positionChange,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                if (count($batch) >= 1000) {
                    DB::table('ranking_summaries')->insert($batch);
                    $batch = [];
                }
                
                $previousPosition = $position;
            }
        }
        
        if (!empty($batch)) {
            DB::table('ranking_summaries')->insert($batch);
        }
    }
    
    private function showStatistics(): void
    {
        $this->command->info('');
        $this->command->info('✅ Database seeding completed successfully!');
        $this->command->info('');
        $this->command->info('📊 Statistics:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Users', User::count()],
                ['Clients', Client::count()],
                ['Keywords', Keyword::count()],
                ['Client-Keywords', ClientKeyword::count()],
                ['Tracked Domains', TrackedDomain::count()],
                ['SERP Snapshots', SerpSnapshot::count()],
                ['Rankings', Ranking::count()],
                ['Ranking Summaries', RankingSummary::count()],
            ]
        );
        $this->command->info('');
        $this->command->info('🔑 Login credentials (all users):');
        $this->command->info('   Password: password');
        $this->command->info('');
        $this->command->info('   admin@example.com');
        $this->command->info('   seo@example.com');
        $this->command->info('   account@example.com');
        $this->command->info('   content@example.com');
        $this->command->info('   dev@example.com');
    }
}