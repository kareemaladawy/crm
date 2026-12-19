<?php

namespace App\Http\Resources;

use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Deal */
class DealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'value' => (float) $this->value,
            'currency' => $this->currency,
            'expected_close_date' => $this->expected_close_date->toDateString(),
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'outcome' => $this->outcome,
            'owner_id' => $this->owner_id,
            'contact_ids' => $this->contacts->pluck('id')->values(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
