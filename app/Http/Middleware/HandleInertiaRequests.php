<?php

namespace App\Http\Middleware;

use App\Support\WeddingOrganizerContact;
use Illuminate\Http\Request;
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
            'weddingHasMultipleMembers' => function () use ($request): bool {
                $wedding = $request->user()?->currentWedding();

                return $wedding !== null && $wedding->members()->count() >= 2;
            },
            'organizerContact' => [
                'ready' => $organizerContact['ready'],
                'email' => $organizerEmail,
                'whatsappUrl' => $organizerContact['whatsappUrl'],
            ],
        ];
    }
}
