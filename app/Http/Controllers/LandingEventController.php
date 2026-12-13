<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LandingEventController extends Controller
{
    /**
     * Event yang boleh dicatat dari halaman publik.
     *
     * @var list<string>
     */
    private const ALLOWED_EVENTS = [
        'register_click',
    ];

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_EVENTS)],
            'label' => ['nullable', 'string', 'max:40'],
        ]);

        $visitorId = $request->cookie('bn_visitor_id');
        if (! is_string($visitorId) || ! Str::isUuid($visitorId)) {
            $visitorId = hash('sha256', (string) $request->ip().'|'.(string) $request->userAgent());
        }

        $label = trim((string) ($validated['label'] ?? ''));

        DB::table('landing_events')->insert([
            'name' => $validated['name'],
            'label' => $label !== '' ? Str::limit($label, 40, '') : null,
            'visitor_hash' => hash_hmac('sha256', $visitorId, (string) config('app.key')),
            'created_at' => now(),
        ]);

        return response()->noContent();
    }
}
