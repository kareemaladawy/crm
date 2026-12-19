<?php

use App\Models\Contact;

test('a user cannot view a contact belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $this->actingAs($user)->getJson("/api/v1/contacts/{$contact->id}")
        ->assertNotFound();
});

test('a user cannot update a contact belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $this->actingAs($user)->patchJson("/api/v1/contacts/{$contact->id}", [
        'full_name' => 'Hijacked',
        'email' => $contact->email,
        'phone' => $contact->phone,
        'company_name' => $contact->company_name,
        'owner_id' => $otherUser->id,
    ])->assertNotFound();
});

test('a user cannot delete a contact belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $this->actingAs($user)->deleteJson("/api/v1/contacts/{$contact->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
});

test('listing contacts never includes another organization\'s contacts', function () {
    $user = actingUser();
    $otherUser = actingUser();
    Contact::factory()->count(2)->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $this->actingAs($user)->getJson('/api/v1/contacts')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
