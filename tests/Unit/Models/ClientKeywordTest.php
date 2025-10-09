<?php

use App\Models\ClientKeyword;
use App\Models\Client;
use App\Models\Keyword;
use App\Models\TrackedDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ClientKeyword Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        expect($clientKeyword)->toBeInstanceOf(ClientKeyword::class)
            ->and($clientKeyword->client_id)->toBeInt()
            ->and($clientKeyword->keyword_id)->toBeInt()
            ->and($clientKeyword->is_active)->toBeBool();
    });
    
    test('factory can create inactive client keyword', function () {
        $clientKeyword = ClientKeyword::factory()->inactive()->create();
        
        expect($clientKeyword->is_active)->toBeFalse();
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        $clientKeyword = ClientKeyword::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
            'is_active' => true,
        ]);
        
        expect($clientKeyword->client_id)->toBe($client->id)
            ->and($clientKeyword->keyword_id)->toBe($keyword->id)
            ->and($clientKeyword->is_active)->toBeTrue();
    });
    
    // Casts Tests
    test('is_active is cast to boolean', function () {
        $clientKeyword = ClientKeyword::factory()->create([
            'is_active' => 1,
        ]);
        
        expect($clientKeyword->is_active)->toBeBool()
            ->and($clientKeyword->is_active)->toBeTrue();
    });
    
    // SoftDeletes Tests
    test('uses soft deletes', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        $clientKeyword->delete();
        
        expect($clientKeyword->trashed())->toBeTrue()
            ->and(ClientKeyword::withTrashed()->find($clientKeyword->id))->not->toBeNull();
    });
    
    // Unique Constraint Tests
    test('prevents duplicate client-keyword combinations', function () {
        $client = Client::factory()->create();
        $keyword = Keyword::factory()->create();
        
        ClientKeyword::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
        ]);
        
        expect(fn () => ClientKeyword::factory()->create([
            'client_id' => $client->id,
            'keyword_id' => $keyword->id,
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    // Relationship Tests
    test('belongs to client', function () {
        $client = Client::factory()->create();
        $clientKeyword = ClientKeyword::factory()->create([
            'client_id' => $client->id,
        ]);
        
        expect($clientKeyword->client)->toBeInstanceOf(Client::class)
            ->and($clientKeyword->client->id)->toBe($client->id);
    });
    
    test('belongs to keyword', function () {
        $keyword = Keyword::factory()->create();
        $clientKeyword = ClientKeyword::factory()->create([
            'keyword_id' => $keyword->id,
        ]);
        
        expect($clientKeyword->keyword)->toBeInstanceOf(Keyword::class)
            ->and($clientKeyword->keyword->id)->toBe($keyword->id);
    });
    
    test('has many tracked domains relationship', function () {
        $clientKeyword = ClientKeyword::factory()
            ->has(TrackedDomain::factory()->count(3))
            ->create();
        
        expect($clientKeyword->trackedDomains)->toHaveCount(3)
            ->and($clientKeyword->trackedDomains->first())->toBeInstanceOf(TrackedDomain::class);
    });
    
    // Helper Method Tests
    test('getActiveDomains returns array of active domains', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'active-domain1.com',
            'is_active' => true,
        ]);
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'active-domain2.com',
            'is_active' => true,
        ]);
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'inactive-domain.com',
            'is_active' => false,
        ]);
        
        $activeDomains = $clientKeyword->getActiveDomains();
        
        expect($activeDomains)->toBeArray()
            ->toHaveCount(2)
            ->toContain('active-domain1.com')
            ->toContain('active-domain2.com')
            ->not->toContain('inactive-domain.com');
    });
    
    test('getActiveDomains returns empty array when no active domains', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'is_active' => false,
        ]);
        
        $activeDomains = $clientKeyword->getActiveDomains();
        
        expect($activeDomains)->toBeArray()->toBeEmpty();
    });
    
    test('getPrimaryDomain returns primary active domain', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'secondary.com',
            'is_primary' => false,
            'is_active' => true,
        ]);
        
        $primaryDomain = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'primary.com',
            'is_primary' => true,
            'is_active' => true,
        ]);
        
        $result = $clientKeyword->getPrimaryDomain();
        
        expect($result)->toBeInstanceOf(TrackedDomain::class)
            ->and($result->id)->toBe($primaryDomain->id)
            ->and($result->domain)->toBe('primary.com');
    });
    
    test('getPrimaryDomain returns null when no primary domain exists', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'is_primary' => false,
        ]);
        
        $result = $clientKeyword->getPrimaryDomain();
        
        expect($result)->toBeNull();
    });
    
    test('getPrimaryDomain ignores inactive primary domains', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'inactive-primary.com',
            'is_primary' => true,
            'is_active' => false,
        ]);
        
        $result = $clientKeyword->getPrimaryDomain();
        
        expect($result)->toBeNull();
    });
});