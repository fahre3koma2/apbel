<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\GeneratedSchedule;
use App\Models\Schedules as ClassSchedule;
use App\Models\Tasks as Task;
use App\Models\Courses;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class CalendarController extends Controller
{
    /**
     * Display the calendar view
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Default view: current week
        $currentDate = $request->get('date', now()->format('Y-m-d'));
        $view = $request->get('view', 'day'); // day, week, month, agenda

        // Get date range based on view
        $dateRange = $this->getDateRange($currentDate, $view);

        // Get user's courses for dropdown
        $courses = Courses::where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        // Get upcoming deadlines
        $upcomingDeadlines = Task::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('deadline', '>=', now())
            ->where('deadline', '<=', now()->addDays(7))
            ->orderBy('deadline')
            ->limit(5)
            ->with('course')
            ->get();

        return view('calendar.index', compact(
            'currentDate',
            'view',
            'courses',
            'upcomingDeadlines',
            'dateRange'
        ));
    }

    /**
     * Get calendar events in JSON format (for FullCalendar.js)
     */
    public function events(Request $request): JsonResponse
    {
        $user = Auth::user();

        $start = $request->get('start');
        $end = $request->get('end');

        if (!$start || !$end) {
            $start = now()->startOfMonth()->format('Y-m-d');
            $end = now()->endOfMonth()->format('Y-m-d');
        }

        $events = $this->getCalendarEvents($user, $start, $end, true);

        return response()->json($events);
    }

    /**
     * Get a specific event
     */
    public function show(string $id): JsonResponse
    {
        $user = Auth::user();

        // Handle deadline events
        if (str_starts_with($id, 'deadline_')) {
            $taskId = str_replace('deadline_', '', $id);
            $task = Task::where('user_id', $user->id)
                ->with('course')
                ->findOrFail($taskId);

            return response()->json([
                'success' => true,
                'event' => [
                    'id' => 'deadline_' . $task->id,
                    'title' => '⏰ ' . $task->title,
                    'start' => $task->deadline->toDateTimeString(),
                    'end' => $task->deadline->toDateTimeString(),
                    'allDay' => true,
                    'color' => '#DC2626',
                    'type' => 'deadline',
                    'priority' => $task->priority,
                    'editable' => false,
                    'is_fixed' => true,
                    'is_completed' => false,
                    'extendedProps' => [
                        'task_id' => $task->id,
                        'course' => $task->course->name ?? 'Umum',
                        'estimated_hours' => $task->estimated_hours,
                        'description' => $task->description ?? null
                    ]
                ]
            ]);
        }

        // Handle class events
        if (str_starts_with($id, 'class_')) {
            // Extract schedule ID from class_123_20240101 format
            $parts = explode('_', $id);
            if (count($parts) >= 2) {
                $scheduleId = $parts[1];
                $schedule = ClassSchedule::whereHas('course', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                    ->with('course')
                    ->findOrFail($scheduleId);

                return response()->json([
                    'success' => true,
                    'event' => [
                        'id' => $id,
                        'title' => 'KULIAH: ' . $schedule->course->name,
                        'start' => now()->setTimeFromTimeString($schedule->start_time)->toDateTimeString(),
                        'end' => now()->setTimeFromTimeString($schedule->end_time)->toDateTimeString(),
                        'color' => $schedule->course->color ?? '#EF4444',
                        'type' => 'class',
                        'course' => $schedule->course->name,
                        'room' => $schedule->room,
                        'editable' => false,
                        'is_fixed' => true,
                        'is_completed' => false,
                        'extendedProps' => [
                            'description' => 'Jadwal kuliah tetap',
                            'location' => $schedule->room
                        ]
                    ]
                ]);
            }
        }

        // Handle GeneratedSchedule events
        $event = GeneratedSchedule::where('user_id', $user->id)
            ->with(['course', 'task'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'event' => $this->formatEvent($event, true)
        ]);
    }

    /**
     * Update event (drag & drop reschedule)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after:start',
            'allDay' => 'boolean'
        ]);

        $user = Auth::user();

        $event = GeneratedSchedule::where('user_id', $user->id)
            ->findOrFail($id);

        // Calculate duration
        $oldStart = Carbon::parse($event->start_time);
        $oldEnd = Carbon::parse($event->end_time);
        $duration = $oldEnd->diffInMinutes($oldStart);

        // Calculate new end time based on duration
        $newStart = Carbon::parse($request->start);
        $newEnd = $newStart->copy()->addMinutes($duration);

        // Update event
        $event->update([
            'start_time' => $newStart,
            'end_time' => $newEnd,
            'date' => $newStart->toDateString(),
            'is_manual_adjustment' => true,
            'adjusted_at' => now()
        ]);

        Log::info('Calendar event rescheduled', [
            'user_id' => $user->id,
            'event_id' => $id,
            'old_time' => $oldStart->toDateTimeString(),
            'new_time' => $newStart->toDateTimeString()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Event rescheduled successfully',
            'event' => $this->formatEvent($event)
        ]);
    }

    /**
     * Mark event as completed
     */
    public function complete(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'focus_score' => 'nullable|numeric|min:1|max:5'
        ]);

        $user = Auth::user();

        // Check if this is a deadline or class event (cannot be completed)
        if (str_starts_with($id, 'deadline_') || str_starts_with($id, 'class_')) {
            return response()->json([
                'success' => false,
                'message' => 'Deadline dan jadwal kuliah tidak dapat ditandai sebagai selesai'
            ], 400);
        }

        $event = GeneratedSchedule::where('user_id', $user->id)
            ->findOrFail($id);

        $event->update([
            'is_completed' => true,
            'completed_at' => now()
        ]);

        // If event is linked to a task, update task status based on completion
        if ($event->task_id) {
            $task = Task::where('user_id', $user->id)
                ->find($event->task_id);

            if ($task) {
                // Calculate total study time for this task
                $totalStudyTime = GeneratedSchedule::where('task_id', $task->id)
                    ->where('is_completed', true)
                    ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                // Check if task is completed based on estimated hours
                $isTaskCompleted = $task->estimated_hours > 0 && $totalStudyTime >= $task->estimated_hours;

                // Update task status only (progress_percentage column doesn't exist in tasks table)
                if ($isTaskCompleted && $task->status_tasks !== 'Completed') {
                    $task->update([
                        'status_tasks' => 'Completed'
                    ]);
                } elseif (!$isTaskCompleted && $task->status_tasks === 'Pending') {
                    $task->update([
                        'status_tasks' => 'In Progress'
                    ]);
                }
            }
        }

        // Record study session with focus score
        $this->recordStudySession($user, $event, $request->focus_score);

        Log::info('Calendar event completed', [
            'user_id' => $user->id,
            'event_id' => $id,
            'focus_score' => $request->focus_score
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Aktivitas ditandai sebagai selesai',
            'event' => $this->formatEvent($event)
        ]);
    }

    /**
     * Add manual event
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'start' => 'required|date',
            'end' => 'required|date|after:start',
            'activity_type' => 'required|in:study,task,break,personal',
            'course_id' => 'nullable|exists:courses,id',
            'description' => 'nullable|string'
        ]);

        $user = Auth::user();

        $event = GeneratedSchedule::create([
            'user_id' => $user->id,
            'schedule_id' => 'manual_' . time() . '_' . $user->id,
            'date' => Carbon::parse($request->start)->toDateString(),
            'start_time' => $request->start,
            'end_time' => $request->end,
            'activity_type' => $request->activity_type,
            'title' => $request->title,
            'description' => $request->description,
            'course_id' => $request->course_id,
            'is_manual' => true,
            'is_completed' => false
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Manual event added successfully',
            'event' => $this->formatEvent($event)
        ]);
    }

    /**
     * Delete event
     */
    public function destroy(string $id): JsonResponse
    {
        $user = Auth::user();

        $event = GeneratedSchedule::where('user_id', $user->id)
            ->findOrFail($id);

        // Only allow deletion of manual events or events not linked to tasks
        if (!$event->is_manual && $event->task_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete auto-generated task events. Use regenerate instead.'
            ], 403);
        }

        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event deleted successfully'
        ]);
    }

    /**
     * Get agenda for a specific day
     */
    public function agenda(string $date): JsonResponse
    {
        $user = Auth::user();
        $date = Carbon::parse($date);

        $events = GeneratedSchedule::where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->orderBy('start_time')
            ->with(['course', 'task'])
            ->get()
            ->map(function ($event) {
                return $this->formatEvent($event, true);
            })
            ->values(); // Convert to indexed collection

        // Get class schedules for the day
        $dayOfWeek = $date->dayOfWeekIso; // 1=Monday, 7=Sunday

        $classSchedules = ClassSchedule::whereIn('course_id', function ($query) use ($user) {
            $query->select('id')
                ->from('courses')
                ->where('user_id', $user->id);
        })
            ->where('day_of_week', $dayOfWeek)
            ->with('course')
            ->get()
            ->map(function ($schedule) use ($date) {
                return [
                    'id' => 'class_' . $schedule->id,
                    'title' => 'KULIAH: ' . $schedule->course->name,
                    'start' => $date->copy()->setTimeFromTimeString($schedule->start_time)->toDateTimeString(),
                    'end' => $date->copy()->setTimeFromTimeString($schedule->end_time)->toDateTimeString(),
                    'color' => $schedule->course->color ?? '#EF4444',
                    'type' => 'class',
                    'course' => $schedule->course->name,
                    'room' => $schedule->room,
                    'editable' => false,
                    'is_fixed' => true
                ];
            })
            ->values(); // Convert to indexed collection

        // Convert to regular collection and merge
        $allEvents = collect($events)->merge($classSchedules)->sortBy('start');

        // Calculate day stats
        $dayStats = $this->calculateDayStats($user, $date);

        return response()->json([
            'success' => true,
            'date' => $date->format('Y-m-d'),
            'day_name' => $date->translatedFormat('l'),
            'events' => $allEvents->values(),
            'stats' => $dayStats
        ]);
    }

    /**
     * Export calendar to Google Calendar/Outlook
     */
    public function export(Request $request): JsonResponse
    {
        $request->validate([
            'format' => 'required|in:ical,google,outlook',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date'
        ]);

        $user = Auth::user();

        $events = $this->getCalendarEvents($user, $request->start_date, $request->end_date, false);

        switch ($request->format) {
            case 'ical':
                $content = $this->generateICal($events, $user);
                $filename = 'study_schedule_' . date('Ymd') . '.ics';
                $contentType = 'text/calendar';
                break;

            case 'google':
                $url = $this->generateGoogleCalendarUrl($events);
                return response()->json([
                    'success' => true,
                    'url' => $url,
                    'message' => 'Open this URL to add to Google Calendar'
                ]);

            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Format not supported'
                ], 400);
        }

        return response()->json([
            'success' => true,
            'download_url' => route('calendar.export.download', [
                'format' => $request->format,
                'start' => $request->start_date,
                'end' => $request->end_date
            ])
        ]);
    }

    /**
     * Download exported calendar file
     */
    public function downloadExport(Request $request)
    {
        $user = Auth::user();

        $events = $this->getCalendarEvents(
            $user,
            $request->start,
            $request->end,
            false
        );

        $content = $this->generateICal($events, $user);

        return response($content)
            ->header('Content-Type', 'text/calendar')
            ->header('Content-Disposition', 'attachment; filename="study_schedule.ics"');
    }

    /**
     * Toggle event visibility (show/hide certain types)
     */
    public function toggleVisibility(Request $request): JsonResponse
    {
        $request->validate([
            'event_type' => 'required|in:class,study,task,break,personal',
            'visible' => 'required|boolean'
        ]);

        $user = Auth::user();
        $key = 'calendar_visibility_' . $request->event_type;

        // Store in user preferences or session
        session([$key => $request->visible]);

        // Or save to database if you have a user_preferences table
        // $user->preferences()->updateOrCreate(
        //     ['key' => $key],
        //     ['value' => $request->visible]
        // );

        return response()->json([
            'success' => true,
            'message' => 'Visibility updated'
        ]);
    }

    /**
     * Get available views and date ranges
     */
    public function getViews(): JsonResponse
    {
        $views = [
            'day' => [
                'name' => 'Harian',
                'icon' => 'calendar-day',
                'description' => 'Tampilan detail per jam'
            ],
            'week' => [
                'name' => 'Mingguan',
                'icon' => 'calendar-week',
                'description' => 'Tampilan 7 hari'
            ],
            'month' => [
                'name' => 'Bulanan',
                'icon' => 'calendar-alt',
                'description' => 'Overview bulanan'
            ],
            'agenda' => [
                'name' => 'Agenda',
                'icon' => 'list',
                'description' => 'Tampilan list'
            ]
        ];

        return response()->json($views);
    }

    /**
     * PRIVATE HELPER METHODS
     */

    private function getDateRange(string $date, string $view): array
    {
        $currentDate = Carbon::parse($date);

        switch ($view) {
            case 'day':
                $start = $currentDate->copy()->startOfDay();
                $end = $currentDate->copy()->endOfDay();
                break;

            case 'week':
                $start = $currentDate->copy()->startOfWeek(); // Monday
                $end = $currentDate->copy()->endOfWeek();     // Sunday
                break;

            case 'month':
                $start = $currentDate->copy()->startOfMonth();
                $end = $currentDate->copy()->endOfMonth();
                break;

            default:
                $start = $currentDate->copy()->startOfWeek();
                $end = $currentDate->copy()->endOfWeek();
        }

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'start_formatted' => $start->translatedFormat('d F Y'),
            'end_formatted' => $end->translatedFormat('d F Y'),
            'period_label' => $this->getPeriodLabel($start, $end, $view)
        ];
    }

    private function getCalendarEvents($user, $start, $end, $forFullCalendar = false): array
    {
        // Get generated schedules
        $generatedEvents = GeneratedSchedule::where('user_id', $user->id)
            ->whereBetween('date', [$start, $end])
            ->with(['course', 'task'])
            ->get()
            ->map(function ($event) use ($forFullCalendar) {
                return $this->formatEvent($event, $forFullCalendar);
            });

        // Get class schedules for the period
        $startDate = Carbon::parse($start);
        $endDate = Carbon::parse($end);
        $period = CarbonPeriod::create($startDate, $endDate);

        $classEvents = collect();

        foreach ($period as $date) {
            $dayOfWeek = $date->dayOfWeekIso;

            $classSchedules = ClassSchedule::whereIn('course_id', function ($query) use ($user) {
                $query->select('id')
                    ->from('courses')
                    ->where('user_id', $user->id);
            })
                ->where('day_of_week', $dayOfWeek)
                ->with('course')
                ->get();

            foreach ($classSchedules as $schedule) {
                $eventStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
                $eventEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);

                $classEvents->push([
                    'id' => 'class_' . $schedule->id . '_' . $date->format('Ymd'),
                    'title' => 'KULIAH: ' . $schedule->course->name,
                    'start' => $eventStart->toDateTimeString(),
                    'end' => $eventEnd->toDateTimeString(),
                    'color' => $schedule->course->color ?? '#EF4444',
                    'type' => 'class',
                    'course' => $schedule->course->name,
                    'room' => $schedule->room,
                    'editable' => false,
                    'is_fixed' => true,
                    'extendedProps' => [
                        'description' => 'Jadwal kuliah tetap',
                        'location' => $schedule->room,
                        'instructor' => null
                    ]
                ]);
            }
        }

        // Get deadlines as all-day events (only for tasks that are NOT completed)
        $deadlineEvents = Task::where('user_id', $user->id)
            ->whereBetween('deadline', [$startDate, $endDate->endOfDay()])
            ->where('status_tasks', '!=', 'Completed') // Only show deadlines for incomplete tasks
            ->with('course')
            ->get()
            ->map(function ($task) use ($forFullCalendar) {
                $deadlineDate = Carbon::parse($task->deadline);
                return [
                    'id' => 'deadline_' . $task->id,
                    'title' => '⏰ ' . $task->title,
                    'start' => $deadlineDate->toDateTimeString(),
                    'end' => $deadlineDate->copy()->endOfDay()->toDateTimeString(), // Set end to end of day
                    'allDay' => true,
                    'color' => '#DC2626',
                    'type' => 'deadline',
                    'priority' => $task->priority,
                    'editable' => false,
                    'is_fixed' => true, // Deadline events cannot be edited
                    'extendedProps' => [
                        'task_id' => $task->id,
                        'course' => $task->course->name ?? 'Umum',
                        'estimated_hours' => $task->estimated_hours,
                        'status' => $task->status_tasks
                    ]
                ];
            })
            ->values(); // Convert to indexed collection

        // Convert all to regular collections and merge
        $allEvents = collect($generatedEvents->values())
            ->merge($classEvents->values())
            ->merge($deadlineEvents->values());

        return $forFullCalendar ? $allEvents->values()->toArray() : $allEvents->toArray();
    }

    private function formatEvent($event, $forFullCalendar = false): array
    {
        $colorMap = [
            'class' => '#EF4444',    // Red
            'task' => '#F59E0B',     // Yellow
            'study' => '#10B981',    // Green
            'break' => '#3B82F6',    // Blue
            'personal' => '#8B5CF6', // Purple
            'deadline' => '#DC2626'  // Dark Red
        ];

        $iconMap = [
            'class' => '🏫',
            'task' => '📝',
            'study' => '📚',
            'break' => '☕',
            'personal' => '⭐',
            'deadline' => '⏰'
        ];

        $baseEvent = [
            'id' => $event->id ?? ($event['id'] ?? null),
            'title' => ($iconMap[$event->activity_type ?? $event['type']] ?? '📅') . ' ' .
                ($event->title ?? $event['title'] ?? 'Event'),
            'start' => $event->start_time ?? $event['start'] ?? null,
            'end' => $event->end_time ?? $event['end'] ?? null,
            'color' => $event->course->color ??
                $colorMap[$event->activity_type ?? $event['type']] ?? '#6B7280',
            'type' => $event->activity_type ?? $event['type'] ?? 'study',
            'is_completed' => $event->is_completed ?? false,
            'is_manual' => $event->is_manual ?? false,
            'editable' => !($event->is_fixed ?? false) && ($event->is_manual ?? true),
            'extendedProps' => [
                'description' => $event->description ?? $event['description'] ?? null,
                'course' => $event->course->name ?? $event['course'] ?? null,
                'task_id' => $event->task_id ?? $event['task_id'] ?? null,
                'priority_score' => $event->priority_score ?? null,
                'notes' => $event->notes ?? null
            ]
        ];

        if ($forFullCalendar) {
            return $baseEvent;
        }

        // Additional fields for frontend display
        return array_merge($baseEvent, [
            'formatted_start' => Carbon::parse($baseEvent['start'])->format('H:i'),
            'formatted_end' => Carbon::parse($baseEvent['end'])->format('H:i'),
            'duration' => $this->calculateDuration($baseEvent['start'], $baseEvent['end']),
            'course_color' => $event->course->color ?? null,
            'task_title' => $event->task->title ?? null,
            'status_badge' => $this->getStatusBadge($event)
        ]);
    }

    private function calculatePeriodStats($user, $start, $end): array
    {
        $events = GeneratedSchedule::where('user_id', $user->id)
            ->whereBetween('date', [$start, $end])
            ->get();

        $totalStudyTime = $events->whereIn('activity_type', ['study', 'task'])
            ->sum(function ($event) {
                return Carbon::parse($event->end_time)->diffInHours(Carbon::parse($event->start_time));
            });

        $completedEvents = $events->where('is_completed', true)->count();
        $totalEvents = $events->count();
        $completionRate = $totalEvents > 0 ? ($completedEvents / $totalEvents) * 100 : 0;

        // Get user's study target
        $preferences = $user->studyPreference;
        $dailyTarget = $preferences->daily_study_target_hours ?? 4.0;

        $days = Carbon::parse($end)->diffInDays(Carbon::parse($start)) + 1;
        $targetHours = $dailyTarget * $days;

        return [
            'total_events' => $totalEvents,
            'completed_events' => $completedEvents,
            'completion_rate' => round($completionRate, 1),
            'total_study_hours' => round($totalStudyTime, 1),
            'target_hours' => round($targetHours, 1),
            'achievement_percentage' => $targetHours > 0 ? round(($totalStudyTime / $targetHours) * 100, 1) : 0,
            'average_hours_per_day' => $days > 0 ? round($totalStudyTime / $days, 1) : 0,
            'days_in_period' => $days
        ];
    }

    private function calculateDayStats($user, $date): array
    {
        // Get generated schedules for the day
        $events = GeneratedSchedule::where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->get();

        $studyEvents = $events->whereIn('activity_type', ['study', 'task']);
        $taskEvents = $events->where('activity_type', 'task');

        $totalStudyTime = $studyEvents->sum(function ($event) {
            return Carbon::parse($event->end_time)->diffInHours(Carbon::parse($event->start_time));
        });

        $completedStudyEvents = $studyEvents->where('is_completed', true)->count();
        $totalStudyEvents = $studyEvents->count();

        // Get class schedules for the day
        $classSchedules = ClassSchedule::whereIn('course_id', function ($query) use ($user) {
            $query->select('id')
                ->from('courses')
                ->where('user_id', $user->id);
        })
            ->where('day_of_week', $date->dayOfWeekIso)
            ->get();

        $classHours = $classSchedules->sum(function ($schedule) {
            return Carbon::parse($schedule->end_time)->diffInHours(Carbon::parse($schedule->start_time));
        });

        return [
            'total_events' => $events->count(),
            'study_events' => $totalStudyEvents,
            'task_count' => $taskEvents->count(),
            'completed_study' => $completedStudyEvents,
            'study_completion_rate' => $totalStudyEvents > 0 ?
                round(($completedStudyEvents / $totalStudyEvents) * 100, 1) : 0,
            'total_study_hours' => round($totalStudyTime, 1),
            'class_count' => $classSchedules->count(),
            'class_hours' => round($classHours, 1),
            'productivity_score' => $this->calculateProductivityScore($events)
        ];
    }

    private function calculateProductivityScore($events): int
    {
        if ($events->isEmpty()) return 0;

        $completed = $events->where('is_completed', true)->count();
        $total = $events->count();
        $completionRate = ($completed / $total) * 100;

        // Score based on completion rate
        if ($completionRate >= 90) return 5;
        if ($completionRate >= 75) return 4;
        if ($completionRate >= 60) return 3;
        if ($completionRate >= 40) return 2;
        return 1;
    }

    private function calculateDuration($start, $end): string
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        $hours = $end->diffInHours($start);
        $minutes = $end->diffInMinutes($start) % 60;

        if ($hours > 0) {
            return $hours . ' jam ' . ($minutes > 0 ? $minutes . ' menit' : '');
        }

        return $minutes . ' menit';
    }

    private function getStatusBadge($event): array
    {
        if ($event->is_completed ?? false) {
            return [
                'text' => 'Selesai',
                'color' => 'success',
                'icon' => 'check-circle'
            ];
        }

        $now = now();
        $start = Carbon::parse($event->start_time ?? $event['start'] ?? null);

        if ($start->isPast()) {
            return [
                'text' => 'Terlewat',
                'color' => 'danger',
                'icon' => 'exclamation-circle'
            ];
        }

        if ($start->isToday()) {
            return [
                'text' => 'Hari ini',
                'color' => 'info',
                'icon' => 'calendar-day'
            ];
        }

        return [
            'text' => 'Akan datang',
            'color' => 'secondary',
            'icon' => 'clock'
        ];
    }

    private function getPeriodLabel($start, $end, $view): string
    {
        switch ($view) {
            case 'day':
                return $start->translatedFormat('l, d F Y');
            case 'week':
                return 'Minggu ' . $start->week . ', ' . $start->translatedFormat('F Y');
            case 'month':
                return $start->translatedFormat('F Y');
            default:
                return $start->format('Y-m-d') . ' - ' . $end->format('Y-m-d');
        }
    }

    private function recordStudySession($user, $event, $focusScore = null): void
    {
        // Record in study_sessions table
        \App\Models\StudySession::create([
            'user_id' => $user->id,
            'generated_schedule_id' => $event->id,
            'actual_start_time' => $event->start_time,
            'actual_end_time' => now(),
            'duration_minutes' => Carbon::parse($event->end_time)
                ->diffInMinutes(Carbon::parse($event->start_time)),
            'notes' => 'Completed via calendar',
            'focus_score' => $focusScore
        ]);
    }

    private function generateICal(array $events, $user): string
    {
        $ical = "BEGIN:VCALENDAR\r\n";
        $ical .= "VERSION:2.0\r\n";
        $ical .= "PRODID:-//StudyPlanner//Study Schedule//EN\r\n";
        $ical .= "CALSCALE:GREGORIAN\r\n";
        $ical .= "METHOD:PUBLISH\r\n";

        foreach ($events as $event) {
            $ical .= "BEGIN:VEVENT\r\n";
            $ical .= "UID:" . uniqid() . "@studyplanner\r\n";
            $ical .= "SUMMARY:" . ($event['title'] ?? 'Study Session') . "\r\n";
            $ical .= "DTSTART:" . $this->formatICalDate($event['start'] ?? now()) . "\r\n";
            $ical .= "DTEND:" . $this->formatICalDate($event['end'] ?? now()) . "\r\n";
            $ical .= "DESCRIPTION:" . ($event['extendedProps']['description'] ?? '') . "\r\n";
            $ical .= "LOCATION:" . ($event['extendedProps']['location'] ?? '') . "\r\n";
            $ical .= "END:VEVENT\r\n";
        }

        $ical .= "END:VCALENDAR\r\n";

        return $ical;
    }

    private function formatICalDate($date): string
    {
        return Carbon::parse($date)->format('Ymd\THis\Z');
    }

    private function generateGoogleCalendarUrl(array $events): string
    {
        // Only include first event for simplicity
        $event = $events[0] ?? null;

        if (!$event) {
            return '';
        }

        $params = [
            'action' => 'TEMPLATE',
            'text' => urlencode($event['title'] ?? 'Study Session'),
            'dates' => $this->formatGoogleDate($event['start'] ?? now()) .
                '/' . $this->formatGoogleDate($event['end'] ?? now()),
            'details' => urlencode($event['extendedProps']['description'] ?? ''),
            'location' => urlencode($event['extendedProps']['location'] ?? ''),
            'trp' => 'false',
            'sprop' => 'name:StudyPlanner'
        ];

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
    }

    private function formatGoogleDate($date): string
    {
        return Carbon::parse($date)->format('Ymd\THis\Z');
    }
}
