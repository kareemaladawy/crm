<?php

use App\Models\Contact;

test('shows a contact', function () {
    $user = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    $this->actingAs($user)->getJson("/api/v1/contacts/{$contact->id}")
        ->assertOk()
        ->assertJsonPath('id', $contact->id);
});

test('updates a contact', function () {
    $user = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    $this->actingAs($user)->patchJson("/api/v1/contacts/{$contact->id}", [
        'full_name' => 'Updated Name',
        'email' => $contact->email,
        'phone' => $contact->phone,
        'company_name' => $contact->company_name,
        'owner_id' => $user->id,
    ])
        ->assertOk()
        ->assertJsonPath('full_name', 'Updated Name');

    $this->assertDatabaseHas('contacts', [
        'id' => $contact->id,
        'full_name' => 'Updated Name',
    ]);
});

test('deletes a contact with no open deals', function () {
    $user = actingUser();
    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    $this->actingAs($user)->deleteJson("/api/v1/contacts/{$contact->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
});

test('returns 404 for a nonexistent contact', function () {
    $user = actingUser();

    $this->actingAs($user)->getJson('/api/v1/contacts/999999')
        ->assertNotFound();
});
