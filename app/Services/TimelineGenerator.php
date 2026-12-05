<?php

namespace App\Services;

use App\Models\TimelineTask;
use App\Models\Wedding;
use Illuminate\Support\Carbon;

class TimelineGenerator
{
    public function generate(Wedding $wedding, array $titles): void
    {
        $startDate = $wedding->timeline_start_date
            ? Carbon::parse($wedding->timeline_start_date)
            : Carbon::parse($wedding->created_at);
        $endDate = $wedding->wedding_date
            ? Carbon::parse($wedding->wedding_date)
            : $startDate->copy()->addYear();
        $schedule = $this->spreadDates($startDate, $endDate, count($titles));

        foreach (array_values($titles) as $index => $title) {
            $task = new TimelineTask([
                'title' => $title,
                'start_date' => $schedule[$index]['start']->toDateString(),
                'end_date' => $schedule[$index]['end']->toDateString(),
                'status' => 'todo',
                'sort_order' => $index,
            ]);
            $task->wedding_id = $wedding->id;
            $task->save();
        }
    }

    public function rescheduleUnfinished(Wedding $wedding): int
    {
        $tasks = TimelineTask::query()
            ->where('wedding_id', $wedding->id)
            ->where('status', '!=', 'done')
            ->orderBy('sort_order')
            ->get();

        if ($tasks->isEmpty()) {
            return 0;
        }

        $startDate = $wedding->timeline_start_date
            ? Carbon::parse($wedding->timeline_start_date)
            : Carbon::parse($wedding->created_at);
        $today = now()->startOfDay();
        if ($startDate->lessThan($today)) {
            $startDate = $today;
        }

        $endDate = $wedding->wedding_date
            ? Carbon::parse($wedding->wedding_date)
            : $startDate->copy()->addYear();
        $schedule = $this->spreadDates($startDate, $endDate, $tasks->count());

        foreach ($tasks as $index => $task) {
            $task->update([
                'start_date' => $schedule[$index]['start']->toDateString(),
                'end_date' => $schedule[$index]['end']->toDateString(),
            ]);
        }

        return $tasks->count();
    }

    private function spreadDates(Carbon $startDate, Carbon $endDate, int $count): array
    {
        if ($count === 0) {
            return [];
        }

        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->startOfDay();
        if ($startDate->greaterThan($endDate)) {
            $startDate = $endDate->copy();
        }

        $totalDays = max(0, (int) $startDate->diffInDays($endDate, false));
        $schedule = [];

        for ($index = 0; $index < $count; $index++) {
            $startOffset = (int) floor($index * $totalDays / $count);
            $endOffset = $index === $count - 1
                ? $totalDays
                : max($startOffset, (int) floor(($index + 1) * $totalDays / $count) - 1);

            $schedule[] = [
                'start' => $startDate->copy()->addDays($startOffset),
                'end' => $startDate->copy()->addDays($endOffset),
            ];
        }

        return $schedule;
    }
}
