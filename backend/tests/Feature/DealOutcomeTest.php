<?php

use App\Models\Deal;

test('marks a deal as won', function () {
    $user = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'open']);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/outcome", ['outcome' => 'won'])
        ->assertOk()
        ->assertJsonPath('outcome', 'won');
});

test('marks a deal as lost', function () {
    $user = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'open']);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/outcome", ['outcome' => 'lost'])
        ->assertOk()
        ->assertJsonPath('outcome', 'lost');
});

test('rejects reopening a won deal without confirm_reopen', function () {
    $user = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'won']);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/outcome", ['outcome' => 'open'])
        ->assertStatus(422);

    expect($deal->fresh()->outcome)->toBe('won');
});

test('reopens a won deal when confirm_reopen is true', function () {
    $user = actingUser();
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id, 'outcome' => 'won']);

    $this->actingAs($user)->postJson("/api/v1/deals/{$deal->id}/outcome", [
        'outcome' => 'open',
        'confirm_reopen' => true,
    ])
        ->assertOk()
        ->assertJsonPath('outcome', 'open');
});
