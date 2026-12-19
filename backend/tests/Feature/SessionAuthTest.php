<?php

test('a user can log in with valid credentials and then fetch themselves', function () {
    $user = actingUser(['email' => 'jane@example.com']);

    $this->postJson('/login', ['email' => 'jane@example.com', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('id', $user->id)
        ->assertJsonMissingPath('password');

    $this->assertAuthenticatedAs($user);

    $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('email', 'jane@example.com');
});

test('login fails with a wrong password', function () {
    actingUser(['email' => 'jane@example.com']);

    $this->postJson('/login', ['email' => 'jane@example.com', 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});

test('login requires email and password', function () {
    $this->postJson('/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

test('login is throttled after repeated failures', function () {
    actingUser(['email' => 'jane@example.com']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/login', ['email' => 'jane@example.com', 'password' => 'wrong']);
    }

    $this->postJson('/login', ['email' => 'jane@example.com', 'password' => 'password'])
        ->assertStatus(429);

    $this->assertGuest();
});

test('a logged-in user can log out', function () {
    $user = actingUser();
    $this->actingAs($user, 'web');

    $this->postJson('/logout')->assertNoContent();

    $this->assertGuest('web');
});

test('the api rejects unauthenticated requests', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
});

test('cors allows credentialed requests from the frontend origin', function () {
    $this->withHeaders([
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'POST',
    ])->options('/login')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});
