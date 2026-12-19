<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PipelineBoardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'pipeline_id' => $this->resource['pipeline_id'],
            'stages' => collect($this->resource['stages'])->map(fn ($entry) => [
                'stage' => new StageResource($entry['stage']),
                'deal_count' => $entry['deal_count'],
                'total_value' => $entry['total_value'],
                'deals' => $entry['deals']->map(fn ($deal) => [
                    'id' => $deal->id,
                    'name' => $deal->name,
                    'value' => (float) $deal->value,
                    'currency' => $deal->currency,
                    'owner_id' => $deal->owner_id,
                ])->values(),
            ])->values(),
        ];
    }
}
