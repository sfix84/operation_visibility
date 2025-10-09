<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

describe('User Model', function () {
    
    // Factory Tests
    test('can be created with factory', function () {
        $user = User::factory()->create();
        
        expect($user)->toBeInstanceOf(User::class)
            ->and($user->name)->toBeString()
            ->and($user->email)->toBeString()
            ->and($user->password)->toBeString();
    });
    
    test('factory can create unverified user', function () {
        $user = User::factory()->unverified()->create();
        
        expect($user->email_verified_at)->toBeNull();
    });
    
    // Fillable Tests
    test('has correct fillable attributes', function () {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);
        
        expect($user->name)->toBe('Test User')
            ->and($user->email)->toBe('test@example.com')
            ->and(Hash::check('password123', $user->password))->toBeTrue();
    });
    
    // Hidden Attributes Tests
    test('password is hidden from array', function () {
        $user = User::factory()->create();
        $userArray = $user->toArray();
        
        expect($userArray)->not->toHaveKey('password')
            ->and($userArray)->not->toHaveKey('remember_token');
    });
    
    // Casts Tests
    test('email_verified_at is cast to datetime', function () {
        $user = User::factory()->create([
            'email_verified_at' => '2025-01-15 10:00:00',
        ]);
        
        expect($user->email_verified_at)->toBeInstanceOf(\Carbon\Carbon::class);
    });
    
    test('password is hashed', function () {
        $user = User::factory()->create([
            'password' => 'plaintext',
        ]);
        
        expect($user->password)->not->toBe('plaintext')
            ->and(Hash::check('plaintext', $user->password))->toBeTrue();
    });
    
    // Email Unique Tests
    test('email must be unique', function () {
        User::factory()->create([
            'email' => 'duplicate@example.com',
        ]);
        
        expect(fn () => User::factory()->create([
            'email' => 'duplicate@example.com',
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
    
    // Authentication Tests
    test('can verify email', function () {
        $user = User::factory()->unverified()->create();
        
        expect($user->email_verified_at)->toBeNull();
        
        $user->email_verified_at = now();
        $user->save();
        
        expect($user->email_verified_at)->not->toBeNull();
    });
});