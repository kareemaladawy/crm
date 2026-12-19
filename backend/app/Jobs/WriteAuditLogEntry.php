<?php

namespace App\Jobs;

use App\Models\AuditLogEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class WriteAuditLogEntry implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $organizationId,
        public readonly string $entityType,
        public readonly int $entityId,
        public readonly int $actingUserId,
        public readonly string $action,
        public readonly ?array $beforeState,
        public readonly ?array $afterState,
    ) {
        // Dispatched on the default queue connection, which research.md sets to
        // Redis in every environment except testing (sync), keeping writes off
        // the request path without hardcoding a connection tests can't reach.
    }

    public function handle(): void
    {
        AuditLogEntry::withoutGlobalScopes()->create([
            'organization_id' => $this->organizationId,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'acting_user_id' => $this->actingUserId,
            'action' => $this->action,
            'before_state' => $this->beforeState,
            'after_state' => $this->afterState,
        ]);
    }
}
