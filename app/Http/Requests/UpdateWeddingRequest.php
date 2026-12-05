<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWeddingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->currentWedding() !== null;
    }

    public function rules(): array
    {
        return [
            'groom_name' => ['sometimes', 'required', 'string', 'max:120'],
            'bride_name' => ['sometimes', 'required', 'string', 'max:120'],
            'wedding_date' => ['sometimes', 'nullable', 'date'],
            'venue_city_id' => ['sometimes', 'required', 'uuid', 'exists:cities,id'],
            'total_budget' => ['sometimes', 'integer', 'min:0'],
            'savings_target' => ['sometimes', 'integer', 'min:0'],
            'timeline_start_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:wedding_date'],
        ];
    }
}
