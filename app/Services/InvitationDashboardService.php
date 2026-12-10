<?php

namespace App\Services;

use App\Enums\InvitationRsvpStatusEnum;
use App\Enums\InvitationStatusEnum;
use App\Enums\InvitationWishStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationDailyStat;
use App\Models\InvitationRsvp;
use App\Models\InvitationWish;

class InvitationDashboardService
{
    /**
     * Summary used by the dashboard page.
     *
     * @return array<string, mixed>
     */
    public function invitationPayload(Invitation $invitation): array
    {
        $status = $this->status($invitation);

        return [
            'id' => $invitation->id,
            'slug' => $invitation->slug,
            'status' => $status->value,
            'status_label' => $status->label(),
            'template' => $invitation->template ? [
                'slug' => $invitation->template->slug,
                'name' => $invitation->template->name,
            ] : null,
            'public_url' => url('/u/'.rawurlencode($invitation->slug)),
            'share_url' => route('planner.invitation.share'),
            'preview_url' => route('planner.invitation.preview'),
            'edit_url' => route('planner.invitation.edit', ['step' => 'couple']),
            'can_publish' => app(InvitationEntitlements::class)->canPublish($invitation),
            'has_unpublished_changes' => $status === InvitationStatusEnum::Published
                && $invitation->published_at !== null
                && $invitation->updated_at !== null
                && $invitation->updated_at->gt($invitation->published_at),
            'published_at' => $invitation->published_at?->toIso8601String(),
            'updated_at' => $invitation->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Lightweight numbers for the dashboard. Guest-facing RSVP records are
     * counted with the guest row so the number matches the guest list.
     *
     * @return array<string, mixed>
     */
    public function stats(Invitation $invitation): array
    {
        $guestCounts = Guest::query()
            ->selectRaw('rsvp_status, COUNT(*) as total')
            ->groupBy('rsvp_status')
            ->pluck('total', 'rsvp_status');

        $publicCounts = InvitationRsvp::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->whereNull('guest_id')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalGuests = (int) Guest::query()->count();
        $confirmedGuests = (int) $guestCounts
            ->filter(fn ($total, $status): bool => $status !== null && $status !== '')
            ->sum(fn ($total): int => (int) $total);

        $rsvp = [
            'attending' => (int) ($guestCounts[InvitationRsvpStatusEnum::Attending->value] ?? 0)
                + (int) ($publicCounts[InvitationRsvpStatusEnum::Attending->value] ?? 0),
            'not_attending' => (int) ($guestCounts[InvitationRsvpStatusEnum::NotAttending->value] ?? 0)
                + (int) ($publicCounts[InvitationRsvpStatusEnum::NotAttending->value] ?? 0),
            'maybe' => (int) ($guestCounts[InvitationRsvpStatusEnum::Maybe->value] ?? 0)
                + (int) ($publicCounts[InvitationRsvpStatusEnum::Maybe->value] ?? 0),
            'pending' => max(0, $totalGuests - $confirmedGuests),
            'total_guests' => $totalGuests,
        ];

        $wishes = InvitationWish::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $visits = $this->visitSeries($invitation);

        return [
            'rsvp' => $rsvp,
            'wishes' => [
                'total' => (int) $wishes->sum(),
                'visible' => (int) ($wishes[InvitationWishStatusEnum::Visible->value] ?? 0),
                'pending' => (int) ($wishes[InvitationWishStatusEnum::Pending->value] ?? 0),
                'hidden' => (int) ($wishes[InvitationWishStatusEnum::Hidden->value] ?? 0),
            ],
            'visits' => [
                'total' => array_sum(array_column($visits, 'views')),
                'unique' => array_sum(array_column($visits, 'unique_views')),
                'days' => $visits,
            ],
        ];
    }

    /**
     * Latest wishes for the moderation panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function wishes(Invitation $invitation): array
    {
        return InvitationWish::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->latest('created_at')
            ->limit(40)
            ->get()
            ->map(fn (InvitationWish $wish): array => [
                'id' => $wish->id,
                'name' => $wish->name,
                'message' => $wish->message,
                'status' => $wish->status instanceof InvitationWishStatusEnum
                    ? $wish->status->value
                    : (string) $wish->status,
                'status_label' => $wish->status instanceof InvitationWishStatusEnum
                    ? $wish->status->label()
                    : (string) $wish->status,
                'created_at' => $wish->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    public function shareSummary(Invitation $invitation): array
    {
        $guests = Guest::query()->selectRaw(
            'COUNT(*) as total,
             COUNT(CASE WHEN invite_sent_at IS NOT NULL THEN 1 END) as sent,
             COUNT(CASE WHEN invite_sent_at IS NULL THEN 1 END) as unsent,
             COUNT(CASE WHEN phone IS NOT NULL AND phone <> \'\' THEN 1 END) as with_phone',
        )->first();

        return [
            'total' => (int) ($guests->total ?? 0),
            'sent' => (int) ($guests->sent ?? 0),
            'unsent' => (int) ($guests->unsent ?? 0),
            'with_phone' => (int) ($guests->with_phone ?? 0),
        ];
    }

    /**
     * @return array<int, array{date: string, label: string, views: int, unique_views: int}>
     */
    private function visitSeries(Invitation $invitation): array
    {
        $start = now()->subDays(13)->startOfDay();
        $rows = InvitationDailyStat::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->where('date', '>=', $start->toDateString())
            ->get()
            ->keyBy(fn (InvitationDailyStat $stat): string => $stat->date?->toDateString() ?? '');

        $series = [];

        for ($day = 0; $day < 14; $day++) {
            $date = $start->copy()->addDays($day);
            $key = $date->toDateString();
            $stat = $rows->get($key);

            $series[] = [
                'date' => $key,
                'label' => $date->translatedFormat('j M'),
                'views' => (int) ($stat->views ?? 0),
                'unique_views' => (int) ($stat->unique_views ?? 0),
            ];
        }

        return $series;
    }

    private function status(Invitation $invitation): InvitationStatusEnum
    {
        return $invitation->status instanceof InvitationStatusEnum
            ? $invitation->status
            : InvitationStatusEnum::tryFrom((string) $invitation->status) ?? InvitationStatusEnum::Draft;
    }
}
