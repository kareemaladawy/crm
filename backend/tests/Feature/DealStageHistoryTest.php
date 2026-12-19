<?php

use App\Models\Deal;

test('returns a deal\'s full stage-transition history in order', function () {
    $user = actingUser();
    $pipeline = $user->organization->pipelines()->first();
    $stages = $pipeline->stages()->orderBy('sort_order')->get();

    $deal = Deal::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stages[0]->id,
    ]);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/stage", ['stage_id' => $stages[1]->id]);
    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/stage", ['stage_id' => $stages[2]->id]);

    $response = $this->actingAs($user)->getJson("/api/v1/deals/{$deal->id}");

    $transitions = $response->json('stage_transitions');

    expect($transitions)->toHaveCount(3);
    expect($transitions[0]['from_stage_id'])->toBeNull();
    expect($transitions[0]['to_stage_id'])->toBe($stages[0]->id);
    expect($transitions[1]['from_stage_id'])->toBe($stages[0]->id);
    expect($transitions[1]['to_stage_id'])->toBe($stages[1]->id);
    expect($transitions[2]['from_stage_id'])->toBe($stages[1]->id);
    expect($transitions[2]['to_stage_id'])->toBe($stages[2]->id);
});
