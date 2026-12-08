<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VendorCatalog extends Model
{
    use HasUuids;

    protected $table = 'vendor_catalog';

    protected $fillable = [
        'city_id',
        'vendor_category_id',
        'name',
        'tagline',
        'description',
        'address',
        'price_min',
        'price_max',
        'price_unit',
        'phone',
        'whatsapp',
        'email',
        'pic',
        'instagram',
        'image_path',
        'website_url',
        'video_url',
        'note',
        'attributes',
        'is_verified',
        'is_featured',
        'is_active',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'is_featured' => 'boolean',
            'price_min' => 'integer',
            'price_max' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VendorCatalog $vendor): void {
            if (! $vendor->getAttribute('status')) {
                $vendor->setAttribute('status', $vendor->getAttribute('is_active') === false ? 'draft' : 'published');
            }

            $vendor->setAttribute('is_active', $vendor->getAttribute('status') === 'published');
        });

        static::updating(function (VendorCatalog $vendor): void {
            if ($vendor->isDirty('status')) {
                $vendor->setAttribute('is_active', $vendor->getAttribute('status') === 'published');
            } elseif ($vendor->isDirty('is_active')) {
                $vendor->setAttribute('status', $vendor->getAttribute('is_active') ? 'published' : 'draft');
            }
        });
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VendorCategory::class, 'vendor_category_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? Storage::disk(config('filesystems.vendor_image_disk'))->url($this->image_path)
            : null;
    }

    public function categoryAttributes(): array
    {
        return $this->getAttribute('attributes') ?? [];
    }

    public function cardDetails(): array
    {
        $attributes = $this->categoryAttributes();

        return collect($this->category?->field_schema ?? [])
            ->filter(fn (array $field): bool => ($field['show_in_card'] ?? false) && $this->hasAttributeValue($attributes[$field['key']] ?? null))
            ->take(3)
            ->map(fn (array $field): array => [
                'label' => $field['label'],
                'value' => $this->formatAttributeValue($attributes[$field['key']], $field),
            ])
            ->values()
            ->all();
    }

    private function hasAttributeValue(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== [];
    }

    private function formatAttributeValue(mixed $value, array $field): string
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if ($field['type'] === 'currency' && is_numeric($value)) {
            $formatted = 'Rp'.number_format((float) $value, 0, ',', '.');
            if (! empty($field['unit'])) {
                $formatted .= ' / '.$field['unit'];
            }

            return $formatted;
        }

        if (is_array($value)) {
            if (isset($value['min']) || isset($value['max'])) {
                $formatted = collect([$value['min'] ?? null, $value['max'] ?? null])
                    ->filter(fn ($item): bool => $item !== null && $item !== '')
                    ->implode('–');
            } else {
                $formatted = collect($value)->filter(fn ($item): bool => is_scalar($item) && $item !== '')->implode(' · ');
            }
        } else {
            $formatted = (string) $value;
        }

        if (! empty($field['unit']) && $formatted !== '') {
            $formatted .= ' '.$field['unit'];
        }

        return $formatted;
    }
}
