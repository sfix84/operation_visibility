<?php

use App\Models\SerpSnapshot;
use App\Models\Keyword;
use App\Models\Ranking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('SerpSnapshot Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        expect($snapshot)->toBeInstanceOf(SerpSnapshot::class)
            ->and($snapshot->keyword_id)->toBeInt()
            ->and($snapshot->snapshot_date)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($snapshot->fetched_at)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($snapshot->total_results)->toBeInt();
    });
    
    test('factory can create snapshot for specific date', function () {
        $snapshot = SerpSnapshot::factory()->forDate('2025-01-15')->create();
        
        expect($snapshot->snapshot_date->format('Y-m-d'))->toBe('2025-01-15');
    });
    
    test('factory can create snapshot for yesterday', function () {
        $snapshot = SerpSnapshot::factory()->yesterday()->create();
        
        expect($snapshot->snapshot_date->format('Y-m-d'))->toBe(now()->subDay()->format('Y-m-d'));
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $keyword = Keyword::factory()->create();
        
        $snapshot = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-20',
            'fetched_at' => now(),
            'total_results' => 1234567,
        ]);
        
        expect($snapshot->keyword_id)->toBe($keyword->id)
            ->and($snapshot->snapshot_date->format('Y-m-d'))->toBe('2025-01-20')
            ->and($snapshot->total_results)->toBe(1234567);
    });
    
    // Casts Tests
    test('snapshot_date is cast to date', function () {
        $snapshot = SerpSnapshot::factory()->create([
            'snapshot_date' => '2025-01-15',
        ]);
        
        expect($snapshot->snapshot_date)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($snapshot->snapshot_date->format('Y-m-d'))->toBe('2025-01-15');
    });
    
    test('fetched_at is cast to datetime', function () {
        $snapshot = SerpSnapshot::factory()->create([
            'fetched_at' => '2025-01-15 14:30:00',
        ]);
        
        expect($snapshot->fetched_at)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($snapshot->fetched_at->format('Y-m-d H:i:s'))->toBe('2025-01-15 14:30:00');
    });
    
    // NO SoftDeletes
    test('does not use soft deletes', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        expect(method_exists($snapshot, 'trashed'))->toBeFalse();
    });
    
    // Unique Constraint Tests
    test('prevents duplicate snapshots for same keyword and date', function () {
        $keyword = Keyword::factory()->create();
        $date = '2025-01-15';
        
        SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => $date,
        ]);
        
        expect(fn () => SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => $date,
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    test('allows same keyword with different dates', function () {
        $keyword = Keyword::factory()->create();
        
        $snapshot1 = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-15',
        ]);
        
        $snapshot2 = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-16',
        ]);
        
        expect($snapshot1->id)->not->toBe($snapshot2->id);
    });
    
    test('allows different keywords on same date', function () {
        $keyword1 = Keyword::factory()->create();
        $keyword2 = Keyword::factory()->create();
        $date = '2025-01-15';
        
        $snapshot1 = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword1->id,
            'snapshot_date' => $date,
        ]);
        
        $snapshot2 = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword2->id,
            'snapshot_date' => $date,
        ]);
        
        expect($snapshot1->id)->not->toBe($snapshot2->id);
    });
    
    // Relationship Tests
    test('belongs to keyword', function () {
        $keyword = Keyword::factory()->create();
        $snapshot = SerpSnapshot::factory()->create([
            'keyword_id' => $keyword->id,
        ]);
        
        expect($snapshot->keyword)->toBeInstanceOf(Keyword::class)
            ->and($snapshot->keyword->id)->toBe($keyword->id);
    });
    
    test('has many rankings relationship', function () {
        $snapshot = SerpSnapshot::factory()
            ->has(Ranking::factory()->count(10))
            ->create();
        
        expect($snapshot->rankings)->toHaveCount(10)
            ->and($snapshot->rankings->first())->toBeInstanceOf(Ranking::class);
    });
// Business Logic Tests
test('ensures only one snapshot per keyword per day', function () {
    $keyword = Keyword::factory()->create();
    $date = now()->toDateString();
    
    // Erster Snapshot für heute
    SerpSnapshot::factory()->create([
        'keyword_id' => $keyword->id,
        'snapshot_date' => $date,
    ]);
    
    // Verifiziere dass genau ein Snapshot existiert
    $count = SerpSnapshot::where('keyword_id', $keyword->id)
        ->whereDate('snapshot_date', $date)  // ← GEÄNDERT: whereDate statt where
        ->count();
    
    expect($count)->toBe(1);
    
    // Versuche zweiten Snapshot für heute zu erstellen - sollte Exception werfen
    expect(fn () => SerpSnapshot::factory()->create([
        'keyword_id' => $keyword->id,
        'snapshot_date' => $date,
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});
});