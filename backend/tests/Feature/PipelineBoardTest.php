<?php

use App\Models\Deal;

test('lists pipelines for the organization', function () {
    $user = actingUser();

    $this->actingAs($user)->getJson('/api/v1/pipelines')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonStructure([['id', 'name', 'stages']]);
});

test('returns the pipeline board grouped by stage with totals', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stage = $pipeline->stages()->first();

    Deal::factory()->count(2)->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stage->id,
        'value' => 100,
    ]);

    $response = $this->actingAs($user)->getJson("/api/v1/pipelines/{$pipeline->id}/board");

    $response->assertOk()
        ->assertJsonPath('pipeline_id', $pipeline->id);

    $stageEntry = collect($response->json('stages'))->firstWhere('stage.id', $stage->id);
    expect($stageEntry['deal_count'])->toBe(2);
    expect((float) $stageEntry['total_value'])->toBe(200.0);
});

test('404s for a pipeline belonging to another organization', function () {
    $user = actingUser();
    $otherUser = actingUser();
    $otherPipeline = $otherUser->organization->pipelines()->first();

    $this->actingAs($user)->getJson("/api/v1/pipelines/{$otherPipeline->id}/board")
        ->assertNotFound();
});
