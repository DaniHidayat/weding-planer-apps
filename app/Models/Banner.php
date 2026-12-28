<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'advertiser_name',
        'description',
        'image_path',
        'target_url',
        'sort_order',
        'starts_at',
        'ends_at',
        'target_city_id',
        'is_active',
        'is_ad',
    ];

    protected $attributes = [
        'sort_order' => 1,
        'is_active' => true,
        'is_ad' => false,
        'impressions' => 0,
        'clicks' => 0,
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
            'is_ad' => 'boolean',
            'impressions' => 'integer',
            'clicks' => 'integer',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'target_city_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? Storage::disk(config('filesystems.banner_image_disk'))->url($this->image_path)
            : null;
    }

    /**
     * Hanya banner aktif yang sudah masuk jadwal dan belum berakhir.
     */
    public function scopeLive(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $banners) => $banners
                ->whereNull('starts_at')
                ->orWhereDate('starts_at', '<=', $today))
            ->where(fn (Builder $banners) => $banners
                ->whereNull('ends_at')
                ->orWhereDate('ends_at', '>=', $today));
    }

    /**
     * Banner tanpa target kota tampil di semua kota; banner dengan target kota
     * hanya tampil untuk pasangan yang venue-nya berada di kota tersebut.
     */
    public function scopeForCity(Builder $query, ?string $cityId): Builder
    {
        return $query->where(function (Builder $banners) use ($cityId): void {
            $banners->whereNull('target_city_id');

            if ($cityId) {
                $banners->orWhere('target_city_id', $cityId);
            }
        });
    }
}
