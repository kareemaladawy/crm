<?php

namespace App\Observers;

use App\Jobs\WriteAuditLogEntry;
use App\Models\Deal;
use App\Models\StageTransition;

class DealObserver
{
    public function created(Deal $deal): void
    {
        StageTransition::create([
            'deal_id' => $deal->id,
            'from_stage_id' => null,
            'to_stage_id' => $deal->stage_id,
            'acting_user_id' => auth()->id() ?? $deal->owner_id,
            'transitioned_at' => now(),
        ]);

        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $deal->organization_id,
            entityType: 'Deal',
            entityId: $deal->id,
            actingUserId: auth()->id(),
            action: 'created',
            beforeState: null,
            afterState: $deal->getAttributes(),
        );
    }

    public function updated(Deal $deal): void
    {
        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $deal->organization_id,
            entityType: 'Deal',
            entityId: $deal->id,
            actingUserId: auth()->id(),
            action: 'updated',
            beforeState: $deal->getOriginal(),
            afterState: $deal->getAttributes(),
        );
    }

    public function deleted(Deal $deal): void
    {
        if (! auth()->check()) {
            return;
        }

        WriteAuditLogEntry::dispatch(
            organizationId: $deal->organization_id,
            entityType: 'Deal',
            entityId: $deal->id,
            actingUserId: auth()->id(),
            action: 'deleted',
            beforeState: $deal->getAttributes(),
            afterState: null,
        );
    }
}
