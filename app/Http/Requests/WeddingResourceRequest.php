<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WeddingResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('resource') !== 'gift-items') {
            return;
        }

        $links = $this->input('purchase_urls');
        if (is_array($links)) {
            $links = array_values(array_filter(
                array_map(static fn ($url) => is_string($url) ? trim($url) : $url, $links),
                static fn ($url): bool => $url !== null && $url !== '',
            ));
            $this->merge([
                'purchase_urls' => $links,
                'purchase_url' => $links[0] ?? null,
            ]);

            return;
        }

        if ($this->exists('purchase_url')) {
            $url = $this->input('purchase_url');
            $url = is_string($url) ? trim($url) : $url;
            $this->merge([
                'purchase_urls' => is_string($url) && $url !== '' ? [$url] : [],
                'purchase_url' => is_string($url) && $url !== '' ? $url : null,
            ]);
        }
    }

    public function rules(): array
    {
        $status = ['todo', 'in_progress', 'done'];
        $resource = $this->route('resource');
        $weddingId = $this->user()?->currentWedding()?->id;
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return match ($resource) {
            'timeline-tasks' => [
                'title' => [$required, 'string', 'max:255'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'status' => ['sometimes', Rule::in($status)],
                'assignee' => ['nullable', Rule::in(['groom', 'bride', 'family', 'other'])],
                'notes' => ['nullable', 'string', 'max:10000'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
            ],
            'budget-items' => [
                'name' => [$required, 'string', 'max:255'],
                'category' => [$required, 'string', 'max:80'],
                'event' => [$required, Rule::in(['lamaran', 'akad', 'resepsi'])],
                'amount_due' => [$required, 'integer', 'min:0'],
                'due_date' => ['nullable', 'date'],
                'vendor_id' => [
                    'nullable',
                    'uuid',
                    Rule::exists('vendors', 'id')->where('wedding_id', $weddingId),
                ],
            ],
            'savings-entries' => [
                'owner_side' => [$required, Rule::in(['groom', 'bride'])],
                'month' => [$required, 'date_format:Y-m-d'],
                'amount' => [$required, 'integer', 'min:1000'],
            ],
            'gift-items' => [
                'name' => [$required, 'string', 'max:255'],
                'purchase_url' => ['nullable', 'url:http,https', 'max:2048'],
                'purchase_urls' => ['sometimes', 'array', 'max:10'],
                'purchase_urls.*' => ['nullable', 'url:http,https', 'max:2048'],
                'price' => ['sometimes', 'integer', 'min:0'],
                'category' => [$required, 'string', 'max:80'],
                'status' => ['sometimes', Rule::in($status)],
                'note' => ['nullable', 'string', 'max:10000'],
            ],
            'admin-documents' => [
                'name' => [$required, 'string', 'max:255'],
                'status' => ['sometimes', Rule::in($status)],
                'amount' => ['nullable', 'integer', 'min:0'],
                'note' => ['nullable', 'string', 'max:10000'],
            ],
            'vendors' => [
                'category' => [$required, 'string', 'max:60'],
                'name' => [$required, 'string', 'max:255'],
                'phone' => ['nullable', 'regex:/^\+?[0-9\s()-]{8,20}$/'],
                'pic' => ['nullable', 'string', 'max:255'],
                'website_url' => ['nullable', 'url:http,https', 'max:2048'],
                'status' => ['sometimes', Rule::in(['candidate', 'negotiation', 'fix'])],
                'note' => ['nullable', 'string', 'max:10000'],
            ],
            'guests' => [
                'name' => [$required, 'string', 'max:255'],
                'side' => [$required, Rule::in(['groom', 'bride'])],
                'category' => [$required, Rule::in(['teman', 'kolega', 'keluarga', 'tetangga', 'teman_orang_tua', 'vip'])],
                'phone' => ['nullable', 'string', 'max:24'],
                'pax' => [$required, 'integer', 'min:1', 'max:1000'],
                'rsvp_status' => ['nullable', Rule::in(['pending', 'confirmed', 'declined'])],
                'note' => ['nullable', 'string', 'max:10000'],
            ],
            'rundown-items' => [
                'event_type' => [$required, Rule::in(['lamaran', 'akad_resepsi'])],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'start_time' => ['nullable', 'date_format:H:i'],
                'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
                'title' => [$required, 'string', 'max:255'],
                'pic' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:10000'],
                'highlights' => ['nullable', 'array'],
                'highlights.*' => ['string', 'max:500'],
                'is_done' => ['sometimes', 'boolean'],
            ],
            'playlist-songs' => [
                'title' => [$required, 'string', 'max:255'],
                'artist' => [$required, 'string', 'max:255'],
                'moment' => [$required, Rule::in(['akad', 'masuk', 'makan', 'penutup'])],
                'url' => ['nullable', 'url:http,https', 'max:2048'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
            ],
            default => [],
        };
    }
}
