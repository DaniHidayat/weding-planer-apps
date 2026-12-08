<?php

namespace App\Services;

use App\Models\GiftItem;
use App\Models\GiftItemTemplate;
use App\Models\Wedding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftTemplateApplicator
{
    public function apply(Wedding $wedding): bool
    {
        return DB::transaction(function () use ($wedding): bool {
            $wedding = Wedding::query()->lockForUpdate()->findOrFail($wedding->id);

            if ($wedding->gift_template_applied_at) {
                return false;
            }

            if (GiftItem::withoutGlobalScopes()->where('wedding_id', $wedding->id)->exists()) {
                $wedding->update(['gift_template_applied_at' => now()]);

                return false;
            }

            $templates = GiftItemTemplate::query()->orderBy('sort_order')->get();
            abort_if($templates->isEmpty(), 503, 'Master data template seserahan belum tersedia. Jalankan seeder template seserahan.');

            $now = now();
            GiftItem::withoutGlobalScopes()->insert($templates->map(fn (GiftItemTemplate $template): array => [
                'id' => (string) Str::uuid(),
                'wedding_id' => $wedding->id,
                'name' => $template->name,
                'purchase_url' => $template->purchaseLinks()[0] ?? null,
                'purchase_urls' => json_encode($template->purchaseLinks(), JSON_THROW_ON_ERROR),
                'price' => (int) $template->price,
                'category' => $template->category,
                'status' => 'todo',
                'note' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());

            $wedding->update(['gift_template_applied_at' => $now]);

            return true;
        });
    }
}
