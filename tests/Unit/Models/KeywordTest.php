<?php

use App\Models\Keyword;
use App\Models\Client;
use App\Models\SerpSnapshot;
use App\Models\RankingSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Keyword Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $keyword = Keyword::factory()->create();
        
        expect($keyword)->toBeInstanceOf(Keyword::class)
            ->and($keyword->keyword)->toBeString()
            ->and($keyword->location_code)->toBeString()
            ->and($keyword->language_code)->toBeString()
            ->and($keyword->search_engine)->toBeString();
    });
    
    test('factory can create english keyword', function () {
        $keyword = Keyword::factory()->english()->create();
        
        expect($keyword->location_code)->toBe('2840')
            ->and($keyword->language_code)->toBe('en');
    });
    
    test('factory can create keyword with specific keyword text', function () {
        $keyword = Keyword::factory()->withKeyword('test keyword')->create();
        
        expect($keyword->keyword)->toBe('test keyword');
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $keyword = Keyword::factory()->create([
            'keyword' => 'seo agentur berlin',
            'location_code' => '2276',
            'language_code' => 'de',
            'search_engine' => 'google',
        ]);
        
        expect($keyword->keyword)->toBe('seo agentur berlin')
            ->and($keyword->location_code)->toBe('2276')
            ->and($keyword->language_code)->toBe('de')
            ->and($keyword->search_engine)->toBe('google');
    });
    
    // SoftDeletes Tests
    test('uses soft deletes', function () {
        $keyword = Keyword::factory()->create();
        $keyword->delete();
        
        expect($keyword->trashed())->toBeTrue()
            ->and(Keyword::withTrashed()->find($keyword->id))->not->toBeNull();
    });
    
    // Unique Constraint Tests
    test('prevents duplicate keywords with same combination', function () {
        Keyword::factory()->create([
            'keyword' => 'duplicate test',
            'location_code' => '2276',
            'language_code' => 'de',
            'search_engine' => 'google',
        ]);
        
        expect(fn () => Keyword::factory()->create([
            'keyword' => 'duplicate test',
            'location_code' => '2276',
            'language_code' => 'de',
            'search_engine' => 'google',
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    test('allows same keyword with different location', function () {
        Keyword::factory()->create([
            'keyword' => 'same keyword',
            'location_code' => '2276',
            'language_code' => 'de',
            'search_engine' => 'google',
        ]);
        
        $keyword2 = Keyword::factory()->create([
            'keyword' => 'same keyword',
            'location_code' => '2840',
            'language_code' => 'de',
            'search_engine' => 'google',
        ]);
        
        expect($keyword2)->toBeInstanceOf(Keyword::class);
    });
    
    // Relationship Tests
    test('has many clients relationship', function () {
        $keyword = Keyword::factory()->create();
        $clients = Client::factory()->count(3)->create();
        
        $keyword->clients()->attach($clients->pluck('id'));
        
        expect($keyword->clients)->toHaveCount(3)
            ->and($keyword->clients->first())->toBeInstanceOf(Client::class);
    });
    
    test('clients relationship has pivot data', function () {
        $keyword = Keyword::factory()->create();
        $client = Client::factory()->create();
        
        $keyword->clients()->attach($client->id, [
            'is_active' => false,
        ]);
        
        $pivotData = $keyword->clients->first()->pivot;
        
        // is_active wird als boolean gecastet (kann 0 oder false sein)
        expect($pivotData->is_active)->toBeFalsy()
            ->and($pivotData->created_at)->not->toBeNull();
    });
    
    test('has many serp snapshots relationship', function () {
        $keyword = Keyword::factory()->create();
        
        // Erstelle 7 Snapshots mit eindeutig unterschiedlichen Daten
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-01']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-02']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-03']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-04']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-05']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-06']);
        SerpSnapshot::factory()->create(['keyword_id' => $keyword->id, 'snapshot_date' => '2025-01-07']);
        
        $keyword->refresh();
        
        expect($keyword->serpSnapshots)->toHaveCount(7)
            ->and($keyword->serpSnapshots->first())->toBeInstanceOf(SerpSnapshot::class);
    });
    
    test('has many ranking summaries relationship', function () {
        $keyword = Keyword::factory()
            ->has(RankingSummary::factory()->count(5))
            ->create();
        
        expect($keyword->rankingSummaries)->toHaveCount(5)
            ->and($keyword->rankingSummaries->first())->toBeInstanceOf(RankingSummary::class);
    });
});