<?php

use App\Models\RankingSummary;
use App\Models\Client;
use App\Models\Keyword;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('RankingSummary Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $summary = RankingSummary::factory()->create();
        
        expect($summary)->toBeInstanceOf(RankingSummary::class)
            ->and($summary->client_id)->toBeInt()
            ->and($summary->keyword_id)->toBeInt()
            ->and($summary->snapshot_date)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($summary->position)->toBeInt();
    });
    
    test('factory can create summary not in top 100', function () {
        $summary = RankingSummary::factory()->notInTop100()->create();
        
        expect($summary->position)->toBeNull()
            ->and($summary->url)->toBeNull()
            ->and($summary->position_change)->toBeNull();
    });
    
    test('factory can create improved ranking', function () {
        $summary = RankingSummary::factory()->improved(10)->create();
        
        expect($summary->position_change)->toBe(10);
    });
    
    test('factory can create worsened ranking', function () {
        $summary = RankingSummary::factory()->worsened(7)->create();
        
        expect($summary->position_change)->toBe(-7);
    });
    
    test('factory can create summary for specific date', function () {
        $summary = RankingSummary::factory()->forDate('2025-01-20')->create();
        
        expect($summary->snapshot_date->format('Y-m-d'))->toBe('2025-01-20');
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $summary = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-15',
            'position' => 7,
            'url' => 'https://example.com',
            'position_change' => 3,
        ]);
        
        expect($summary->client_id)->toBe($client->id)
            ->and($summary->keyword_id)->toBe($keyword->id)
            ->and($summary->snapshot_date->format('Y-m-d'))->toBe('2025-01-15')
            ->and($summary->position)->toBe(7)
            ->and($summary->url)->toBe('https://example.com')
            ->and($summary->position_change)->toBe(3);
    });
    
    // Casts Tests
    test('snapshot_date is cast to date', function () {
        $summary = RankingSummary::factory()->create([
            'snapshot_date' => '2025-01-15',
        ]);
        
        expect($summary->snapshot_date)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($summary->snapshot_date->format('Y-m-d'))->toBe('2025-01-15');
    });
    
    // NO SoftDeletes
    test('does not use soft deletes', function () {
        $summary = RankingSummary::factory()->create();
        
        expect(method_exists($summary, 'trashed'))->toBeFalse();
    });
    
    // Unique Constraint Tests
    test('prevents duplicate summaries for same client keyword and date', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        $date = '2025-01-15';
        
        RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => $date,
        ]);
        
        expect(fn () => RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => $date,
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    test('allows same client keyword with different dates', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $summary1 = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-15',
        ]);
        
        $summary2 = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-16',
        ]);
        
        expect($summary1->id)->not->toBe($summary2->id);
    });
    
    // Relationship Tests
    test('belongs to client', function () {
        $client = Client::factory()->create();
        $summary = RankingSummary::factory()->create([
            'client_id' => $client->id,
        ]);
        
        expect($summary->client)->toBeInstanceOf(Client::class)
            ->and($summary->client->id)->toBe($client->id);
    });
    
    test('belongs to keyword', function () {
        $keyword = Keyword::factory()->create();
        $summary = RankingSummary::factory()->create([
            'keyword_id' => $keyword->id,
        ]);
        
        expect($summary->keyword)->toBeInstanceOf(Keyword::class)
            ->and($summary->keyword->id)->toBe($keyword->id);
    });
    
    // Business Logic Tests
    test('position can be null when not in top 100', function () {
        $summary = RankingSummary::factory()->create([
            'position' => null,
            'url' => null,
        ]);
        
        expect($summary->position)->toBeNull()
            ->and($summary->url)->toBeNull();
    });
    
    test('position change can be positive', function () {
        $summary = RankingSummary::factory()->create([
            'position_change' => 5,
        ]);
        
        expect($summary->position_change)->toBe(5)
            ->and($summary->position_change)->toBeGreaterThan(0);
    });
    
    test('position change can be negative', function () {
        $summary = RankingSummary::factory()->create([
            'position_change' => -3,
        ]);
        
        expect($summary->position_change)->toBe(-3)
            ->and($summary->position_change)->toBeLessThan(0);
    });
    
    test('position change can be zero', function () {
        $summary = RankingSummary::factory()->create([
            'position_change' => 0,
        ]);
        
        expect($summary->position_change)->toBe(0);
    });
    
    test('tracks ranking over time for same client keyword', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        // Erstelle Rankings für mehrere Tage
        $summary1 = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-10',
            'position' => 10,
            'position_change' => null,
        ]);
        
        $summary2 = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-11',
            'position' => 7,
            'position_change' => 3,
        ]);
        
        $summary3 = RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => '2025-01-12',
            'position' => 5,
            'position_change' => 2,
        ]);
        
        $summaries = RankingSummary::where('client_id', $client->id)
            ->where('keyword_id', $keyword->id)
            ->orderBy('snapshot_date')
            ->get();
        
        expect($summaries)->toHaveCount(3)
            ->and($summaries[0]->position)->toBe(10)
            ->and($summaries[1]->position)->toBe(7)
            ->and($summaries[2]->position)->toBe(5);
    });
});