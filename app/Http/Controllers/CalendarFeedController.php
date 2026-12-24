<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\User;
use Carbon\Carbon;

/**
 * Publishes the training schedule as an iCalendar (.ics) feed.
 *
 * Google Calendar and Microsoft Outlook can both subscribe to an ICS
 * URL, which provides a zero-credential way to keep the organisation's
 * calendar in sync with Training Check.
 */
class CalendarFeedController extends Controller
{
    public function download(Training $training)
    {
        $this->authorize('view', $training);

        [$start, $end] = $this->eventWindow($training);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Training Check//Training Management System//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:training-' . $training->id . '@training-check',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->utc()->format('Ymd\THis\Z'),
            'DTEND:' . $end->utc()->format('Ymd\THis\Z'),
            'SUMMARY:' . $this->escape($training->title),
            'DESCRIPTION:' . $this->escape($this->description($training)),
            'LOCATION:' . $this->escape((string) $training->location),
            'STATUS:' . ($training->status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $filename = 'training-' . $training->id . '.ics';

        return response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function show(string $token)
    {
        $user = User::query()
            ->where('calendar_feed_token', $token)
            ->first();

        abort_unless($user !== null, 404);

        $from = now()->subMonths(6)->startOfDay();
        $to = now()->addMonths(12)->endOfDay();

        $trainings = Training::query()
            ->visibleTo($user)
            ->whereBetween('training_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('training_date')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Training Check//Training Management System//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Training Check Schedule',
            'X-WR-CALDESC:Training programmes managed in Training Check',
        ];

        foreach ($trainings as $training) {
            [$start, $end] = $this->eventWindow($training);

            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:training-' . $training->id . '@training-check',
                'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
                'DTSTART:' . $start->utc()->format('Ymd\THis\Z'),
                'DTEND:' . $end->utc()->format('Ymd\THis\Z'),
                'SUMMARY:' . $this->escape($training->title),
                'DESCRIPTION:' . $this->escape($this->description($training)),
                'LOCATION:' . $this->escape((string) $training->location),
                'STATUS:' . ($training->status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'),
                'END:VEVENT',
            ]);
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="training-check.ics"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function eventWindow(Training $training): array
    {
        $date = $training->training_date?->toDateString() ?? now()->toDateString();

        $start = Carbon::parse($date . ' ' . ($training->start_time ?: '09:00:00'), config('app.timezone'));
        $end = Carbon::parse($date . ' ' . ($training->end_time ?: '10:00:00'), config('app.timezone'));

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHour();
        }

        return [$start, $end];
    }

    protected function description(Training $training): string
    {
        return trim(sprintf(
            "%s\nReference: %s\nTrainer: %s\nStatus: %s",
            (string) $training->description,
            (string) $training->reference_code,
            (string) ($training->trainer ?? '-'),
            ucfirst((string) $training->status)
        ));
    }

    protected function escape(string $value): string
    {
        $value = str_replace(['\\', ';', ','], ['\\\\', '\;', '\,'], $value);

        return str_replace(["\r\n", "\n", "\r"], '\n', $value);
    }
}
