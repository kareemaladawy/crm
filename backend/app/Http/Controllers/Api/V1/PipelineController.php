<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PipelineBoardResource;
use App\Http\Resources\PipelineResource;
use App\Models\Pipeline;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PipelineController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PipelineResource::collection(Pipeline::with('stages')->get());
    }

    public function board(Pipeline $pipeline): PipelineBoardResource
    {
        $stages = $pipeline->stages;

        $openDeals = $pipeline->deals()->where('outcome', 'open')->get()->groupBy('stage_id');

        $stageEntries = $stages->map(function ($stage) use ($openDeals) {
            $deals = $openDeals->get($stage->id, collect());

            return [
                'stage' => $stage,
                'deal_count' => $deals->count(),
                'total_value' => (float) $deals->sum(fn ($deal) => (float) $deal->value),
                'deals' => $deals,
            ];
        });

        return new PipelineBoardResource([
            'pipeline_id' => $pipeline->id,
            'stages' => $stageEntries,
        ]);
    }
}
