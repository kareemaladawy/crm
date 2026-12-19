<?php

use App\Models\Deal;

test('moves a deal to another stage in the same pipeline', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stages = $pipeline->stages()->orderBy('sort_order')->get();

    $deal = Deal::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stages[0]->id,
    ]);

    $response = $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/stage", [
        'stage_id' => $stages[1]->id,
    ]);

    $response->assertOk()->assertJsonPath('stage_id', $stages[1]->id);

    $this->assertDatabaseHas('stage_transitions', [
        'deal_id' => $deal->id,
        'from_stage_id' => $stages[0]->id,
        'to_stage_id' => $stages[1]->id,
    ]);
});

test('rejects moving a deal to a stage outside its pipeline', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stage = $pipeline->stages()->first();

    $otherOrgUser = actingUser();
    $otherPipeline = $otherOrgUser->organization->pipelines()->first();
    $otherStage = $otherPipeline->stages()->first();

    $deal = Deal::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stage->id,
    ]);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/stage", [
        'stage_id' => $otherStage->id,
    ])->assertNotFound();
});
