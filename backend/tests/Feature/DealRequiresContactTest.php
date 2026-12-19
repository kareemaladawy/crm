<?php

test('rejects deal creation without a contact_id', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stage = $pipeline->stages()->first();

    $response = $this->actingAs($user)->postJson('/api/v1/deals', [
        'name' => 'No Contact Deal',
        'value' => 500,
        'currency' => 'USD',
        'expected_close_date' => now()->addDays(10)->toDateString(),
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stage->id,
        'owner_id' => $user->id,
        'contact_ids' => [],
    ]);

    $response->assertStatus(422);
});
