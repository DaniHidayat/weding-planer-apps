<?php

namespace App\Http\Resources;

use App\Models\BudgetItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WeddingDataResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        if ($this->resource instanceof BudgetItem) {
            $paid = (int) $this->payments->sum('amount');
            $data['payments'] = $this->payments;
            $data['total_paid'] = $paid;
            $data['remaining'] = (int) $this->amount_due - $paid;
        }

        return $data;
    }
}
