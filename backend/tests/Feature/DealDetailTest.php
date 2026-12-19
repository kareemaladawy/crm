<?php

use App\Models\Contact;
use App\Models\Deal;

test('shows a deal with stage transitions', function () {
    $user = actingUser();
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal->contacts()->attach($contact->id);

    $this->actingAs($user)->getJson("/api/v1/deals/{$deal->id}")
        ->assertOk()
        ->assertJsonPath('id', $deal->id)
        ->assertJsonStructure(['stage_transitions']);
});

test('updates a deal', function () {
    $user = actingUser();
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal->contacts()->attach($contact->id);

    $this->actingAs($user)->patchJson("/api/v1/deals/{$deal->id}", [
        'name' => 'Renamed Deal',
        'value' => $deal->value,
        'currency' => $deal->currency,
        'expected_close_date' => $deal->expected_close_date->toDateString(),
        'pipeline_id' => $deal->pipeline_id,
        'stage_id' => $deal->stage_id,
        'owner_id' => $user->id,
        'contact_ids' => [$contact->id],
    ])
        ->assertOk()
        ->assertJsonPath('name', 'Renamed Deal');
});

test('deletes a deal', function () {
    $user = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $this->actingAs($user)->deleteJson("/api/v1/deals/{$deal->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('deals', ['id' => $deal->id]);
});

test('returns 404 for a nonexistent deal', function () {
    $user = actingUser();

    $this->actingAs($user)->getJson('/api/v1/deals/999999')->assertNotFound();
});
