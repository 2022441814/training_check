<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\CalendarIntegration;
use App\Models\Training;
use App\Services\CalendarSyncService;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(protected CalendarSyncService $calendar)
    {
    }

    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $startOfMonth = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $month . '-01'
        )->startOfMonth();

        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $trainings = Training::query()
            ->visibleTo($request->user())
            ->with('organization')
            ->whereBetween('training_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('training_date')
            ->orderBy('start_time')
            ->get();

        $calendarEvents = CalendarEvent::query()
            ->with('training')
            ->whereHas('training', fn ($query) => $query->visibleTo($request->user()))
            ->whereBetween('event_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        $previousMonth = $startOfMonth
            ->copy()
            ->subMonth()
            ->format('Y-m');

        $nextMonth = $startOfMonth
            ->copy()
            ->addMonth()
            ->format('Y-m');

        return view('calendar.index', compact(
            'month',
            'trainings',
            'calendarEvents',
            'previousMonth',
            'nextMonth'
        ));
    }

    public function createEvent(Training $training)
    {
        $this->authorize('update', $training);
        /*
         * Prefer the user's connected calendar so the event is created
         * in Google Calendar or Outlook. Without a connection the event
         * is stored in the internal calendar.
         */
        $integration = CalendarIntegration::query()
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->orderByDesc('last_synced_at')
            ->first();

        $event = $this->calendar->sync($training, $integration);

        $message = $event->status === 'synced'
            ? 'Training synchronised to ' . ucfirst((string) $event->provider) . ' calendar.'
            : 'Training saved, but calendar synchronisation failed: ' . $event->sync_error;

        return redirect()
            ->route('calendar.index')
            ->with($event->status === 'synced' ? 'success' : 'error', $message);
    }
}
