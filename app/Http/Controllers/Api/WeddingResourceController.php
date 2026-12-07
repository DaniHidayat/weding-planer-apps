<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeddingResourceRequest;
use App\Http\Resources\WeddingDataResource;
use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\Guest;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WeddingResourceController extends Controller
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

    public function index(Request $request): JsonResponse
    {
        $resource = $request->route('resource');
        $model = $this->model($resource);
        $query = $model::query();
        $perPage = min(100, max(1, $request->integer('per_page', 20)));

        if ($request->filled('status') && in_array('status', $model->getFillable(), true)) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('event') && in_array('event', $model->getFillable(), true)) {
            $query->where('event', $request->string('event'));
        }

        if ($request->filled('q')) {
            $searchable = array_intersect(['name', 'title', 'category', 'artist'], $model->getFillable());
            $term = '%'.$request->string('q').'%';
            $query->where(function (Builder $builder) use ($searchable, $term): void {
                foreach ($searchable as $column) {
                    $builder->orWhere($column, 'like', $term);
                }
            });
        }

        if ($model instanceof BudgetItem) {
            $query->with('payments');
        }

        $sort = (string) $request->query('sort', '-created_at');
        $descending = str_starts_with($sort, '-');
        $column = ltrim($sort, '-');
        if (! in_array($column, ['id', 'created_at', 'updated_at', 'start_date', 'end_date', 'due_date', 'sort_order', 'event', 'name', 'title'], true)) {
            $column = 'created_at';
        }

        $paginator = $query->orderBy($column, $descending ? 'desc' : 'asc')->paginate($perPage);
        $data = $paginator->getCollection()
            ->map(fn (Model $item): array => WeddingDataResource::make($item)->resolve($request));

        return response()->json([
            'data' => $data,
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'summary' => $this->summary($resource),
        ]);
    }

    public function store(WeddingResourceRequest $request): JsonResponse
    {
        $modelClass = $this->modelClass($request->route('resource'));
        $model = $modelClass::create($request->validated());
        if ($model instanceof BudgetItem) {
            $model->load('payments');
        }

        return response()->json(['data' => WeddingDataResource::make($model)->resolve($request)], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $model = $this->find($request->route('resource'), $id);
        if ($model instanceof BudgetItem) {
            $model->load('payments');
        }

        return response()->json(['data' => WeddingDataResource::make($model)->resolve($request)]);
    }

    public function update(WeddingResourceRequest $request, string $id): JsonResponse
    {
        $model = $this->find($request->route('resource'), $id);
        $model->fill($request->validated())->save();
        if ($model instanceof BudgetItem) {
            $model->load('payments');
        }

        return response()->json(['data' => WeddingDataResource::make($model)->resolve($request)]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $model = $this->find($request->route('resource'), $id);
        $model->delete();

        return response()->json(['message' => 'Data berhasil dihapus.']);
    }

    public function addPayment(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:dp,lunas,termin'],
            'amount' => ['required', 'integer', 'min:1000'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:10000'],
            'allow_overpay' => ['sometimes', 'boolean'],
        ]);

        $item = $this->find('budget-items', $id);
        $paid = (int) $item->payments()->sum('amount');
        $remaining = (int) $item->amount_due - $paid;

        if ($validated['amount'] > $remaining && ! ($validated['allow_overpay'] ?? false)) {
            return response()->json([
                'message' => 'Pembayaran melebihi sisa tagihan.',
                'errors' => ['amount' => ['Konfirmasi allow_overpay diperlukan untuk menyimpan pembayaran ini.']],
                'summary' => ['remaining' => $remaining],
            ], 422);
        }

        $payment = $item->payments()->create([
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'paid_at' => $validated['paid_at'],
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'data' => $payment,
            'summary' => [
                'amount_due' => (int) $item->amount_due,
                'total_paid' => (int) $item->payments()->sum('amount'),
                'remaining' => (int) $item->amount_due - (int) $item->payments()->sum('amount'),
            ],
        ], 201);
    }

    public function reorder(Request $request): JsonResponse
    {
        $resource = $request->route('resource');
        abort_unless(in_array($resource, ['rundown-items', 'playlist-songs'], true), 404);
        $rules = [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'uuid', 'distinct'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ];
        if ($resource === 'playlist-songs') {
            $rules['items.*.moment'] = ['required', 'string', 'in:akad,masuk,makan,penutup'];
        }
        $validated = $request->validate($rules);

        $modelClass = $this->modelClass($resource);
        DB::transaction(function () use ($validated, $modelClass, $resource): void {
            foreach ($validated['items'] as $entry) {
                $attributes = [
                    'sort_order' => $entry['sort_order'],
                ];
                if ($resource === 'playlist-songs') {
                    $attributes['moment'] = $entry['moment'];
                }
                $modelClass::query()->findOrFail($entry['id'])->update($attributes);
            }
        });

        return response()->json(['message' => 'Urutan berhasil diperbarui.']);
    }

    public function importGuests(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'rb');
        if ($handle === false) {
            if (! $request->expectsJson()) {
                return back()->withErrors(['file' => 'File CSV tidak dapat dibaca.']);
            }

            return response()->json(['message' => 'File CSV tidak dapat dibaca.'], 422);
        }

        $created = 0;
        $failed = [];
        $line = 0;
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if ($line === 1 && isset($row[0]) && mb_strtolower(trim($row[0])) === 'nama') {
                    continue;
                }
                if (count(array_filter($row, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                if ($line > 1001) {
                    $failed[] = ['line' => $line, 'errors' => ['Maksimal 1.000 baris tamu per berkas.']];
                    break;
                }

                $data = [
                    'name' => trim((string) ($row[0] ?? '')),
                    'side' => strtolower(trim((string) ($row[1] ?? ''))),
                    'category' => strtolower(str_replace(' ', '_', trim((string) ($row[2] ?? '')))),
                    'phone' => trim((string) ($row[3] ?? '')) ?: null,
                    'pax' => $row[4] ?? 1,
                    'note' => trim((string) ($row[5] ?? '')) ?: null,
                ];
                $validator = Validator::make($data, [
                    'name' => ['required', 'string', 'max:255'],
                    'side' => ['required', 'in:groom,bride'],
                    'category' => ['required', 'in:teman,kolega,keluarga,tetangga,teman_orang_tua,vip'],
                    'phone' => ['nullable', 'string', 'max:24'],
                    'pax' => ['required', 'integer', 'min:1', 'max:1000'],
                    'note' => ['nullable', 'string', 'max:10000'],
                ]);
                if ($validator->fails()) {
                    $failed[] = ['line' => $line, 'errors' => $validator->errors()->all()];

                    continue;
                }

                Guest::create($validator->validated());
                $created++;
            }
        } finally {
            fclose($handle);
        }

        if (! $request->expectsJson()) {
            $message = "{$created} tamu berhasil diimpor.";

            return redirect()->route('planner.guests')
                ->with('status', $message)
                ->with('import_failures', $failed);
        }

        return response()->json([
            'message' => "{$created} tamu berhasil diimpor.",
            'data' => ['created' => $created, 'failed' => $failed],
            'meta' => ['rows_failed' => count($failed)],
        ]);
    }

    private function model(string $resource): Model
    {
        $class = $this->modelClass($resource);

        return new $class;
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

    public function exportGuests(Request $request): StreamedResponse
    {
        $rows = Guest::query()->orderBy('name')->get();

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['Nama', 'Sisi', 'Kategori', 'Nomor HP', 'Jumlah orang', 'RSVP', 'Catatan']);
            foreach ($rows as $guest) {
                $values = [
                    $guest->name,
                    $guest->side,
                    $guest->category,
                    $guest->phone,
                    $guest->pax,
                    $guest->rsvp_status,
                    $guest->note,
                ];
                fputcsv($output, array_map(function ($value): string {
                    $text = (string) ($value ?? '');

                    return preg_match('/^[=+\-@]/', $text) ? "'".$text : $text;
                }, $values));
            }
            fclose($output);
        }, 'daftar-tamu.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function summary(string $resource): ?array
    {
        if ($resource === 'budget-items') {
            $items = BudgetItem::query()->with('payments')->get();
            $due = (int) $items->sum('amount_due');
            $paid = (int) $items->sum(fn (BudgetItem $item): int => (int) $item->payments->sum('amount'));

            return ['amount_due' => $due, 'total_paid' => $paid, 'remaining' => $due - $paid];
        }

        if ($resource === 'guests') {
            return [
                'total_pax' => (int) Guest::query()->sum('pax'),
                'by_side_category' => Guest::query()
                    ->selectRaw('side, category, SUM(pax) as pax')
                    ->groupBy('side', 'category')
                    ->get(),
            ];
        }

        return null;
    }
}
