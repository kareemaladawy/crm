<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealRequest;
use App\Http\Resources\DealDetailResource;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use App\Models\StageTransition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DealController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Deal::query();

        if ($outcome = $request->query('outcome')) {
            $query->where('outcome', $outcome);
        }

        if ($stageId = $request->query('stage_id')) {
            $query->where('stage_id', $stageId);
        }

        $paginator = $query->paginate(
            perPage: 15,
            page: (int) $request->query('page', 1)
        );

        return response()->json([
            'data' => DealResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function store(StoreDealRequest $request): JsonResponse
    {
        $data = $request->validated();
        $contactIds = $data['contact_ids'];
        unset($data['contact_ids']);

        $deal = Deal::create([
            ...$data,
            'organization_id' => $request->user()->organization_id,
            'owner_id' => $data['owner_id'] ?? $request->user()->id,
            'outcome' => 'open',
        ]);

        $deal->contacts()->attach($contactIds);

        return (new DealResource($deal))->response()->setStatusCode(201);
    }

    public function show(Deal $deal): DealDetailResource
    {
        return new DealDetailResource($deal);
    }

    public function update(UpdateDealRequest $request, Deal $deal): DealResource
    {
        $data = $request->validated();
        $contactIds = $data['contact_ids'];
        unset($data['contact_ids']);

        $deal->update($data);
        $deal->contacts()->sync($contactIds);

        return new DealResource($deal);
    }

    public function destroy(Deal $deal): JsonResponse
    {
        $deal->delete();

        return response()->json(null, 204);
    }

    public function outcome(Request $request, Deal $deal): DealResource
    {
        $validated = $request->validate([
            'outcome' => ['required', 'in:open,won,lost'],
            'confirm_reopen' => ['sometimes', 'boolean'],
        ]);

        $isReopen = in_array($deal->outcome, ['won', 'lost'], true) && $validated['outcome'] === 'open';

        if ($isReopen && ! ($validated['confirm_reopen'] ?? false)) {
            throw ValidationException::withMessages([
                'confirm_reopen' => 'Reopening a closed deal requires confirm_reopen=true.',
            ]);
        }

        $deal->update(['outcome' => $validated['outcome']]);

        return new DealResource($deal);
    }

    public function moveStage(Request $request, Deal $deal): DealResource
    {
        $validated = $request->validate([
            'stage_id' => ['required', 'integer'],
        ]);

        $targetStage = $deal->pipeline->stages()->find($validated['stage_id']);

        if (! $targetStage) {
            abort(404, 'Target stage does not belong to this deal\'s pipeline.');
        }

        $fromStageId = $deal->stage_id;

        $deal->update(['stage_id' => $targetStage->id]);

        StageTransition::create([
            'deal_id' => $deal->id,
            'from_stage_id' => $fromStageId,
            'to_stage_id' => $targetStage->id,
            'acting_user_id' => $request->user()->id,
            'transitioned_at' => now(),
        ]);

        return new DealResource($deal);
    }
}
