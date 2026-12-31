<?php

namespace App\Http\Controllers;

use App\Models\TimelineTask;
use App\Services\WeddingReportBuilder;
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
            'proUrl' => route('planner.pro'),
        ]);
    }

    public function pdf(Request $request, WeddingReportBuilder $builder): Response
    {
        $wedding = $request->user()->currentWedding();

        abort_unless(
            $wedding?->isPro(),
            403,
            'Laporan PDF hanya tersedia untuk rencana pernikahan Premium.',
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
