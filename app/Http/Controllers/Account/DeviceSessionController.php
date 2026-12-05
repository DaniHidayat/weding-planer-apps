<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceSessionController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $sessions = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session): array => [
                'id' => $session->id,
                'ip' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_activity' => date(DATE_ATOM, (int) $session->last_activity),
                'current' => hash_equals($request->session()->getId(), $session->id),
            ]);

        if (! $request->expectsJson()) {
            return view('devices', ['sessions' => $sessions]);
        }

        return response()->json(['data' => $sessions, 'meta' => ['total' => $sessions->count()]]);
    }

    public function destroy(Request $request, string $sessionId): JsonResponse|RedirectResponse
    {
        abort_if(hash_equals($request->session()->getId(), $sessionId), 422, 'Gunakan tombol keluar untuk mencabut sesi ini.');

        $deleted = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', $sessionId)
            ->delete();

        abort_if($deleted === 0, 404);

        if (! $request->expectsJson()) {
            return redirect()->route('devices.index')->with('status', 'Sesi perangkat berhasil dicabut.');
        }

        return response()->json(['message' => 'Sesi perangkat berhasil dicabut.']);
    }
}
