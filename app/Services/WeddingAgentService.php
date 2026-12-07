<?php

namespace App\Services;

use App\Models\BudgetItem;
use App\Models\TimelineTask;
use App\Models\Wedding;

class WeddingAgentService
{
    public function preview(Wedding $wedding, string $message): array
    {
        $normalized = $this->normalize($message);
        $subject = $this->subject($normalized);

        $timelineTasks = TimelineTask::withoutGlobalScopes()
            ->where('wedding_id', $wedding->id)
            ->get(['id', 'title', 'notes', 'status']);
        $budgetItems = BudgetItem::withoutGlobalScopes()
            ->with('payments:id,budget_item_id,amount')
            ->where('wedding_id', $wedding->id)
            ->get(['id', 'name', 'category', 'amount_due']);

        $timelineCandidates = $this->rankCandidates(
            $timelineTasks,
            $subject,
            fn ($task): string => trim($task->title.' '.($task->notes ?? '')),
        );
        $budgetCandidates = $this->rankCandidates(
            $budgetItems,
            $subject,
            fn ($item): string => trim($item->name.' '.$item->category),
        );

        $wantsTimelineDone = preg_match('/\b(selesai|done|selesaikan|tandai selesai|sudah dibeli|pembelian selesai)\b/u', $normalized);
        $wantsPayment = preg_match('/\b(lunas|dibayar|dibeli|bayar|pembelian selesai|sudah dibayar)\b/u', $normalized);
        $amount = $this->extractAmount($message);

        $timeline = $this->singleCandidate($timelineCandidates);
        $budget = $this->singleCandidate($budgetCandidates);

        $actions = [];
        $timelineAction = null;
        $paymentAction = null;

        if ($wantsTimelineDone && $timeline['match']) {
            $task = $timeline['match'];
            $timelineAction = [
                'timeline_task_id' => $task->id,
                'title' => $task->title,
                'status' => 'done',
            ];
            $actions[] = 'Tandai timeline "'.$task->title.'" selesai';
        }

        if (($wantsPayment || $amount !== null) && $budget['match']) {
            $item = $budget['match'];
            $totalPaid = (int) $item->payments->sum('amount');
            $remaining = max(0, (int) $item->amount_due - $totalPaid);
            $paymentAmount = $amount ?? $remaining;

            if ($remaining > 0 && $paymentAmount > 0) {
                $paymentType = preg_match('/\bdp\b|uang muka/u', $normalized)
                    ? 'dp'
                    : ($paymentAmount >= $remaining ? 'lunas' : 'termin');
                $paymentAction = [
                    'budget_item_id' => $item->id,
                    'name' => $item->name,
                    'amount' => $paymentAmount,
                    'type' => $paymentType,
                    'paid_at' => now()->toDateString(),
                ];
                $actions[] = 'Catat pembayaran '.($paymentType === 'lunas' ? 'lunas ' : '').number_format($paymentAmount, 0, ',', '.').' untuk "'.$item->name.'"';
            }
        }

        $ambiguous = $timeline['ambiguous'] || $budget['ambiguous'];
        $matched = $timelineAction !== null || $paymentAction !== null;

        return [
            'recognized' => $matched,
            'ambiguous' => $ambiguous,
            'subject' => $subject,
            'message' => $actions === []
                ? 'Perintah belum dapat dipetakan ke timeline atau anggaran yang tersedia.'
                : 'Saya akan melakukan perubahan berikut:',
            'actions' => $actions,
            'timeline' => $timelineAction,
            'payment' => $paymentAction,
            'timeline_candidates' => $timeline['candidates'],
            'budget_candidates' => $budget['candidates'],
            'requires_confirmation' => $matched,
        ];
    }

    private function rankCandidates($items, string $subject, callable $label): array
    {
        $subjectTokens = array_values(array_filter(explode(' ', $subject)));
        $ranked = $items->map(function ($item) use ($subjectTokens, $label): array {
            $candidateText = $this->normalize($label($item));
            $candidateTokens = array_values(array_filter(explode(' ', $candidateText)));
            $matchedTokens = count(array_filter(
                $subjectTokens,
                fn (string $token): bool => in_array($token, $candidateTokens, true),
            ));
            $score = $subjectTokens === []
                ? 0
                : $matchedTokens / count($subjectTokens);

            foreach ($subjectTokens as $token) {
                if (strlen($token) >= 4 && str_contains($candidateText, $token)) {
                    $score = max($score, 0.75);
                }
            }

            return [
                'item' => $item,
                'id' => $item->id,
                'label' => $label($item),
                'score' => $score,
            ];
        })->sortByDesc('score')->values();

        return $ranked->all();
    }

    private function singleCandidate(array $ranked): array
    {
        $top = $ranked[0] ?? null;
        $second = $ranked[1] ?? null;
        $topScore = (float) ($top['score'] ?? 0);
        $secondScore = (float) ($second['score'] ?? 0);
        $ambiguous = $topScore > 0
            && ($topScore - $secondScore < 0.05 || $topScore < 0.35);

        return [
            'match' => ! $ambiguous && $topScore >= 0.35 ? $top['item'] : null,
            'ambiguous' => $ambiguous,
            'candidates' => array_map(
                fn (array $candidate): array => [
                    'id' => $candidate['id'],
                    'label' => $candidate['label'],
                    'score' => round($candidate['score'], 2),
                ],
                array_slice($ranked, 0, 5),
            ),
        ];
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private function subject(string $normalized): string
    {
        $stopwords = [
            'tolong', 'bantu', 'ya', 'saya', 'kami', 'kita', 'dan', 'yang', 'sudah', 'lagi',
            'tandai', 'jadikan', 'set', 'done', 'selesai', 'lunas', 'dibayar', 'dibeli', 'bayar',
            'pembayaran', 'pembelian', 'biaya', 'uang', 'rp', 'rupiah', 'dp', 'termin',
        ];
        $tokens = array_filter(
            explode(' ', $normalized),
            fn (string $token): bool => $token !== '' && ! in_array($token, $stopwords, true),
        );

        return trim(implode(' ', $tokens));
    }

    private function extractAmount(string $message): ?int
    {
        if (! preg_match('/(?:rp\.?|rupiah)?\s*([0-9][0-9.,]*)/iu', $message, $matches)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $matches[1] ?? '');

        return $digits === '' ? null : (int) $digits;
    }
}
