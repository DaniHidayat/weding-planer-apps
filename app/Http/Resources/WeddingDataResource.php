<?php

namespace App\Http\Resources;

use App\Models\BudgetItem;
use App\Models\GiftItem;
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

        if ($this->resource instanceof GiftItem) {
            $data['purchase_urls'] = $this->purchaseLinks();
        }

        return $data;
    }
}
