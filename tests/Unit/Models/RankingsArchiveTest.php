<?php

use App\Models\RankingsArchive;
use App\Models\SerpSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('RankingsArchive Model', function () {
    
    // Factory Tests
    test('can be created manually', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 5,
            'url' => 'https://example.com/page',
            'domain' => 'example.com',
            'title' => 'Archived Title',
            'description' => 'Archived Description',
            'type' => 'organic',
            'extra_data' => ['archived' => true],
            'archived_at' => now(),
        ]);
        
        expect($archive)->toBeInstanceOf(RankingsArchive::class)
            ->and($archive->serp_snapshot_id)->toBeInt()
            ->and($archive->position)->toBe(5)
            ->and($archive->archived_at)->toBeInstanceOf(\Carbon\Carbon::class);
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $snapshot = SerpSnapshot::factory()->create();
        $archivedTime = now()->subDays(30);
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 3,
            'url' => 'https://test.com/page',
            'domain' => 'test.com',
            'title' => 'Test Title',
            'description' => 'Test Description',
            'type' => 'featured_snippet',
            'extra_data' => ['snippet_type' => 'list'],
            'archived_at' => $archivedTime,
        ]);
        
        expect($archive->serp_snapshot_id)->toBe($snapshot->id)
            ->and($archive->position)->toBe(3)
            ->and($archive->url)->toBe('https://test.com/page')
            ->and($archive->domain)->toBe('test.com')
            ->and($archive->title)->toBe('Test Title')
            ->and($archive->description)->toBe('Test Description')
            ->and($archive->type)->toBe('featured_snippet')
            ->and($archive->extra_data)->toBeArray()
            ->and($archive->archived_at->format('Y-m-d'))->toBe($archivedTime->format('Y-m-d'));
    });
    
    // Casts Tests
    test('extra_data is cast to array', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'extra_data' => ['key' => 'value', 'count' => 42],
            'archived_at' => now(),
        ]);
        
        expect($archive->extra_data)->toBeArray()
            ->and($archive->extra_data['key'])->toBe('value')
            ->and($archive->extra_data['count'])->toBe(42);
    });
    
    test('archived_at is cast to datetime', function () {
        $snapshot = SerpSnapshot::factory()->create();
        $archiveTime = '2025-01-15 10:30:00';
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'archived_at' => $archiveTime,
        ]);
        
        expect($archive->archived_at)->toBeInstanceOf(\Carbon\Carbon::class)
            ->and($archive->archived_at->format('Y-m-d H:i:s'))->toBe($archiveTime);
    });
    
    // NO SoftDeletes
    test('does not use soft deletes', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'archived_at' => now(),
        ]);
        
        expect(method_exists($archive, 'trashed'))->toBeFalse();
    });
    
    // Relationship Tests
    test('belongs to serp snapshot', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'archived_at' => now(),
        ]);
        
        expect($archive->serpSnapshot)->toBeInstanceOf(SerpSnapshot::class)
            ->and($archive->serpSnapshot->id)->toBe($snapshot->id);
    });
    
    // Business Logic Tests
    test('uses correct table name', function () {
        $archive = new RankingsArchive();
        
        expect($archive->getTable())->toBe('rankings_archive');
    });
    
    test('multiple archives can exist for same snapshot', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example1.com',
            'domain' => 'example1.com',
            'archived_at' => now()->subDays(30),
        ]);
        
        RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 2,
            'url' => 'https://example2.com',
            'domain' => 'example2.com',
            'archived_at' => now()->subDays(30),
        ]);
        
        $count = RankingsArchive::where('serp_snapshot_id', $snapshot->id)->count();
        
        expect($count)->toBe(2);
    });
    
    test('archived_at should be set when creating archive', function () {
        $snapshot = SerpSnapshot::factory()->create();
        $archiveTime = now()->subMonths(2);
        
        $archive = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'archived_at' => $archiveTime,
        ]);
        
        expect($archive->archived_at)->not->toBeNull()
            ->and($archive->archived_at->format('Y-m-d'))->toBe($archiveTime->format('Y-m-d'));
    });
    
    test('can store different ranking types in archive', function () {
        $snapshot = SerpSnapshot::factory()->create();
        
        $organic = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 1,
            'url' => 'https://example.com',
            'domain' => 'example.com',
            'type' => 'organic',
            'archived_at' => now(),
        ]);
        
        $ad = RankingsArchive::create([
            'serp_snapshot_id' => $snapshot->id,
            'position' => 2,
            'url' => 'https://ad.com',
            'domain' => 'ad.com',
            'type' => 'ads',
            'archived_at' => now(),
        ]);
        
        expect($organic->type)->toBe('organic')
            ->and($ad->type)->toBe('ads');
    });
});