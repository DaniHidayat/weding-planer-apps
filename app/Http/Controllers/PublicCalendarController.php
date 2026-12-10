<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Models\Invitation;
use App\Services\InvitationPublicService;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class PublicCalendarController extends Controller
{
    public function __construct(
        private readonly InvitationPublicService $public,
    ) {}

    public function event(string $slug, string $eventKey): Response
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation || $this->public->status($invitation) !== InvitationStatusEnum::Published) {
            abort(404);
        }

        $snapshot = $this->public->snapshot($invitation);

        if ($snapshot === null) {
            abort(404);
        }

        $content = $snapshot['content'] ?? [];
        $event = collect($content['events'] ?? [])->firstWhere('key', $eventKey);

        if (! is_array($event) || empty($event['date'])) {
            abort(404);
        }

        $timezone = (string) ($event['timezone'] ?? 'Asia/Jakarta');
        $startTime = (string) ($event['start_time'] ?? '09:00');
        $endTime = (string) ($event['end_time'] ?? '');

        try {
            $start = Carbon::parse(trim($event['date'].' '.$startTime), $timezone);
        } catch (\Throwable) {
            abort(404);
        }

        if ($endTime !== '') {
            try {
                $end = Carbon::parse(trim($event['date'].' '.$endTime), $timezone);
            } catch (\Throwable) {
                $end = $start->copy()->addHours(2);
            }
        } else {
            $end = $start->copy()->addHours(2);
        }

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHours(2);
        }

        $uid = sha1($invitation->id.'|'.$eventKey).'@bismillah-wedding-planner';
        $stamp = now()->utc()->format('Ymd\THis\Z');
        $description = trim(implode("\n", array_filter([
            (string) ($event['note'] ?? ''),
            (string) ($event['address'] ?? ''),
        ])));
        $location = trim(implode(', ', array_filter([
            (string) ($event['venue'] ?? ''),
            (string) ($event['address'] ?? ''),
        ])));

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Bismillah Wedding Planner//Invitation//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-TIMEZONE:'.$timezone,
            'BEGIN:VTIMEZONE',
            'TZID:'.$timezone,
            'X-LIC-LOCATION:'.$timezone,
            'BEGIN:STANDARD',
            'DTSTART:19700101T000000',
            'TZOFFSETFROM:'.$start->format('O'),
            'TZOFFSETTO:'.$start->format('O'),
            'TZNAME:'.$this->zoneLabel($timezone),
            'END:STANDARD',
            'END:VTIMEZONE',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$stamp,
            'SUMMARY:'.$this->escape((string) ($event['title'] ?? 'Acara Pernikahan')),
            'DTSTART;TZID='.$timezone.':'.$start->format('Ymd\THis'),
            'DTEND;TZID='.$timezone.':'.$end->format('Ymd\THis'),
            'LOCATION:'.$this->escape($location),
            'DESCRIPTION:'.$this->escape($description),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $ics = implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
        $filename = 'undangan-'.$eventKey.'.ics';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function zoneLabel(string $timezone): string
    {
        return match ($timezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $timezone,
        };
    }

    private function escape(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'],
            $value,
        );
    }

    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $chunks = [];
        $current = '';

        foreach (mb_str_split($line) as $character) {
            if (strlen($current.$character) > 74) {
                $chunks[] = $current;
                $current = ' ';
            }

            $current .= $character;
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return implode("\r\n", $chunks);
    }
}
