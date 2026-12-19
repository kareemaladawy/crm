<?php

use App\Models\Deal;

test('a user cannot view a deal belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $otherUser->organization_id, 'owner_id' => $otherUser->id]);

    $this->actingAs($user)->getJson("/api/v1/deals/{$deal->id}")->assertNotFound();
});

test('a user cannot delete a deal belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $otherUser->organization_id, 'owner_id' => $otherUser->id]);

    $this->actingAs($user)->deleteJson("/api/v1/deals/{$deal->id}")->assertNotFound();

    $this->assertDatabaseHas('deals', ['id' => $deal->id]);
});

test('listing deals never includes another organization\'s deals', function () {
    $user = actingUser();
    $otherUser = actingUser();
    Deal::factory()->count(2)->create(['organization_id' => $otherUser->organization_id, 'owner_id' => $otherUser->id]);

    $this->actingAs($user)->getJson('/api/v1/deals')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
