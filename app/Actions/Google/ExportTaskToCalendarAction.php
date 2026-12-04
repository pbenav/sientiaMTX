<?php

namespace App\Actions\Google;

use App\Models\Team;
use App\Models\User;
use App\Services\GoogleService;
use Illuminate\Database\Eloquent\Model;

class ExportTaskToCalendarAction
{
    public function __construct(protected GoogleService $googleService) {}

    public function execute(User $user, Team $team, Model $task): array
    {
        $isExternalEvent = data_get($task->metadata, 'google_is_organizer') === false 
            || data_get($task->metadata, 'is_external_event') === true;

        if ($task->google_calendar_event_id) {
            if ($isExternalEvent) {
                $task->update(['google_calendar_event_id' => null]);
                return ['success' => true, 'message' => __('tasks.calendar_unlinked_external')];
            }

            try {
                $this->googleService->deleteEvent($task->google_calendar_event_id);
            } catch (\Exception $e) {
                if ($e->getCode() != 404) {
                    \Log::error("Error deleting event from Google Calendar: " . $e->getMessage());
                    return ['success' => false, 'message' => __('tasks.calendar_delete_error')];
                }
            }
            $task->update(['google_calendar_event_id' => null]);
            return ['success' => true, 'message' => __('tasks.calendar_removed_success')];
        }

        $meta = is_array($task->metadata) ? $task->metadata : [];
        $type = $task->type ?? 'task';
        $location = null;

        if ($type === 'allowance' && !empty($meta['travel_date'])) {
            $startDt = \Carbon\Carbon::parse($meta['travel_date']);
            $endDt = !empty($meta['travel_end_date'])
                ? \Carbon\Carbon::parse($meta['travel_end_date'])
                : $startDt->copy();

            $schedule = (string) ($meta['travel_schedule'] ?? '');
            if (preg_match_all('/\b(\d{1,2}):(\d{2})\b/', $schedule, $hm) && !empty($hm[0])) {
                $startDt->setTime((int) $hm[1][0], (int) $hm[2][0]);
                if (count($hm[0]) >= 2) {
                    $endDt->setTime((int) $hm[1][1], (int) $hm[2][1]);
                } else {
                    $endDt->setTime(min(23, (int) $hm[1][0] + 2), (int) $hm[2][0]);
                }
            } else {
                $startDt->setTime(9, 0);
                $endDt->setTime(18, 0);
            }
            if ($endDt->lte($startDt)) {
                $endDt = $startDt->copy()->addHour();
            }

            $startStr = $startDt->format(\DateTime::RFC3339);
            $endStr = $endDt->format(\DateTime::RFC3339);
            $location = $meta['destination'] ?? null;
        } elseif ($type === 'meeting') {
            $startDt = $task->scheduled_date ? $task->scheduled_date->copy() : ($task->due_date ? $task->due_date->copy() : now());
            $duration = max(15, (int) ($meta['duration_minutes'] ?? 60));
            $endDt = ($task->due_date && $task->due_date->gt($startDt))
                ? $task->due_date->copy()
                : $startDt->copy()->addMinutes($duration);
            $startStr = $startDt->format(\DateTime::RFC3339);
            $endStr = $endDt->format(\DateTime::RFC3339);
            $location = $meta['location'] ?? null;
        } elseif ($type === 'reminder' && !empty($meta['notify_at_hour']) && ($task->due_date || $task->scheduled_date)) {
            $baseDt = ($task->due_date ?? $task->scheduled_date)->copy();
            if (preg_match('/^(\d{1,2}):(\d{2})/', (string) $meta['notify_at_hour'], $rm)) {
                $baseDt->setTime((int) $rm[1], (int) $rm[2]);
            }
            $startStr = $baseDt->format(\DateTime::RFC3339);
            $endStr = $baseDt->copy()->addHour()->format(\DateTime::RFC3339);
        } else {
            $dateToUse = $task->scheduled_date ?? $task->due_date ?? now();
            $startStr = $dateToUse->format(\DateTime::RFC3339);
            $endStr = ($task->due_date && $task->due_date->gt($dateToUse))
                ? $task->due_date->format(\DateTime::RFC3339)
                : $dateToUse->copy()->addHour()->format(\DateTime::RFC3339);
        }

        $eventData = [
            'summary' => $task->title,
            'description' => $task->description ?? '',
            'start' => [
                'dateTime' => $startStr,
                'timeZone' => config('app.timezone'),
            ],
            'end' => [
                'dateTime' => $endStr,
                'timeZone' => config('app.timezone'),
            ],
        ];
        if (!empty($location)) {
            $eventData['location'] = $location;
        }

        try {
            $eventId = $this->googleService->createEvent($eventData);
            if ($eventId) {
                $task->update(['google_calendar_event_id' => $eventId]);
                return ['success' => true, 'message' => __('tasks.calendar_export_success')];
            }
            return ['success' => false, 'message' => 'Error API.'];
        } catch (\Exception $e) {
            \Log::error("Error exporting to Google Calendar: " . $e->getMessage());
            return ['success' => false, 'message' => __('tasks.calendar_export_error')];
        }
    }
}
