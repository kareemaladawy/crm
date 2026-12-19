<?php

use App\Models\Contact;
use App\Models\Deal;

test('blocks deleting a contact with an open deal', function () {
    $user = actingUser();
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'open']);
    $deal->contacts()->attach($contact->id);

    $response = $this->actingAs($user)->deleteJson("/api/v1/contacts/{$contact->id}");

    $response->assertStatus(409)
        ->assertJsonPath('open_deal_ids', [$deal->id]);

    $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
});

test('allows deleting a contact whose deals are all closed', function () {
    $user = actingUser();
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'won']);
    $deal->contacts()->attach($contact->id);

    $this->actingAs($user)->deleteJson("/api/v1/contacts/{$contact->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
});
