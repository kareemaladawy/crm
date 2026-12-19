<?php

namespace App\Http\Resources;

use App\Models\StageTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StageTransition */
class StageTransitionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_stage_id' => $this->from_stage_id,
            'to_stage_id' => $this->to_stage_id,
            'acting_user_id' => $this->acting_user_id,
            'transitioned_at' => $this->transitioned_at,
        ];
    }
}
