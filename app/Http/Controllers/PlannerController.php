<?php

namespace App\Http\Controllers;

use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\City;
use App\Models\GiftItem;
use App\Models\Guest;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\Vendor;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlannerController extends Controller
{
    private const PAGES = [
        'dashboard' => ['title' => 'Dashboard', 'resource' => null],
        'timeline' => ['title' => 'Timeline', 'resource' => 'timeline-tasks'],
        'scenarios' => ['title' => 'Skenario budget', 'resource' => null],
        'budget' => ['title' => 'Anggaran', 'resource' => 'budget-items'],
        'savings' => ['title' => 'Target tabungan', 'resource' => 'savings-entries'],
        'gifts' => ['title' => 'List seserahan', 'resource' => 'gift-items'],
        'documents' => ['title' => 'Administrasi', 'resource' => 'admin-documents'],
        'vendors' => ['title' => 'Kontak vendor', 'resource' => 'vendors'],
        'guests' => ['title' => 'Daftar tamu', 'resource' => 'guests'],
        'rundown' => ['title' => 'Rundown acara', 'resource' => 'rundown-items'],
        'playlist' => ['title' => 'Playlist pernikahan', 'resource' => 'playlist-songs'],
    ];

    public function show(Request $request, string $page = 'dashboard')
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        abort_unless(isset(self::PAGES[$page]), 404);

        if ($page === 'timeline') {
            $request->validate([
                'view' => ['sometimes', 'in:list,gantt'],
                'status' => ['sometimes', 'in:all,todo,in_progress,done'],
                'week' => ['sometimes', 'integer', 'between:1,520'],
                'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
                'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            ]);
        }
        if ($page === 'vendors') {
            $request->validate([
                'tab' => ['sometimes', 'in:recommendations,mine'],
                'category' => ['sometimes', 'nullable', 'uuid', 'exists:vendor_categories,id'],
                'city_id' => ['sometimes', 'nullable', 'uuid', 'exists:cities,id'],
            ]);
        }

        $wedding = $request->user()->currentWedding();
        if (! $wedding) {
            return redirect()->route('onboarding');
        }

        $pageInfo = self::PAGES[$page];
        $items = $pageInfo['resource']
            ? $this->itemsFor($pageInfo['resource'])
            : collect();
        $timelineSearch = $page === 'timeline' ? trim((string) $request->query('q', '')) : '';
        $matchingItems = $items;

        if ($timelineSearch !== '') {
            $matchingItems = $items->filter(
                fn (TimelineTask $task): bool => mb_stripos($task->title.' '.($task->notes ?? ''), $timelineSearch) !== false,
            )->values();
        }

        $budgetItems = BudgetItem::query()->with(['payments', 'vendor'])->get();
        $metrics = $this->metrics($wedding, $budgetItems);
        $cities = City::query()->orderBy('name')->get();
        $recommendationCityId = $page === 'vendors'
            ? $request->query('city_id', $wedding->venue_city_id)
            : null;
        $recommendationCity = $recommendationCityId
            ? $cities->firstWhere('id', (string) $recommendationCityId)
            : null;
        $scenarios = DB::table('budget_scenarios')->orderBy('amount')->get();
        $scenarioItems = DB::table('budget_scenario_items')
            ->whereIn('scenario_id', $scenarios->pluck('id'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('scenario_id');
        $scenarios = $scenarios->map(
            fn (object $scenario): array => [
                'id' => $scenario->id,
                'name' => $scenario->name,
                'amount' => (int) $scenario->amount,
                'items' => $scenarioItems->get($scenario->id, collect()),
            ],
        );

        return view("planner.pages.{$page}", [
            'page' => $page,
            'vendorTab' => $page === 'vendors' ? $request->query('tab', 'recommendations') : null,
            'recommendationCity' => $recommendationCity,
            'recommendationCityId' => $recommendationCityId,
            'pageTitle' => $pageInfo['title'],
            'wedding' => $wedding,
            'items' => $items,
            'matchingItems' => $matchingItems,
            'timelineSearch' => $timelineSearch,
            'scenarios' => $scenarios,
            'metrics' => $metrics,
            'donationUrl' => $page === 'dashboard'
                ? (DB::table('app_settings')->where('key', 'donation_url')->value('value') ?? config('donation.url'))
                : null,
            'forms' => $this->forms(),
            'vendors' => Vendor::query()->orderBy('name')->get(),
            'recommendedVendors' => $page === 'vendors'
                && $recommendationCity
                ? VendorCatalog::query()
                    ->with(['category', 'city'])
                    ->where('city_id', $recommendationCity->id)
                    ->where('is_active', true)
                    ->where('status', 'published')
                    ->when($request->query('category'), fn ($query, $categoryId) => $query->where('vendor_category_id', $categoryId))
                    ->orderByDesc('is_featured')
                    ->orderByDesc('is_verified')
                    ->orderBy('name')
                    ->get()
                : collect(),
            'vendorCategories' => VendorCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'cities' => $cities,
            'timelineTasks' => TimelineTask::query()->orderBy('end_date')->get(),
            'budgetItems' => $budgetItems,
        ]);
    }

    private function itemsFor(string $resource)
    {
        $models = [
            'timeline-tasks' => [TimelineTask::class, 'sort_order'],
            'budget-items' => [BudgetItem::class, 'event'],
            'savings-entries' => [SavingsEntry::class, 'month'],
            'gift-items' => [GiftItem::class, 'category'],
            'admin-documents' => [AdminDocument::class, 'id'],
            'vendors' => [Vendor::class, 'name'],
            'guests' => [Guest::class, 'name'],
            'rundown-items' => [RundownItem::class, 'sort_order'],
            'playlist-songs' => [PlaylistSong::class, 'sort_order'],
        ];
        abort_unless(isset($models[$resource]), 404);
        [$class, $column] = $models[$resource];
        $query = $class::query()->orderBy($column);

        if ($resource === 'budget-items') {
            $query->with(['payments', 'vendor']);
        }

        if ($resource === 'rundown-items') {
            $query->orderBy('start_time');
        }

        return $query->get();
    }

    private function metrics(Model $wedding, $budgetItems): array
    {
        $paid = (int) $budgetItems->sum(fn (BudgetItem $item): int => (int) $item->payments->sum('amount'));

        return [
            'budget_due' => (int) $budgetItems->sum('amount_due'),
            'budget_paid' => $paid,
            'budget_remaining' => (int) $budgetItems->sum('amount_due') - $paid,
            'savings' => (int) SavingsEntry::query()->sum('amount'),
            'tasks_total' => TimelineTask::query()->count(),
            'tasks_done' => TimelineTask::query()->where('status', 'done')->count(),
            'documents_total' => AdminDocument::query()->count(),
            'documents_done' => AdminDocument::query()->where('status', 'done')->count(),
            'gifts_total' => GiftItem::query()->count(),
            'gifts_done' => GiftItem::query()->where('status', 'done')->count(),
            'gifts_estimate' => (int) GiftItem::query()->sum('price'),
            'gifts_purchased' => (int) GiftItem::query()->where('status', 'done')->sum('price'),
            'guests_total' => (int) Guest::query()->sum('pax'),
            'budget_by_event' => $budgetItems->groupBy('event')->map(
                fn ($eventItems): int => (int) $eventItems->sum('amount_due'),
            ),
            'countdown' => $wedding->wedding_date
                ? (int) now()->startOfDay()->diffInDays($wedding->wedding_date, false)
                : null,
        ];
    }

    private function forms(): array
    {
        $status = ['todo' => 'Belum', 'in_progress' => 'Proses', 'done' => 'Selesai'];

        return [
            'timeline-tasks' => [
                ['name' => 'title', 'label' => 'Nama tugas'],
                ['name' => 'start_date', 'label' => 'Tanggal mulai', 'type' => 'date', 'required' => false],
                ['name' => 'end_date', 'label' => 'Tanggal selesai', 'type' => 'date', 'required' => false],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $status],
                ['name' => 'assignee', 'label' => 'Penanggung jawab', 'type' => 'select', 'options' => ['groom' => 'Calon pengantin pria', 'bride' => 'Calon pengantin wanita', 'family' => 'Keluarga', 'other' => 'Lainnya'], 'required' => false],
                ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
            ],
            'budget-items' => [
                ['name' => 'name', 'label' => 'Nama item'],
                ['name' => 'category', 'label' => 'Kategori'],
                ['name' => 'event', 'label' => 'Acara', 'type' => 'select', 'options' => ['lamaran' => 'Lamaran', 'akad' => 'Akad', 'resepsi' => 'Resepsi']],
                ['name' => 'amount_due', 'label' => 'Tagihan (Rupiah)', 'type' => 'number', 'min' => 0, 'currency' => true],
                ['name' => 'due_date', 'label' => 'Jatuh tempo', 'type' => 'date', 'required' => false],
                ['name' => 'vendor_id', 'label' => 'Vendor', 'type' => 'select', 'options' => ['' => 'Tanpa vendor'], 'vendor_options' => true, 'required' => false],
            ],
            'savings-entries' => [
                ['name' => 'owner_side', 'label' => 'Disetor oleh', 'type' => 'select', 'options' => ['groom' => 'Calon pengantin pria', 'bride' => 'Calon pengantin wanita']],
                ['name' => 'month', 'label' => 'Tanggal setoran', 'type' => 'date'],
                ['name' => 'amount', 'label' => 'Nominal (Rupiah)', 'type' => 'number', 'min' => 1000, 'currency' => true],
            ],
            'gift-items' => [
                ['name' => 'name', 'label' => 'Nama barang'],
                ['name' => 'category', 'label' => 'Kategori'],
                ['name' => 'price', 'label' => 'Harga (Rupiah)', 'type' => 'number', 'min' => 0, 'required' => false, 'currency' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $status],
                ['name' => 'purchase_urls', 'label' => 'Tautan pembelian', 'type' => 'purchase-links', 'required' => false],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
            ],
            'admin-documents' => [
                ['name' => 'name', 'label' => 'Nama dokumen'],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $status],
                ['name' => 'amount', 'label' => 'Biaya (Rupiah)', 'type' => 'number', 'min' => 0, 'required' => false, 'currency' => true],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
            ],
            'vendors' => [
                ['name' => 'category', 'label' => 'Kategori'],
                ['name' => 'name', 'label' => 'Nama vendor'],
                ['name' => 'phone', 'label' => 'Nomor telepon', 'type' => 'tel', 'required' => false],
                ['name' => 'pic', 'label' => 'Nama PIC', 'required' => false],
                ['name' => 'website_url', 'label' => 'Tautan website / kontak', 'type' => 'url', 'required' => false],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['candidate' => 'Kandidat', 'negotiation' => 'Negosiasi', 'fix' => 'Fix']],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
            ],
            'guests' => [
                ['name' => 'name', 'label' => 'Nama / keluarga'],
                ['name' => 'side', 'label' => 'Sisi mempelai', 'type' => 'select', 'options' => ['groom' => 'Calon pengantin pria', 'bride' => 'Calon pengantin wanita']],
                ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => ['teman' => 'Teman', 'kolega' => 'Kolega', 'keluarga' => 'Keluarga', 'tetangga' => 'Tetangga', 'teman_orang_tua' => 'Teman orang tua', 'vip' => 'VIP']],
                ['name' => 'pax', 'label' => 'Jumlah orang', 'type' => 'number', 'min' => 1],
                ['name' => 'phone', 'label' => 'Nomor HP', 'type' => 'tel', 'required' => false],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
            ],
            'rundown-items' => [
                ['name' => 'event_type', 'label' => 'Acara', 'type' => 'select', 'options' => ['lamaran' => 'Lamaran', 'akad_resepsi' => 'Akad & resepsi']],
                ['name' => 'start_time', 'label' => 'Mulai', 'type' => 'time', 'required' => false],
                ['name' => 'end_time', 'label' => 'Selesai', 'type' => 'time', 'required' => false],
                ['name' => 'title', 'label' => 'Nama susunan'],
                ['name' => 'pic', 'label' => 'Penanggung jawab', 'required' => false],
                ['name' => 'description', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false],
                ['name' => 'is_done', 'label' => 'Status', 'type' => 'select', 'options' => ['0' => 'Belum selesai', '1' => 'Selesai']],
            ],
            'playlist-songs' => [
                ['name' => 'title', 'label' => 'Judul lagu'],
                ['name' => 'artist', 'label' => 'Penyanyi'],
                ['name' => 'moment', 'label' => 'Momen', 'type' => 'select', 'options' => ['akad' => 'Akad', 'masuk' => 'Masuk', 'makan' => 'Resepsi', 'penutup' => 'Penutup']],
                ['name' => 'url', 'label' => 'Tautan lagu', 'type' => 'url', 'required' => false],
            ],
        ];
    }
}
