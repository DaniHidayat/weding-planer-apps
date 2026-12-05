<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWeddingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ! $this->user()->ownedWeddings()->exists()
            && ! $this->user()->currentWedding();
    }

    public function rules(): array
    {
        return [
            'groom_name' => ['required', 'string', 'max:120'],
            'bride_name' => ['required', 'string', 'max:120'],
            'wedding_date' => ['required', 'date', 'after_or_equal:today'],
            'venue_city_id' => ['required', 'uuid', 'exists:cities,id'],
            'total_budget' => ['required', 'integer', 'min:0'],
            'savings_target' => ['required', 'integer', 'min:0'],
            'timeline_start_date' => ['nullable', 'date', 'before_or_equal:wedding_date'],
        ];
    }
}
