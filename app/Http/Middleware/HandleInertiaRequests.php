<?php

namespace App\Http\Middleware;

use App\Support\WeddingOrganizerContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function rootView(Request $request)
    {
        return $request->routeIs('home', 'wedding-organizer.success', 'legal.terms', 'legal.privacy')
            ? 'landing-app'
            : parent::rootView($request);
    }

    public function share(Request $request): array
    {
        $organizerContact = WeddingOrganizerContact::current();
        $organizerEmail = $organizerContact['ready']
            ? $organizerContact['email']
            : (string) config('mail.from.address', '');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only('id', 'name'),
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
            'subscription' => function () use ($request): array {
                $wedding = $request->user()?->currentWedding();

                return [
                    'isPremium' => $wedding?->isPro() ?? false,
                ];
            },
            'weddingHasMultipleMembers' => function () use ($request): bool {
                $wedding = $request->user()?->currentWedding();

                return $wedding !== null && $wedding->members()->count() >= 2;
            },
            'organizerContact' => [
                'ready' => $organizerContact['ready'],
                'email' => $organizerEmail,
                'whatsappUrl' => $organizerContact['whatsappUrl'],
            ],
            'adsense' => function (): array {
                $settings = DB::table('app_settings')
                    ->whereIn('key', [
                        'adsense_enabled',
                        'adsense_publisher_id',
                        'adsense_dashboard_slot_id',
                    ])
                    ->pluck('value', 'key');
                $publisherId = (string) $settings->get('adsense_publisher_id', '');
                $slotId = (string) $settings->get('adsense_dashboard_slot_id', '');

                return [
                    'enabled' => $settings->get('adsense_enabled') === '1' && $publisherId !== '' && $slotId !== '',
                    'publisher_id' => $publisherId,
                    'slot_id' => $slotId,
                ];
            },
        ];
    }
}
