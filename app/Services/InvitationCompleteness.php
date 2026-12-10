<?php

namespace App\Services;

use App\Enums\InvitationAssetKindEnum;
use App\Models\Invitation;

class InvitationCompleteness
{
    /**
     * Honest pre-publish summary: what is missing and which visible sections
     * still have no content. Publishing is not blocked by this data.
     *
     * @return array{ready: bool, missing: array<int, string>, warnings: array<int, string>, sections: array<int, array{key: string, label: string, visible: bool, filled: bool}>}
     */
    public function for(Invitation $invitation): array
    {
        $content = $invitation->content ?? [];
        $missing = [];
        $warnings = [];

        $bride = trim((string) ($content['couple']['bride']['nickname'] ?? ''));
        $groom = trim((string) ($content['couple']['groom']['nickname'] ?? ''));

        if ($bride === '' || $groom === '') {
            $missing[] = 'Nama panggilan kedua mempelai';
        }

        $events = is_array($content['events'] ?? null) ? $content['events'] : [];
        $primaryEvent = $events[0] ?? null;

        if (! is_array($primaryEvent)) {
            $missing[] = 'Tanggal dan lokasi acara';
        } else {
            if (trim((string) ($primaryEvent['date'] ?? '')) === '') {
                $missing[] = 'Tanggal acara';
            }

            $venue = trim((string) ($primaryEvent['venue'] ?? ''));
            $address = trim((string) ($primaryEvent['address'] ?? ''));

            if ($venue === '' && $address === '') {
                $missing[] = 'Lokasi acara';
            }
        }

        $hasCover = $invitation->assets()
            ->where('kind', InvitationAssetKindEnum::Cover->value)
            ->exists();

        if (! $hasCover) {
            $warnings[] = 'Belum ada foto sampul. Undangan tetap bisa terbit dengan latar bawaan template.';
        }

        $sections = collect($this->sectionConfig($invitation))
            ->map(fn (array $section): array => [
                'key' => (string) ($section['key'] ?? ''),
                'label' => $this->sectionLabels()[$section['key'] ?? ''] ?? ucfirst((string) ($section['key'] ?? '')),
                'visible' => (bool) ($section['visible'] ?? true),
                'filled' => $this->sectionFilled((string) ($section['key'] ?? ''), $content, $invitation),
            ])
            ->values();

        foreach ($sections as $section) {
            if ($section['visible'] && ! $section['filled']) {
                $warnings[] = "Bagian {$section['label']} tampil tetapi belum diisi.";
            }
        }

        return [
            'ready' => $missing === [],
            'missing' => array_values(array_unique($missing)),
            'warnings' => array_values(array_unique($warnings)),
            'sections' => $sections->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sectionConfig(Invitation $invitation): array
    {
        $config = $invitation->section_config;

        if (is_array($config) && $config !== []) {
            return array_values($config);
        }

        return [
            ['key' => 'cover', 'visible' => true],
            ['key' => 'opening', 'visible' => true],
            ['key' => 'couple', 'visible' => true],
            ['key' => 'events', 'visible' => true],
            ['key' => 'countdown', 'visible' => true],
            ['key' => 'story', 'visible' => true],
            ['key' => 'gallery', 'visible' => true],
            ['key' => 'gift', 'visible' => true],
            ['key' => 'rsvp', 'visible' => true],
            ['key' => 'wishes', 'visible' => true],
            ['key' => 'closing', 'visible' => true],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function sectionFilled(string $key, array $content, Invitation $invitation): bool
    {
        return match ($key) {
            'cover' => trim((string) ($content['couple']['bride']['nickname'] ?? '')) !== ''
                && trim((string) ($content['couple']['groom']['nickname'] ?? '')) !== '',
            'opening' => trim((string) ($content['opening']['greeting'] ?? '')) !== ''
                || trim((string) ($content['opening']['text'] ?? '')) !== '',
            'couple' => trim((string) ($content['couple']['bride']['full_name'] ?? '')) !== ''
                || trim((string) ($content['couple']['groom']['full_name'] ?? '')) !== '',
            'events' => is_array($content['events'] ?? null) && $content['events'] !== [],
            'countdown' => is_array($content['events'] ?? null)
                && collect($content['events'])->contains(fn ($event): bool => is_array($event) && trim((string) ($event['date'] ?? '')) !== ''),
            'story' => is_array($content['story'] ?? null) && $content['story'] !== [],
            'gallery' => (is_array($content['gallery_asset_ids'] ?? null) && $content['gallery_asset_ids'] !== [])
                || $invitation->assets()->where('kind', InvitationAssetKindEnum::Gallery->value)->exists(),
            'gift' => (bool) ($content['gift']['enabled'] ?? false)
                && ((is_array($content['gift']['accounts'] ?? null) && $content['gift']['accounts'] !== [])
                    || (is_array($content['gift']['ewallets'] ?? null) && $content['gift']['ewallets'] !== [])
                    || trim((string) ($content['gift']['shipping_address'] ?? '')) !== ''),
            'rsvp' => (bool) ($content['rsvp']['enabled'] ?? false),
            'wishes' => (bool) ($content['wishes']['enabled'] ?? false),
            'closing' => trim((string) ($content['closing']['text'] ?? '')) !== ''
                || trim((string) ($content['closing']['signature'] ?? '')) !== '',
            default => true,
        };
    }

    /**
     * @return array<string, string>
     */
    private function sectionLabels(): array
    {
        return [
            'cover' => 'Sampul',
            'opening' => 'Pembukaan',
            'couple' => 'Mempelai',
            'events' => 'Acara',
            'countdown' => 'Hitung mundur',
            'story' => 'Cerita',
            'gallery' => 'Galeri',
            'gift' => 'Hadiah',
            'rsvp' => 'RSVP',
            'wishes' => 'Ucapan',
            'closing' => 'Penutup',
        ];
    }
}
