<?php

namespace App\Http\Controllers;

use App\Models\ProOrder;
use App\Models\TimelineTask;
use App\Services\WeddingReportBuilder;
use App\Support\MidtransSettings;
use App\Support\ProReportSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReportController extends Controller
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
                'Halo Admin, saya ingin mengaktifkan Laporan Pernikahan PDF (Pro) untuk rencana pernikahan %s & %s.',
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

        return Inertia::render('Planner/Report/Index', [
            'activePage' => 'report',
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
            'pdfUrl' => route('planner.report.pdf'),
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

    public function pdf(Request $request, WeddingReportBuilder $builder): Response
    {
        $wedding = $request->user()->currentWedding();

        abort_unless(
            $wedding?->isPro(),
            403,
            'Laporan PDF hanya tersedia untuk rencana pernikahan Pro.',
        );

        $validated = $request->validate([
            'sections' => ['sometimes', 'array'],
            'sections.*' => ['string', Rule::in(WeddingReportBuilder::SECTIONS)],
            'guest_list' => ['sometimes', 'boolean'],
        ]);

        $sections = array_key_exists('sections', $validated)
            ? array_values(array_unique($validated['sections']))
            : WeddingReportBuilder::SECTIONS;
        $includeGuestList = (bool) ($validated['guest_list'] ?? false);

        $report = $builder->build($wedding, $sections, $includeGuestList);

        $pdf = Pdf::loadView('reports.wedding-pdf', $report)->setPaper('a4', 'portrait');
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(
            ($canvas->get_width() - 96) / 2,
            $canvas->get_height() - 26,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            8,
            [0.42, 0.45, 0.48],
        );

        $filename = 'laporan-pernikahan-'.now()->format('Y-m-d').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
