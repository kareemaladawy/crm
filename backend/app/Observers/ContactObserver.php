<?php

namespace App\Observers;

use App\Jobs\WriteAuditLogEntry;
use App\Models\Contact;

class ContactObserver
{
    public function created(Contact $contact): void
    {
        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $contact->organization_id,
            entityType: 'Contact',
            entityId: $contact->id,
            actingUserId: auth()->id(),
            action: 'created',
            beforeState: null,
            afterState: $contact->getAttributes(),
        );
    }

    public function updated(Contact $contact): void
    {
        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $contact->organization_id,
            entityType: 'Contact',
            entityId: $contact->id,
            actingUserId: auth()->id(),
            action: 'updated',
            beforeState: $contact->getOriginal(),
            afterState: $contact->getAttributes(),
        );
    }

    public function deleted(Contact $contact): void
    {
        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $contact->organization_id,
            entityType: 'Contact',
            entityId: $contact->id,
            actingUserId: auth()->id(),
            action: 'deleted',
            beforeState: $contact->getAttributes(),
            afterState: null,
        );
    }
}
