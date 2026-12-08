<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWeddingRequest;
use App\Http\Requests\WeddingResourceRequest;
use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\Guest;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\Vendor;
use App\Models\VendorCatalog;
use App\Models\Wedding;
use App\Services\TimelineGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PlannerResourceController extends Controller
{
    private const MODELS = [
        'timeline-tasks' => TimelineTask::class,
        'budget-items' => BudgetItem::class,
        'savings-entries' => SavingsEntry::class,
        'gift-items' => GiftItem::class,
        'admin-documents' => AdminDocument::class,
        'vendors' => Vendor::class,
        'guests' => Guest::class,
        'rundown-items' => RundownItem::class,
        'playlist-songs' => PlaylistSong::class,
    ];

    private const PAGES = [
        'timeline-tasks' => 'timeline',
        'budget-items' => 'budget',
        'savings-entries' => 'savings',
        'gift-items' => 'gifts',
        'admin-documents' => 'documents',
        'vendors' => 'vendors',
        'guests' => 'guests',
        'rundown-items' => 'rundown',
        'playlist-songs' => 'playlist',
    ];

    public function store(WeddingResourceRequest $request, string $resource): RedirectResponse
    {
        $class = $this->modelClass($resource);
        $validated = $request->validated();
        if ($resource === 'playlist-songs' && ! array_key_exists('sort_order', $validated)) {
            $maxOrder = PlaylistSong::query()
                ->where('moment', $validated['moment'])
                ->max('sort_order');
            $validated['sort_order'] = $maxOrder === null ? 0 : (int) $maxOrder + 1;
        }
        $class::create($validated);

        return $this->backTo($resource, 'Data berhasil ditambahkan.');
    }

    public function update(WeddingResourceRequest $request, string $resource, string $id): RedirectResponse
    {
        $this->find($resource, $id)->fill($request->validated())->save();

        return $this->backTo($resource, 'Perubahan berhasil disimpan.');
    }

    public function destroy(string $resource, string $id): RedirectResponse
    {
        $this->find($resource, $id)->delete();

        return $this->backTo($resource, 'Data berhasil dihapus.');
    }

    public function addPayment(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:dp,lunas,termin'],
            'amount' => ['required', 'integer', 'min:1000'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:10000'],
            'allow_overpay' => ['sometimes', 'boolean'],
        ]);
        $item = BudgetItem::query()->findOrFail($id);
        $remaining = (int) $item->amount_due - (int) $item->payments()->sum('amount');

        if ($validated['amount'] > $remaining && ! ($validated['allow_overpay'] ?? false)) {
            return back()
                ->withErrors(['amount' => 'Nominal melebihi sisa tagihan. Centang konfirmasi pembayaran lebih.'])
                ->withInput();
        }

        $item->payments()->create($validated);

        return redirect()
            ->route('planner.budget', request()->only(['event', 'q']))
            ->with('status', 'Pembayaran berhasil dicatat.');
    }

    public function addRecommendedVendor(Request $request, string $vendorCatalogId): RedirectResponse
    {
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('update', $wedding);

        $catalogVendor = VendorCatalog::query()
            ->with('category')
            ->where('is_active', true)
            ->where('status', 'published')
            ->findOrFail($vendorCatalogId);
        $alreadyAdded = Vendor::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($catalogVendor->name)])
            ->whereRaw('LOWER(category) = ?', [mb_strtolower($catalogVendor->category->name)])
            ->exists();

        if ($alreadyAdded) {
            return redirect()->route('planner.vendors', [
                'tab' => 'mine',
                'city_id' => $catalogVendor->city_id,
            ])->with('status', 'Vendor ini sudah ada di daftar kamu.');
        }

        Vendor::query()->create([
            'category' => $catalogVendor->category->name,
            'name' => $catalogVendor->name,
            'phone' => $catalogVendor->phone,
            'pic' => $catalogVendor->pic,
            'website_url' => $catalogVendor->website_url,
            'status' => 'candidate',
            'note' => $catalogVendor->note ?: $catalogVendor->description,
        ]);

        return redirect()->route('planner.vendors', [
            'tab' => 'mine',
            'city_id' => $catalogVendor->city_id,
        ])->with('status', 'Vendor rekomendasi berhasil ditambahkan ke daftar.');
    }

    public function updateWedding(UpdateWeddingRequest $request): RedirectResponse
    {
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('update', $wedding);
        $previousWeddingDate = $wedding->wedding_date?->toDateString();
        $validated = $request->validated();
        $wedding->update($validated);

        $redirect = redirect()->route('dashboard')->with('status', 'Detail pernikahan berhasil diperbarui.');
        $dateChanged = array_key_exists('wedding_date', $validated)
            && $previousWeddingDate !== $wedding->wedding_date?->toDateString();
        $hasUnfinishedTasks = TimelineTask::query()
            ->where('wedding_id', $wedding->id)
            ->where('status', '!=', 'done')
            ->exists();

        if ($dateChanged && $wedding->wedding_date && $hasUnfinishedTasks) {
            $redirect->with('timeline_reschedule_available', true);
        }

        return $redirect;
    }

    public function rescheduleTimeline(Request $request, TimelineGenerator $timelineGenerator): RedirectResponse
    {
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('update', $wedding);

        $rescheduledCount = $timelineGenerator->rescheduleUnfinished($wedding);
        $message = $rescheduledCount > 0
            ? "{$rescheduledCount} tugas yang belum selesai dijadwalkan ulang. Tugas yang selesai tidak diubah."
            : 'Tidak ada tugas yang perlu dijadwalkan ulang.';

        return redirect()->route('planner.timeline')->with('status', $message);
    }

    private function modelClass(string $resource): string
    {
        abort_unless(isset(self::MODELS[$resource]), 404);

        return self::MODELS[$resource];
    }

    private function find(string $resource, string $id): Model
    {
        $class = $this->modelClass($resource);

        return $class::query()->findOrFail($id);
    }

    private function backTo(string $resource, string $message): RedirectResponse
    {
        abort_unless(isset(self::PAGES[$resource]), 404);

        $query = array_intersect_key(
            request()->query(),
            array_flip(['view', 'status', 'week', 'start_date', 'q', 'event', 'mode', 'tab', 'category', 'city_id']),
        );

        return redirect()->route('planner.'.self::PAGES[$resource], $query)->with('status', $message);
    }
}
