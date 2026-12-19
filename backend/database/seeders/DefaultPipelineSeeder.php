<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Pipeline;

class DefaultPipelineSeeder
{
    /**
     * Default seeded stages per data-model.md Stage (FR-009), sort_order ascending.
     */
    private const DEFAULT_STAGES = [
        'New', 'Contacted', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost',
    ];

    public static function createFor(Organization $organization): Pipeline
    {
        $pipeline = $organization->pipelines()->create([
            'name' => 'Default Sales Pipeline',
        ]);

        foreach (self::DEFAULT_STAGES as $index => $name) {
            $pipeline->stages()->create([
                'name' => $name,
                'sort_order' => $index,
            ]);
        }

        return $pipeline;
    }
}
