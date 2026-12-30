<?php

namespace App\Services;

use App\Models\BudgetItem;
use App\Models\Guest;
use App\Models\RundownItem;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Support\Collection;

class WeddingReportBuilder
{
    public const SECTIONS = ['budget', 'vendors', 'guests', 'rundown'];

    private const BUDGET_EVENTS = ['lamaran', 'akad', 'resepsi'];

    private const RUNDOWN_EVENTS = ['lamaran', 'akad_resepsi'];

    private const VENDOR_STATUS_LABELS = [
        'candidate' => 'Kandidat',
        'negotiation' => 'Negosiasi',
        'fix' => 'Fix',
    ];

    private const GUEST_CATEGORY_LABELS = [
        'teman' => 'Teman',
        'kolega' => 'Kolega',
        'keluarga' => 'Keluarga',
        'tetangga' => 'Tetangga',
        'teman_orang_tua' => 'Teman orang tua',
        'vip' => 'VIP',
    ];

    public function __construct(private readonly BudgetCalculator $budgetCalculator) {}

    /**
     * @param  list<string>  $sections
     * @return array<string, mixed>
     */
    public function build(Wedding $wedding, array $sections = self::SECTIONS, bool $includeGuestList = false): array
    {
        $wedding->loadMissing('venueCity');
        $selected = array_values(array_intersect(self::SECTIONS, $sections));
        $generatedAt = now();

        return [
            'generated_at' => $generatedAt,
            'sections' => $selected,
            'cover' => [
                'groom_name' => $wedding->groom_name,
                'bride_name' => $wedding->bride_name,
                'wedding_date_label' => $wedding->wedding_date?->translatedFormat('j F Y')
                    ?? 'Tanggal belum ditentukan',
                'city' => $wedding->venueCity?->name ?? 'Kota belum ditentukan',
                'generated_at_label' => $generatedAt->translatedFormat('j F Y, H:i'),
            ],
            'budget' => in_array('budget', $selected, true)
                ? $this->budgetSection($wedding)
                : null,
            'vendors' => in_array('vendors', $selected, true)
                ? $this->vendorSection($wedding)
                : null,
            'guests' => in_array('guests', $selected, true)
                ? $this->guestSection($wedding, $includeGuestList)
                : null,
            'rundown' => in_array('rundown', $selected, true)
                ? $this->rundownSection($wedding)
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function budgetSection(Wedding $wedding): array
    {
        $items = BudgetItem::query()
            ->where('wedding_id', $wedding->id)
            ->with('payments')
            ->orderBy('event')
            ->orderBy('id')
            ->get();

        $summary = $this->budgetCalculator->summarize($items, (int) $wedding->total_budget);
        $byEvent = $summary['by_event'];

        $eventKeys = collect(self::BUDGET_EVENTS)
            ->merge($items->pluck('event'))
            ->filter()
            ->unique()
            ->values();

        $rows = $eventKeys->map(function (string $event) use ($byEvent): array {
            $row = $byEvent->get($event);

            return [
                'event' => $event,
                'event_label' => $this->eventLabel($event),
                'amount_due' => (int) ($row['amount_due'] ?? 0),
                'total_paid' => (int) ($row['total_paid'] ?? 0),
                'remaining' => (int) ($row['remaining'] ?? 0),
            ];
        })->all();

        return [
            'has_data' => $items->isNotEmpty(),
            'amount_due' => (int) $summary['amount_due'],
            'total_paid' => (int) $summary['total_paid'],
            'remaining' => (int) $summary['remaining'],
            'overpaid' => (int) $summary['overpaid'],
            'by_event' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorSection(Wedding $wedding): array
    {
        $vendors = Vendor::query()
            ->where('wedding_id', $wedding->id)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return [
            'has_data' => $vendors->isNotEmpty(),
            'rows' => $vendors->map(fn (Vendor $vendor): array => [
                'category' => $vendor->category,
                'name' => $vendor->name,
                'phone' => $vendor->phone,
                'pic' => $vendor->pic,
                'status_label' => self::VENDOR_STATUS_LABELS[$vendor->status]
                    ?? ucfirst(str_replace('_', ' ', (string) $vendor->status)),
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function guestSection(Wedding $wedding, bool $includeGuestList): array
    {
        $guests = Guest::query()
            ->where('wedding_id', $wedding->id)
            ->orderBy('name')
            ->get();

        $sides = [
            'groom' => [
                'side' => 'groom',
                'label' => $wedding->groom_name,
                'guests' => 0,
                'pax' => 0,
            ],
            'bride' => [
                'side' => 'bride',
                'label' => $wedding->bride_name,
                'guests' => 0,
                'pax' => 0,
            ],
        ];
        $categories = collect(self::GUEST_CATEGORY_LABELS)
            ->map(fn (string $label, string $category): array => [
                'category' => $category,
                'label' => $label,
                'guests' => 0,
                'pax' => 0,
            ])
            ->all();

        $list = [];
        foreach ($guests as $guest) {
            $pax = (int) $guest->pax;
            $side = (string) $guest->side;
            $category = (string) $guest->category;

            if (! isset($sides[$side])) {
                $sides[$side] = [
                    'side' => $side,
                    'label' => ucfirst(str_replace('_', ' ', $side)),
                    'guests' => 0,
                    'pax' => 0,
                ];
            }
            if (! isset($categories[$category])) {
                $categories[$category] = [
                    'category' => $category,
                    'label' => ucfirst(str_replace('_', ' ', $category)),
                    'guests' => 0,
                    'pax' => 0,
                ];
            }

            $sides[$side]['guests']++;
            $sides[$side]['pax'] += $pax;
            $categories[$category]['guests']++;
            $categories[$category]['pax'] += $pax;

            if ($includeGuestList) {
                $list[] = [
                    'name' => $guest->name,
                    'side_label' => $sides[$side]['label'],
                    'category_label' => $categories[$category]['label'],
                    'pax' => $pax,
                ];
            }
        }

        $categoryRows = collect(array_keys(self::GUEST_CATEGORY_LABELS))
            ->merge(array_diff(array_keys($categories), array_keys(self::GUEST_CATEGORY_LABELS)))
            ->unique()
            ->filter(fn (string $category): bool => $categories[$category]['guests'] > 0)
            ->map(fn (string $category): array => $categories[$category])
            ->values()
            ->all();

        return [
            'has_data' => $guests->isNotEmpty(),
            'total_guests' => $guests->count(),
            'total_pax' => (int) $guests->sum('pax'),
            'by_side' => array_values($sides),
            'by_category' => $categoryRows,
            'list_included' => $includeGuestList,
            'list' => $list,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rundownSection(Wedding $wedding): array
    {
        $items = RundownItem::query()
            ->where('wedding_id', $wedding->id)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $grouped = $items->groupBy('event_type');
        $eventKeys = collect(self::RUNDOWN_EVENTS)
            ->merge($grouped->keys())
            ->filter()
            ->unique()
            ->values();

        $groups = $eventKeys
            ->filter(fn (string $event): bool => $grouped->has($event))
            ->map(function (string $event) use ($grouped): array {
                /** @var Collection<int, RundownItem> $eventItems */
                $eventItems = $grouped->get($event);

                return [
                    'event_type' => $event,
                    'event_label' => $this->rundownEventLabel($event),
                    'items' => $eventItems->map(fn (RundownItem $item): array => [
                        'time' => $this->rundownTime($item),
                        'title' => $item->title,
                        'pic' => $item->pic,
                        'description' => $item->description,
                        'highlights' => collect($item->highlights ?? [])
                            ->map(fn ($highlight): string => trim((string) $highlight))
                            ->filter()
                            ->implode(', '),
                    ])->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'has_data' => $items->isNotEmpty(),
            'groups' => $groups,
        ];
    }

    private function rundownTime(RundownItem $item): string
    {
        $start = $item->start_time ? substr((string) $item->start_time, 0, 5) : null;
        $end = $item->end_time ? substr((string) $item->end_time, 0, 5) : null;

        if ($start !== null && $end !== null) {
            return $start.' - '.$end;
        }

        return $start ?? $end ?? '-';
    }

    private function eventLabel(string $event): string
    {
        return match ($event) {
            'lamaran' => 'Lamaran',
            'akad' => 'Akad',
            'resepsi' => 'Resepsi',
            default => ucfirst(str_replace('_', ' ', $event)),
        };
    }

    private function rundownEventLabel(string $event): string
    {
        return match ($event) {
            'lamaran' => 'Lamaran',
            'akad_resepsi' => 'Akad & Resepsi',
            default => ucfirst(str_replace('_', ' ', $event)),
        };
    }
}
