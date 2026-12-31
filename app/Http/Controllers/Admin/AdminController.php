<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MidtransException;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\City;
use App\Models\GiftItemTemplate;
use App\Models\ProOrder;
use App\Models\User;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use App\Models\Wedding;
use App\Services\MidtransService;
use App\Services\ProOrderPaymentService;
use App\Services\PushNotificationService;
use App\Support\AppTheme;
use App\Support\Device;
use App\Support\FirebaseConfig;
use App\Support\MidtransSettings;
use App\Support\ProReportSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;

class AdminController extends Controller
{
    private const MASTER_SECTIONS = [
        'cities' => 'Kota venue',
        'vendor-categories' => 'Kategori vendor',
        'vendors' => 'Katalog vendor',
        'gift-templates' => 'Template seserahan',
        'budget-scenarios' => 'Skenario anggaran',
    ];

    public function dashboard(Request $request): InertiaResponse
    {
        return Inertia::render('Admin/Dashboard/Index', [
            'counts' => [
                'users' => User::query()->count(),
                'customers' => User::query()->where('role', 'customer')->count(),
                'cities' => City::query()->count(),
                'vendor_categories' => VendorCategory::query()->count(),
                'vendors' => VendorCatalog::query()->count(),
                'gift_templates' => GiftItemTemplate::query()->count(),
                'budget_scenarios' => DB::table('budget_scenarios')->count(),
            ],
            'analytics' => $this->dashboardAnalytics($request),
            'sections' => $this->adminSections(),
            'urls' => $this->adminUrls(),
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    private function adminSections(): array
    {
        return array_map(
            fn (string $key, string $label): array => [
                'key' => $key,
                'label' => $label,
                'url' => route('admin.master-data.index', $key),
            ],
            array_keys(self::MASTER_SECTIONS),
            array_values(self::MASTER_SECTIONS),
        );
    }

    public function banners(): InertiaResponse
    {
        $banners = Banner::query()
            ->with('city')
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return Inertia::render('Admin/Banners/Index', [
            'banners' => $banners->map(fn (Banner $banner): array => $this->presentBanner($banner))->values(),
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'sections' => $this->adminSections(),
            'urls' => [
                ...$this->adminUrls(),
                'store' => route('admin.banners.store'),
                'updateBase' => route('admin.banners.index').'/',
                'destroyBase' => route('admin.banners.index').'/',
            ],
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request);
        $validated['image_path'] = $this->storeBannerImage($request->file('image'));

        Banner::query()->create($validated);

        return redirect()->route('admin.banners.index')->with('status', 'Banner berhasil ditambahkan.');
    }

    public function updateBanner(Request $request, string $id): RedirectResponse
    {
        $banner = Banner::query()->findOrFail($id);
        $validated = $this->validateBanner($request, updating: true);

        if ($request->hasFile('image')) {
            $newImagePath = $this->storeBannerImage($request->file('image'));
            $previousImagePath = $banner->image_path;
            $banner->fill($validated);
            $banner->image_path = $newImagePath;
            $banner->save();
            $this->deleteBannerImage($previousImagePath);
        } else {
            $banner->update($validated);
        }

        return redirect()->route('admin.banners.index')->with('status', 'Banner berhasil diperbarui.');
    }

    public function destroyBanner(string $id): RedirectResponse
    {
        $banner = Banner::query()->findOrFail($id);
        $imagePath = $banner->image_path;
        $banner->delete();
        $this->deleteBannerImage($imagePath);

        return redirect()->route('admin.banners.index')->with('status', 'Banner berhasil dihapus.');
    }

    private function validateBanner(Request $request, bool $updating = false): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'advertiser_name' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
            'image' => [$updating ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'target_url' => ['nullable', 'url:http,https', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'target_city_id' => ['nullable', 'uuid', Rule::exists('cities', 'id')],
            'is_active' => ['sometimes', 'boolean'],
            'is_ad' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Judul banner wajib diisi.',
            'description.required' => 'Deskripsi banner wajib diisi.',
            'image.required' => 'Gambar banner wajib diunggah.',
            'image.image' => 'File gambar banner tidak valid.',
            'image.mimes' => 'Gambar banner harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar banner maksimal 5 MB.',
            'image.uploaded' => 'Gambar banner gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.',
            'target_url.url' => 'URL tujuan harus diawali http:// atau https://.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka.',
            'sort_order.min' => 'Urutan tampil minimal 1.',
            'ends_at.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'target_city_id.exists' => 'Kota target tidak ditemukan.',
        ]);

        unset($validated['image']);

        $validated['advertiser_name'] = filled($validated['advertiser_name'] ?? null)
            ? $validated['advertiser_name']
            : null;
        $validated['target_url'] = filled($validated['target_url'] ?? null)
            ? $validated['target_url']
            : null;
        $validated['starts_at'] = $validated['starts_at'] ?? null;
        $validated['ends_at'] = $validated['ends_at'] ?? null;
        $validated['target_city_id'] = $validated['target_city_id'] ?? null;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_ad'] = $request->boolean('is_ad');
        $validated['sort_order'] = (int) $validated['sort_order'];

        return $validated;
    }

    private function storeBannerImage(UploadedFile $image): string
    {
        $path = $image->store('banners', config('filesystems.banner_image_disk'));
        if (! $path) {
            throw new RuntimeException('Gambar banner gagal disimpan.');
        }

        return $path;
    }

    private function deleteBannerImage(string $path): void
    {
        if (! Storage::disk(config('filesystems.banner_image_disk'))->delete($path)) {
            throw new RuntimeException('Gambar banner gagal dihapus dari penyimpanan.');
        }
    }

    private function presentBanner(Banner $banner): array
    {
        $today = Carbon::today();
        $status = 'live';
        $statusLabel = 'Tayang';

        if (! $banner->is_active) {
            $status = 'inactive';
            $statusLabel = 'Nonaktif';
        } elseif ($banner->starts_at && $banner->starts_at->gt($today)) {
            $status = 'scheduled';
            $statusLabel = 'Terjadwal';
        } elseif ($banner->ends_at && $banner->ends_at->lt($today)) {
            $status = 'ended';
            $statusLabel = 'Berakhir';
        }

        return [
            'id' => $banner->id,
            'title' => $banner->title,
            'advertiser_name' => $banner->advertiser_name,
            'description' => $banner->description,
            'image_url' => $banner->image_url,
            'target_url' => $banner->target_url,
            'sort_order' => $banner->sort_order,
            'starts_at' => $banner->starts_at?->format('Y-m-d'),
            'ends_at' => $banner->ends_at?->format('Y-m-d'),
            'target_city_id' => $banner->target_city_id,
            'target_city_name' => $banner->city?->name,
            'is_active' => $banner->is_active,
            'is_ad' => $banner->is_ad,
            'impressions' => (int) $banner->impressions,
            'clicks' => (int) $banner->clicks,
            'status' => $status,
            'status_label' => $statusLabel,
            'created_at_label' => $banner->created_at?->translatedFormat('j M Y') ?? '',
        ];
    }

    public function monitoring(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'in:all,active,done,empty'],
        ]);
        $search = trim($validated['q'] ?? '');
        $statusFilter = $validated['status'] ?? 'all';

        $weddings = Wedding::query()
            ->with('owner:id,name,email')
            ->when($search !== '', fn ($query) => $query->where(function ($couples) use ($search): void {
                $couples->where('bride_name', 'like', "%{$search}%")
                    ->orWhere('groom_name', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($owner) => $owner
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->orderByDesc('created_at')
            ->get();

        $countAggregates = function (string $table, ?string $doneSql = null, bool $softDeletes = false, ?string $sumSql = null): Collection {
            $query = DB::table($table)
                ->select('wedding_id')
                ->selectRaw('COUNT(*) as total')
                ->selectRaw(($doneSql ? "SUM(CASE WHEN {$doneSql} THEN 1 ELSE 0 END)" : '0').' as done');
            if ($sumSql !== null) {
                $query->selectRaw("COALESCE(SUM({$sumSql}), 0) as summed");
            }
            if ($softDeletes) {
                $query->whereNull('deleted_at');
            }

            return $query->groupBy('wedding_id')->get()->keyBy('wedding_id');
        };

        $timelineMap = $countAggregates('timeline_tasks', "status = 'done'");
        $giftMap = $countAggregates('gift_items', "status = 'done'");
        $documentMap = $countAggregates('admin_documents', "status = 'done'");
        $vendorMap = $countAggregates('vendors', "status = 'fix'", true);
        $rundownMap = $countAggregates('rundown_items', 'is_done = 1');
        $guestMap = $countAggregates('guests', null, true, 'pax');
        $playlistMap = $countAggregates('playlist_songs');
        $savingsMap = DB::table('savings_entries')
            ->select('wedding_id')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->groupBy('wedding_id')
            ->pluck('total', 'wedding_id');
        $budgetDueMap = DB::table('budget_items')
            ->whereNull('deleted_at')
            ->select('wedding_id')
            ->selectRaw('COALESCE(SUM(amount_due), 0) as total')
            ->groupBy('wedding_id')
            ->pluck('total', 'wedding_id');
        $budgetPaidMap = DB::table('payments')
            ->join('budget_items', 'payments.budget_item_id', '=', 'budget_items.id')
            ->whereNull('budget_items.deleted_at')
            ->select('budget_items.wedding_id')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total')
            ->groupBy('budget_items.wedding_id')
            ->pluck('total', 'budget_items.wedding_id');

        $percentOf = static fn (int|float $part, int|float $whole): int => $whole > 0
            ? (int) min(100, round($part / $whole * 100))
            : 0;
        $rupiah = static fn (int|float $amount): string => 'Rp '.number_format((int) $amount, 0, ',', '.');
        $stepState = static fn (int $percent): string => $percent >= 100
            ? 'done'
            : ($percent > 0 ? 'progress' : 'empty');

        $stepDefinitions = [
            'timeline' => 'Timeline',
            'budget' => 'Anggaran',
            'savings' => 'Tabungan',
            'gifts' => 'Seserahan',
            'documents' => 'Administrasi',
            'vendors' => 'Vendor',
            'guests' => 'Tamu',
            'rundown' => 'Rundown',
            'playlist' => 'Playlist',
        ];

        $couples = $weddings->map(function (Wedding $wedding) use (
            $stepDefinitions,
            $timelineMap,
            $giftMap,
            $documentMap,
            $vendorMap,
            $rundownMap,
            $guestMap,
            $playlistMap,
            $savingsMap,
            $budgetDueMap,
            $budgetPaidMap,
            $percentOf,
            $rupiah,
            $stepState,
        ): array {
            $id = $wedding->id;

            $timeline = $timelineMap->get($id);
            $timelineTotal = (int) ($timeline->total ?? 0);
            $timelineDone = (int) ($timeline->done ?? 0);

            $budgetDue = (int) ($budgetDueMap->get($id) ?? 0);
            $budgetPaid = (int) ($budgetPaidMap->get($id) ?? 0);

            $savings = (int) ($savingsMap->get($id) ?? 0);
            $savingsTarget = (int) $wedding->savings_target;

            $gifts = $giftMap->get($id);
            $giftTotal = (int) ($gifts->total ?? 0);
            $giftDone = (int) ($gifts->done ?? 0);

            $documents = $documentMap->get($id);
            $documentTotal = (int) ($documents->total ?? 0);
            $documentDone = (int) ($documents->done ?? 0);

            $vendors = $vendorMap->get($id);
            $vendorTotal = (int) ($vendors->total ?? 0);
            $vendorDone = (int) ($vendors->done ?? 0);

            $guests = $guestMap->get($id);
            $guestTotal = (int) ($guests->total ?? 0);
            $guestPax = (int) ($guests->summed ?? 0);

            $rundown = $rundownMap->get($id);
            $rundownTotal = (int) ($rundown->total ?? 0);
            $rundownDone = (int) ($rundown->done ?? 0);

            $playlistTotal = (int) ($playlistMap->get($id)?->total ?? 0);

            $percents = [
                'timeline' => $percentOf($timelineDone, $timelineTotal),
                'budget' => $percentOf($budgetPaid, $budgetDue),
                'savings' => $percentOf($savings, $savingsTarget),
                'gifts' => $percentOf($giftDone, $giftTotal),
                'documents' => $percentOf($documentDone, $documentTotal),
                'vendors' => $percentOf($vendorDone, $vendorTotal),
                'guests' => $guestTotal > 0 ? 100 : 0,
                'rundown' => $percentOf($rundownDone, $rundownTotal),
                'playlist' => $playlistTotal > 0 ? 100 : 0,
            ];

            $details = [
                'timeline' => "{$timelineDone}/{$timelineTotal} tugas selesai",
                'budget' => "{$rupiah($budgetPaid)} / {$rupiah($budgetDue)}",
                'savings' => $savingsTarget > 0
                    ? "{$rupiah($savings)} / {$rupiah($savingsTarget)}"
                    : ($savings > 0 ? "{$rupiah($savings)} terkumpul" : 'Target belum diisi'),
                'gifts' => "{$giftDone}/{$giftTotal} barang siap",
                'documents' => "{$documentDone}/{$documentTotal} dokumen siap",
                'vendors' => "{$vendorDone}/{$vendorTotal} vendor fix",
                'guests' => $guestTotal > 0
                    ? "{$guestTotal} tamu · {$guestPax} pax"
                    : 'Belum ada tamu',
                'rundown' => "{$rundownDone}/{$rundownTotal} susunan selesai",
                'playlist' => $playlistTotal > 0 ? "{$playlistTotal} lagu" : 'Belum ada lagu',
            ];

            $steps = collect($stepDefinitions)->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'percent' => $percents[$key],
                'state' => $stepState($percents[$key]),
                'detail' => $details[$key],
            ])->values()->all();

            $overall = (int) round(array_sum($percents) / count($percents));

            return [
                'id' => $id,
                'couple_name' => trim($wedding->groom_name.' & '.$wedding->bride_name),
                'owner_name' => $wedding->owner?->name ?? '-',
                'owner_email' => $wedding->owner?->email ?? '-',
                'wedding_date_label' => $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Belum ditentukan',
                'created_at_label' => $wedding->created_at?->translatedFormat('j M Y') ?? '-',
                'overall_progress' => $overall,
                'state' => $stepState($overall),
                'completed_steps' => count(array_filter($percents, fn (int $percent): bool => $percent >= 100)),
                'total_steps' => count($percents),
                'steps' => $steps,
            ];
        });

        $stepSummary = collect($stepDefinitions)->map(function (string $label, string $key) use ($couples): array {
            $percents = $couples->pluck("steps")->map(fn (array $steps) => collect($steps)->firstWhere('key', $key)['percent'] ?? 0);

            return [
                'key' => $key,
                'label' => $label,
                'average_progress' => $percents->isNotEmpty() ? (int) round($percents->avg()) : 0,
                'done_count' => $percents->filter(fn (int $percent): bool => $percent >= 100)->count(),
                'total' => $percents->count(),
            ];
        })->values()->all();

        $summary = [
            'total_couples' => $couples->count(),
            'average_progress' => $couples->isNotEmpty() ? (int) round($couples->avg('overall_progress')) : 0,
            'done_count' => $couples->where('overall_progress', '>=', 100)->count(),
            'empty_count' => $couples->where('overall_progress', 0)->count(),
        ];

        $filtered = $couples->when($statusFilter === 'done', fn (Collection $items) => $items->where('overall_progress', '>=', 100))
            ->when($statusFilter === 'active', fn (Collection $items) => $items->where('overall_progress', '>', 0)->where('overall_progress', '<', 100))
            ->when($statusFilter === 'empty', fn (Collection $items) => $items->where('overall_progress', 0))
            ->values();

        $perPage = 10;
        $currentPage = max(1, (int) $request->query('page', 1));
        $page = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => route('admin.monitoring.index'), 'query' => $request->query()],
        );

        return Inertia::render('Admin/Monitoring/Index', [
            'summary' => $summary,
            'stepSummary' => $stepSummary,
            'couples' => $page->items(),
            'pagination' => [
                'currentPage' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'total' => $page->total(),
                'previousUrl' => $page->previousPageUrl(),
                'nextUrl' => $page->nextPageUrl(),
            ],
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
            ],
            'sections' => $this->adminSections(),
            'urls' => $this->adminUrls(),
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    public function userMonitoring(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'period' => ['sometimes', 'in:7d,30d,90d,all'],
        ]);
        $search = trim($validated['q'] ?? '');
        $period = $validated['period'] ?? '30d';

        $now = now();
        $today = $now->toDateString();
        $requestedDate = $this->parseDashboardDate($request->query('date'));
        if ($requestedDate === null || $requestedDate->gt($now->copy()->startOfDay())) {
            $requestedDate = $now->copy()->startOfDay();
        }
        $reportDate = $requestedDate->toDateString();
        $isTodayReport = $reportDate === $today;
        $reportDateEnd = $requestedDate->copy()->endOfDay();
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $shortMonthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $reportDateLabel = $requestedDate->format('j').' '.$monthNames[(int) $requestedDate->format('n')].' '.$requestedDate->format('Y');
        $reportDateShortLabel = $requestedDate->format('j').' '.$shortMonthNames[(int) $requestedDate->format('n')].' '.$requestedDate->format('Y');
        $activeThreshold = $now->copy()->subMinutes(15);
        $onlineThreshold = $now->copy()->subMinutes(5);

        $searchUsers = function ($query) use ($search): void {
            if ($search === '') {
                return;
            }

            $query->where(function ($users) use ($search): void {
                $users->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        };

        $activeColumns = [
            'users.id',
            'users.name',
            'users.email',
            'user_activity_daily.activity_date',
            'user_activity_daily.hits',
            'user_activity_daily.last_seen_at',
            'user_activity_daily.last_ip',
            'user_activity_daily.last_user_agent',
        ];

        $liveActiveRows = DB::table('user_activity_daily')
            ->join('users', 'users.id', '=', 'user_activity_daily.user_id')
            ->where('users.role', 'customer')
            ->where('user_activity_daily.last_seen_at', '>=', $activeThreshold)
            ->when($search !== '', fn ($query) => $searchUsers($query))
            ->orderByDesc('user_activity_daily.last_seen_at')
            ->get($activeColumns)
            ->unique('id');

        $formatActiveUser = function (object $row) use ($now, $reportDate, $isTodayReport): array {
            $lastSeen = Carbon::parse($row->last_seen_at);
            $minutesAgo = max(0, (int) $lastSeen->diffInMinutes($now));
            $device = Device::parse($row->last_user_agent);
            $isOnline = $isTodayReport && $minutesAgo <= 5;

            return [
                'id' => $row->id,
                'name' => $row->name,
                'email' => $row->email,
                'status' => $isOnline ? 'online' : 'recent',
                'status_label' => $isTodayReport ? ($isOnline ? 'Online' : 'Baru aktif') : 'Aktif',
                'last_seen_label' => $lastSeen->translatedFormat('j M Y, H:i'),
                'last_seen_relative' => $lastSeen->diffForHumans($now, true).' lalu',
                'last_ip' => $row->last_ip ?? '-',
                'device_label' => trim(
                    Device::typeLabel($device['type']).' · '.Device::osLabel($device['os']).' · '.Device::browserLabel($device['browser']),
                    ' ·',
                ),
                'today_hits' => $row->activity_date === $reportDate ? (int) $row->hits : 0,
            ];
        };

        $liveActiveUsers = $liveActiveRows->map($formatActiveUser)->values();
        $activeUsers = $isTodayReport
            ? $liveActiveUsers
            : DB::table('user_activity_daily')
                ->join('users', 'users.id', '=', 'user_activity_daily.user_id')
                ->where('users.role', 'customer')
                ->where('user_activity_daily.activity_date', $reportDate)
                ->when($search !== '', fn ($query) => $searchUsers($query))
                ->orderByDesc('user_activity_daily.hits')
                ->orderByDesc('user_activity_daily.last_seen_at')
                ->get($activeColumns)
                ->unique('id')
                ->map($formatActiveUser)
                ->values();

        $periodDays = ['7d' => 7, '30d' => 30, '90d' => 90][$period] ?? null;
        $periodStart = $periodDays !== null ? $requestedDate->copy()->subDays($periodDays - 1)->toDateString() : null;

        $frequentQuery = DB::table('user_activity_daily')
            ->join('users', 'users.id', '=', 'user_activity_daily.user_id')
            ->where('users.role', 'customer')
            ->where('user_activity_daily.activity_date', '<=', $reportDate)
            ->when($periodStart !== null, fn ($query) => $query->where('user_activity_daily.activity_date', '>=', $periodStart))
            ->when($search !== '', fn ($query) => $searchUsers($query))
            ->groupBy('users.id', 'users.name', 'users.email')
            ->select([
                'users.id',
                'users.name',
                'users.email',
            ])
            ->selectRaw('SUM(user_activity_daily.hits) as total_hits')
            ->selectRaw('COUNT(DISTINCT user_activity_daily.activity_date) as active_days')
            ->selectRaw('MAX(user_activity_daily.last_seen_at) as last_seen_at')
            ->orderByDesc('total_hits')
            ->orderByDesc('active_days')
            ->orderBy('users.name');

        $frequentPage = $frequentQuery->paginate(10)->withQueryString();
        $frequentUsers = collect($frequentPage->items())->values()->map(function (object $row, int $index) use ($frequentPage, $now): array {
            $activeDays = max(1, (int) $row->active_days);
            $totalHits = (int) $row->total_hits;
            $lastSeen = $row->last_seen_at ? Carbon::parse($row->last_seen_at) : null;

            return [
                'rank' => ($frequentPage->currentPage() - 1) * $frequentPage->perPage() + $index + 1,
                'id' => $row->id,
                'name' => $row->name,
                'email' => $row->email,
                'active_days' => (int) $row->active_days,
                'total_hits' => $totalHits,
                'average_hits' => round($totalHits / $activeDays, 1),
                'last_seen_label' => $lastSeen?->translatedFormat('j M Y, H:i') ?? '-',
                'last_seen_relative' => $lastSeen ? $lastSeen->diffForHumans($now, true).' lalu' : '-',
            ];
        });

        $activeToday = DB::table('user_activity_daily')
            ->join('users', 'users.id', '=', 'user_activity_daily.user_id')
            ->where('users.role', 'customer')
            ->where('user_activity_daily.activity_date', $reportDate)
            ->distinct()
            ->count('users.id');
        $activeSevenDaysStart = $requestedDate->copy()->subDays(6)->toDateString();
        $activeSevenDays = DB::table('user_activity_daily')
            ->join('users', 'users.id', '=', 'user_activity_daily.user_id')
            ->where('users.role', 'customer')
            ->whereBetween('user_activity_daily.activity_date', [$activeSevenDaysStart, $reportDate])
            ->distinct()
            ->count('users.id');
        $totalCustomers = User::query()
            ->where('role', 'customer')
            ->where('created_at', '<=', $reportDateEnd)
            ->count();

        $summary = [
            'active_now' => $liveActiveUsers->count(),
            'online' => $liveActiveRows
                ->filter(fn (object $row): bool => Carbon::parse($row->last_seen_at)->greaterThanOrEqualTo($onlineThreshold))
                ->count(),
            'active_today' => $activeToday,
            'active_7_days' => $activeSevenDays,
            'total_customers' => $totalCustomers,
        ];
        $periodLabel = [
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
            '90d' => '90 hari terakhir',
            'all' => 'Sepanjang waktu',
        ][$period];
        $periodLabel = $isTodayReport ? $periodLabel : $periodLabel.' s.d. '.$reportDateLabel;

        return Inertia::render('Admin/UserMonitoring/Index', [
            'summary' => $summary,
            'activeUsers' => $activeUsers,
            'frequentUsers' => $frequentUsers,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'reportDate' => [
                'date' => $reportDate,
                'label' => $reportDateLabel,
                'short_label' => $reportDateShortLabel,
                'is_today' => $isTodayReport,
                'max_date' => $today,
            ],
            'filters' => [
                'q' => $search,
                'period' => $period,
                'date' => $reportDate,
            ],
            'pagination' => [
                'currentPage' => $frequentPage->currentPage(),
                'lastPage' => $frequentPage->lastPage(),
                'from' => $frequentPage->firstItem(),
                'to' => $frequentPage->lastItem(),
                'total' => $frequentPage->total(),
                'previousUrl' => $frequentPage->previousPageUrl(),
                'nextUrl' => $frequentPage->nextPageUrl(),
            ],
            'sections' => $this->adminSections(),
            'urls' => $this->adminUrls(),
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    public function notifications(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        $customers = User::query()
            ->where('role', 'customer')
            ->when($search !== '', fn ($query) => $query->where(function ($users) use ($search): void {
                $users->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->values();

        $cities = DB::table('cities')
            ->leftJoin('weddings', 'weddings.venue_city_id', '=', 'cities.id')
            ->groupBy('cities.id', 'cities.name')
            ->select('cities.id', 'cities.name')
            ->selectRaw('COUNT(weddings.id) as wedding_count')
            ->orderBy('cities.name')
            ->get()
            ->map(fn (object $city): array => [
                'id' => $city->id,
                'name' => $city->name,
                'wedding_count' => (int) $city->wedding_count,
            ])
            ->values();

        $history = DB::table('push_notifications')
            ->leftJoin('users as target_users', 'target_users.id', '=', 'push_notifications.target_user_id')
            ->leftJoin('cities as target_cities', 'target_cities.id', '=', 'push_notifications.target_city_id')
            ->leftJoin('users as senders', 'senders.id', '=', 'push_notifications.sent_by')
            ->orderByDesc('push_notifications.created_at')
            ->limit(50)
            ->get([
                'push_notifications.id',
                'push_notifications.title',
                'push_notifications.body',
                'push_notifications.target_type',
                'push_notifications.recipients_count',
                'push_notifications.sent_count',
                'push_notifications.failed_count',
                'push_notifications.created_at',
                'target_users.name as target_user_name',
                'target_cities.name as target_city_name',
                'senders.name as sender_name',
            ])
            ->map(function (object $notification): array {
                $targetLabel = match ($notification->target_type) {
                    'user' => $notification->target_user_name ?: 'User tertentu',
                    'city' => $notification->target_city_name ?: 'Wilayah tertentu',
                    default => 'Semua user',
                };

                return [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'body' => $notification->body,
                    'target_type' => $notification->target_type,
                    'target_label' => $targetLabel,
                    'recipients_count' => (int) $notification->recipients_count,
                    'sent_count' => (int) $notification->sent_count,
                    'failed_count' => (int) $notification->failed_count,
                    'sender_name' => $notification->sender_name ?: 'Sistem',
                    'created_at_label' => Carbon::parse($notification->created_at)->translatedFormat('j M Y, H:i'),
                ];
            })
            ->values();

        $totalCustomers = User::query()->where('role', 'customer')->count();

        $allowedUsers = DB::table('user_push_tokens')
            ->join('users', 'users.id', '=', 'user_push_tokens.user_id')
            ->where('users.role', 'customer')
            ->distinct()
            ->count('user_push_tokens.user_id');

        $registeredDevices = DB::table('user_push_tokens')
            ->join('users', 'users.id', '=', 'user_push_tokens.user_id')
            ->where('users.role', 'customer')
            ->count();

        $disallowedUsers = max(0, $totalCustomers - $allowedUsers);

        $subscribersQuery = DB::table('user_push_tokens')
            ->join('users', 'users.id', '=', 'user_push_tokens.user_id')
            ->where('users.role', 'customer')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->limit(200)
            ->select('users.id', 'users.name', 'users.email')
            ->selectRaw('COUNT(*) as devices_count')
            ->selectRaw('MAX(user_push_tokens.last_used_at) as last_used_at')
            ->selectRaw('MIN(user_push_tokens.created_at) as registered_at');
        $subscribers = $subscribersQuery->get();

        $deviceLabels = $subscribers->isEmpty()
            ? collect()
            : DB::table('user_push_tokens')
                ->whereIn('user_id', $subscribers->pluck('id'))
                ->whereNotNull('device_label')
                ->where('device_label', '!=', '')
                ->orderBy('user_push_tokens.id')
                ->get(['user_id', 'device_label'])
                ->groupBy('user_id')
                ->map(fn ($rows): array => $rows->pluck('device_label')->unique()->values()->all());

        $subscribers = $subscribers
            ->map(fn (object $subscriber): array => [
                'id' => $subscriber->id,
                'name' => $subscriber->name,
                'email' => $subscriber->email,
                'devices_count' => (int) $subscriber->devices_count,
                'device_labels' => $deviceLabels->get($subscriber->id, []),
                'last_used_at_label' => $subscriber->last_used_at
                    ? Carbon::parse($subscriber->last_used_at)->translatedFormat('j M Y, H:i')
                    : null,
                'registered_at_label' => $subscriber->registered_at
                    ? Carbon::parse($subscriber->registered_at)->translatedFormat('j M Y, H:i')
                    : null,
            ])
            ->values();

        $notificationStats = [
            'total_customers' => $totalCustomers,
            'allowed_users' => $allowedUsers,
            'disallowed_users' => $disallowedUsers,
            'allowed_percent' => $totalCustomers > 0 ? (int) round($allowedUsers / $totalCustomers * 100) : 0,
            'disallowed_percent' => $totalCustomers > 0 ? (int) round($disallowedUsers / $totalCustomers * 100) : 0,
            'registered_devices' => $registeredDevices,
        ];

        return Inertia::render('Admin/Notifications/Index', [
            'customers' => $customers,
            'cities' => $cities,
            'history' => $history,
            'subscribers' => $subscribers,
            'notificationStats' => $notificationStats,
            'firebaseConfigured' => FirebaseConfig::configured(),
            'filters' => ['q' => $search],
            'sections' => $this->adminSections(),
            'urls' => $this->adminUrls(),
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    public function sendNotification(Request $request, PushNotificationService $pushNotificationService): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'target_type' => ['required', 'in:all,user,city'],
            'target_user_id' => ['nullable', 'required_if:target_type,user', 'uuid', 'exists:users,id'],
            'target_city_id' => ['nullable', 'required_if:target_type,city', 'uuid', 'exists:cities,id'],
        ]);

        $targetType = $validated['target_type'];
        $targetUserId = $targetType === 'user' ? $validated['target_user_id'] : null;
        $targetCityId = $targetType === 'city' ? $validated['target_city_id'] : null;

        $recipientIds = match ($targetType) {
            'user' => User::query()
                ->where('id', $targetUserId)
                ->where('role', 'customer')
                ->pluck('id')
                ->all(),
            'city' => DB::table('weddings')
                ->join('users', 'users.id', '=', 'weddings.owner_id')
                ->where('weddings.venue_city_id', $targetCityId)
                ->where('users.role', 'customer')
                ->distinct()
                ->pluck('weddings.owner_id')
                ->all(),
            default => User::query()->where('role', 'customer')->pluck('id')->all(),
        };

        if ($recipientIds === []) {
            throw ValidationException::withMessages([
                'target_type' => 'Tidak ada user customer yang cocok dengan target notifikasi ini.',
            ]);
        }

        $notification = $pushNotificationService->send(
            $validated['title'],
            $validated['body'],
            $recipientIds,
            $targetType,
            $targetUserId,
            $targetCityId,
            $request->user()->id,
        );

        $deliveryNote = FirebaseConfig::configured()
            ? "{$notification->sent_count} terkirim ke perangkat, {$notification->failed_count} gagal."
            : 'Firebase belum dikonfigurasi, notifikasi hanya tersimpan di riwayat pengguna.';

        return redirect()->route('admin.notifications.index')->with(
            'status',
            "Notifikasi berhasil dikirim ke {$notification->recipients_count} user. {$deliveryNote}",
        );
    }

    private function adminUrls(): array
    {
        return [
            'dashboard' => route('admin.dashboard'),
            'monitoring' => route('admin.monitoring.index'),
            'userMonitoring' => route('admin.user-monitoring.index'),
            'notifications' => route('admin.notifications.index'),
            'weddingOrganizerInquiries' => route('admin.wedding-organizer-inquiries.index'),
            'banners' => route('admin.banners.index'),
            'weddings' => route('admin.weddings.index'),
            'proOrders' => route('admin.pro-orders.index'),
            'users' => route('admin.users.index'),
            'settings' => route('admin.settings'),
            'password' => route('account.password.edit'),
            'logout' => route('logout'),
        ];
    }

    public function weddingOrganizerInquiries(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');
        $query = DB::table('wedding_organizer_inquiries');

        if ($search !== '') {
            $query->where(fn ($inquiries) => $inquiries
                ->where('name', 'like', "%{$search}%")
                ->orWhere('brand_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%"));
        }

        $page = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return Inertia::render('Admin/WeddingOrganizerInquiries/Index', [
            'inquiries' => collect($page->items())->map(fn (object $inquiry): array => [
                'id' => $inquiry->id,
                'name' => $inquiry->name,
                'brandName' => $inquiry->brand_name,
                'email' => $inquiry->email,
                'whatsapp' => $inquiry->whatsapp,
                'clientsPerMonth' => $inquiry->clients_per_month === null ? null : (int) $inquiry->clients_per_month,
                'submittedAt' => Carbon::parse($inquiry->created_at)->format('d M Y, H:i'),
                'consentedAt' => Carbon::parse($inquiry->consented_at)->format('d M Y, H:i'),
            ])->values(),
            'pagination' => [
                'currentPage' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'total' => $page->total(),
                'previousUrl' => $page->previousPageUrl(),
                'nextUrl' => $page->nextPageUrl(),
            ],
            'filters' => ['q' => $search],
            'sections' => $this->adminSections(),
            'urls' => $this->adminUrls(),
            'userName' => auth()->user()?->name ?? '',
        ]);
    }

    private function dashboardAnalytics(Request $request): array
    {
        $now = now();
        $currentMonth = $now->copy()->startOfMonth();
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $formatMonth = static fn ($month): string => $monthNames[(int) $month->format('n')].' '.$month->format('Y');
        $trendStart = $currentMonth->copy()->subMonths(5);
        $trendMonths = collect(range(5, 0))
            ->map(fn (int $offset) => $currentMonth->copy()->subMonths($offset));

        $customerRegistrations = User::query()
            ->where('role', 'customer')
            ->where('created_at', '>=', $trendStart)
            ->get(['created_at'])
            ->countBy(fn (User $user): string => $user->created_at->format('Y-m'));
        $newWeddingPlans = Wedding::query()
            ->where('created_at', '>=', $trendStart)
            ->get(['created_at'])
            ->countBy(fn (Wedding $wedding): string => $wedding->created_at->format('Y-m'));

        $growth = $trendMonths->map(function ($month) use ($customerRegistrations, $newWeddingPlans, $formatMonth): array {
            $key = $month->format('Y-m');

            return [
                'label' => $formatMonth($month),
                'customers' => $customerRegistrations->get($key, 0),
                'weddings' => $newWeddingPlans->get($key, 0),
            ];
        });
        $maxGrowth = max(1, (int) $growth->max(fn (array $month): int => max($month['customers'], $month['weddings'])));
        $growth = $growth->map(function (array $month) use ($maxGrowth): array {
            $month['customer_height'] = $month['customers'] > 0
                ? (int) max(5, round($month['customers'] / $maxGrowth * 100))
                : 0;
            $month['wedding_height'] = $month['weddings'] > 0
                ? (int) max(5, round($month['weddings'] / $maxGrowth * 100))
                : 0;

            return $month;
        });

        $today = $now->toDateString();
        $todayDate = $now->copy()->startOfDay();
        $defaultGrowthEnd = $todayDate->copy();
        $defaultGrowthStart = $todayDate->copy()->subDays(29);
        $growthStart = $this->parseDashboardDate($request->query('growth_start'));
        $growthEnd = $this->parseDashboardDate($request->query('growth_end'));

        if ($growthStart === null && $growthEnd === null) {
            $growthStart = $defaultGrowthStart->copy();
            $growthEnd = $defaultGrowthEnd->copy();
        } else {
            $growthEnd ??= $defaultGrowthEnd->copy();
            $growthStart ??= $growthEnd->copy()->subDays(29);
        }

        if ($growthStart->gt($todayDate)) {
            $growthStart = $defaultGrowthStart->copy();
        }
        if ($growthEnd->gt($todayDate)) {
            $growthEnd = $todayDate->copy();
        }
        if ($growthStart->gt($growthEnd)) {
            [$growthStart, $growthEnd] = [$growthEnd, $growthStart];
        }
        if ($growthStart->diffInDays($growthEnd) > 365) {
            $growthStart = $growthEnd->copy()->subDays(365);
        }

        $formatGrowthDate = static fn (Carbon $date): string => $date->format('d').' '.$monthNames[(int) $date->format('n')].' '.$date->format('Y');
        $growthRangeStart = $growthStart->copy()->startOfDay();
        $growthRangeEnd = $growthEnd->copy()->endOfDay();
        $accountsBeforeGrowthRange = User::query()
            ->where('created_at', '<', $growthRangeStart)
            ->count();
        $growthAccountCounts = User::query()
            ->whereBetween('created_at', [$growthRangeStart, $growthRangeEnd])
            ->get(['created_at'])
            ->countBy(fn (User $user): string => $user->created_at->format('Y-m-d'));
        $growthDayCount = (int) $growthRangeStart->diffInDays($growthRangeEnd->copy()->startOfDay()) + 1;
        $maxDailyAccounts = max(1, (int) $growthAccountCounts->max());
        $runningAccounts = $accountsBeforeGrowthRange;
        $userGrowthDaily = collect(range(0, $growthDayCount - 1))
            ->map(function (int $offset) use ($growthRangeStart, $growthAccountCounts, $maxDailyAccounts, &$runningAccounts, $formatGrowthDate): array {
                $date = $growthRangeStart->copy()->addDays($offset);
                $dateKey = $date->toDateString();
                $count = (int) $growthAccountCounts->get($dateKey, 0);
                $runningAccounts += $count;

                return [
                    'date' => $dateKey,
                    'label' => $date->format('d/m'),
                    'range_label' => $formatGrowthDate($date),
                    'count' => $count,
                    'total_accounts' => $runningAccounts,
                    'height' => $count > 0 ? (int) max(5, round($count / $maxDailyAccounts * 100)) : 0,
                ];
            });
        $growthNewAccounts = (int) $growthAccountCounts->sum();
        $growthPeakCount = (int) $growthAccountCounts->max();
        $growthPeakDateKey = $growthPeakCount > 0
            ? $growthAccountCounts
                ->filter(fn (int $count): bool => $count === $growthPeakCount)
                ->keys()
                ->sort()
                ->first()
            : null;
        $growthPeakLabel = $growthPeakDateKey !== null
            ? $formatGrowthDate(Carbon::parse($growthPeakDateKey))
            : null;

        $upcomingEnd = $currentMonth->copy()->addMonths(6)->subDay();
        $upcomingWeddingCounts = Wedding::query()
            ->whereBetween('wedding_date', [$today, $upcomingEnd->toDateString()])
            ->get(['wedding_date'])
            ->countBy(fn (Wedding $wedding): string => $wedding->wedding_date->format('Y-m'));
        $maxUpcomingWeddings = max(1, (int) $upcomingWeddingCounts->max());
        $upcomingMonths = collect(range(0, 5))
            ->map(fn (int $offset) => $currentMonth->copy()->addMonths($offset))
            ->map(function ($month) use ($upcomingWeddingCounts, $maxUpcomingWeddings, $formatMonth): array {
                $count = $upcomingWeddingCounts->get($month->format('Y-m'), 0);

                return [
                    'label' => $formatMonth($month),
                    'count' => $count,
                    'width' => $count > 0 ? (int) max(5, round($count / $maxUpcomingWeddings * 100)) : 0,
                ];
            });

        $topCities = DB::table('weddings')
            ->join('cities', 'weddings.venue_city_id', '=', 'cities.id')
            ->select('cities.id', 'cities.name', DB::raw('COUNT(weddings.id) as wedding_count'))
            ->groupBy('cities.id', 'cities.name')
            ->orderByDesc('wedding_count')
            ->orderBy('cities.name')
            ->limit(5)
            ->get();
        $maxCityWeddings = max(1, (int) $topCities->max('wedding_count'));
        $topCities = $topCities->map(function (object $city) use ($maxCityWeddings): object {
            $city->wedding_count = (int) $city->wedding_count;
            $city->width = (int) max(5, round($city->wedding_count / $maxCityWeddings * 100));

            return $city;
        });

        $dailyVisitorCounts = DB::table('daily_visitors')
            ->whereBetween('visitor_date', [$now->copy()->startOfDay()->subDays(29)->toDateString(), $today])
            ->select('visitor_date')
            ->selectRaw('COUNT(*) as visitor_count')
            ->groupBy('visitor_date')
            ->pluck('visitor_count', 'visitor_date');

        $period = (string) $request->query('period', 'daily');
        if (! in_array($period, ['daily', 'weekly', 'monthly'], true)) {
            $period = 'daily';
        }

        if ($period === 'daily') {
            $bucketList = collect(range(29, 0))->map(function (int $daysAgo) use ($now): array {
                $date = $now->copy()->startOfDay()->subDays($daysAgo);

                return [
                    'key' => $date->toDateString(),
                    'date' => $date->toDateString(),
                    'label' => $date->format('d/m'),
                    'range_label' => $date->format('d M Y'),
                    'start' => $date->copy()->startOfDay(),
                    'end' => $date->copy()->endOfDay(),
                ];
            });
            $periodRangeLabel = '30 hari terakhir';
        } elseif ($period === 'weekly') {
            $currentWeekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $bucketList = collect(range(11, 0))->map(function (int $weeksAgo) use ($currentWeekStart): array {
                $start = $currentWeekStart->copy()->subWeeks($weeksAgo)->startOfDay();
                $end = $start->copy()->addDays(6)->endOfDay();

                return [
                    'key' => $start->toDateString(),
                    'date' => $start->toDateString(),
                    'label' => $start->format('d/m'),
                    'range_label' => $start->format('d M').' – '.$end->format('d M Y'),
                    'start' => $start,
                    'end' => $end,
                ];
            });
            $periodRangeLabel = '12 minggu terakhir';
        } else {
            $currentMonthStart = $now->copy()->startOfMonth();
            $bucketList = collect(range(11, 0))->map(function (int $monthsAgo) use ($currentMonthStart, $monthNames): array {
                $start = $currentMonthStart->copy()->subMonths($monthsAgo)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $monthIndex = (int) $start->format('n');

                return [
                    'key' => $start->toDateString(),
                    'date' => $start->toDateString(),
                    'label' => $monthNames[$monthIndex].' '.$start->format('y'),
                    'range_label' => $monthNames[$monthIndex].' '.$start->format('Y'),
                    'start' => $start,
                    'end' => $end,
                ];
            });
            $periodRangeLabel = '12 bulan terakhir';
        }

        $periodStart = $bucketList->first()['start'];
        $bucketKeyByDate = [];
        foreach ($bucketList as $bucket) {
            $cursor = $bucket['start']->copy()->startOfDay();
            $lastDate = $bucket['end']->copy()->startOfDay()->min($now->copy()->startOfDay());
            while ($cursor->lte($lastDate)) {
                $bucketKeyByDate[$cursor->toDateString()] = $bucket['key'];
                $cursor->addDay();
            }
        }

        $periodTrafficRows = DB::table('daily_visitors')
            ->whereBetween('visitor_date', [$periodStart->toDateString(), $today])
            ->get(['visitor_date', 'source', 'country']);
        $rowsByBucket = $periodTrafficRows->groupBy(
            fn (object $row): string => $bucketKeyByDate[Carbon::parse($row->visitor_date)->toDateString()] ?? ''
        );
        $bucketTotals = $bucketList->mapWithKeys(
            fn (array $bucket): array => [$bucket['key'] => $rowsByBucket->get($bucket['key'], collect())->count()]
        );
        $maxBucketVisitors = max(1, (int) $bucketTotals->max());
        $dailyVisitors = $bucketList->map(function (array $bucket) use ($bucketTotals, $maxBucketVisitors): array {
            $count = (int) $bucketTotals->get($bucket['key'], 0);

            return [
                'date' => $bucket['date'],
                'label' => $bucket['label'],
                'range_label' => $bucket['range_label'],
                'count' => $count,
                'height' => $count > 0 ? (int) max(5, round($count / $maxBucketVisitors * 100)) : 0,
            ];
        });

        $sourceCounts = $periodTrafficRows
            ->groupBy(fn (object $row): string => filled($row->source) ? (string) $row->source : 'Tidak diketahui')
            ->map(fn (Collection $rows, string $source): object => (object) [
                'source' => $source,
                'visitor_count' => $rows->count(),
            ])
            ->sortByDesc('visitor_count')
            ->values();
        $trafficTotal = (int) $sourceCounts->sum('visitor_count');
        $trafficRows = $sourceCounts->all();
        if (count($trafficRows) > 6) {
            $rest = array_splice($trafficRows, 5);
            $trafficRows[] = (object) [
                'source' => 'Lainnya',
                'visitor_count' => array_sum(array_map(static fn (object $row): int => (int) $row->visitor_count, $rest)),
            ];
        }
        $trafficPalette = ['#8A9A5B', '#C4A15B', '#C99C91', '#8FA9B5', '#A38B50', '#6C825F'];
        $trafficSources = collect($trafficRows)->values()->map(function (object $row, int $index) use ($trafficTotal, $trafficPalette): array {
            $count = (int) $row->visitor_count;

            return [
                'source' => (string) $row->source,
                'count' => $count,
                'percent' => $trafficTotal > 0 ? round($count / $trafficTotal * 100, 1) : 0,
                'color' => $trafficPalette[$index % count($trafficPalette)],
            ];
        });

        $sourceColorMap = $trafficSources->pluck('color', 'source')->all();
        $dailyTrafficSources = $bucketList->map(function (array $bucket) use ($rowsByBucket, $sourceColorMap, $trafficPalette): array {
            $rows = $rowsByBucket->get($bucket['key'], collect());
            $total = $rows->count();
            $sources = $rows
                ->groupBy(fn (object $row): string => filled($row->source) ? (string) $row->source : 'Tidak diketahui')
                ->map(fn (Collection $sourceRows, string $source): object => (object) [
                    'source' => $source,
                    'visitor_count' => $sourceRows->count(),
                ])
                ->sortByDesc('visitor_count')
                ->values()
                ->map(function (object $row, int $index) use ($total, $sourceColorMap, $trafficPalette): array {
                    $count = (int) $row->visitor_count;
                    $source = (string) $row->source;

                    return [
                        'source' => $source,
                        'count' => $count,
                        'percent' => $total > 0 ? round($count / $total * 100, 1) : 0,
                        'color' => $sourceColorMap[$source] ?? $trafficPalette[$index % count($trafficPalette)],
                    ];
                });

            return [
                'date' => $bucket['date'],
                'label' => $bucket['label'],
                'range_label' => $bucket['range_label'],
                'total' => $total,
                'sources' => $sources->all(),
            ];
        });

        $todayVisits = DB::table('visitor_visits')
            ->whereBetween('visited_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->get(['visited_at', 'visitor_hash']);
        $hourlyCounts = $todayVisits
            ->groupBy(fn (object $visit): string => Carbon::parse($visit->visited_at)->format('G'))
            ->map(fn (Collection $rows): array => [
                'visits' => $rows->count(),
                'unique' => $rows->pluck('visitor_hash')->unique()->count(),
            ]);
        $maxHourlyVisits = max(1, (int) $hourlyCounts->max(fn (array $row): int => $row['visits']));
        $hourlyVisitors = collect(range(0, 23))
            ->map(function (int $hour) use ($hourlyCounts, $maxHourlyVisits): array {
                $row = $hourlyCounts->get((string) $hour, ['visits' => 0, 'unique' => 0]);
                $count = (int) $row['visits'];

                return [
                    'hour' => $hour,
                    'label' => sprintf('%02d', $hour),
                    'count' => $count,
                    'unique' => (int) $row['unique'],
                    'height' => $count > 0 ? (int) max(5, round($count / $maxHourlyVisits * 100)) : 0,
                ];
            });

        $countryRange = (string) $request->query('country_range', '30d');
        if (! in_array($countryRange, ['today', '7d', '30d'], true)) {
            $countryRange = '30d';
        }
        $countryRangeLabel = [
            'today' => 'Hari ini',
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
        ][$countryRange];
        $countryRangeDays = ['today' => 1, '7d' => 7, '30d' => 30][$countryRange];
        $countryRangeStart = $now->copy()->startOfDay()->subDays($countryRangeDays - 1);
        $countryVisitorRows = DB::table('daily_visitors')
            ->whereBetween('visitor_date', [$countryRangeStart->toDateString(), $today])
            ->get(['country']);

        $countryCounts = $countryVisitorRows
            ->groupBy(fn (object $row): string => \App\Support\Country::label((string) ($row->country ?? '')))
            ->map(fn (Collection $rows, string $label): object => (object) [
                'country' => $label,
                'visitor_count' => $rows->count(),
            ])
            ->sortByDesc('visitor_count')
            ->values();
        $countryTotal = (int) $countryCounts->sum('visitor_count');

        // Indonesia selalu ditampilkan paling atas sebagai fokus utama.
        $indonesiaCount = (int) ($countryCounts->firstWhere('country', 'Indonesia')->visitor_count ?? 0);
        $otherRows = $countryCounts
            ->reject(fn (object $row): bool => $row->country === 'Indonesia')
            ->values()
            ->all();
        if (count($otherRows) > 5) {
            $rest = array_splice($otherRows, 4);
            $otherRows[] = (object) [
                'country' => 'Lainnya',
                'visitor_count' => array_sum(array_map(static fn (object $row): int => (int) $row->visitor_count, $rest)),
            ];
        }
        $countryRows = array_merge([
            (object) [
                'country' => 'Indonesia',
                'visitor_count' => $indonesiaCount,
                'highlight' => true,
            ],
        ], $otherRows);

        $countryPalette = ['#2563EB', '#06B6D4', '#F97316', '#3B82F6', '#93C5FD', '#1D4ED8'];
        $trafficCountries = collect($countryRows)->values()->map(function (object $row, int $index) use ($countryTotal, $countryPalette): array {
            $count = (int) $row->visitor_count;
            $highlight = (bool) ($row->highlight ?? false);

            return [
                'country' => (string) $row->country,
                'count' => $count,
                'percent' => $countryTotal > 0 ? round($count / $countryTotal * 100, 1) : 0,
                'color' => $highlight ? '#DC2626' : $countryPalette[($index - 1) % count($countryPalette)],
                'highlight' => $highlight,
            ];
        });

        $deviceRange = (string) $request->query('device_range', '30d');
        if (! in_array($deviceRange, ['today', '7d', '30d'], true)) {
            $deviceRange = '30d';
        }
        $deviceRangeLabel = [
            'today' => 'Hari ini',
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
        ][$deviceRange];
        $deviceRangeDays = ['today' => 1, '7d' => 7, '30d' => 30][$deviceRange];
        $deviceRangeStart = $now->copy()->startOfDay()->subDays($deviceRangeDays - 1);
        $deviceRows = DB::table('daily_visitors')
            ->whereBetween('visitor_date', [$deviceRangeStart->toDateString(), $today])
            ->get(['device_type', 'device_os', 'device_browser', 'device_brand']);

        $deviceTypes = $this->deviceTypeDistribution($deviceRows);
        $deviceOperatingSystems = $this->deviceDistribution(
            $deviceRows,
            'device_os',
            fn (?string $os): string => Device::osLabel($os),
            ['#2563EB', '#06B6D4', '#F97316', '#3B82F6', '#93C5FD', '#1D4ED8'],
        );
        $deviceBrowsers = $this->deviceDistribution(
            $deviceRows,
            'device_browser',
            fn (?string $browser): string => Device::browserLabel($browser),
            ['#8A9A5B', '#C4A15B', '#C99C91', '#8FA9B5', '#A38B50', '#6C825F'],
        );
        $deviceBrands = $this->deviceDistribution(
            $deviceRows,
            'device_brand',
            fn (?string $brand): string => Device::brandLabel($brand),
            ['#6C825F', '#8FA9B5', '#C4A15B', '#C99C91', '#A38B50', '#8A9A5B'],
        );

        $visitorsLast7Days = collect(range(0, 6))
            ->sum(fn (int $daysAgo): int => (int) $dailyVisitorCounts->get($now->copy()->startOfDay()->subDays($daysAgo)->toDateString(), 0));
        $visitorsPrevious7Days = collect(range(7, 13))
            ->sum(fn (int $daysAgo): int => (int) $dailyVisitorCounts->get($now->copy()->startOfDay()->subDays($daysAgo)->toDateString(), 0));
        $visitorsChange = $visitorsPrevious7Days > 0
            ? round(($visitorsLast7Days - $visitorsPrevious7Days) / $visitorsPrevious7Days * 100, 1)
            : ($visitorsLast7Days > 0 ? 100.0 : null);
        $topTraffic = $trafficSources->first();
        $newCustomersThisMonth = User::query()
            ->where('role', 'customer')
            ->where('created_at', '>=', $currentMonth)
            ->count();
        $newWeddingsThisMonth = Wedding::query()
            ->where('created_at', '>=', $currentMonth)
            ->count();

        $eventWindowStart = $now->copy()->startOfDay()->subDays(29);
        $registerClicks = DB::table('landing_events')
            ->where('name', 'register_click')
            ->whereBetween('created_at', [$eventWindowStart, $now])
            ->selectRaw('DATE(created_at) as event_date, COUNT(*) as click_count')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('click_count', 'event_date');
        $maxRegisterClicks = max(1, (int) $registerClicks->max());
        $registerDaily = collect(range(29, 0))
            ->map(function (int $daysAgo) use ($now, $registerClicks, $maxRegisterClicks): array {
                $date = $now->copy()->startOfDay()->subDays($daysAgo);
                $count = (int) $registerClicks->get($date->toDateString(), 0);

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('d/m'),
                    'count' => $count,
                    'height' => $count > 0 ? (int) max(5, round($count / $maxRegisterClicks * 100)) : 0,
                ];
            });
        $registerClicksTotal = (int) $registerClicks->sum();
        $registerUniqueTotal = DB::table('landing_events')
            ->where('name', 'register_click')
            ->whereBetween('created_at', [$eventWindowStart, $now])
            ->distinct()
            ->count('visitor_hash');
        $registerPositions = DB::table('landing_events')
            ->where('name', 'register_click')
            ->whereBetween('created_at', [$eventWindowStart, $now])
            ->selectRaw("COALESCE(NULLIF(label, ''), 'Halaman') as label, COUNT(*) as click_count")
            ->groupBy(DB::raw("COALESCE(NULLIF(label, ''), 'Halaman')"))
            ->orderByDesc('click_count')
            ->get()
            ->map(fn (object $row): array => [
                'label' => (string) $row->label,
                'count' => (int) $row->click_count,
            ])
            ->values();

        return [
            'stats' => [
                'weddings' => Wedding::query()->count(),
                'dated_weddings' => Wedding::query()->whereNotNull('wedding_date')->count(),
                'upcoming_90_days' => Wedding::query()
                    ->whereBetween('wedding_date', [$today, $now->copy()->addDays(90)->toDateString()])
                    ->count(),
                'cities_in_use' => Wedding::query()->whereNotNull('venue_city_id')->distinct()->count('venue_city_id'),
            ],
            'growth' => $growth,
            'user_growth' => [
                'period' => [
                    'start' => $growthStart->toDateString(),
                    'end' => $growthEnd->toDateString(),
                    'label' => $formatGrowthDate($growthStart).' - '.$formatGrowthDate($growthEnd),
                    'days' => $growthDayCount,
                    'default_start' => $defaultGrowthStart->toDateString(),
                    'default_end' => $defaultGrowthEnd->toDateString(),
                    'max_end' => $todayDate->toDateString(),
                    'is_default' => $growthStart->toDateString() === $defaultGrowthStart->toDateString()
                        && $growthEnd->toDateString() === $defaultGrowthEnd->toDateString(),
                ],
                'daily' => $userGrowthDaily,
                'summary' => [
                    'new_accounts' => $growthNewAccounts,
                    'total_accounts' => $accountsBeforeGrowthRange + $growthNewAccounts,
                    'average_per_day' => $growthDayCount > 0 ? round($growthNewAccounts / $growthDayCount, 1) : 0.0,
                    'peak_count' => $growthPeakCount,
                    'peak_label' => $growthPeakLabel,
                ],
            ],
            'upcoming_months' => $upcomingMonths,
            'top_cities' => $topCities,
            'daily_visitors' => $dailyVisitors,
            'traffic_sources' => $trafficSources,
            'traffic_total' => $trafficTotal,
            'daily_traffic_sources' => $dailyTrafficSources,
            'period' => [
                'key' => $period,
                'label' => ['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan'][$period],
                'range_label' => $periodRangeLabel,
                'days' => (int) $periodStart->copy()->startOfDay()->diffInDays($now->copy()->startOfDay()) + 1,
                'buckets' => $bucketList->count(),
            ],
            'hourly_visitors' => $hourlyVisitors,
            'hourly_total' => $todayVisits->count(),
            'hourly_unique_total' => $todayVisits->pluck('visitor_hash')->unique()->count(),
            'traffic_countries' => $trafficCountries,
            'country_total' => $countryTotal,
            'country_period' => [
                'key' => $countryRange,
                'label' => ['today' => 'Hari ini', '7d' => '7 hari', '30d' => '30 hari'][$countryRange],
                'range_label' => $countryRangeLabel,
                'days' => $countryRangeDays,
            ],
            'device_period' => [
                'key' => $deviceRange,
                'label' => ['today' => 'Hari ini', '7d' => '7 hari', '30d' => '30 hari'][$deviceRange],
                'range_label' => $deviceRangeLabel,
                'days' => $deviceRangeDays,
            ],
            'device_types' => $deviceTypes,
            'device_total' => $deviceRows->count(),
            'device_operating_systems' => $deviceOperatingSystems,
            'device_browsers' => $deviceBrowsers,
            'device_brands' => $deviceBrands,
            'register_events' => [
                'clicks_today' => (int) $registerClicks->get($today, 0),
                'clicks_30_days' => $registerClicksTotal,
                'unique_30_days' => $registerUniqueTotal,
                'conversion' => $trafficTotal > 0 ? round($registerUniqueTotal / $trafficTotal * 100, 1) : 0.0,
                'daily' => $registerDaily,
                'positions' => $registerPositions,
            ],
            'summary' => [
                'visitors_today' => (int) $dailyVisitorCounts->get($today, 0),
                'visitors_7_days' => $visitorsLast7Days,
                'visitors_change' => $visitorsChange,
                'new_customers_month' => $newCustomersThisMonth,
                'new_weddings_month' => $newWeddingsThisMonth,
                'top_traffic_source' => $topTraffic['source'] ?? null,
                'top_traffic_percent' => $topTraffic['percent'] ?? 0,
                'top_traffic_count' => $topTraffic['count'] ?? 0,
                'top_traffic_country' => $trafficCountries->first()['country'] ?? null,
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    private function parseDashboardDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date instanceof Carbon && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * @return array<int, array{key: string, label: string, count: int, percent: float, color: string}>
     */
    private function deviceTypeDistribution(Collection $rows): array
    {
        $total = $rows->count();

        if ($total === 0) {
            return [];
        }

        $labels = [
            'mobile' => Device::typeLabel('mobile'),
            'desktop' => Device::typeLabel('desktop'),
            'tablet' => Device::typeLabel('tablet'),
            'bot' => Device::typeLabel('bot'),
            'unknown' => Device::typeLabel(null),
        ];
        $colors = [
            'mobile' => '#8A9A5B',
            'desktop' => '#8FA9B5',
            'tablet' => '#C4A15B',
            'bot' => '#C99C91',
            'unknown' => '#D9D7D0',
        ];
        $counts = $rows->countBy(
            fn (object $row): string => filled($row->device_type) ? (string) $row->device_type : 'unknown'
        );

        return collect($labels)
            ->map(function (string $label, string $key) use ($counts, $total, $colors): array {
                $count = (int) $counts->get($key, 0);

                return [
                    'key' => $key,
                    'label' => $label,
                    'count' => $count,
                    'percent' => round($count / $total * 100, 1),
                    'color' => $colors[$key],
                ];
            })
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{label: string, count: int, percent: float, color: string}>
     */
    private function deviceDistribution(Collection $rows, string $column, callable $label, array $palette, int $limit = 6): array
    {
        $total = $rows->count();

        if ($total === 0) {
            return [];
        }

        $groups = $rows
            ->groupBy(fn (object $row): string => filled($row->{$column} ?? null) ? (string) $row->{$column} : 'unknown')
            ->map(fn (Collection $group, string $key): array => [
                'label' => (string) $label($key === 'unknown' ? null : $key),
                'count' => $group->count(),
            ])
            ->sortBy([['count', 'desc'], ['label', 'asc']])
            ->values();

        if ($groups->count() > $limit) {
            $remaining = $groups->slice($limit - 1);
            $groups = $groups->take($limit - 1)->push([
                'label' => 'Lainnya',
                'count' => (int) $remaining->sum('count'),
            ]);
        }

        return $groups
            ->values()
            ->map(function (array $row, int $index) use ($total, $palette): array {
                $count = (int) $row['count'];

                return [
                    'label' => (string) $row['label'],
                    'count' => $count,
                    'percent' => round($count / $total * 100, 1),
                    'color' => $palette[$index % count($palette)],
                ];
            })
            ->all();
    }

    public function settings(): View
    {
        $settings = DB::table('app_settings')
            ->whereIn('key', [
                'donation_url',
                'donation_prompt_enabled',
                'promotion_ends_at',
                'organizer_contact_name',
                'organizer_contact_email',
                'organizer_whatsapp_number',
                'organizer_notification_email',
                'ad_tracking_enabled',
                'meta_pixel_id',
                'tiktok_pixel_id',
                'google_ads_conversion_id',
                'google_ads_conversion_label',
                'adsense_enabled',
                'adsense_publisher_id',
                'adsense_landing_slot_id',
                'adsense_dashboard_slot_id',
                'ai_assistant_enabled',
                'app_theme',
                'firebase_api_key',
                'firebase_auth_domain',
                'firebase_project_id',
                'firebase_messaging_sender_id',
                'firebase_app_id',
                'firebase_vapid_key',
                'firebase_service_account_json',
                'firebase_server_key',
            ])
            ->pluck('value', 'key');

        return view('admin.settings', [
            'appThemes' => AppTheme::themes(),
            'currentAppTheme' => AppTheme::currentKey(),
            'donationUrl' => $settings->get('donation_url') ?? config('donation.url'),
            'donationPromptEnabled' => $settings->has('donation_prompt_enabled')
                ? $settings->get('donation_prompt_enabled') === '1'
                : true,
            'promotionEndsAt' => filled($settings->get('promotion_ends_at'))
                ? Carbon::parse($settings->get('promotion_ends_at'))
                    ->setTimezone(config('app.timezone'))
                    ->format('Y-m-d\TH:i')
                : '',
            'organizerContact' => [
                'name' => $settings->get('organizer_contact_name', ''),
                'email' => $settings->get('organizer_contact_email', ''),
                'whatsapp' => $settings->get('organizer_whatsapp_number', ''),
                'notificationEmail' => $settings->get('organizer_notification_email', ''),
            ],
            'adTracking' => [
                'enabled' => $settings->get('ad_tracking_enabled') === '1',
                'meta_pixel_id' => $settings->get('meta_pixel_id', ''),
                'tiktok_pixel_id' => $settings->get('tiktok_pixel_id', ''),
                'google_ads_conversion_id' => $settings->get('google_ads_conversion_id', ''),
                'google_ads_conversion_label' => $settings->get('google_ads_conversion_label', ''),
            ],
            'adSense' => [
                'enabled' => $settings->get('adsense_enabled') === '1',
                'publisher_id' => $settings->get('adsense_publisher_id', ''),
                'landing_slot_id' => $settings->get('adsense_landing_slot_id', ''),
                'dashboard_slot_id' => $settings->get('adsense_dashboard_slot_id', ''),
            ],
            'aiAssistantEnabled' => $settings->has('ai_assistant_enabled')
                ? $settings->get('ai_assistant_enabled') === '1'
                : true,
            'proReportSettings' => ProReportSettings::current(),
            'midtransSettings' => MidtransSettings::current(),
            'firebaseSettings' => [
                'api_key' => (string) $settings->get('firebase_api_key', ''),
                'auth_domain' => (string) $settings->get('firebase_auth_domain', ''),
                'project_id' => (string) $settings->get('firebase_project_id', ''),
                'messaging_sender_id' => (string) $settings->get('firebase_messaging_sender_id', ''),
                'app_id' => (string) $settings->get('firebase_app_id', ''),
                'vapid_key' => (string) $settings->get('firebase_vapid_key', ''),
                'service_account_json' => (string) $settings->get('firebase_service_account_json', ''),
                'server_key' => (string) $settings->get('firebase_server_key', ''),
            ],
        ]);
    }

    public function updateFirebaseSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'firebase_api_key' => ['nullable', 'string', 'max:255'],
            'firebase_auth_domain' => ['nullable', 'string', 'max:255'],
            'firebase_project_id' => ['nullable', 'string', 'max:255'],
            'firebase_messaging_sender_id' => ['nullable', 'string', 'max:255'],
            'firebase_app_id' => ['nullable', 'string', 'max:255'],
            'firebase_vapid_key' => ['nullable', 'string', 'max:255'],
            'firebase_server_key' => ['nullable', 'string', 'max:255'],
            'firebase_service_account_json' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (blank($value)) {
                    return;
                }
                $decoded = json_decode((string) $value, true);
                if (! is_array($decoded)
                    || blank($decoded['client_email'] ?? null)
                    || blank($decoded['private_key'] ?? null)
                    || blank($decoded['project_id'] ?? null)) {
                    $fail('Service account JSON harus berisi client_email, private_key, dan project_id.');
                }
            }],
        ]);

        $now = now();
        $settingsMap = [
            'firebase_api_key' => $validated['firebase_api_key'] ?? null,
            'firebase_auth_domain' => $validated['firebase_auth_domain'] ?? null,
            'firebase_project_id' => $validated['firebase_project_id'] ?? null,
            'firebase_messaging_sender_id' => $validated['firebase_messaging_sender_id'] ?? null,
            'firebase_app_id' => $validated['firebase_app_id'] ?? null,
            'firebase_vapid_key' => $validated['firebase_vapid_key'] ?? null,
            'firebase_server_key' => $validated['firebase_server_key'] ?? null,
            'firebase_service_account_json' => $validated['firebase_service_account_json'] ?? null,
        ];

        $rows = [];
        foreach ($settingsMap as $key => $value) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'key' => $key,
                'value' => trim((string) $value),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Pengaturan Firebase berhasil diperbarui.');
    }

    public function updateAppThemeSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_theme' => ['required', 'string', Rule::in(array_keys(AppTheme::themes()))],
        ]);

        $now = now();
        DB::table('app_settings')->upsert([[
            'id' => (string) Str::uuid(),
            'key' => 'app_theme',
            'value' => $validated['app_theme'],
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['key'], ['value', 'updated_at']);

        AppTheme::flush();

        return redirect()->route('admin.settings')->with('status', 'Warna aplikasi berhasil diperbarui.');
    }

    public function updateAiAssistantSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ai_assistant_enabled' => ['nullable', 'boolean'],
        ]);

        $now = now();
        DB::table('app_settings')->upsert([[
            'id' => (string) Str::uuid(),
            'key' => 'ai_assistant_enabled',
            'value' => $request->boolean('ai_assistant_enabled') ? '1' : '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with(
            'status',
            $request->boolean('ai_assistant_enabled')
                ? 'AI Assistant berhasil diaktifkan.'
                : 'AI Assistant berhasil dinonaktifkan.',
        );
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'donation_url' => ['required', 'url:https', 'max:2048'],
        ]);
        $now = now();

        DB::table('app_settings')->upsert(
            [[
                'id' => (string) Str::uuid(),
                'key' => 'donation_url',
                'value' => $validated['donation_url'],
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['key'],
            ['value', 'updated_at'],
        );

        return redirect()->route('admin.settings')->with('status', 'Tautan donasi berhasil diperbarui.');
    }

    public function updateDonationPromptSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'donation_prompt_enabled' => ['nullable', 'boolean'],
        ]);
        $now = now();

        DB::table('app_settings')->upsert([[
            'id' => (string) Str::uuid(),
            'key' => 'donation_prompt_enabled',
            'value' => $request->boolean('donation_prompt_enabled') ? '1' : '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with(
            'status',
            $request->boolean('donation_prompt_enabled')
                ? 'Modal donasi berhasil diaktifkan untuk customer.'
                : 'Modal donasi berhasil dinonaktifkan untuk customer.',
        );
    }

    public function updatePromotionSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'promotion_ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);
        $promotionEndsAt = filled($validated['promotion_ends_at'] ?? null)
            ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['promotion_ends_at'], config('app.timezone'))
                ->toIso8601String()
            : '';
        $now = now();

        DB::table('app_settings')->upsert([[
            'id' => (string) Str::uuid(),
            'key' => 'promotion_ends_at',
            'value' => $promotionEndsAt,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Batas promo gratis berhasil diperbarui.');
    }

    public function updateProReportSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pro_report_price' => ['nullable', 'regex:/^\d{1,10}$/'],
            'pro_report_payment_instructions' => ['nullable', 'string', 'max:2000'],
            'pro_report_whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s().-]{7,19}$/'],
        ]);

        $whatsapp = trim((string) ($validated['pro_report_whatsapp_number'] ?? ''));
        $digits = preg_replace('/\D+/', '', $whatsapp) ?? '';
        if ($whatsapp !== '' && strlen($digits) < 9) {
            throw ValidationException::withMessages([
                'pro_report_whatsapp_number' => 'Nomor WhatsApp minimal 9 digit.',
            ]);
        }

        $price = ltrim((string) ($validated['pro_report_price'] ?? ''), '0');
        $priceValue = (int) $price;

        if ($priceValue > 0 && $priceValue < 1000) {
            throw ValidationException::withMessages([
                'pro_report_price' => 'Harga Premium minimal Rp 1.000.',
            ]);
        }

        if (MidtransSettings::isPaymentEnabled() && $priceValue < 1000) {
            throw ValidationException::withMessages([
                'pro_report_price' => 'Harga Premium minimal Rp 1.000 saat pembayaran otomatis aktif.',
            ]);
        }

        $values = [
            'pro_report_price' => $price,
            'pro_report_payment_instructions' => trim((string) ($validated['pro_report_payment_instructions'] ?? '')),
            'pro_report_whatsapp_number' => $whatsapp,
        ];
        $now = now();
        $rows = collect($values)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Pengaturan Laporan PDF Premium berhasil disimpan.');
    }

    public function updateMidtransSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'midtrans_mode' => ['required', 'string', Rule::in(MidtransSettings::MODES)],
            'midtrans_server_key' => ['nullable', 'string', 'max:255'],
            'midtrans_client_key' => ['nullable', 'string', 'max:255'],
            'midtrans_payment_enabled' => ['nullable', 'boolean'],
        ]);

        $mode = (string) $validated['midtrans_mode'];
        $serverKey = trim((string) ($validated['midtrans_server_key'] ?? ''));
        $clientKey = trim((string) ($validated['midtrans_client_key'] ?? ''));
        $enabled = $request->boolean('midtrans_payment_enabled');
        $current = MidtransSettings::current();
        $modeChanged = MidtransSettings::keysMode() !== $mode;
        $errors = [];

        if ($modeChanged) {
            if ($serverKey === '') {
                $errors['midtrans_server_key'] = 'Server Key wajib diisi ulang saat mengganti mode.';
            }
            if ($clientKey === '') {
                $errors['midtrans_client_key'] = 'Client Key wajib diisi ulang saat mengganti mode.';
            } elseif ($current['client_key'] !== '' && $clientKey === $current['client_key']) {
                $errors['midtrans_client_key'] = 'Client Key untuk mode baru wajib diisi ulang.';
            }
        }

        if ($enabled && ProReportSettings::current()['price'] < 1000) {
            $errors['midtrans_payment_enabled'] = 'Isi Harga Premium minimal Rp 1.000 sebelum mengaktifkan pembayaran.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        MidtransSettings::persist($mode, $serverKey !== '' ? $serverKey : null, $clientKey, $enabled);

        return redirect()->route('admin.settings')->with('status', 'Pengaturan pembayaran Midtrans berhasil disimpan.');
    }

    public function updateWeddingOrganizerSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organizer_contact_name' => ['required', 'string', 'max:120'],
            'organizer_contact_email' => ['required', 'email:rfc', 'max:254'],
            'organizer_whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s().-]{7,19}$/'],
            'organizer_notification_email' => ['nullable', 'email:rfc', 'max:254'],
        ]);
        $values = [
            'organizer_contact_name' => trim($validated['organizer_contact_name']),
            'organizer_contact_email' => strtolower($validated['organizer_contact_email']),
            'organizer_whatsapp_number' => trim($validated['organizer_whatsapp_number'] ?? ''),
            'organizer_notification_email' => strtolower(trim($validated['organizer_notification_email'] ?? '')),
        ];
        $now = now();
        $rows = collect($values)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Kontak Wedding Organizer berhasil diperbarui.');
    }

    public function updateAdTrackingSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ad_tracking_enabled' => ['nullable', 'boolean'],
            'meta_pixel_id' => ['nullable', 'string', 'regex:/^\d{5,20}$/'],
            'tiktok_pixel_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{6,32}$/'],
            'google_ads_conversion_id' => ['nullable', 'string', 'regex:/^AW-\d{6,20}$/', 'required_with:google_ads_conversion_label'],
            'google_ads_conversion_label' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,128}$/', 'required_with:google_ads_conversion_id'],
        ]);

        $enabled = $request->boolean('ad_tracking_enabled');
        $hasPixel = filled($validated['meta_pixel_id'] ?? null)
            || filled($validated['tiktok_pixel_id'] ?? null)
            || filled($validated['google_ads_conversion_id'] ?? null);

        if ($enabled && ! $hasPixel) {
            throw ValidationException::withMessages([
                'ad_tracking_enabled' => 'Tambahkan minimal satu ID pixel sebelum mengaktifkan tracking.',
            ]);
        }

        $now = now();
        $settings = [
            'ad_tracking_enabled' => $enabled ? '1' : '0',
            'meta_pixel_id' => $validated['meta_pixel_id'] ?? '',
            'tiktok_pixel_id' => $validated['tiktok_pixel_id'] ?? '',
            'google_ads_conversion_id' => $validated['google_ads_conversion_id'] ?? '',
            'google_ads_conversion_label' => $validated['google_ads_conversion_label'] ?? '',
        ];
        $rows = collect($settings)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Pengaturan pixel iklan berhasil disimpan.');
    }

    public function updateAdSenseSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'adsense_enabled' => ['nullable', 'boolean'],
            'adsense_publisher_id' => ['nullable', 'string', 'regex:/^ca-pub-\d{16}$/'],
            'adsense_landing_slot_id' => ['nullable', 'string', 'regex:/^\d{6,20}$/'],
            'adsense_dashboard_slot_id' => ['nullable', 'string', 'regex:/^\d{6,20}$/'],
        ]);

        $enabled = $request->boolean('adsense_enabled');
        $publisherId = $validated['adsense_publisher_id'] ?? '';
        $landingSlotId = $validated['adsense_landing_slot_id'] ?? '';
        $dashboardSlotId = $validated['adsense_dashboard_slot_id'] ?? '';

        if ($enabled && (! $publisherId || (! $landingSlotId && ! $dashboardSlotId))) {
            throw ValidationException::withMessages([
                'adsense_enabled' => 'Isi Publisher ID dan minimal satu ID slot iklan sebelum mengaktifkan AdSense.',
            ]);
        }

        $now = now();
        $settings = [
            'adsense_enabled' => $enabled ? '1' : '0',
            'adsense_publisher_id' => $publisherId,
            'adsense_landing_slot_id' => $landingSlotId,
            'adsense_dashboard_slot_id' => $dashboardSlotId,
        ];
        $rows = collect($settings)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return redirect()->route('admin.settings')->with('status', 'Pengaturan Google AdSense berhasil disimpan.');
    }

    public function onboarding(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $scenarios = DB::table('budget_scenarios')->orderBy('amount')->get();
        $scenarioItems = DB::table('budget_scenario_items')
            ->whereIn('scenario_id', $scenarios->pluck('id'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('scenario_id');

        return Inertia::render('Auth/Onboarding', [
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'scenarios' => $scenarios->map(fn (object $scenario): array => [
                'id' => (string) $scenario->id,
                'name' => $scenario->name,
                'amount' => (int) $scenario->amount,
                'items' => $scenarioItems->get($scenario->id, collect())
                    ->map(fn (object $item): array => [
                        'label' => $item->label,
                        'amount' => (int) $item->amount,
                    ])
                    ->values(),
            ])->values(),
            'minimumWeddingDate' => now()->toDateString(),
            'initial' => [
                'bride_name' => old('bride_name', ''),
                'groom_name' => old('groom_name', ''),
                'wedding_date' => old('wedding_date', session('registration_wedding_date', '')),
                'venue_city_id' => old('venue_city_id', ''),
                'budget_mode' => old('budget_mode', ''),
                'budget_scenario_id' => old('budget_scenario_id', ''),
                'total_budget' => old('total_budget', ''),
                'savings_target' => old('savings_target', 0),
            ],
            'urls' => [
                'home' => route('home'),
                'store' => route('onboarding.store'),
            ],
        ]);
    }

    public function masterData(string $section): View|InertiaResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        $data = match ($section) {
            'cities' => City::query()->withCount(['weddings', 'vendorCatalog'])->orderBy('name')->get(),
            'vendor-categories' => VendorCategory::query()->withCount('vendors')->orderBy('sort_order')->orderBy('name')->get(),
            'vendors' => VendorCatalog::query()->with(['city', 'category'])->orderBy('name')->get(),
            'gift-templates' => GiftItemTemplate::query()->orderBy('sort_order')->orderBy('name')->get(),
            'budget-scenarios' => (function (): Collection {
                $scenarios = DB::table('budget_scenarios')->orderBy('amount')->get();
                $scenarioItems = DB::table('budget_scenario_items')
                    ->whereIn('scenario_id', $scenarios->pluck('id'))
                    ->orderBy('sort_order')
                    ->get()
                    ->groupBy('scenario_id');

                return $scenarios->map(
                    fn (object $scenario): object => (object) [
                        ...(array) $scenario,
                        'items' => $scenarioItems->get($scenario->id, collect()),
                    ],
                );
            })(),
        };

        if ($section === 'vendors') {
            return Inertia::render('Admin/MasterData/Vendors/Index', [
                'sections' => $this->adminSections(),
                'cities' => City::query()->orderBy('name')->get(['id', 'name']),
                'categories' => VendorCategory::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'field_schema']),
                'vendors' => $data->map(fn (VendorCatalog $vendor): array => [
                    'id' => $vendor->id,
                    'city_id' => $vendor->city_id,
                    'city_name' => $vendor->city->name,
                    'vendor_category_id' => $vendor->vendor_category_id,
                    'category_name' => $vendor->category->name,
                    'name' => $vendor->name,
                    'tagline' => $vendor->tagline,
                    'description' => $vendor->description,
                    'address' => $vendor->address,
                    'price_min' => $vendor->price_min,
                    'price_max' => $vendor->price_max,
                    'price_unit' => $vendor->price_unit,
                    'phone' => $vendor->phone,
                    'whatsapp' => $vendor->whatsapp,
                    'email' => $vendor->email,
                    'pic' => $vendor->pic,
                    'instagram' => $vendor->instagram,
                    'image_url' => $vendor->image_url,
                    'website_url' => $vendor->website_url,
                    'video_url' => $vendor->video_url,
                    'note' => $vendor->note,
                    'status' => $vendor->status,
                    'is_verified' => $vendor->is_verified,
                    'is_featured' => $vendor->is_featured,
                    'attributes' => $vendor->categoryAttributes(),
                ])->values(),
                'urls' => [
                    ...$this->adminUrls(),
                    'store' => route('admin.master-data.store', 'vendors'),
                    'updateBase' => route('admin.master-data.index', 'vendors').'/',
                    'destroyBase' => route('admin.master-data.index', 'vendors').'/',
                ],
                'userName' => auth()->user()?->name ?? '',
            ]);
        }

        if ($section === 'cities') {
            return Inertia::render('Admin/MasterData/Cities/Index', [
                'sections' => $this->adminSections(),
                'cities' => $data->map(fn (City $city): array => [
                    'id' => $city->id,
                    'name' => $city->name,
                    'latitude' => $city->latitude,
                    'longitude' => $city->longitude,
                    'weddings_count' => (int) $city->weddings_count,
                    'vendor_catalog_count' => (int) $city->vendor_catalog_count,
                ])->values(),
                'urls' => [
                    ...$this->adminUrls(),
                    'store' => route('admin.master-data.store', 'cities'),
                    'updateBase' => route('admin.master-data.index', 'cities').'/',
                    'destroyBase' => route('admin.master-data.index', 'cities').'/',
                ],
                'userName' => auth()->user()?->name ?? '',
            ]);
        }

        if ($section === 'budget-scenarios') {
            return Inertia::render('Admin/MasterData/BudgetScenarios/Index', [
                'sections' => $this->adminSections(),
                'scenarios' => $data->map(fn (object $scenario): array => [
                    'id' => $scenario->id,
                    'name' => $scenario->name,
                    'amount' => (int) $scenario->amount,
                    'items' => collect($scenario->items)->map(fn ($item): array => [
                        'label' => $item->label,
                        'amount' => (int) $item->amount,
                    ])->values(),
                ])->values(),
                'urls' => [
                    ...$this->adminUrls(),
                    'store' => route('admin.master-data.store', 'budget-scenarios'),
                    'updateBase' => route('admin.master-data.index', 'budget-scenarios').'/',
                    'destroyBase' => route('admin.master-data.index', 'budget-scenarios').'/',
                ],
                'userName' => auth()->user()?->name ?? '',
            ]);
        }

        return view('admin.master-data.index', [
            'section' => $section,
            'sections' => self::MASTER_SECTIONS,
            'data' => $data,
            'cities' => City::query()->orderBy('name')->get(),
            'categories' => VendorCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function storeMasterData(Request $request, string $section): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            $this->storeScenario($request);

            return $this->masterDataRedirect($section, 'Skenario anggaran berhasil ditambahkan.');
        }

        $validated = $this->validateMasterData($request, $section);
        if ($section === 'vendor-categories') {
            $this->createVendorCategory($validated['name']);

            return $this->masterDataRedirect($section, 'Kategori vendor berhasil ditambahkan.');
        }

        if ($section === 'vendors') {
            $image = $validated['image'] ?? null;
            unset($validated['image']);
            if ($image instanceof UploadedFile) {
                $validated['image_path'] = $this->storeVendorImage($image);
            }
        }

        match ($section) {
            'cities' => City::query()->create($validated),
            'vendor-categories' => VendorCategory::query()->create($validated),
            'vendors' => VendorCatalog::query()->create($validated),
            'gift-templates' => GiftItemTemplate::query()->create($validated),
        };

        return $this->masterDataRedirect($section, 'Data master berhasil ditambahkan.');
    }

    public function updateMasterData(Request $request, string $section, string $id): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            $this->updateScenario($request, $id);

            return $this->masterDataRedirect($section, 'Skenario anggaran berhasil diperbarui.');
        }

        $validated = $this->validateMasterData($request, $section, $id);
        if ($section === 'vendor-categories') {
            $category = VendorCategory::query()->findOrFail($id);
            if ($this->isSystemVendorCategory($category)) {
                return $this->masterDataRedirect($section, null, 'Kategori standar tidak dapat diubah.');
            }

            $category->update([
                'name' => $validated['name'],
                'slug' => $this->uniqueVendorCategorySlug($validated['name'], $category->id),
            ]);

            return $this->masterDataRedirect($section, 'Kategori vendor berhasil diperbarui.');
        }

        $model = match ($section) {
            'cities' => City::query()->findOrFail($id),
            'vendor-categories' => VendorCategory::query()->findOrFail($id),
            'vendors' => VendorCatalog::query()->findOrFail($id),
            'gift-templates' => GiftItemTemplate::query()->findOrFail($id),
        };
        $previousImagePath = $section === 'vendors' ? $model->image_path : null;
        if ($section === 'vendors') {
            $image = $validated['image'] ?? null;
            unset($validated['image']);
            if ($image instanceof UploadedFile) {
                $validated['image_path'] = $this->storeVendorImage($image);
            }
        }
        $model->fill($validated)->save();
        if ($section === 'vendors' && $previousImagePath && isset($validated['image_path'])) {
            $this->deleteVendorImage($previousImagePath);
        }

        return $this->masterDataRedirect($section, 'Perubahan data master berhasil disimpan.');
    }

    public function destroyMasterData(string $section, string $id): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            DB::table('budget_scenarios')->where('id', $id)->delete();
        } else {
            $model = match ($section) {
                'cities' => City::query()->withCount(['weddings', 'vendorCatalog'])->findOrFail($id),
                'vendor-categories' => VendorCategory::query()->withCount('vendors')->findOrFail($id),
                'vendors' => VendorCatalog::query()->findOrFail($id),
                'gift-templates' => GiftItemTemplate::query()->findOrFail($id),
            };

            if ($section === 'cities' && ($model->weddings_count > 0 || $model->vendor_catalog_count > 0)) {
                return $this->masterDataRedirect($section, null, 'Kota masih dipakai oleh rencana pernikahan atau katalog vendor.');
            }

            if ($section === 'vendor-categories' && $model->vendors_count > 0) {
                return $this->masterDataRedirect($section, null, 'Kategori masih dipakai oleh katalog vendor.');
            }

            if ($section === 'vendor-categories' && $this->isSystemVendorCategory($model)) {
                return $this->masterDataRedirect($section, null, 'Kategori standar tidak dapat dihapus.');
            }

            $imagePath = $section === 'vendors' ? $model->image_path : null;
            $model->delete();
            if ($imagePath) {
                $this->deleteVendorImage($imagePath);
            }
        }

        return $this->masterDataRedirect($section, 'Data master berhasil dihapus.');
    }

    public function users(Request $request): View
    {
        $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'role' => ['sometimes', 'nullable', Rule::in(['all', 'admin', 'customer'])],
            'method' => ['sometimes', 'nullable', Rule::in(['all', 'google', 'email', 'phone'])],
        ]);
        $query = User::query()
            ->with(['authIdentities:id,user_id,provider'])
            ->withCount(['ownedWeddings', 'weddings']);
        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(fn ($users) => $users
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->query('role') && $request->query('role') !== 'all') {
            $query->where('role', $request->query('role'));
        }
        $method = (string) ($request->query('method') ?: 'all');
        if ($method !== 'all') {
            $query->whereHas('authIdentities', fn ($identities) => $identities->where('provider', $method));
        }

        return view('admin.users.index', [
            'users' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'superadminEmail' => strtolower((string) config('superadmin.email')),
            'methodFilter' => $method,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'customer'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                ...$validated,
                'must_change_password' => true,
            ]);
            $user->authIdentities()->create([
                'provider' => 'email',
                'provider_uid' => strtolower($validated['email']),
            ]);

            return $user;
        });
        $user->sendEmailVerificationNotification();

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dibuat. Tautan verifikasi dikirim dan pengguna wajib mengganti kata sandi saat masuk pertama kali.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'customer'])],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email'))
            && strtolower($validated['email']) !== strtolower((string) config('superadmin.email'))) {
            throw ValidationException::withMessages([
                'email' => 'Email superadmin utama hanya dapat diubah melalui konfigurasi aplikasi.',
            ]);
        }

        $this->protectSuperadminRoleChange($request->user(), $user, $validated['role']);
        $emailChanged = strtolower((string) $user->email) !== strtolower($validated['email']);

        DB::transaction(function () use ($validated, $user, $emailChanged): void {
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ]);
            if ($emailChanged) {
                $emailIdentity = $user->authIdentities()->where('provider', 'email')->first();
                if ($emailIdentity) {
                    $emailIdentity->update(['provider_uid' => strtolower($validated['email'])]);
                } else {
                    $user->authIdentities()->create([
                        'provider' => 'email',
                        'provider_uid' => strtolower($validated['email']),
                    ]);
                }
            }
            if (filled($validated['password'] ?? null)) {
                $user->password = $validated['password'];
                $user->must_change_password = true;
            }
            $user->save();
        });
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $status = $emailChanged
            ? 'Akun diperbarui. Verifikasi alamat email baru untuk mengaktifkan kembali akses.'
            : 'Akun berhasil diperbarui.';

        return redirect()->route('admin.users.index')->with('status', $status);
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email'))) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun superadmin tidak dapat dihapus.']);
        }

        if ($user->ownedWeddings()->exists() || $user->weddings()->exists()) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun memiliki data pernikahan dan tidak dapat dihapus.']);
        }

        if ($user->isAdmin() && User::query()->where('role', 'admin')->count() <= 1) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Admin terakhir tidak dapat dihapus.']);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dihapus.');
    }

    public function weddings(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));
        $phoneTerms = $this->phoneSearchTerms($search);

        $weddings = Wedding::query()
            ->with(['owner', 'members', 'proActivatedBy'])
            ->when($search !== '', function (Builder $query) use ($search, $phoneTerms): void {
                $query->where(function (Builder $weddings) use ($search, $phoneTerms): void {
                    $weddings->whereHas('owner', function (Builder $owner) use ($search, $phoneTerms): void {
                        $this->applyMemberSearch($owner, $search, $phoneTerms);
                    })->orWhereHas('members', function (Builder $members) use ($search, $phoneTerms): void {
                        $this->applyMemberSearch($members, $search, $phoneTerms);
                    });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.weddings.index', [
            'weddings' => $weddings,
            'search' => $search,
        ]);
    }

    public function activateWeddingPro(Request $request, Wedding $wedding): RedirectResponse
    {
        $validated = $request->validate([
            'pro_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $note = trim((string) ($validated['pro_note'] ?? ''));
        $adminId = $request->user()->id;

        $activated = DB::transaction(function () use ($wedding, $adminId, $note): bool {
            $lockedWedding = Wedding::query()->lockForUpdate()->findOrFail($wedding->id);
            if ($lockedWedding->isPro()) {
                if ($lockedWedding->pro_order_id === null) {
                    return false;
                }

                // Jadikan Pro manual agar refund order otomatis tidak mencabutnya.
                $lockedWedding->forceFill([
                    'pro_activated_by' => $adminId,
                    'pro_order_id' => null,
                    'pro_note' => $note !== '' ? $note : null,
                ])->save();

                return true;
            }

            $lockedWedding->forceFill([
                'pro_activated_at' => now(),
                'pro_activated_by' => $adminId,
                'pro_order_id' => null,
                'pro_note' => $note !== '' ? $note : null,
            ])->save();

            return true;
        });

        $status = $activated
            ? 'Status Premium berhasil diaktifkan untuk rencana pernikahan ini.'
            : 'Rencana pernikahan ini sudah berstatus Premium.';

        return redirect()->route('admin.weddings.index')->with('status', $status);
    }

    public function revokeWeddingPro(Wedding $wedding): RedirectResponse
    {
        $revoked = DB::transaction(function () use ($wedding): bool {
            $lockedWedding = Wedding::query()->lockForUpdate()->findOrFail($wedding->id);
            if (! $lockedWedding->isPro()) {
                return false;
            }

            $lockedWedding->forceFill([
                'pro_activated_at' => null,
                'pro_activated_by' => null,
                'pro_order_id' => null,
                'pro_note' => null,
            ])->save();

            return true;
        });

        $status = $revoked
            ? 'Status Premium berhasil dicabut dari rencana pernikahan ini.'
            : 'Rencana pernikahan ini belum berstatus Premium.';

        return redirect()->route('admin.weddings.index')->with('status', $status);
    }

    public function proOrders(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));
        $statuses = [
            ProOrder::STATUS_PENDING,
            ProOrder::STATUS_PAID,
            ProOrder::STATUS_FAILED,
            ProOrder::STATUS_EXPIRED,
            ProOrder::STATUS_REFUNDED,
        ];
        $status = trim((string) $request->query('status', ''));
        if (! in_array($status, $statuses, true)) {
            $status = '';
        }

        $orders = ProOrder::query()
            ->with(['wedding.owner', 'wedding.members', 'user'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $orders) use ($search): void {
                    $orders->where('order_id', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $user) use ($search): void {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('wedding', function (Builder $wedding) use ($search): void {
                            $wedding->where('groom_name', 'like', "%{$search}%")
                                ->orWhere('bride_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.pro-orders.index', [
            'orders' => $orders,
            'search' => $search,
            'status' => $status,
            'statuses' => $statuses,
        ]);
    }

    public function recheckProOrder(
        ProOrder $order,
        MidtransService $midtrans,
        ProOrderPaymentService $payments,
    ): RedirectResponse {
        try {
            $statusPayload = $midtrans->fetchTransactionStatus($order);
            $updated = $payments->confirmAndApply($order, $statusPayload);
        } catch (MidtransException $exception) {
            return redirect()->route('admin.pro-orders.index')->withErrors([
                'recheck' => $exception->getMessage(),
            ]);
        }

        $midtransStatus = strtolower((string) ($updated->raw_notification['transaction_status'] ?? ''));
        if ($midtransStatus === 'partial_refund') {
            $message = 'Status order diperbarui: partial refund tercatat untuk ditinjau.';
        } else {
            $message = match ($updated->status) {
                ProOrder::STATUS_PAID => 'Status order diperbarui: pembayaran berhasil dikonfirmasi.',
                ProOrder::STATUS_FAILED => 'Status order diperbarui: pembayaran gagal.',
                ProOrder::STATUS_EXPIRED => 'Status order diperbarui: pembayaran kedaluwarsa.',
                ProOrder::STATUS_REFUNDED => 'Status order diperbarui: pembayaran dikembalikan.',
                default => 'Status order diperbarui: pembayaran masih pending.',
            };
        }

        return redirect()->route('admin.pro-orders.index')->with('status', $message);
    }

    private function applyMemberSearch(Builder $users, string $search, array $phoneTerms): void
    {
        $users->where(function (Builder $query) use ($search, $phoneTerms): void {
            $query->where('email', 'like', "%{$search}%");
            foreach ($phoneTerms as $phoneTerm) {
                $query->orWhere('phone', 'like', "%{$phoneTerm}%");
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private function phoneSearchTerms(string $search): array
    {
        if (! preg_match('/^\+?[0-9\s().-]{6,}$/', $search)) {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $search) ?? '';
        if (strlen($digits) < 6) {
            return [];
        }

        $terms = [$digits];
        if (str_starts_with($digits, '0')) {
            $terms[] = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $terms[] = '62'.$digits;
        } elseif (str_starts_with($digits, '62')) {
            $terms[] = '0'.substr($digits, 2);
        }

        return array_values(array_unique($terms));
    }

    private function validateMasterData(Request $request, string $section, ?string $id = null): array
    {
        $required = $request->isMethod('POST') ? 'required' : 'sometimes';

        $validated = match ($section) {
            'cities' => $request->validate([
                'name' => [$required, 'string', 'max:120', Rule::unique('cities', 'name')->ignore($id)],
                'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            ]),
            'vendor-categories' => $request->validate([
                'name' => [$required, 'string', 'max:80', Rule::unique('vendor_categories', 'name')->ignore($id)],
            ]),
            'vendors' => $this->validateVendorCatalog($request, $required, $id),
            'gift-templates' => $request->validate([
                'name' => [$required, 'string', 'max:255'],
                'purchase_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
                'purchase_urls' => ['sometimes', 'array', 'max:10'],
                'purchase_urls.*' => ['nullable', 'url:http,https', 'max:2048'],
                'price' => [$required, 'integer', 'min:0'],
                'category' => [$required, 'string', 'max:80'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
            ]),
        };

        if ($section === 'gift-templates' && (array_key_exists('purchase_urls', $validated) || array_key_exists('purchase_url', $validated))) {
            $links = $validated['purchase_urls'] ?? [$validated['purchase_url'] ?? null];
            $links = array_values(array_unique(array_filter(
                $links,
                static fn ($url): bool => is_string($url) && trim($url) !== '',
            )));
            $validated['purchase_urls'] = $links === [] ? null : $links;
            $validated['purchase_url'] = $links[0] ?? null;
        }

        return $validated;
    }

    private function validateVendorCatalog(Request $request, string $required, ?string $id = null): array
    {
        $validated = $request->validate([
            'city_id' => [$required, 'uuid', 'exists:cities,id'],
            'vendor_category_id' => [$required, 'uuid', 'exists:vendor_categories,id'],
            'name' => [$required, 'string', 'max:255'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price_min' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'price_max' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'price_unit' => ['sometimes', 'nullable', Rule::in(['paket', 'pax', 'jam', 'hari', 'item'])],
            'phone' => ['sometimes', 'nullable', 'regex:/^\+?[0-9\s()-]{8,20}$/'],
            'whatsapp' => ['sometimes', 'nullable', 'regex:/^\+?62[0-9]{8,13}$/'],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:255'],
            'pic' => ['sometimes', 'nullable', 'string', 'max:255'],
            'instagram' => ['sometimes', 'nullable', 'string', 'max:255'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'website_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'video_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'note' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'is_verified' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'attributes' => ['sometimes', 'array'],
            'attributes_list' => ['sometimes', 'array'],
        ]);

        $categoryId = $validated['vendor_category_id']
            ?? VendorCatalog::query()->findOrFail($id)->vendor_category_id;
        $category = VendorCategory::query()->findOrFail($categoryId);
        $validatesCategoryFields = $required === 'required'
            || $request->exists('vendor_category_id')
            || $request->exists('attributes')
            || $request->exists('attributes_list');

        if (! $validatesCategoryFields) {
            if (array_key_exists('status', $validated)) {
                $validated['is_active'] = $validated['status'] === 'published';
            } elseif (array_key_exists('is_active', $validated)) {
                $validated['status'] = $validated['is_active'] ? 'published' : 'draft';
            }

            return $validated;
        }

        $attributes = $request->input('attributes', []);
        $listInputs = $request->input('attributes_list', []);
        $attributeRules = [];

        foreach ($category->field_schema ?? [] as $field) {
            $key = $field['key'];
            $isVisible = $this->vendorFieldIsVisible($field, $attributes);
            $isRequired = ($field['required'] ?? false) && $isVisible;
            $base = [$isRequired ? 'required' : 'nullable'];

            switch ($field['type']) {
                case 'text':
                case 'textarea':
                    $attributeRules["attributes.{$key}"] = [...$base, 'string', 'max:5000'];
                    break;
                case 'number':
                case 'currency':
                    $attributeRules["attributes.{$key}"] = [...$base, 'numeric', 'min:0'];
                    break;
                case 'select':
                    $attributeRules["attributes.{$key}"] = [
                        ...$base,
                        Rule::in($field['options'] ?? []),
                    ];
                    break;
                case 'multiselect':
                    $attributeRules["attributes.{$key}"] = [...$base, 'array', 'max:20'];
                    if (! empty($field['options'])) {
                        $attributeRules["attributes.{$key}.*"] = [Rule::in($field['options'])];
                    } else {
                        $attributeRules["attributes.{$key}.*"] = ['string', 'max:255'];
                    }
                    break;
                case 'boolean':
                    $attributeRules["attributes.{$key}"] = [...$base, 'boolean'];
                    break;
                case 'range':
                    $attributeRules["attributes.{$key}"] = [...$base, 'array'];
                    $attributeRules["attributes.{$key}.min"] = ['nullable', 'numeric', 'min:0'];
                    $attributeRules["attributes.{$key}.max"] = ['nullable', 'numeric', 'min:0'];
                    break;
                case 'list':
                    $attributeRules["attributes_list.{$key}"] = [...$base, 'string', 'max:5000'];
                    break;
                case 'url':
                    $attributeRules["attributes.{$key}"] = [...$base, 'url:http,https', 'max:2048'];
                    break;
            }
        }

        $validated = array_merge($validated, $request->validate($attributeRules));
        $normalizedAttributes = [];
        foreach ($category->field_schema ?? [] as $field) {
            $key = $field['key'];
            if ($field['type'] === 'list') {
                $lines = preg_split('/\R/u', trim((string) ($listInputs[$key] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
                if ($lines !== []) {
                    $normalizedAttributes[$key] = array_values(array_map('trim', $lines));
                }

                continue;
            }

            if (! array_key_exists($key, $attributes)) {
                continue;
            }

            $value = $attributes[$key];
            if ($field['type'] === 'boolean') {
                $normalizedAttributes[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($field['type'] === 'range') {
                $minimum = $value['min'] ?? null;
                $maximum = $value['max'] ?? null;
                if ($minimum !== null || $maximum !== null) {
                    if ($minimum !== null && $maximum !== null && (float) $minimum > (float) $maximum) {
                        throw ValidationException::withMessages([
                            "attributes.{$key}.max" => 'Nilai maksimum harus sama atau lebih besar dari nilai minimum.',
                        ]);
                    }
                    $normalizedAttributes[$key] = array_filter(
                        ['min' => $minimum, 'max' => $maximum],
                        static fn ($number): bool => $number !== null && $number !== '',
                    );
                }
            } elseif ($value !== null && $value !== '') {
                $normalizedAttributes[$key] = $value;
            }
        }

        if (array_key_exists('price_max', $validated)
            && $validated['price_max'] !== null
            && isset($validated['price_min'])
            && $validated['price_min'] !== null
            && $validated['price_max'] < $validated['price_min']) {
            throw ValidationException::withMessages([
                'price_max' => 'Harga maksimum harus sama atau lebih besar dari harga minimum.',
            ]);
        }

        $validated['attributes'] = $normalizedAttributes;
        unset($validated['attributes_list']);

        if (array_key_exists('status', $validated)) {
            $validated['is_active'] = $validated['status'] === 'published';
        } elseif (array_key_exists('is_active', $validated)) {
            $validated['status'] = $validated['is_active'] ? 'published' : 'draft';
        }

        return $validated;
    }

    private function createVendorCategory(string $name): VendorCategory
    {
        return VendorCategory::query()->create([
            'name' => $name,
            'slug' => $this->uniqueVendorCategorySlug($name),
            'sort_order' => (int) VendorCategory::query()->max('sort_order') + 1,
            'field_schema' => [],
        ]);
    }

    private function uniqueVendorCategorySlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $suffix = 2;

        while (VendorCategory::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function isSystemVendorCategory(VendorCategory $category): bool
    {
        return collect(config('vendor_categories', []))
            ->contains(fn (array $systemCategory): bool => $systemCategory['slug'] === $category->slug);
    }

    private function vendorFieldIsVisible(array $field, array $attributes): bool
    {
        $condition = $field['visible_if'] ?? null;
        if (! $condition) {
            return true;
        }

        $value = $attributes[$condition['key']] ?? null;
        if (array_key_exists('equals', $condition)) {
            if (is_bool($condition['equals'])) {
                return filter_var($value, FILTER_VALIDATE_BOOLEAN) === $condition['equals'];
            }

            return $value === $condition['equals'] || (string) $value === (string) $condition['equals'];
        }

        if (array_key_exists('contains', $condition)) {
            return is_array($value) && in_array($condition['contains'], $value, true);
        }

        return true;
    }

    private function storeVendorImage(UploadedFile $image): string
    {
        $path = $image->store('public/vendors', config('filesystems.vendor_image_disk'));
        if (! $path) {
            throw new RuntimeException('Gambar vendor gagal disimpan.');
        }

        return $path;
    }

    private function deleteVendorImage(string $path): void
    {
        if (! Storage::disk(config('filesystems.vendor_image_disk'))->delete($path)) {
            throw new RuntimeException('Gambar vendor gagal dihapus dari penyimpanan.');
        }
    }

    private function storeScenario(Request $request): void
    {
        $validated = $this->validateScenario($request);

        DB::transaction(function () use ($validated): void {
            $scenarioId = (string) Str::uuid();
            DB::table('budget_scenarios')->insert([
                'id' => $scenarioId,
                'amount' => $validated['amount'],
                'name' => $validated['name'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->saveScenarioItems($scenarioId, $validated['items']);
        });
    }

    private function updateScenario(Request $request, string $id): void
    {
        $scenario = DB::table('budget_scenarios')->where('id', $id)->first();
        abort_unless($scenario, 404);
        $validated = $this->validateScenario($request, $id);

        DB::transaction(function () use ($validated, $id): void {
            DB::table('budget_scenarios')->where('id', $id)->update([
                'amount' => $validated['amount'],
                'name' => $validated['name'],
                'updated_at' => now(),
            ]);
            DB::table('budget_scenario_items')->where('scenario_id', $id)->delete();
            $this->saveScenarioItems($id, $validated['items']);
        });
    }

    private function validateScenario(Request $request, ?string $id = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', Rule::unique('budget_scenarios', 'amount')->ignore($id)],
            'items_text' => ['required', 'string', 'max:20000'],
        ]);
        $items = [];

        foreach (preg_split('/\r\n|\r|\n/', $validated['items_text']) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) !== 2 || $parts[0] === '' || ! ctype_digit($parts[1])) {
                throw ValidationException::withMessages([
                    'items_text' => 'Setiap baris harus berformat Nama kategori | Nominal angka.',
                ]);
            }
            $items[] = ['label' => $parts[0], 'amount' => (int) $parts[1]];
        }

        if ($items === [] || array_sum(array_column($items, 'amount')) !== (int) $validated['amount']) {
            throw ValidationException::withMessages([
                'items_text' => 'Total nominal kategori harus sama dengan jumlah skenario.',
            ]);
        }

        return [...$validated, 'items' => $items];
    }

    private function saveScenarioItems(string $scenarioId, array $items): void
    {
        foreach ($items as $order => $item) {
            DB::table('budget_scenario_items')->insert([
                'id' => (string) Str::uuid(),
                'scenario_id' => $scenarioId,
                'label' => $item['label'],
                'amount' => $item['amount'],
                'sort_order' => $order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function protectSuperadminRoleChange(User $actor, User $user, string $role): void
    {
        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email')) && $role !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Peran akun superadmin tidak dapat diubah menjadi customer.']);
        }

        if ($user->is($actor) && $role !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Kamu tidak dapat mengubah peran akun sendiri.']);
        }

        if ($user->isAdmin() && $role !== 'admin' && User::query()->where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'Admin terakhir tidak dapat diubah menjadi customer.']);
        }
    }

    private function masterDataRedirect(string $section, ?string $status = null, ?string $error = null): RedirectResponse
    {
        $redirect = redirect()->route('admin.master-data.index', $section);
        if ($status) {
            $redirect->with('status', $status);
        }
        if ($error) {
            $redirect->withErrors(['master_data' => $error]);
        }

        return $redirect;
    }
}
