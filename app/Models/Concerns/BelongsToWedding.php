<?php

namespace App\Models\Concerns;

use App\Models\Wedding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToWedding
{
    protected static function bootBelongsToWedding(): void
    {
        static::addGlobalScope('wedding', function (Builder $builder): void {
            $weddingId = Auth::user()?->currentWedding()?->id;

            if ($weddingId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('wedding_id'),
                $weddingId,
            );
        });

        static::creating(function ($model): void {
            $weddingId = Auth::user()?->currentWedding()?->id;

            if ($weddingId !== null) {
                $model->wedding_id = $weddingId;
            }
        });
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }
}
