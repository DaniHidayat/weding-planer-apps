<?php

namespace App\Http\Controllers;

use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\City;
use App\Models\GiftItem;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\Vendor;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use App\Services\GiftTemplateApplicator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PlannerController extends Controller
{
    private const ITEMS_PER_PAGE = 10;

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

    public function show(Request $request, GiftTemplateApplicator $giftTemplateApplicator, string $page = 'dashboard')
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
        if ($page === 'budget') {
            $request->validate([
                'event' => ['sometimes', 'in:all,lamaran,akad,resepsi'],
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

        if ($page === 'gifts' && ! $wedding->gift_template_applied_at) {
            $giftTemplateApplicator->apply($wedding);
            $wedding = $wedding->fresh();
        }

        $pageInfo = self::PAGES[$page];
        $vendorTab = $page === 'vendors' ? $request->query('tab', 'recommendations') : null;
        $paginateItems = ! ($page === 'timeline' && $request->query('view') === 'gantt');
        $items = $pageInfo['resource'] && ($page !== 'vendors' || $vendorTab === 'mine')
            ? $this->itemsFor($pageInfo['resource'], $request, $paginateItems)
            : collect();
        $timelineSearch = $page === 'timeline' ? trim((string) $request->query('q', '')) : '';
        $matchingItems = $items;

        $isDashboard = $page === 'dashboard';
        $isBudgetPage = $page === 'budget';
        $budgetItems = $isDashboard
            ? BudgetItem::query()->with(['payments', 'vendor'])->get()
            : collect();
        $listStats = $this->listStats($page, $request);
        $metrics = $isDashboard
            ? $this->metrics($wedding, $budgetItems)
            : [
                'tasks_total' => TimelineTask::query()->count(),
                'tasks_done' => TimelineTask::query()->where('status', 'done')->count(),
            ];
        if ($page === 'timeline' && $request->query('view', 'list') === 'list') {
            $tasks = $items->through(fn (TimelineTask $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'notes' => $task->notes,
                'start_date' => $task->start_date?->format('Y-m-d'),
                'end_date' => $task->end_date?->format('Y-m-d'),
                'schedule_label' => ($task->start_date?->translatedFormat('j M Y') ?? '—')
                    .' – '.($task->end_date?->translatedFormat('j M Y') ?? '—'),
                'assignee' => $task->assignee,
                'assignee_label' => [
                    'groom' => 'Calon pengantin pria',
                    'bride' => 'Calon pengantin wanita',
                    'family' => 'Keluarga',
                    'other' => 'Lainnya',
                ][$task->assignee] ?? '—',
                'status' => $task->status,
                'status_label' => [
                    'todo' => 'Belum',
                    'in_progress' => 'Proses',
                    'done' => 'Selesai',
                ][$task->status],
            ]);

            return Inertia::render('Planner/Timeline/Index', [
                'tasks' => Inertia::scroll($tasks),
                'filters' => [
                    'status' => $request->query('status', 'all'),
                    'q' => $timelineSearch,
                ],
                'stats' => [
                    ...$listStats,
                    'progress' => $listStats['total'] > 0
                        ? (int) round($listStats['done'] / $listStats['total'] * 100)
                        : 0,
                    'displayed' => $items->total(),
                    'next' => $listStats['total'] - $listStats['done'],
                ],
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'timeline' && $request->query('view') === 'gantt') {
            $statusFilter = $request->query('status', 'all');
            $firstScheduledTask = $items->first(fn (TimelineTask $task): bool => $task->start_date !== null);
            $timelineStartDate = $request->filled('start_date')
                ? Carbon::createFromFormat('Y-m-d', $request->query('start_date'))
                : ($firstScheduledTask?->start_date ?? now());
            $displayWeek = (int) $request->query('week', 1);
            $weekCount = 8;
            $weekStart = $timelineStartDate->copy()->startOfWeek(Carbon::SUNDAY)->addDay()->addWeeks($displayWeek - 1);
            $calendarDays = collect(range(0, $weekCount * 7 - 1))
                ->map(fn (int $offset) => $weekStart->copy()->addDays($offset));
            $weekdayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Mgg'];
            $scheduledTasks = $items->filter(fn (TimelineTask $task): bool => $task->start_date !== null && $task->end_date !== null);
            $durationTotal = $scheduledTasks->isEmpty()
                ? 0
                : (int) $scheduledTasks->sum(fn (TimelineTask $task) => $task->start_date->diffInDays($task->end_date)) + 1;

            $ganttTasks = $items->map(function (TimelineTask $task): array {
                $start = $task->start_date?->copy()->startOfDay();
                $end = $task->end_date?->copy()->startOfDay();

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'start_date' => $start?->format('Y-m-d'),
                    'end_date' => $end?->format('Y-m-d'),
                    'start_label' => $start?->translatedFormat('j M Y') ?? '—',
                    'end_label' => $end?->translatedFormat('j M Y') ?? '—',
                    'duration_label' => $start && $end ? (int) $start->diffInDays($end).' Hari' : '—',
                    'status' => $task->status,
                    'status_label' => [
                        'todo' => 'Belum',
                        'in_progress' => 'Proses',
                        'done' => 'Selesai',
                    ][$task->status],
                ];
            })->values();

            $calendar = $calendarDays->map(fn (Carbon $day): array => [
                'date' => $day->format('Y-m-d'),
                'day' => (int) $day->format('j'),
                'weekday' => $weekdayLabels[$day->dayOfWeekIso - 1],
                'is_today' => $day->isToday(),
            ])->values();

            $weeks = $calendarDays->chunk(7)->values()->map(fn ($days, int $offset): array => [
                'label' => 'Minggu '.($displayWeek + $offset),
                'range' => $days->first()->translatedFormat('j M Y'),
            ])->values();

            return Inertia::render('Planner/Timeline/Index', [
                'view' => 'gantt',
                'tasks' => ['data' => []],
                'ganttTasks' => $ganttTasks,
                'gantt' => [
                    'start_date' => $timelineStartDate->format('Y-m-d'),
                    'week' => $displayWeek,
                    'week_count' => $weekCount,
                    'duration_total' => $durationTotal,
                    'calendar' => $calendar,
                    'weeks' => $weeks,
                ],
                'filters' => [
                    'status' => $statusFilter,
                    'q' => $timelineSearch,
                ],
                'stats' => [
                    ...$listStats,
                    'progress' => $listStats['total'] > 0
                        ? (int) round($listStats['done'] / $listStats['total'] * 100)
                        : 0,
                    'displayed' => $items->count(),
                    'next' => $listStats['total'] - $listStats['done'],
                ],
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        $cities = $isDashboard || $page === 'vendors'
            ? City::query()->orderBy('name')->get()
            : collect();

        if ($page === 'budget') {
            $budgetItemsPage = $items->through(function (BudgetItem $item): array {
                $paid = (int) $item->payments->sum('amount');

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'category' => $item->category,
                    'event' => $item->event,
                    'event_label' => ucfirst($item->event),
                    'amount_due' => (int) $item->amount_due,
                    'paid' => $paid,
                    'remaining' => (int) $item->amount_due - $paid,
                    'paid_percent' => $item->amount_due
                        ? min(100, (int) round($paid / $item->amount_due * 100))
                        : 0,
                    'is_settled' => $item->amount_due > 0 && $paid >= $item->amount_due,
                    'due_date' => $item->due_date?->format('Y-m-d'),
                    'due_date_label' => $item->due_date?->translatedFormat('j M Y') ?? '—',
                    'vendor_id' => $item->vendor_id,
                    'vendor_name' => $item->vendor?->name,
                    'payments' => $item->payments->map(fn ($payment): array => [
                        'id' => $payment->id,
                        'type' => $payment->type,
                        'amount' => (int) $payment->amount,
                        'paid_at' => $payment->paid_at?->format('Y-m-d'),
                        'paid_at_label' => $payment->paid_at?->translatedFormat('j M Y') ?? 'Tanggal tidak tersedia',
                    ])->values(),
                ];
            });

            return Inertia::render('Planner/Budget/Index', [
                'items' => Inertia::scroll($budgetItemsPage),
                'itemsTotal' => $items->total(),
                'filters' => [
                    'event' => $request->query('event', 'all'),
                    'q' => trim((string) $request->query('q', '')),
                ],
                'stats' => $listStats,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'total_budget' => (int) $wedding->total_budget,
                ],
                'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
                'today' => now()->toDateString(),
            ]);
        }

        if ($page === 'savings') {
            $savingsEntriesPage = $items->through(fn (SavingsEntry $entry): array => [
                'id' => $entry->id,
                'owner_side' => $entry->owner_side,
                'owner_name' => $entry->owner_side === 'bride' ? $wedding->bride_name : $wedding->groom_name,
                'month' => $entry->month?->format('Y-m-d'),
                'month_label' => $entry->month?->translatedFormat('F Y') ?? 'Tanggal tidak tersedia',
                'amount' => (int) $entry->amount,
            ]);
            $monthsLeft = max(
                1,
                (int) ceil(now()->diffInDays($wedding->wedding_date ?? now()->addMonth()) / 30),
            );

            return Inertia::render('Planner/Savings/Index', [
                'entries' => Inertia::scroll($savingsEntriesPage),
                'entriesTotal' => $items->total(),
                'stats' => $listStats,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'wedding_date' => $wedding->wedding_date?->format('Y-m-d'),
                    'savings_target' => (int) $wedding->savings_target,
                ],
                'monthsLeft' => $monthsLeft,
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'gifts') {
            $giftItemsPage = $items->through(function (GiftItem $item): array {
                $purchaseUrls = $item->purchaseLinks();
                $purchaseLinks = collect($purchaseUrls)->map(function (string $url): array {
                    $host = parse_url($url, PHP_URL_HOST);

                    return [
                        'url' => $url,
                        'host' => is_string($host)
                            ? (preg_replace('/^www\./i', '', $host) ?: 'Toko online')
                            : 'Toko online',
                    ];
                })->values();

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'category' => $item->category,
                    'price' => (int) $item->price,
                    'status' => $item->status,
                    'status_label' => [
                        'todo' => 'Belum',
                        'in_progress' => 'Proses',
                        'done' => 'Selesai',
                    ][$item->status] ?? $item->status,
                    'note' => $item->note,
                    'purchase_urls' => $purchaseUrls,
                    'purchase_links' => $purchaseLinks,
                ];
            });

            return Inertia::render('Planner/Gifts/Index', [
                'items' => Inertia::scroll($giftItemsPage),
                'itemsTotal' => $items->total(),
                'stats' => $listStats,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'documents') {
            $documentItemsPage = $items->through(fn (AdminDocument $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'status' => $item->status,
                'status_label' => [
                    'todo' => 'Belum',
                    'in_progress' => 'Proses',
                    'done' => 'Selesai',
                ][$item->status] ?? $item->status,
                'amount' => $item->amount === null ? null : (int) $item->amount,
                'note' => $item->note,
            ]);

            return Inertia::render('Planner/Documents/Index', [
                'items' => Inertia::scroll($documentItemsPage),
                'itemsTotal' => $items->total(),
                'stats' => $listStats,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($isDashboard) {
            $dashboardSettings = DB::table('app_settings')
                ->whereIn('key', [
                    'donation_url',
                    'donation_prompt_enabled',
                    'adsense_enabled',
                    'adsense_publisher_id',
                    'adsense_dashboard_slot_id',
                ])
                ->pluck('value', 'key');
            $timelineTasks = TimelineTask::query()
                ->where('status', '!=', 'done')
                ->orderBy('end_date')
                ->limit(4)
                ->get()
                ->map(function (TimelineTask $task): array {
                    $daysUntilDue = $task->end_date
                        ? (int) now()->startOfDay()->diffInDays($task->end_date, false)
                        : null;

                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'assignee' => $task->assignee ?? 'Belum ada PIC',
                        'end_date_label' => $task->end_date?->translatedFormat('j M Y') ?? 'Belum dijadwalkan',
                        'due_label' => $daysUntilDue === null
                            ? '—'
                            : ($daysUntilDue < 0 ? 'Terlambat' : ($daysUntilDue === 0 ? 'Hari ini' : 'H-'.$daysUntilDue)),
                        'overdue' => $daysUntilDue !== null && $daysUntilDue < 0,
                    ];
                });
            $adsenseEnabled = $dashboardSettings->get('adsense_enabled') === '1'
                && (bool) $dashboardSettings->get('adsense_publisher_id')
                && (bool) $dashboardSettings->get('adsense_dashboard_slot_id');

            return Inertia::render('Planner/Dashboard/Index', [
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'wedding_date' => $wedding->wedding_date?->format('Y-m-d'),
                    'wedding_date_label' => $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Tanggal belum ditentukan',
                    'venue_city_id' => $wedding->venue_city_id,
                    'total_budget' => (int) $wedding->total_budget,
                    'savings_target' => (int) $wedding->savings_target,
                ],
                'editForm' => [
                    'bride_name' => old('bride_name', $wedding->bride_name),
                    'groom_name' => old('groom_name', $wedding->groom_name),
                    'wedding_date' => old('wedding_date', $wedding->wedding_date?->format('Y-m-d')),
                    'venue_city_id' => old('venue_city_id', $wedding->venue_city_id),
                    'total_budget' => (string) old('total_budget', $wedding->total_budget),
                    'savings_target' => (string) old('savings_target', $wedding->savings_target),
                ],
                'canUpdateWedding' => $request->user()->can('update', $wedding),
                'timelineRescheduleAvailable' => (bool) $request->session()->get('timeline_reschedule_available', false),
                'cities' => $cities->map(fn (City $city): array => [
                    'id' => $city->id,
                    'name' => $city->name,
                ])->values(),
                'metrics' => [
                    ...$metrics,
                    'budget_by_event' => $metrics['budget_by_event']->toArray(),
                ],
                'budgetItemCount' => $budgetItems->count(),
                'timelineTasks' => $timelineTasks,
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
                'donationUrl' => $dashboardSettings->get('donation_url') ?? config('donation.url'),
                'donationPromptEnabled' => $dashboardSettings->has('donation_prompt_enabled')
                    ? $dashboardSettings->get('donation_prompt_enabled') === '1'
                    : true,
                'adsense' => [
                    'enabled' => $adsenseEnabled,
                    'publisher_id' => $dashboardSettings->get('adsense_publisher_id', ''),
                    'slot_id' => $dashboardSettings->get('adsense_dashboard_slot_id', ''),
                ],
            ]);
        }

        $recommendationCityId = $page === 'vendors'
            ? $request->query('city_id', $wedding->venue_city_id)
            : null;
        $recommendationCity = $recommendationCityId
            ? $cities->firstWhere('id', (string) $recommendationCityId)
            : null;
        $recommendedVendors = collect();
        $recommendedVendorCount = 0;
        if ($page === 'vendors' && $recommendationCity) {
            $recommendationQuery = VendorCatalog::query()
                ->with(['category', 'city'])
                ->where('city_id', $recommendationCity->id)
                ->where('is_active', true)
                ->where('status', 'published')
                ->when($request->query('category'), fn ($query, $categoryId) => $query->where('vendor_category_id', $categoryId))
                ->orderByDesc('is_featured')
                ->orderByDesc('is_verified')
                ->orderBy('name');

            if ($vendorTab === 'recommendations') {
                $recommendedVendors = $recommendationQuery
                    ->paginate(self::ITEMS_PER_PAGE)
                    ->withQueryString();
                $recommendedVendorCount = $recommendedVendors->total();
            } else {
                $recommendedVendorCount = $recommendationQuery->count();
            }
        }
        $scenarios = collect();
        if ($page === 'scenarios') {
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
                    'items' => $scenarioItems->get($scenario->id, collect())
                        ->map(fn (object $item): array => [
                            'id' => $item->id,
                            'label' => $item->label,
                            'amount' => (int) $item->amount,
                            'sort_order' => (int) $item->sort_order,
                        ])
                        ->values(),
                ],
            );

            $selectedId = (string) $request->query('scenario', $scenarios->first()['id'] ?? '');
            $selectedScenario = $scenarios->firstWhere('id', $selectedId) ?? $scenarios->first();
            $compareIds = array_slice(
                array_map('strval', (array) $request->query('compare', [
                    $scenarios->first()['id'] ?? '',
                    $scenarios->last()['id'] ?? '',
                ])),
                0,
                2,
            );

            return Inertia::render('Planner/Scenarios/Index', [
                'scenarios' => $scenarios->values(),
                'selectedScenarioId' => $selectedScenario['id'] ?? null,
                'compareIds' => $compareIds,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'vendors') {
            $myVendorsPage = $vendorTab === 'mine'
                ? $items->through(fn (Vendor $vendor): array => [
                    'id' => $vendor->id,
                    'category' => $vendor->category,
                    'name' => $vendor->name,
                    'phone' => $vendor->phone,
                    'pic' => $vendor->pic,
                    'website_url' => $vendor->website_url,
                    'status' => $vendor->status,
                    'status_label' => [
                        'candidate' => 'Kandidat',
                        'negotiation' => 'Negosiasi',
                        'fix' => 'Fix',
                    ][$vendor->status] ?? $vendor->status,
                    'note' => $vendor->note,
                ])
                : null;
            $recommendedVendorsPage = $recommendationCity && $vendorTab === 'recommendations'
                ? $recommendedVendors->through(fn (VendorCatalog $vendor): array => [
                    'id' => $vendor->id,
                    'category' => $vendor->category->name,
                    'city' => $vendor->city->name,
                    'name' => $vendor->name,
                    'tagline' => $vendor->tagline,
                    'description' => $vendor->description
                        ? Str::limit($vendor->description, 220)
                        : null,
                    'address' => $vendor->address,
                    'image_url' => $vendor->image_url,
                    'is_verified' => $vendor->is_verified,
                    'is_featured' => $vendor->is_featured,
                    'card_details' => $vendor->cardDetails(),
                    'pic' => $vendor->pic,
                    'note' => $vendor->note,
                    'price_min' => $vendor->price_min,
                    'price_max' => $vendor->price_max,
                    'price_unit' => $vendor->price_unit,
                    'whatsapp' => $vendor->whatsapp,
                ])
                : null;

            return Inertia::render('Planner/Vendors/Index', [
                'vendorTab' => $vendorTab,
                'myVendors' => $myVendorsPage
                    ? Inertia::scroll($myVendorsPage)
                    : ['data' => []],
                'myVendorsTotal' => $vendorTab === 'mine' ? $items->total() : 0,
                'recommendedVendors' => $recommendedVendorsPage
                    ? Inertia::scroll($recommendedVendorsPage)
                    : ['data' => []],
                'recommendedVendorCount' => $recommendedVendorCount,
                'stats' => $listStats,
                'filters' => [
                    'category' => (string) $request->query('category', ''),
                ],
                'recommendationCity' => $recommendationCity
                    ? ['id' => $recommendationCity->id, 'name' => $recommendationCity->name]
                    : null,
                'recommendationCityId' => $recommendationCityId,
                'cities' => $cities->map(fn (City $city): array => [
                    'id' => $city->id,
                    'name' => $city->name,
                ])->values(),
                'vendorCategories' => VendorCategory::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'venue_city_id' => $wedding->venue_city_id,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'guests') {
            $guestItemsPage = $items->through(fn (Guest $guest): array => [
                'id' => $guest->id,
                'name' => $guest->name,
                'side' => $guest->side,
                'side_label' => $guest->side === 'bride' ? $wedding->bride_name : $wedding->groom_name,
                'category' => $guest->category,
                'category_label' => ucfirst(str_replace('_', ' ', $guest->category)),
                'pax' => (int) $guest->pax,
                'rsvp_status' => $guest->rsvp_status,
                'rsvp_status_label' => $this->guestRsvpLabel($guest->rsvp_status),
                'rsvp_pax' => $guest->rsvp_pax === null ? null : (int) $guest->rsvp_pax,
                'phone' => $guest->phone,
                'note' => $guest->note,
            ]);

            return Inertia::render('Planner/Guests/Index', [
                'guests' => Inertia::scroll($guestItemsPage),
                'guestsTotal' => $items->total(),
                'invitationStatus' => Invitation::query()->value('status'),
                'filters' => [
                    'q' => trim((string) $request->query('q', '')),
                    'rsvp' => in_array($request->query('rsvp'), ['attending', 'not_attending', 'maybe', 'pending'], true)
                        ? (string) $request->query('rsvp')
                        : 'all',
                ],
                'stats' => [
                    ...$listStats,
                    'categories' => $listStats['categories']
                        ->map(fn ($pax): int => (int) $pax)
                        ->all(),
                ],
                'importFailures' => $request->session()->get('import_failures', []),
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'rundown') {
            $rundownItemsPage = $items->through(fn (RundownItem $item): array => [
                'id' => $item->id,
                'event_type' => $item->event_type,
                'start_time' => $item->start_time ? substr($item->start_time, 0, 5) : null,
                'end_time' => $item->end_time ? substr($item->end_time, 0, 5) : null,
                'title' => $item->title,
                'pic' => $item->pic,
                'description' => $item->description,
                'is_done' => (bool) $item->is_done,
            ]);
            $event = $request->query('event', 'lamaran');
            $mode = $request->query('mode') === 'hari-h' ? 'hari-h' : 'normal';
            $nextItem = $mode === 'hari-h'
                ? RundownItem::query()
                    ->where('event_type', $event)
                    ->where('is_done', false)
                    ->orderBy('sort_order')
                    ->orderBy('start_time')
                    ->first()
                : null;

            return Inertia::render('Planner/Rundown/Index', [
                'items' => Inertia::scroll($rundownItemsPage),
                'itemsTotal' => $items->total(),
                'filters' => [
                    'event' => $event,
                    'mode' => $mode,
                ],
                'stats' => $listStats,
                'nextItem' => $nextItem ? [
                    'title' => $nextItem->title,
                    'start_time' => $nextItem->start_time ? substr($nextItem->start_time, 0, 5) : null,
                    'pic' => $nextItem->pic,
                ] : null,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'wedding_date_label' => $wedding->wedding_date?->translatedFormat('j F Y')
                        ?? 'Tanggal belum ditentukan',
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        if ($page === 'playlist') {
            $playlistItemsPage = $items->through(fn (PlaylistSong $song): array => [
                'id' => $song->id,
                'title' => $song->title,
                'artist' => $song->artist,
                'moment' => $song->moment,
                'url' => $song->url,
                'thumbnail' => $song->youtubeThumbnailUrl(),
                'sort_order' => (int) $song->sort_order,
            ]);

            return Inertia::render('Planner/Playlist/Index', [
                'items' => Inertia::scroll($playlistItemsPage),
                'itemsTotal' => $items->total(),
                'stats' => $listStats,
                'wedding' => [
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'wedding_date_label' => $wedding->wedding_date?->translatedFormat('j F Y')
                        ?? 'Tanggal belum ditentukan',
                ],
                'navigation' => [
                    'remaining_tasks' => $metrics['tasks_total'] - $metrics['tasks_done'],
                    'today' => now()->translatedFormat('j M Y'),
                    'user_name' => $request->user()->name,
                ],
            ]);
        }

        return view("planner.pages.{$page}", [
            'page' => $page,
            'vendorTab' => $vendorTab,
            'recommendationCity' => $recommendationCity,
            'recommendationCityId' => $recommendationCityId,
            'recommendedVendorCount' => $recommendedVendorCount,
            'pageTitle' => $pageInfo['title'],
            'wedding' => $wedding,
            'items' => $items,
            'matchingItems' => $matchingItems,
            'timelineSearch' => $timelineSearch,
            'timelineStats' => $page === 'timeline' ? $listStats : [],
            'timelineFirstScheduledTask' => $page === 'timeline' && $request->query('view') !== 'gantt'
                ? TimelineTask::query()->whereNotNull('start_date')->orderBy('start_date')->first()
                : null,
            'listStats' => $listStats,
            'scenarios' => $scenarios,
            'metrics' => $metrics,
            'donationUrl' => $page === 'dashboard'
                ? (DB::table('app_settings')->where('key', 'donation_url')->value('value') ?? config('donation.url'))
                : null,
            'forms' => $this->forms(),
            'vendors' => $isBudgetPage ? Vendor::query()->orderBy('name')->get() : collect(),
            'recommendedVendors' => $recommendedVendors,
            'vendorCategories' => $page === 'vendors'
                ? VendorCategory::query()->orderBy('sort_order')->orderBy('name')->get()
                : collect(),
            'cities' => $cities,
            'timelineTasks' => $isDashboard ? TimelineTask::query()->orderBy('end_date')->get() : collect(),
            'nextRundownItem' => $page === 'rundown' && $request->query('mode') === 'hari-h'
                ? RundownItem::query()
                    ->where('event_type', $request->query('event', 'lamaran'))
                    ->where('is_done', false)
                    ->orderBy('sort_order')
                    ->orderBy('start_time')
                    ->first()
                : null,
            'budgetItems' => $budgetItems,
        ]);
    }

    private function itemsFor(string $resource, Request $request, bool $paginate = true)
    {
        $models = [
            'timeline-tasks' => [TimelineTask::class, 'start_date'],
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
        $query = $class::query()->orderBy($column)->orderBy('id');

        if ($resource === 'timeline-tasks') {
            $query->reorder()
                ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('start_date')
                ->orderBy('sort_order')
                ->orderBy('id');
        }

        if ($resource === 'budget-items') {
            $query->with(['payments', 'vendor']);
            $event = $request->query('event', 'all');
            if ($event !== 'all') {
                $query->where('event', $event);
            }
            $search = mb_strtolower(trim((string) $request->query('q', '')));
            if ($search !== '') {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.$search.'%';
                    $query->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(event) LIKE ?', [$like])
                        ->orWhereHas('vendor', fn ($vendorQuery) => $vendorQuery->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            }
        }

        if ($resource === 'timeline-tasks') {
            $status = $request->query('status', 'all');
            if ($status !== 'all') {
                $query->where('status', $status);
            }
            $search = mb_strtolower(trim((string) $request->query('q', '')));
            if ($search !== '') {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.$search.'%';
                    $query->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(notes, '')) LIKE ?", [$like]);
                });
            }
        }

        if ($resource === 'guests') {
            $search = mb_strtolower(trim((string) $request->query('q', '')));
            if ($search !== '') {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.$search.'%';
                    $query->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like]);
                });
            }

            $rsvp = (string) $request->query('rsvp', 'all');
            if ($rsvp === 'pending') {
                $query->whereNull('rsvp_status');
            } elseif (in_array($rsvp, ['attending', 'not_attending', 'maybe'], true)) {
                $query->where('rsvp_status', $rsvp);
            }
        }

        if ($resource === 'rundown-items') {
            $query->where('event_type', $request->query('event', 'lamaran'));
            $query->orderBy('start_time');
        }

        return $paginate
            ? $query->paginate(self::ITEMS_PER_PAGE)->withQueryString()
            : $query->get();
    }

    private function listStats(string $page, Request $request): array
    {
        return match ($page) {
            'timeline' => $this->timelineStats(),
            'budget' => $this->budgetStats(),
            'savings' => $this->savingsStats(),
            'gifts' => $this->giftStats(),
            'documents' => $this->documentStats(),
            'vendors' => $this->vendorStats(),
            'guests' => $this->guestStats(),
            'rundown' => $this->rundownStats($request->query('event', 'lamaran')),
            'playlist' => $this->playlistStats(),
            default => [],
        };
    }

    private function timelineStats(): array
    {
        $stats = TimelineTask::query()
            ->selectRaw(
                'COUNT(*) as total, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as done',
                ['done'],
            )
            ->first();

        return ['total' => (int) $stats->total, 'done' => (int) $stats->done];
    }

    private function budgetStats(): array
    {
        $budgetItems = BudgetItem::query();
        $paymentTotals = DB::table('payments')
            ->select('budget_item_id')
            ->selectRaw('SUM(amount) as total_paid')
            ->groupBy('budget_item_id');
        $paidItems = (clone $budgetItems)
            ->leftJoinSub($paymentTotals, 'payment_totals', 'payment_totals.budget_item_id', '=', 'budget_items.id')
            ->whereRaw('COALESCE(payment_totals.total_paid, 0) >= budget_items.amount_due')
            ->count('budget_items.id');
        $totalPaid = DB::table('payments')
            ->whereIn('budget_item_id', BudgetItem::query()->select('id'))
            ->sum('amount');
        $summary = (clone $budgetItems)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(amount_due), 0) as total_due')
            ->first();

        return [
            'total' => (int) $summary->total,
            'total_due' => (int) $summary->total_due,
            'total_paid' => (int) $totalPaid,
            'paid_items' => (int) $paidItems,
        ];
    }

    private function savingsStats(): array
    {
        $summary = SavingsEntry::query()
            ->selectRaw(
                'COUNT(*) as total, COALESCE(SUM(amount), 0) as saved, COALESCE(SUM(CASE WHEN owner_side = ? THEN amount ELSE 0 END), 0) as groom_saved, COALESCE(SUM(CASE WHEN owner_side = ? THEN amount ELSE 0 END), 0) as bride_saved',
                ['groom', 'bride'],
            )
            ->first();

        return [
            'total' => (int) $summary->total,
            'saved' => (int) $summary->saved,
            'groom_saved' => (int) $summary->groom_saved,
            'bride_saved' => (int) $summary->bride_saved,
        ];
    }

    private function giftStats(): array
    {
        $summary = GiftItem::query()
            ->selectRaw(
                'COUNT(*) as total, COALESCE(SUM(price), 0) as estimate, COALESCE(SUM(CASE WHEN status = ? THEN price ELSE 0 END), 0) as purchased, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as done',
                ['done', 'done'],
            )
            ->first();

        return [
            'total' => (int) $summary->total,
            'estimate' => (int) $summary->estimate,
            'purchased' => (int) $summary->purchased,
            'done' => (int) $summary->done,
        ];
    }

    private function documentStats(): array
    {
        $summary = AdminDocument::query()
            ->selectRaw(
                'COUNT(*) as total, COALESCE(SUM(amount), 0) as amount, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as done',
                ['done'],
            )
            ->first();

        return [
            'total' => (int) $summary->total,
            'amount' => (int) $summary->amount,
            'done' => (int) $summary->done,
        ];
    }

    private function vendorStats(): array
    {
        $counts = Vendor::query()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $counts->sum(),
            'fix' => (int) $counts->get('fix', 0),
            'negotiation' => (int) $counts->get('negotiation', 0),
            'candidate' => (int) $counts->get('candidate', 0),
        ];
    }

    private function guestRsvpLabel(?string $status): string
    {
        return match ($status) {
            'attending' => 'Hadir',
            'not_attending' => 'Tidak hadir',
            'maybe' => 'Ragu',
            default => 'Belum konfirmasi',
        };
    }

    private function guestStats(): array
    {
        $summary = Guest::query()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(pax), 0) as pax')
            ->first();
        $sideTotals = Guest::query()
            ->select('side')
            ->selectRaw('SUM(pax) as pax')
            ->groupBy('side')
            ->pluck('pax', 'side');
        $categoryTotals = Guest::query()
            ->select('category')
            ->selectRaw('SUM(pax) as pax')
            ->groupBy('category')
            ->pluck('pax', 'category');

        return [
            'total' => (int) $summary->total,
            'pax' => (int) $summary->pax,
            'groom_pax' => (int) $sideTotals->get('groom', 0),
            'bride_pax' => (int) $sideTotals->get('bride', 0),
            'categories' => $categoryTotals,
        ];
    }

    private function rundownStats(string $event): array
    {
        $summary = RundownItem::query()
            ->where('event_type', $event)
            ->selectRaw(
                'COUNT(*) as total, COALESCE(SUM(CASE WHEN is_done = ? THEN 1 ELSE 0 END), 0) as done, COUNT(DISTINCT NULLIF(pic, \'\')) as people',
                [true],
            )
            ->first();

        return [
            'total' => (int) $summary->total,
            'done' => (int) $summary->done,
            'people' => (int) $summary->people,
        ];
    }

    private function playlistStats(): array
    {
        $counts = PlaylistSong::query()
            ->select('moment')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('moment')
            ->pluck('total', 'moment');

        return [
            'total' => (int) $counts->sum(),
            'moments' => $counts->filter(fn ($count): bool => $count > 0)->count(),
            'akad' => (int) $counts->get('akad', 0),
            'makan' => (int) $counts->get('makan', 0),
        ];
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
