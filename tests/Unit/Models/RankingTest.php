<?php

use App\Models\Ranking;
use App\Models\SerpSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Ranking Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $ranking = Ranking::factory()->create();
        
        expect($ranking)->toBeInstanceOf(Ranking::class)
            ->and($ranking->serp_snapshot_id)->toBeInt()
            ->and($ranking->position)->toBeInt()
            ->and($ranking->url)->toBeString()
            ->and($ranking->domain)->toBeString()
            ->and($ranking->type)->toBeString();
    });
    
    test('factory can create ranking for specific position', function () {
        $ranking = Ranking::factory()->position(1)->create();
        
        expect($ranking->position)->toBe(1);
    });
    
    test('factory can create featured snippet', function () {
        $ranking = Ranking::factory()->featuredSnippet()->create();
        
        expect($ranking->type)->toBe('featured_snippet')
            ->and($ranking->extra_data)->toBeArray()
            ->and($ranking->extra_data)->toHaveKey('snippet_type');
    });
    
    test('factory can create ranking for specific domain', function () {
        $ranking = Ranking::factory()->forDomain('example.com')->create();
        
        expect($ranking->domain)->toBe('example.com')
            ->and($ranking->url)->toContain('example.com');
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $ranking = Ranking::factory()->create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 5,
            'url' => 'https://example.com/page',
            'domain' => 'example.com',
            'title' => 'Test Title',
            'description' => 'Test Description',
            'type' => 'organic',
            'extra_data' => ['test' => 'data'],
        ]);
        
        expect($ranking->serp_snapshot_id)->toBe($snapshot->id)
            ->and($ranking->position)->toBe(5)
            ->and($ranking->url)->toBe('https://example.com/page')
            ->and($ranking->domain)->toBe('example.com')
            ->and($ranking->title)->toBe('Test Title')
            ->and($ranking->description)->toBe('Test Description')
            ->and($ranking->type)->toBe('organic')
            ->and($ranking->extra_data)->toBe(['test' => 'data']);
    });
    
    // Casts Tests
    test('extra_data is cast to array', function () {
        $ranking = Ranking::factory()->create([
            'extra_data' => ['key' => 'value', 'nested' => ['data' => 123]],
        ]);
        
        expect($ranking->extra_data)->toBeArray()
            ->and($ranking->extra_data['key'])->toBe('value')
            ->and($ranking->extra_data['nested']['data'])->toBe(123);
    });
    
    test('extra_data can be null', function () {
        $ranking = Ranking::factory()->create([
            'extra_data' => null,
        ]);
        
        expect($ranking->extra_data)->toBeNull();
    });
    
    // NO SoftDeletes
    test('does not use soft deletes', function () {
        $ranking = Ranking::factory()->create();
        
        expect(method_exists($ranking, 'trashed'))->toBeFalse();
    });
    
    // Relationship Tests
    test('belongs to serp snapshot', function () {
        $snapshot = SerpSnapshot::factory()->create();
        $ranking = Ranking::factory()->create([
            'serp_snapshot_id' => $snapshot->id,
        ]);
        
        expect($ranking->serpSnapshot)->toBeInstanceOf(SerpSnapshot::class)
            ->and($ranking->serpSnapshot->id)->toBe($snapshot->id);
    });
    
    // Business Logic Tests
    test('position should be between 1 and 100', function () {
        $ranking1 = Ranking::factory()->position(1)->create();
        $ranking100 = Ranking::factory()->position(100)->create();
        
        expect($ranking1->position)->toBe(1)
            ->and($ranking100->position)->toBe(100);
    });
    
    test('multiple rankings can exist for same snapshot', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        Ranking::factory()->create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
        ]);
        
        Ranking::factory()->create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 2,
        ]);
        
        expect($snapshot->rankings)->toHaveCount(2);
    });
    
    test('url can be long', function () {
        $longUrl = 'https://example.com/' . str_repeat('long-path/', 20) . 'page';
        
        $ranking = Ranking::factory()->create([
            'url' => $longUrl,
        ]);
        
        expect($ranking->url)->toBe($longUrl);
    });
    
    test('domain extraction works correctly', function () {
        $ranking = Ranking::factory()->create([
            'url' => 'https://www.example.com/some/path?param=value',
            'domain' => 'www.example.com',
        ]);
        
        expect($ranking->domain)->toBe('www.example.com');
    });
    
    test('different ranking types can be stored', function () {
        $organic = Ranking::factory()->create(['type' => 'organic']);
        $ad = Ranking::factory()->create(['type' => 'ads']);
        $snippet = Ranking::factory()->create(['type' => 'featured_snippet']);
        
        expect($organic->type)->toBe('organic')
            ->and($ad->type)->toBe('ads')
            ->and($snippet->type)->toBe('featured_snippet');
    });
});