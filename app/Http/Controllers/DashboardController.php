<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedSchedule;
use App\Models\Schedules as ClassSchedule;
use App\Models\Tasks;
use App\Models\Courses;
use App\Models\StudyPreferences;
use App\Models\StudySession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DashboardController extends Controller
{
    /**
     * Display the dashboard
     */
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::now();

        // Quick Stats
        $quickStats = $this->getQuickStats($user, $today);

        // Today's Schedule
        $todaySchedule = $this->getTodaySchedule($user, $today);

        // Upcoming Deadlines
        $upcomingDeadlines = $this->getUpcomingDeadlines($user);

        // Weekly Overview Heatmap
        $heatmapData = $this->getWeeklyHeatmap($user);

        // AI Recommendations
        $recommendations = $this->getAIRecommendations($user, $quickStats, $todaySchedule);

        // Motivational Quote
        $quote = $this->getMotivationalQuote();

        return view('dashboard', compact(
            'quickStats',
            'todaySchedule',
            'upcomingDeadlines',
            'heatmapData',
            'recommendations',
            'quote',
            'today'
        ));
    }

    /**
     * Get quick stats for dashboard
     */
    private function getQuickStats($user, $today): array
    {
        // Today's Focus Score (average focus score from completed sessions today)
        $todayFocusScore = StudySession::where('user_id', $user->id)
            ->whereDate('actual_start_time', $today->toDateString())
            ->whereNotNull('focus_score')
            ->avg('focus_score') ?? 0;

        // Study Streak (consecutive days with study)
        $streak = $this->calculateStudyStreak($user);

        // Weekly Target Progress
        $weekStart = $today->copy()->startOfWeek();
        $weekEnd = $today->copy()->endOfWeek();

        $preferences = StudyPreferences::where('user_id', $user->id)->first();
        $weeklyTarget = $preferences && isset($preferences->additional_settings['weekly_target_hours'])
            ? $preferences->additional_settings['weekly_target_hours']
            : 20.0;

        $weeklyProgress = GeneratedSchedule::where('user_id', $user->id)
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->sum(DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

        $weeklyProgressPercent = $weeklyTarget > 0 ? ($weeklyProgress / $weeklyTarget) * 100 : 0;

        // Tasks Due Soon (within 3 days)
        $tasksDueSoon = Tasks::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('deadline', '>=', $today->toDateString())
            ->where('deadline', '<=', $today->copy()->addDays(3)->toDateString())
            ->count();

        return [
            'today_focus_score' => round($todayFocusScore, 1),
            'study_streak' => $streak,
            'weekly_target' => $weeklyTarget,
            'weekly_progress' => round($weeklyProgress, 1),
            'weekly_progress_percent' => round($weeklyProgressPercent, 1),
            'tasks_due_soon' => $tasksDueSoon
        ];
    }

    /**
     * Get today's schedule
     */
    private function getTodaySchedule($user, $today): array
    {
        // Get generated schedules for today
        $generatedSchedules = GeneratedSchedule::where('user_id', $user->id)
            ->whereDate('date', $today->toDateString())
            ->orderBy('start_time')
            ->with(['course', 'task'])
            ->get();

        // Get class schedules for today
        $dayOfWeek = $today->dayOfWeekIso;
        $classSchedules = ClassSchedule::whereIn('course_id', function ($query) use ($user) {
            $query->select('id')
                ->from('courses')
                ->where('user_id', $user->id);
        })
        ->where('day_of_week', $dayOfWeek)
        ->with('course')
        ->get();

        $events = [];

        // Add class schedules
        foreach ($classSchedules as $schedule) {
            $startTime = $today->copy()->setTimeFromTimeString($schedule->start_time);
            $endTime = $today->copy()->setTimeFromTimeString($schedule->end_time);

            $events[] = [
                'start_time' => $startTime,
                'end_time' => $endTime,
                'title' => 'Kuliah ' . $schedule->course->name,
                'type' => 'class',
                'color' => $schedule->course->color ?? '#EF4444',
                'room' => $schedule->room,
                'is_completed' => false,
                'is_fixed' => true
            ];
        }

        // Add generated schedules
        foreach ($generatedSchedules as $schedule) {
            $events[] = [
                'start_time' => Carbon::parse($schedule->start_time),
                'end_time' => Carbon::parse($schedule->end_time),
                'title' => $schedule->title,
                'type' => $schedule->activity_type,
                'color' => $schedule->course->color ?? $this->getTypeColor($schedule->activity_type),
                'is_completed' => $schedule->is_completed ?? false,
                'task' => $schedule->task,
                'priority' => $schedule->task->priority ?? null
            ];
        }

        // Sort by start time
        usort($events, function($a, $b) {
            return $a['start_time']->gt($b['start_time']);
        });

        // Calculate today's progress
        $completedEvents = collect($events)->where('is_completed', true)->count();
        $totalEvents = count($events);
        $progressPercent = $totalEvents > 0 ? ($completedEvents / $totalEvents) * 100 : 0;

        return [
            'events' => $events,
            'progress_percent' => round($progressPercent, 1),
            'completed_count' => $completedEvents,
            'total_count' => $totalEvents
        ];
    }

    /**
     * Get upcoming deadlines
     */
    private function getUpcomingDeadlines($user): array
    {
        $today = now();

        $deadlines = Tasks::where('user_id', $user->id)
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->where('deadline', '>=', $today->toDateString())
            ->orderBy('deadline')
            ->limit(5)
            ->with('course')
            ->get()
            ->map(function ($task) use ($today) {
                $deadline = Carbon::parse($task->deadline);
                $daysUntil = $today->diffInDays($deadline, false);

                // Calculate remaining hours
                $completedHours = GeneratedSchedule::where('task_id', $task->id)
                    ->where('is_completed', true)
                    ->sum(DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                $remainingHours = max(0, ($task->estimated_hours ?? 0) - $completedHours);

                $urgency = 'info';
                $urgencyIcon = 'ℹ️';
                $urgencyText = $daysUntil . ' HARI LAGI';

                if ($daysUntil <= 1) {
                    $urgency = 'danger';
                    $urgencyIcon = '🚨';
                    $urgencyText = 'BESOK';
                } elseif ($daysUntil <= 3) {
                    $urgency = 'warning';
                    $urgencyIcon = '⚠️';
                    $urgencyText = $daysUntil . ' HARI LAGI';
                }

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'deadline' => $deadline,
                    'days_until' => $daysUntil,
                    'urgency' => $urgency,
                    'urgency_icon' => $urgencyIcon,
                    'urgency_text' => $urgencyText,
                    'priority' => $task->priority ?? 'medium',
                    'estimated_hours' => $task->estimated_hours ?? 0,
                    'remaining_hours' => round($remainingHours, 1),
                    'course' => $task->course->name ?? 'Umum'
                ];
            })
            ->toArray();

        return $deadlines;
    }

    /**
     * Get weekly heatmap data
     */
    private function getWeeklyHeatmap($user): array
    {
        $weeks = [];
        $today = now();

        // Get last 3 weeks
        for ($w = 2; $w >= 0; $w--) {
            $weekStart = $today->copy()->subWeeks($w)->startOfWeek();
            $weekEnd = $today->copy()->subWeeks($w)->endOfWeek();

            $weekData = [];

            for ($day = 0; $day < 7; $day++) {
                $date = $weekStart->copy()->addDays($day);

                $studyHours = GeneratedSchedule::where('user_id', $user->id)
                    ->whereDate('date', $date->toDateString())
                    ->whereIn('activity_type', ['study', 'task'])
                    ->where('is_completed', true)
                    ->sum(DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                $weekData[] = [
                    'date' => $date->toDateString(),
                    'hours' => round($studyHours, 1),
                    'level' => $this->getHeatmapLevel($studyHours)
                ];
            }

            $weeks[] = [
                'week_number' => $weekStart->week,
                'start_date' => $weekStart->toDateString(),
                'days' => $weekData
            ];
        }

        return $weeks;
    }

    /**
     * Get AI recommendations
     */
    private function getAIRecommendations($user, $quickStats, $todaySchedule): array
    {
        $recommendations = [];

        // Check weekly target
        $remainingHours = $quickStats['weekly_target'] - $quickStats['weekly_progress'];
        if ($remainingHours > 0) {
            $recommendations[] = "Kamu perlu tambah " . round($remainingHours, 1) . " jam belajar untuk catch up target mingguan";
        }

        // Check urgent tasks
        $urgentTasks = Tasks::where('user_id', $user->id)
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->where('deadline', '<=', now()->addDays(1))
            ->where('priority', 'high')
            ->first();

        if ($urgentTasks) {
            $recommendations[] = "Tugas " . $urgentTasks->title . " harus diprioritaskan hari ini";
        }

        // Get optimal study time from preferences
        $preferences = StudyPreferences::where('user_id', $user->id)->first();
        if ($preferences && $preferences->preferred_start_time && $preferences->preferred_end_time) {
            $startTime = Carbon::parse($preferences->preferred_start_time)->format('H:i');
            $endTime = Carbon::parse($preferences->preferred_end_time)->format('H:i');
            $recommendations[] = "Waktu optimal untuk belajar: " . $startTime . "-" . $endTime;
        }

        return $recommendations;
    }

    /**
     * Get motivational quote
     */
    private function getMotivationalQuote(): array
    {
        $quotes = [
            [
                'text' => 'Kesuksesan adalah hasil dari persiapan, kerja keras, dan belajar dari kegagalan.',
                'author' => 'Colin Powell'
            ],
            [
                'text' => 'Investasi terbaik yang bisa kamu lakukan adalah investasi pada dirimu sendiri.',
                'author' => 'Warren Buffett'
            ],
            [
                'text' => 'Belajar adalah harta yang akan mengikuti pemiliknya kemanapun.',
                'author' => 'Peribahasa Cina'
            ],
            [
                'text' => 'Konsistensi adalah kunci kesuksesan. Lakukan sedikit setiap hari.',
                'author' => 'Unknown'
            ],
            [
                'text' => 'Jangan menunggu waktu yang tepat, mulailah dari sekarang.',
                'author' => 'Unknown'
            ]
        ];

        return $quotes[array_rand($quotes)];
    }

    /**
     * Calculate study streak
     */
    private function calculateStudyStreak($user): int
    {
        $today = now();
        $streak = 0;
        $checkDate = $today->copy();

        while (true) {
            $hasStudy = GeneratedSchedule::where('user_id', $user->id)
                ->whereDate('date', $checkDate->toDateString())
                ->whereIn('activity_type', ['study', 'task'])
                ->where('is_completed', true)
                ->exists();

            if ($hasStudy) {
                $streak++;
                $checkDate->subDay();
            } else {
                // If today has no study, check yesterday
                if ($streak === 0 && $checkDate->isToday()) {
                    $checkDate->subDay();
                    continue;
                }
                break;
            }
        }

        return $streak;
    }

    /**
     * Get heatmap level based on hours
     */
    private function getHeatmapLevel($hours): string
    {
        if ($hours >= 4) {
            return 'high'; // ██
        } elseif ($hours >= 2) {
            return 'medium'; // ░
        } else {
            return 'low'; // empty
        }
    }

    /**
     * Get type color
     */
    private function getTypeColor($type): string
    {
        $colors = [
            'class' => '#EF4444',
            'task' => '#F59E0B',
            'study' => '#10B981',
            'break' => '#3B82F6',
            'personal' => '#6B7280'
        ];

        return $colors[$type] ?? '#6B7280';
    }
}

