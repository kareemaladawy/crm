<?php

use App\Models\AuditLogEntry;
use App\Models\Contact;
use App\Models\Deal;

test('every create, update, delete, and stage-change action is recorded in the audit trail', function () {
    $user = actingUser();
    $this->actingAs($user);

    $pipeline = $user->organization->pipelines()->first();
    $stages = $pipeline->stages()->orderBy('sort_order')->get();

    // Create
    $contact = Contact::factory()->create(['organization_id' => $user->organization_id, 'owner_id' => $user->id]);
    $deal = Deal::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
        'pipeline_id' => $pipeline->id,
        'stage_id' => $stages[0]->id,
    ]);
    $deal->contacts()->attach($contact->id);

    // Update
    $contact->update(['full_name' => 'Updated']);
    $deal->update(['name' => 'Updated Deal']);

    // Stage change
    $this->postJson("/api/v1/deals/{$deal->id}/stage", ['stage_id' => $stages[1]->id]);

    $this->assertDatabaseHas('stage_transitions', [
        'deal_id' => $deal->id,
        'from_stage_id' => $stages[0]->id,
        'to_stage_id' => $stages[1]->id,
        'acting_user_id' => $user->id,
    ]);

    // Delete
    $deal->delete();
    $contact->delete();

    $entries = AuditLogEntry::where('organization_id', $user->organization_id)->get();

    foreach (['Contact', 'Deal'] as $entityType) {
        foreach (['created', 'updated', 'deleted'] as $action) {
            expect($entries->contains(
                fn ($e) => $e->entity_type === $entityType && $e->action === $action
            ))->toBeTrue("Missing {$entityType}.{$action} audit entry");
        }
    }

    foreach ($entries as $entry) {
        expect($entry->acting_user_id)->not->toBeNull();
        expect($entry->created_at)->not->toBeNull();
    }
});
