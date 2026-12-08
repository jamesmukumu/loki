<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration reports duplicate names and emails instead of a database error', function () {
    $existing = User::factory()->create();

    $this->post('/register', [
        'name' => $existing->name,
        'email' => $existing->email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors([
        'name' => 'The name has already been taken.',
        'email' => 'The email has already been taken.',
    ]);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

test('registration rejects passwords that do not match their confirmation', function () {
    $this->post('/register', [
        'name' => 'New User',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});
