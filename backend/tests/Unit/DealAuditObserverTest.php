<?php

use App\Models\Deal;

test('creating a deal persists a created audit log entry', function () {
    $user = actingUser();
    $this->actingAs($user);

    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $this->assertDatabaseHas('audit_log_entries', [
        'entity_type' => 'Deal',
        'entity_id' => $deal->id,
        'action' => 'created',
        'organization_id' => $user->organization_id,
    ]);
});

test('updating a deal persists an updated audit log entry', function () {
    $user = actingUser();
    $this->actingAs($user);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $deal->update(['name' => 'Changed']);

    $this->assertDatabaseHas('audit_log_entries', [
        'entity_type' => 'Deal',
        'entity_id' => $deal->id,
        'action' => 'updated',
    ]);
});

test('deleting a deal persists a deleted audit log entry', function () {
    $user = actingUser();
    $this->actingAs($user);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $deal->delete();

    $this->assertDatabaseHas('audit_log_entries', [
        'entity_type' => 'Deal',
        'entity_id' => $deal->id,
        'action' => 'deleted',
    ]);
});

test('creating a deal writes its initial stage transition with a null from_stage_id', function () {
    $user = actingUser();
    $this->actingAs($user);
    $deal = Deal::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);

    $this->assertDatabaseHas('stage_transitions', [
        'deal_id' => $deal->id,
        'from_stage_id' => null,
        'to_stage_id' => $deal->stage_id,
    ]);
});
