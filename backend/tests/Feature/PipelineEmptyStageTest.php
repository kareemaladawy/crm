<?php

test('a stage with zero deals still appears in the board view', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();

    $response = $this->actingAs($user)->getJson("/api/v1/pipelines/{$pipeline->id}/board");

    $response->assertOk();
    expect($response->json('stages'))->toHaveCount(7);

    foreach ($response->json('stages') as $stageEntry) {
        expect($stageEntry['deal_count'])->toBe(0);
    }
});
