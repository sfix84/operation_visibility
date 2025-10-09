<?php

use App\Models\Client;
use App\Models\Keyword;
use App\Models\RankingSummary;
use App\Models\ClientKeyword;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Client Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $client = Client::factory()->create();
        
        expect($client)->toBeInstanceOf(Client::class)
            ->and($client->name)->toBeString()
            ->and($client->website)->toBeString();
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $client = Client::factory()->create([
            'name' => 'Test Company',
            'website' => 'example.com',
        ]);
        
        expect($client->name)->toBe('Test Company')
            ->and($client->website)->toBe('example.com');
    });
    
    // SoftDeletes Tests
    test('uses soft deletes', function () {
        $client = Client::factory()->create();
        $client->delete();
        
        expect($client->trashed())->toBeTrue()
            ->and(Client::withTrashed()->find($client->id))->not->toBeNull();
    });
    
    test('can be force deleted', function () {
        $client = Client::factory()->create();
        $clientId = $client->id;
        
        $client->forceDelete();
        
        expect(Client::withTrashed()->find($clientId))->toBeNull();
    });
    
    test('can be restored after soft delete', function () {
        $client = Client::factory()->create();
        $client->delete();
        $client->restore();
        
        expect($client->trashed())->toBeFalse();
    });
    
    // Relationship Tests
    test('has many keywords relationship', function () {
        $client = Client::factory()->create();
        $keywords = Keyword::factory()->count(3)->create();
        
        $client->keywords()->attach($keywords->pluck('id'));
        
        expect($client->keywords)->toHaveCount(3)
            ->and($client->keywords->first())->toBeInstanceOf(Keyword::class);
    });
    
    test('keywords relationship has pivot data', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $client->keywords()->attach($keyword->id, [
            'is_active' => true,
        ]);
        
        $pivotData = $client->keywords->first()->pivot;
        
        // is_active wird als boolean gecastet (kann 1 oder true sein)
        expect($pivotData->is_active)->toBeTruthy()
            ->and($pivotData->created_at)->not->toBeNull()
            ->and($pivotData->updated_at)->not->toBeNull();
    });
    
    test('has many ranking summaries relationship', function () {
        $client = Client::factory()
            ->has(RankingSummary::factory()->count(5))
            ->create();
        
        expect($client->rankingSummaries)->toHaveCount(5)
            ->and($client->rankingSummaries->first())->toBeInstanceOf(RankingSummary::class);
    });
    
    // Helper Method Tests
    test('getCurrentRankings returns todays rankings', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $client->keywords()->attach($keyword->id);
        
        // Heutiges Ranking
        RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => now()->toDateString(),
            'position' => 5,
        ]);
        
        // Gestriges Ranking (sollte nicht zurückgegeben werden)
        RankingSummary::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'snapshot_date' => now()->subDay()->toDateString(),
            'position' => 10,
        ]);
        
        $currentRankings = $client->getCurrentRankings();
        
        expect($currentRankings)->toHaveCount(1)
            ->and($currentRankings->first()->position)->toBe(5)
            ->and($currentRankings->first()->keyword)->not->toBeNull();
    });
    
    test('getCurrentRankings returns empty collection when no rankings for today', function () {
        $client = Client::factory()->create();
        
        $currentRankings = $client->getCurrentRankings();
        
        expect($currentRankings)->toHaveCount(0);
    });
    
    // Cascade Delete Tests
    test('force deleting client cascades to client_keywords', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $client->keywords()->attach($keyword->id);
        
        $clientKeywordId = ClientKeyword::where('client_id', $client->id)->first()->id;
        
        // Force Delete löst Database Cascade aus
        $client->forceDelete();
        
        // ClientKeyword sollte durch cascade auch gelöscht sein
        expect(ClientKeyword::find($clientKeywordId))->toBeNull();
    });
    
    test('soft deleting client does not delete client_keywords', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $client->keywords()->attach($keyword->id);
        
        $clientKeywordId = ClientKeyword::where('client_id', $client->id)->first()->id;
        
        // Soft Delete löst KEINE Database Cascade aus
        $client->delete();
        
        // ClientKeyword sollte noch existieren
        expect(ClientKeyword::find($clientKeywordId))->not->toBeNull();
    });
});