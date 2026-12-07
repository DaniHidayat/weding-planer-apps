<?php

namespace App\Http\Controllers;

use App\Models\AgentAction;
use App\Models\BudgetItem;
use App\Models\TimelineTask;
use App\Services\WeddingAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WeddingAgentController extends Controller
{
    public function preview(Request $request, WeddingAgentService $agent): JsonResponse
    {
        abort_if(! $this->isEnabled(), 503, 'AI Assistant tidak aktif.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding, 409);

        return response()->json([
            'data' => $agent->preview($wedding, $validated['message']),
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    public function execute(Request $request): JsonResponse
    {
        abort_if(! $this->isEnabled(), 503, 'AI Assistant tidak aktif.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:100'],
            'timeline_task_id' => ['nullable', 'uuid'],
            'timeline_status' => ['nullable', 'in:todo,in_progress,done'],
            'budget_item_id' => ['nullable', 'uuid'],
            'payment_amount' => ['nullable', 'integer', 'min:1'],
            'payment_type' => ['nullable', 'in:dp,lunas,termin'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $wedding = $request->user()->currentWedding();
        abort_unless($wedding, 409);

        $existing = AgentAction::query()
            ->where('wedding_id', $wedding->id)
            ->where('idempotency_key', $validated['idempotency_key'])
            ->first();
        if ($existing) {
            return response()->json([
                'data' => $existing->payload,
                'message' => 'Perubahan sudah pernah diterapkan.',
                'idempotent' => true,
            ]);
        }

        $payload = [];
        $action = DB::transaction(function () use ($validated, $wedding, $request, &$payload): AgentAction {
            if ($validated['timeline_task_id'] ?? null) {
                $task = TimelineTask::withoutGlobalScopes()
                    ->where('wedding_id', $wedding->id)
                    ->lockForUpdate()
                    ->findOrFail($validated['timeline_task_id']);
                $task->update(['status' => $validated['timeline_status'] ?? 'done']);
                $payload['timeline'] = ['id' => $task->id, 'title' => $task->title, 'status' => $task->status];
            }

            if ($validated['budget_item_id'] ?? null) {
                $item = BudgetItem::withoutGlobalScopes()
                    ->where('wedding_id', $wedding->id)
                    ->with('payments')
                    ->lockForUpdate()
                    ->findOrFail($validated['budget_item_id']);
                $amount = (int) ($validated['payment_amount'] ?? 0);
                if ($amount <= 0) {
                    abort(422, 'Nominal pembayaran tidak valid.');
                }
                $paid = (int) $item->payments->sum('amount');
                $remaining = (int) $item->amount_due - $paid;
                if ($amount > $remaining) {
                    abort(422, 'Nominal pembayaran melebihi sisa tagihan.');
                }

                $payment = $item->payments()->create([
                    'type' => $validated['payment_type'] ?? 'lunas',
                    'amount' => $amount,
                    'paid_at' => $validated['paid_at'] ?? now()->toDateString(),
                    'note' => 'Dicatat oleh AI Assistant',
                ]);
                $payload['payment'] = [
                    'id' => $payment->id,
                    'budget_item_id' => $item->id,
                    'name' => $item->name,
                    'amount' => $amount,
                    'type' => $payment->type,
                ];
            }

            return AgentAction::create([
                'wedding_id' => $wedding->id,
                'user_id' => $request->user()->id,
                'idempotency_key' => $validated['idempotency_key'],
                'message' => $validated['message'],
                'status' => 'executed',
                'payload' => $payload,
            ]);
        });

        return response()->json([
            'data' => $action->payload,
            'message' => 'Perubahan berhasil diterapkan.',
            'idempotent' => false,
        ]);
    }

    private function isEnabled(): bool
    {
        $setting = DB::table('app_settings')
            ->where('key', 'ai_assistant_enabled')
            ->value('value');

        return $setting === null || $setting === '1';
    }
}
