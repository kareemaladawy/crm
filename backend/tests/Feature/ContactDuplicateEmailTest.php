<?php

use App\Models\Contact;

test('warns on duplicate email within the same organization', function () {
    $user = actingUser();
    $existing = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'email' => 'dup@example.com',
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/contacts', [
        'full_name' => 'Another Person',
        'email' => 'dup@example.com',
        'phone' => '555-0101',
        'company_name' => 'Acme Inc',
        'owner_id' => $user->id,
    ]);

    $response->assertStatus(409)
        ->assertJsonPath('existing_contact_id', $existing->id);

    $this->assertDatabaseCount('contacts', 1);
});

test('creates the contact anyway when confirm_duplicate is true', function () {
    $user = actingUser();
    Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'email' => 'dup@example.com',
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/contacts', [
        'full_name' => 'Another Person',
        'email' => 'dup@example.com',
        'phone' => '555-0101',
        'company_name' => 'Acme Inc',
        'owner_id' => $user->id,
        'confirm_duplicate' => true,
    ]);

    $response->assertCreated();
    $this->assertDatabaseCount('contacts', 2);
});

test('does not warn on duplicate email across different organizations', function () {
    $user = actingUser();
    $otherUser = actingUser();
    Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
        'email' => 'dup@example.com',
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/contacts', [
        'full_name' => 'Another Person',
        'email' => 'dup@example.com',
        'phone' => '555-0101',
        'company_name' => 'Acme Inc',
        'owner_id' => $user->id,
    ]);

    $response->assertCreated();
});
