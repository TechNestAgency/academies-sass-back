<?php

test('api routes are accessible', function () {
    $response = $this->get('/api/v1/academies/test-academy');
    
    $response->assertStatus(404); // Should return 404 for non-existent academy
});

test('authentication endpoint exists', function () {
    $response = $this->postJson('/api/v1/login', [
        'email' => 'nonexistent@example.com',
        'password' => 'password',
    ]);
    
    $response->assertStatus(401); // Should return 401 for invalid credentials
});


