<?php

use App\Models\Contact;

test('a contact from another organization is 404, never 403, and reveals nothing', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $otherContact = Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $response = $this->actingAs($user)->getJson("/api/v1/contacts/{$otherContact->id}");

    $response->assertNotFound();
    expect($response->json())->not->toHaveKey('full_name');
});

test('creating a deal cannot link a contact belonging to another organization', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stage = $pipeline->stages()->first();

    $otherUser = actingUser();
    $otherContact = Contact::factory()->create([
        'organization_id' => $otherUser->organization_id,
        'owner_id' => $otherUser->id,
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/deals', [
        'name' => 'Cross-tenant attempt',
        'value' => 100,
        'currency' => 'USD',
        'expected_close_date' => now()->addDays(10)->toDateString(),
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stage->id,
        'contact_ids' => [$otherContact->id],
    ]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('deals', ['name' => 'Cross-tenant attempt']);
});
