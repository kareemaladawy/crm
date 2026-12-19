<?php

use App\Jobs\WriteAuditLogEntry;
use App\Models\Contact;
use Illuminate\Support\Facades\Bus;

test('creating a contact dispatches a created audit log job', function () {
    Bus::fake();

    $user = actingUser();
    $this->actingAs($user);
    Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    Bus::assertDispatched(WriteAuditLogEntry::class, fn ($job) => $job->action === 'created'
        && $job->entityType === 'Contact'
        && $job->organizationId === $user->organization_id
    );
});

test('updating a contact dispatches an updated audit log job', function () {
    $user = actingUser();
    $this->actingAs($user);
    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    Bus::fake();
    $contact->update(['full_name' => 'Changed']);

    Bus::assertDispatched(WriteAuditLogEntry::class, fn ($job) => $job->action === 'updated'
        && $job->entityType === 'Contact'
        && $job->entityId === $contact->id
    );
});

test('deleting a contact dispatches a deleted audit log job', function () {
    $user = actingUser();
    $this->actingAs($user);
    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    Bus::fake();
    $contact->delete();

    Bus::assertDispatched(WriteAuditLogEntry::class, fn ($job) => $job->action === 'deleted'
        && $job->entityType === 'Contact'
        && $job->entityId === $contact->id
    );
});

test('the audit job persists an audit_log_entries row', function () {
    $user = actingUser();
    $this->actingAs($user);

    $contact = Contact::factory()->create([
        'organization_id' => $user->organization_id,
        'owner_id' => $user->id,
    ]);

    $this->assertDatabaseHas('audit_log_entries', [
        'entity_type' => 'Contact',
        'entity_id' => $contact->id,
        'action' => 'created',
        'organization_id' => $user->organization_id,
    ]);
});
