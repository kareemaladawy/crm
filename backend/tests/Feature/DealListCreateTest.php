<?php

use App\Models\Contact;
use App\Models\Deal;

test('lists deals for the authenticated organization', function () {
    $user = actingUser();
    Deal::factory()->count(2)->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $this->actingAs($user)->getJson('/api/v1/deals')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('filters deals by outcome', function () {
    $user = actingUser();
    Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'open']);
    Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'won']);

    $this->actingAs($user)->getJson('/api/v1/deals?outcome=won')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('creates a deal linked to a contact', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stage = $pipeline->stages()->first();
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $response = $this->actingAs($user)->postJson('/api/v1/deals', [
        'name' => 'Big Deal',
        'value' => 1000,
        'currency' => 'USD',
        'expected_close_date' => now()->addDays(30)->toDateString(),
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stage->id,
        'owner_id' => $user->id,
        'contact_ids' => [$contact->id],
    ]);

    $response->assertCreated()
        ->assertJsonPath('name', 'Big Deal')
        ->assertJsonPath('outcome', 'open')
        ->assertJsonPath('contact_ids', [$contact->id]);
});
