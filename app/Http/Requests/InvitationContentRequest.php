<?php

namespace App\Http\Requests;

use App\Services\ContentSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InvitationContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $content = $this->input('content');

        if (! is_array($content)) {
            return;
        }

        $this->merge([
            'content' => app(ContentSanitizer::class)->sanitizeContent($content),
        ]);
    }

    public function rules(): array
    {
        $timezones = ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'];

        return [
            'content' => ['required', 'array'],
            'content.language' => ['sometimes', Rule::in(['id', 'en', 'ar'])],
            'content.religion' => ['sometimes', Rule::in(['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu', 'umum'])],

            'content.couple' => ['sometimes', 'array'],
            'content.couple.order' => ['sometimes', Rule::in(['bride_first', 'groom_first'])],
            'content.couple.show_parents' => ['sometimes', 'boolean'],
            'content.couple.groom' => ['sometimes', 'array'],
            'content.couple.groom.nickname' => ['sometimes', 'nullable', 'string', 'max:80'],
            'content.couple.groom.full_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.groom.child_order' => ['sometimes', 'nullable', 'string', 'max:60'],
            'content.couple.groom.father' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.groom.mother' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.groom.father_deceased' => ['sometimes', 'boolean'],
            'content.couple.groom.mother_deceased' => ['sometimes', 'boolean'],
            'content.couple.groom.photo_asset_id' => ['sometimes', 'nullable', 'uuid'],
            'content.couple.bride' => ['sometimes', 'array'],
            'content.couple.bride.nickname' => ['sometimes', 'nullable', 'string', 'max:80'],
            'content.couple.bride.full_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.bride.child_order' => ['sometimes', 'nullable', 'string', 'max:60'],
            'content.couple.bride.father' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.bride.mother' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.couple.bride.father_deceased' => ['sometimes', 'boolean'],
            'content.couple.bride.mother_deceased' => ['sometimes', 'boolean'],
            'content.couple.bride.photo_asset_id' => ['sometimes', 'nullable', 'uuid'],

            'content.opening' => ['sometimes', 'array'],
            'content.opening.greeting' => ['sometimes', 'nullable', 'string', 'max:160'],
            'content.opening.text' => ['sometimes', 'nullable', 'string', 'max:600'],
            'content.opening.quote' => ['sometimes', 'array'],
            'content.opening.quote.text' => ['sometimes', 'nullable', 'string', 'max:600'],
            'content.opening.quote.source' => ['sometimes', 'nullable', 'string', 'max:120'],

            'content.events' => ['sometimes', 'array', 'max:8'],
            'content.events.*' => ['array'],
            'content.events.*.key' => ['required_with:content.events', 'string', 'max:40'],
            'content.events.*.title' => ['required_with:content.events', 'string', 'max:100'],
            'content.events.*.date' => ['required_with:content.events', 'date_format:Y-m-d'],
            'content.events.*.start_time' => ['nullable', 'date_format:H:i'],
            'content.events.*.end_time' => ['nullable', 'date_format:H:i'],
            'content.events.*.timezone' => ['required_with:content.events', Rule::in($timezones)],
            'content.events.*.venue' => ['sometimes', 'nullable', 'string', 'max:120'],
            'content.events.*.address' => ['sometimes', 'nullable', 'string', 'max:300'],
            'content.events.*.map_url' => ['sometimes', 'nullable', 'url:https', 'max:2048'],
            'content.events.*.note' => ['sometimes', 'nullable', 'string', 'max:200'],
            'content.events.*.show_countdown' => ['sometimes', 'boolean'],

            'content.story' => ['sometimes', 'array', 'max:4'],
            'content.story.*' => ['array'],
            'content.story.*.date_label' => ['sometimes', 'nullable', 'string', 'max:40'],
            'content.story.*.title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'content.story.*.text' => ['sometimes', 'nullable', 'string', 'max:600'],
            'content.story.*.photo_asset_id' => ['sometimes', 'nullable', 'uuid'],

            'content.gallery_asset_ids' => ['sometimes', 'array', 'max:12'],
            'content.gallery_asset_ids.*' => ['uuid'],

            'content.gift' => ['sometimes', 'array'],
            'content.gift.enabled' => ['sometimes', 'boolean'],
            'content.gift.accounts' => ['sometimes', 'array', 'max:5'],
            'content.gift.accounts.*.bank' => ['required_with:content.gift.accounts', 'string', 'max:60'],
            'content.gift.accounts.*.number' => ['required_with:content.gift.accounts', 'regex:/^[0-9\-\s]{3,40}$/'],
            'content.gift.accounts.*.holder' => ['required_with:content.gift.accounts', 'string', 'max:120'],
            'content.gift.ewallets' => ['sometimes', 'array', 'max:5'],
            'content.gift.ewallets.*.name' => ['required_with:content.gift.ewallets', 'string', 'max:60'],
            'content.gift.ewallets.*.number' => ['required_with:content.gift.ewallets', 'regex:/^[0-9\-\s]{3,40}$/'],
            'content.gift.ewallets.*.holder' => ['required_with:content.gift.ewallets', 'string', 'max:120'],
            'content.gift.shipping_address' => ['sometimes', 'nullable', 'string', 'max:300'],

            'content.livestream_url' => ['sometimes', 'nullable', 'url:https', 'max:2048'],

            'content.closing' => ['sometimes', 'array'],
            'content.closing.text' => ['sometimes', 'nullable', 'string', 'max:600'],
            'content.closing.signature' => ['sometimes', 'nullable', 'string', 'max:160'],

            'content.rsvp' => ['sometimes', 'array'],
            'content.rsvp.enabled' => ['sometimes', 'boolean'],
            'content.rsvp.deadline' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'content.rsvp.max_pax_public' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'content.rsvp.ask_message' => ['sometimes', 'boolean'],

            'content.wishes' => ['sometimes', 'array'],
            'content.wishes.enabled' => ['sometimes', 'boolean'],
            'content.wishes.moderation' => ['sometimes', Rule::in(['after', 'before'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $events = $this->input('content.events');

            if (! is_array($events)) {
                return;
            }

            foreach ($events as $index => $event) {
                if (! is_array($event)) {
                    continue;
                }

                $start = $event['start_time'] ?? null;
                $end = $event['end_time'] ?? null;

                if (is_string($start) && is_string($end) && $start !== '' && $end !== '' && $end < $start) {
                    $validator->errors()->add(
                        "content.events.{$index}.end_time",
                        'Jam selesai harus setelah jam mulai.',
                    );
                }
            }
        });
    }
}
