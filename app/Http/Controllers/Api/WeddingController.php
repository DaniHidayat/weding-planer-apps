<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWeddingRequest;
use App\Http\Requests\UpdateWeddingRequest;
use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\RundownItem;
use App\Models\Wedding;
use App\Services\GiftTemplateApplicator;
use App\Services\TimelineGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class WeddingController extends Controller
{
    private const TIMELINE = [
        'Pertemuan keluarga', 'Pilih tanggal lamaran', 'Tetapkan anggaran lamaran',
        'Draf daftar tamu lamaran', 'Book vendor untuk lamaran', 'Persiapkan cincin dan kebaya lamaran',
        'Lamaran', 'Tentukan tanggal pernikahan', 'Daftar KUA', 'Buat daftar seserahan',
        'Susun anggaran pernikahan', 'Draf daftar tamu pernikahan', 'Riset dan pilih venue',
        'Book wedding organizer', 'Pilih vendor catering', 'Pilih dekorasi',
        'Pilih fotografer dan videografer', 'Tentukan konsep dan moodboard', 'Pesan busana akad',
        'Pesan busana resepsi', 'Finalisasi daftar seserahan', 'Pilih undangan', 'Pilih souvenir',
        'Tentukan menu catering', 'Jadwalkan prewedding', 'Meeting pertama dengan WO',
        'Pilih playlist acara', 'Finalisasi daftar tamu', 'Sebar undangan', 'Meeting kedua dengan WO',
        'Urus berkas KUA', 'Fitting busana pertama', 'Konfirmasi seluruh vendor',
        'Finalisasi rundown acara', 'Bayar termin vendor', 'Fitting busana final',
        'Konfirmasi jumlah catering', 'Siapkan cincin dan mahar', 'Briefing keluarga dan panitia',
        'Packing seserahan', 'Konfirmasi rundown dengan MC', 'Pelunasan vendor',
        'Istirahat dan persiapan diri', 'Hari pernikahan',
    ];

    private const DOCUMENTS = [
        'Pendaftaran KUA', 'Fotokopi KTP calon pengantin pria', 'Fotokopi KTP calon pengantin wanita',
        'Fotokopi Kartu Keluarga kedua calon pengantin', 'Fotokopi KTP orang tua kedua calon pengantin',
        'Surat keterangan sehat', 'Sertifikat vaksin tetanus', 'Surat pengantar nikah dari kelurahan',
        'Pas foto latar biru 2x3', 'Pas foto latar biru 3x4', 'Akta kelahiran kedua calon pengantin',
        'Ijazah terakhir kedua calon pengantin', 'Surat rekomendasi nikah (beda kecamatan)',
        'Formulir N1, N2, N4 dari kelurahan', 'Bukti imunisasi calon pengantin',
    ];

    private const PROPOSAL_RUN_DOWN = [
        'Pembukaan', 'Sambutan penyerahan calon mempelai pria', 'Sambutan penerimaan keluarga',
        'Perkenalan calon mempelai pria', 'Perkenalan calon mempelai wanita',
        'Perkenalan kedua keluarga', 'Penyampaian maksud lamaran', 'Jawaban keluarga',
        'Penyematan cincin', 'Doa bersama', 'Penutup dan ramah tamah',
    ];

    private const WEDDING_RUN_DOWN = [
        'Kedatangan keluarga', 'Persiapan calon pengantin', 'Pembukaan akad', 'Pembacaan ayat suci',
        'Khutbah nikah', 'Ijab kabul', 'Penandatanganan dokumen nikah', 'Doa akad',
        'Penyerahan mahar', 'Sungkeman', 'Foto keluarga inti', 'Persiapan resepsi',
        'Pembukaan resepsi', 'Prosesi masuk pengantin', 'Ucapan selamat keluarga',
        'Ramah tamah dan makan', 'Hiburan', 'Foto bersama tamu', 'Ucapan terima kasih',
        'Penutupan resepsi', 'Pengantaran pengantin', 'Pemeriksaan akhir barang dan vendor',
    ];

    public function show(): JsonResponse
    {
        $wedding = request()->user()->currentWedding();

        return response()->json(['data' => $wedding]);
    }

    public function store(
        StoreWeddingRequest $request,
        TimelineGenerator $timelineGenerator,
        GiftTemplateApplicator $giftTemplateApplicator,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();
        $scenario = isset($validated['budget_scenario_id'])
            ? DB::table('budget_scenarios')->where('id', $validated['budget_scenario_id'])->first()
            : null;
        $scenarioItems = $scenario
            ? DB::table('budget_scenario_items')->where('scenario_id', $scenario->id)->orderBy('sort_order')->get()
            : collect();

        if ($scenario && (int) $scenarioItems->sum('amount') !== (int) $scenario->amount) {
            return response()->json(['message' => 'Total template skenario tidak valid.'], 409);
        }

        $wedding = DB::transaction(function () use ($validated, $request, $timelineGenerator, $giftTemplateApplicator, $scenario, $scenarioItems): Wedding {
            unset($validated['budget_mode'], $validated['budget_scenario_id']);
            $wedding = Wedding::create([
                ...$validated,
                'total_budget' => $scenario ? (int) $scenario->amount : $validated['total_budget'],
                'timeline_start_date' => $validated['timeline_start_date'] ?? now()->toDateString(),
                'owner_id' => $request->user()->id,
            ]);
            $request->user()->weddings()->attach($wedding->id, ['role' => 'owner']);
            $timelineGenerator->generate($wedding, self::TIMELINE);
            $giftTemplateApplicator->apply($wedding);

            foreach ($scenarioItems as $item) {
                $isMahar = str_contains(mb_strtolower($item->label), 'mahar')
                    || str_contains(mb_strtolower($item->label), 'cincin');
                BudgetItem::withoutGlobalScopes()->forceCreate([
                    'wedding_id' => $wedding->id,
                    'event' => $isMahar ? 'akad' : 'resepsi',
                    'category' => $item->label,
                    'name' => $item->label,
                    'amount_due' => (int) $item->amount,
                ]);
            }

            foreach (self::DOCUMENTS as $index => $name) {
                AdminDocument::withoutGlobalScopes()->create([
                    'wedding_id' => $wedding->id,
                    'name' => $name,
                    'status' => 'todo',
                    'note' => $index === 0 ? 'Konfirmasi daftar persyaratan dengan KUA setempat.' : null,
                ]);
            }

            $this->createRundown($wedding, 'lamaran', self::PROPOSAL_RUN_DOWN);
            $this->createRundown($wedding, 'akad_resepsi', self::WEDDING_RUN_DOWN);

            return $wedding;
        });

        if ($request->hasSession()) {
            $request->session()->forget('registration_wedding_date');
        }

        if (! $request->expectsJson()) {
            return redirect()->route('dashboard')->with('status', 'Rencana pernikahan berhasil dibuat.');
        }

        return response()->json(['data' => $wedding->fresh()], 201);
    }

    public function update(UpdateWeddingRequest $request): JsonResponse
    {
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding, 404);
        $this->authorize('update', $wedding);
        $wedding->update($request->validated());

        return response()->json(['data' => $wedding->fresh()]);
    }

    private function createRundown(Wedding $wedding, string $event, array $titles): void
    {
        foreach ($titles as $order => $title) {
            RundownItem::withoutGlobalScopes()->create([
                'wedding_id' => $wedding->id,
                'event_type' => $event,
                'sort_order' => $order,
                'title' => $title,
                'highlights' => [],
                'is_done' => false,
            ]);
        }
    }
}
