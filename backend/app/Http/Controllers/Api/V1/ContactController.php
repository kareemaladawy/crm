<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Contact::query();

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate(
            perPage: 15,
            page: (int) $request->query('page', 1)
        );

        return response()->json([
            'data' => ContactResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $data = $request->validated();
        $confirmDuplicate = (bool) ($data['confirm_duplicate'] ?? false);
        unset($data['confirm_duplicate']);

        if (! $confirmDuplicate) {
            $existing = Contact::where('email', $data['email'])->first();

            if ($existing) {
                return response()->json([
                    'message' => 'A contact with this email already exists in your organization.',
                    'existing_contact_id' => $existing->id,
                ], 409);
            }
        }

        $contact = Contact::create([
            ...$data,
            'organization_id' => $request->user()->organization_id,
        ]);

        return (new ContactResource($contact))->response()->setStatusCode(201);
    }

    public function show(Contact $contact): ContactResource
    {
        return new ContactResource($contact);
    }

    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $contact->update($request->validated());

        return new ContactResource($contact);
    }

    public function destroy(Contact $contact): JsonResponse
    {
        $openDealIds = $contact->deals()->where('outcome', 'open')->pluck('deals.id');

        if ($openDealIds->isNotEmpty()) {
            return response()->json([
                'message' => 'This contact has one or more open deals and cannot be deleted.',
                'open_deal_ids' => $openDealIds->values(),
            ], 409);
        }

        $contact->delete();

        return response()->json(null, 204);
    }
}
