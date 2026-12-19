<?php

namespace App\Http\Resources;

use App\Models\Deal;
use Illuminate\Http\Request;

/** @mixin Deal */
class DealDetailResource extends DealResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'stage_transitions' => StageTransitionResource::collection($this->stageTransitions),
        ];
    }
}
