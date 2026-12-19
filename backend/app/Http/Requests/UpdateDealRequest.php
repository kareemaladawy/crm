<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $orgId = $this->user()->organization_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'value' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'expected_close_date' => ['required', 'date'],
            'pipeline_id' => [
                'required',
                Rule::exists('pipelines', 'id')->where(fn ($q) => $q->where('organization_id', $orgId)),
            ],
            'stage_id' => [
                'required',
                Rule::exists('stages', 'id')->where(
                    fn ($q) => $q->whereIn('pipeline_id', fn ($sub) => $sub->select('id')
                        ->from('pipelines')
                        ->where('organization_id', $orgId))
                ),
            ],
            'owner_id' => [
                'sometimes',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('organization_id', $orgId)),
            ],
            'contact_ids' => ['required', 'array', 'min:1'],
            'contact_ids.*' => [
                Rule::exists('contacts', 'id')->where(fn ($q) => $q->where('organization_id', $orgId)),
            ],
        ];
    }
}
