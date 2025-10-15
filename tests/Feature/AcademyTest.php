<?php

use App\Models\User;
use App\Models\Academy;
use Illuminate\Foundation\Testing\RefreshDatabase;

test('super admin can create academy', function () {
    $user = User::factory()->create();
    $user->assignRole('super_admin');
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->postJson('/api/v1/academies', [
        'name' => 'Test Academy',
        'description' => 'A test academy',
        'email' => 'academy@example.com',
        'phone' => '+1234567890',
        'address' => '123 Test Street',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => [
                'id',
                'name',
                'slug',
                'description',
                'email',
                'phone',
                'address',
                'owner',
            ],
        ]);

    $this->assertDatabaseHas('academies', [
        'name' => 'Test Academy',
        'email' => 'academy@example.com',
    ]);
});

test('academy admin can create academy', function () {
    $user = User::factory()->create();
    $user->assignRole('academy_admin');
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->postJson('/api/v1/academies', [
        'name' => 'Test Academy',
        'description' => 'A test academy',
        'email' => 'academy@example.com',
    ]);

    $response->assertStatus(201);
});

test('teacher cannot create academy', function () {
    $user = User::factory()->create();
    $user->assignRole('teacher');
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->postJson('/api/v1/academies', [
        'name' => 'Test Academy',
        'description' => 'A test academy',
        'email' => 'academy@example.com',
    ]);

    $response->assertStatus(403);
});

test('public can view academy by slug', function () {
    $academy = Academy::factory()->create([
        'name' => 'Test Academy',
        'slug' => 'test-academy',
        'is_active' => true,
    ]);

    $response = $this->getJson('/api/v1/academies/test-academy');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'slug',
                'description',
                'email',
            ],
        ]);
});


