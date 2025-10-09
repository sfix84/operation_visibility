<?php

use App\Models\TrackedDomain;
use App\Models\ClientKeyword;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TrackedDomain Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $trackedDomain = TrackedDomain::factory()->create();
        
        expect($trackedDomain)->toBeInstanceOf(TrackedDomain::class)
            ->and($trackedDomain->client_keyword_id)->toBeInt()
            ->and($trackedDomain->domain)->toBeString()
            ->and($trackedDomain->is_primary)->toBeBool()
            ->and($trackedDomain->is_active)->toBeBool();
    });
    
    test('factory can create primary domain', function () {
        $trackedDomain = TrackedDomain::factory()->primary()->create();
        
        expect($trackedDomain->is_primary)->toBeTrue();
    });
    
    test('factory can create inactive domain', function () {
        $trackedDomain = TrackedDomain::factory()->inactive()->create();
        
        expect($trackedDomain->is_active)->toBeFalse();
    });
    
    test('factory can create domain with www', function () {
        $trackedDomain = TrackedDomain::factory()->withWww()->create();
        
        expect($trackedDomain->domain)->toStartWith('www.');
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        $trackedDomain = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'example.com',
            'is_primary' => true,
            'is_active' => true,
        ]);
        
        expect($trackedDomain->client_keyword_id)->toBe($clientKeyword->id)
            ->and($trackedDomain->domain)->toBe('example.com')
            ->and($trackedDomain->is_primary)->toBeTrue()
            ->and($trackedDomain->is_active)->toBeTrue();
    });
    
    // Casts Tests
    test('boolean attributes are cast correctly', function () {
        $trackedDomain = TrackedDomain::factory()->create([
            'is_primary' => 1,
            'is_active' => 0,
        ]);
        
        expect($trackedDomain->is_primary)->toBeBool()->toBeTrue()
            ->and($trackedDomain->is_active)->toBeBool()->toBeFalse();
    });
    
    // SoftDeletes Tests
    test('uses soft deletes', function () {
        $trackedDomain = TrackedDomain::factory()->create();
        $trackedDomain->delete();
        
        expect($trackedDomain->trashed())->toBeTrue()
            ->and(TrackedDomain::withTrashed()->find($trackedDomain->id))->not->toBeNull();
    });
    
    // Unique Constraint Tests
    test('prevents duplicate domain for same client keyword', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'duplicate.com',
        ]);
        
        expect(fn () => TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'duplicate.com',
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    test('allows same domain for different client keywords', function () {
        $clientKeyword1 = ClientKeyword::factory()->create();
        $clientKeyword2 = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword1->id,
            'domain' => 'same-domain.com',
        ]);
        
        $trackedDomain2 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword2->id,
            'domain' => 'same-domain.com',
        ]);
        
        expect($trackedDomain2)->toBeInstanceOf(TrackedDomain::class);
    });
    
    // Relationship Tests
    test('belongs to client keyword', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        $trackedDomain = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
        ]);
        
        expect($trackedDomain->clientKeyword)->toBeInstanceOf(ClientKeyword::class)
            ->and($trackedDomain->clientKeyword->id)->toBe($clientKeyword->id);
    });
    
    // Observer Tests - Single Primary Domain Logic
    test('observer ensures only one primary domain per client keyword when creating', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        // Erste primäre Domain
        $primaryDomain1 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'primary1.com',
            'is_primary' => true,
        ]);
        
        expect($primaryDomain1->is_primary)->toBeTrue();
        
        // Zweite primäre Domain - Observer sollte die erste deaktivieren
        $primaryDomain2 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'primary2.com',
            'is_primary' => true,
        ]);
        
        // Refresh erste Domain aus DB
        $primaryDomain1->refresh();
        
        expect($primaryDomain2->is_primary)->toBeTrue()
            ->and($primaryDomain1->is_primary)->toBeFalse();
        
        // Verifiziere dass nur eine primary domain existiert
        $primaryCount = TrackedDomain::where('client_keyword_id', $clientKeyword->id)
            ->where('is_primary', true)
            ->count();
        
        expect($primaryCount)->toBe(1);
    });
    
    test('observer ensures only one primary domain per client keyword when updating', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        // Erste primäre Domain
        $primaryDomain1 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'primary1.com',
            'is_primary' => true,
        ]);
        
        // Zweite Domain (nicht primary)
        $domain2 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'secondary.com',
            'is_primary' => false,
        ]);
        
        // Mache die zweite Domain zur Primary - Observer sollte erste deaktivieren
        $domain2->is_primary = true;
        $domain2->save();
        
        // Refresh erste Domain aus DB
        $primaryDomain1->refresh();
        
        expect($domain2->is_primary)->toBeTrue()
            ->and($primaryDomain1->is_primary)->toBeFalse();
        
        // Verifiziere dass nur eine primary domain existiert
        $primaryCount = TrackedDomain::where('client_keyword_id', $clientKeyword->id)
            ->where('is_primary', true)
            ->count();
        
        expect($primaryCount)->toBe(1);
    });
    
    test('observer allows different client keywords to have their own primary domains', function () {
        $clientKeyword1 = ClientKeyword::factory()->create();
        $clientKeyword2 = ClientKeyword::factory()->create();
        
        $primary1 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword1->id,
            'domain' => 'primary1.com',
            'is_primary' => true,
        ]);
        
        $primary2 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword2->id,
            'domain' => 'primary2.com',
            'is_primary' => true,
        ]);
        
        // Beide sollten primary sein (verschiedene ClientKeywords)
        expect($primary1->is_primary)->toBeTrue()
            ->and($primary2->is_primary)->toBeTrue();
    });
    
    test('observer does not affect non-primary domains', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        $domain1 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'domain1.com',
            'is_primary' => false,
        ]);
        
        $domain2 = TrackedDomain::factory()->create([
            'client_keyword_id' => $clientKeyword->id,
            'domain' => 'domain2.com',
            'is_primary' => false,
        ]);
        
        // Beide sollten nicht primary sein
        expect($domain1->is_primary)->toBeFalse()
            ->and($domain2->is_primary)->toBeFalse();
    });
    
    test('multiple non-primary domains can exist for same client keyword', function () {
        $clientKeyword = ClientKeyword::factory()->create();
        
        TrackedDomain::factory()->count(5)->create([
            'client_keyword_id' => $clientKeyword->id,
            'is_primary' => false,
        ]);
        
        $nonPrimaryCount = TrackedDomain::where('client_keyword_id', $clientKeyword->id)
            ->where('is_primary', false)
            ->count();
        
        expect($nonPrimaryCount)->toBe(5);
    });
});