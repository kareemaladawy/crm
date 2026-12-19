<?php

use App\Models\Contact;

test('lists contacts for the authenticated organization', function () {
    $user = actingUser();
    Contact::factory()->count(3)->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/contacts');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data', 'meta' => ['current_page', 'total', 'per_page']]);
});

test('searches contacts by name, company, or email', function () {
    $user = actingUser();
    Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'full_name' => 'Jane Smith',
    ]);
    Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'full_name' => 'Bob Jones',
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/contacts?q=Jane');

    $response->assertOk()->assertJsonCount(1, 'data');
});

test('creates a contact', function () {
    $user = actingUser();

    $response = $this->actingAs($user)->postJson('/api/v1/contacts', [
        'full_name' => 'New Contact',
        'email' => 'new@example.com',
        'phone' => '555-0100',
        'company_name' => 'Acme Inc',
        'owner_id' => $user->id,
    ]);

    $response->assertCreated()
        ->assertJsonPath('full_name', 'New Contact');

    $this->assertDatabaseHas('contacts', [
        'email' => 'new@example.com',
        'organization_id' => $user->organization_id,
    ]);
});

test('rejects contact creation with missing required fields', function () {
    $user = actingUser();

    $response = $this->actingAs($user)->postJson('/api/v1/contacts', [
        'full_name' => 'Incomplete',
    ]);

    $response->assertStatus(422);
});
