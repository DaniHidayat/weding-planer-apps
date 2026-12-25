<?php

namespace App\Http\Controllers;

use App\Support\FirebaseConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $notifications = DB::table('push_notification_recipients')
            ->join('push_notifications', 'push_notifications.id', '=', 'push_notification_recipients.notification_id')
            ->where('push_notification_recipients.user_id', $userId)
            ->orderByDesc('push_notifications.created_at')
            ->limit(30)
            ->get([
                'push_notifications.id',
                'push_notifications.title',
                'push_notifications.body',
                'push_notifications.created_at',
                'push_notification_recipients.read_at',
            ])
            ->map(fn (object $row): array => [
                'id' => $row->id,
                'title' => $row->title,
                'body' => $row->body,
                'created_at_label' => Carbon::parse($row->created_at)->translatedFormat('j M Y, H:i'),
                'created_at_iso' => Carbon::parse($row->created_at)->toIso8601String(),
                'read' => $row->read_at !== null,
            ])
            ->values();

        $unreadCount = DB::table('push_notification_recipients')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'firebase' => FirebaseConfig::webConfig(),
        ]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $userId = $request->user()->id;

        DB::table('push_notification_recipients')
            ->where('user_id', $userId)
            ->where('notification_id', $notificationId)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json([
            'unread_count' => DB::table('push_notification_recipients')
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->count(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        DB::table('push_notification_recipients')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }

    public function registerFirebaseToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:1024'],
            'device_label' => ['nullable', 'string', 'max:255'],
        ]);

        $token = trim($validated['token']);
        $now = now();

        DB::table('user_push_tokens')->upsert(
            [[
                'user_id' => $request->user()->id,
                'token' => $token,
                'token_hash' => hash('sha256', $token),
                'device_label' => $validated['device_label'] ?? null,
                'last_used_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['token_hash'],
            [
                'user_id' => $request->user()->id,
                'token' => $token,
                'device_label' => $validated['device_label'] ?? null,
                'last_used_at' => $now,
                'updated_at' => $now,
            ],
        );

        return response()->json(['status' => 'ok']);
    }
}
