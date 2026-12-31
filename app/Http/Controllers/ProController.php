<?php

namespace App\Http\Controllers;

use App\Models\ProOrder;
use App\Models\TimelineTask;
use App\Support\MidtransSettings;
use App\Support\ProReportSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProController extends Controller
{
    public function index(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $wedding = $request->user()->currentWedding();
        if (! $wedding) {
            return redirect()->route('onboarding');
        }

        $settings = ProReportSettings::current();
        $price = (int) $settings['price'];
        $whatsappUrl = '';

        if ($price > 0) {
            $message = sprintf(
                'Halo Admin, saya ingin mengaktifkan Paket Berbayar (Laporan Pernikahan PDF Premium) untuk rencana pernikahan %s & %s.',
                trim((string) $wedding->groom_name),
                trim((string) $wedding->bride_name),
            );
            $whatsappUrl = ProReportSettings::whatsappUrl($settings['whatsapp_number'], $message);
        }

        $paymentConfig = MidtransSettings::publicConfig();
        $pendingOrder = null;
        if (! $wedding->isPro()) {
            $pendingOrder = ProOrder::query()
                ->where('wedding_id', $wedding->id)
                ->where('status', ProOrder::STATUS_PENDING)
                ->where('mode', $paymentConfig['mode'])
                ->latest('created_at')
                ->first();
        }

        return Inertia::render('Planner/Pro/Index', [
            'activePage' => 'pro',
            'wedding' => [
                'bride_name' => $wedding->bride_name,
                'groom_name' => $wedding->groom_name,
            ],
            'navigation' => [
                'remaining_tasks' => TimelineTask::query()
                    ->where('wedding_id', $wedding->id)
                    ->where('status', '!=', 'done')
                    ->count(),
                'today' => now()->translatedFormat('j M Y'),
                'user_name' => $request->user()->name,
            ],
            'isPro' => $wedding->isPro(),
            'pricing' => [
                'price' => $price,
                'price_label' => ProReportSettings::priceLabel($price),
                'payment_instructions' => $settings['payment_instructions'],
                'whatsapp_url' => $whatsappUrl,
                'coming_soon' => $price <= 0,
            ],
            'payment' => [
                ...$paymentConfig,
                'order_url' => route('planner.pro.orders.store'),
                'check_url' => route('planner.pro.orders.check'),
                'cancel_url' => route('planner.pro.orders.cancel'),
                'pending_order' => $pendingOrder instanceof ProOrder ? [
                    'order_id' => $pendingOrder->order_id,
                    'amount' => $pendingOrder->amount,
                    'status' => $pendingOrder->status,
                ] : null,
            ],
        ]);
    }
}
