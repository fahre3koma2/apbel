<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\GeneratedSchedule;
use App\Models\Task;
use App\Models\StudySession;
use App\Models\StudyPreference;
use App\Models\StudyPreferences;
use App\Models\Tasks;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ProgressController extends Controller
{
    /**
     * Display progress dashboard
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $period = $request->get('period', 'week'); // day, week, month, semester, custom

        // Set date range based on period
        if ($period === 'week') {
            $startDate = $request->get('start_date', now()->startOfWeek()->format('Y-m-d'));
            $endDate = $request->get('end_date', now()->endOfWeek()->format('Y-m-d'));
        } elseif ($period === 'month') {
            $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        } elseif ($period === 'semester') {
            // Assume semester is 4 months
            $startDate = $request->get('start_date', now()->startOfMonth()->subMonths(3)->format('Y-m-d'));
            $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        } else {
            // custom
            $startDate = $request->get('start_date', now()->startOfWeek()->format('Y-m-d'));
            $endDate = $request->get('end_date', now()->endOfWeek()->format('Y-m-d'));
        }

        // Get overview stats
        $overview = $this->getOverviewStats($user, $startDate, $endDate);

        // Get course-wise progress
        $courseProgress = $this->getCourseProgress($user, $startDate, $endDate);

        // Get study trends
        $studyTrends = $this->getStudyTrends($user, $period, $startDate, $endDate);

        // Get task completion stats
        $taskStats = $this->getTaskStats($user, $startDate, $endDate);

        // Get consistency heatmap data
        $heatmapData = $this->getHeatmapData($user, $startDate, $endDate);

        // Get achievements/badges
        $achievements = $this->getAchievements($user);

        // Get recommendations
        $recommendations = $this->getRecommendations($user, $overview, $courseProgress);

        // Calculate current streak for display
        $currentStreak = $this->calculateCurrentStreak($user);

        return view('progress.index', compact(
            'overview',
            'courseProgress',
            'studyTrends',
            'taskStats',
            'heatmapData',
            'achievements',
            'recommendations',
            'period',
            'startDate',
            'endDate',
            'currentStreak'
        ));
    }

    /**
     * Get progress data in JSON format (for charts)
     */
    public function data(Request $request): JsonResponse
    {
        $request->validate([
            'metric' => 'required|in:study_hours,task_completion,focus_score,consistency',
            'period' => 'required|in:day,week,month,semester',
            'group_by' => 'nullable|in:course,day,week'
        ]);

        $user = Auth::user();

        $data = match ($request->metric) {
            'study_hours' => $this->getStudyHoursData($user, $request->period, $request->group_by),
            'task_completion' => $this->getTaskCompletionData($user, $request->period),
            'focus_score' => $this->getFocusScoreData($user, $request->period),
            'consistency' => $this->getConsistencyData($user, $request->period),
            default => []
        };

        return response()->json([
            'success' => true,
            'metric' => $request->metric,
            'period' => $request->period,
            'data' => $data
        ]);
    }

    /**
     * Get detailed course progress
     */
    public function courseProgress(string $courseId): JsonResponse
    {
        $user = Auth::user();

        // Verify user owns the course
        $course = $user->courses()->findOrFail($courseId);

        $progress = $this->getCourseDetailedProgress($user, $course);

        return response()->json([
            'success' => true,
            'course' => $course->only(['id', 'name', 'code', 'credit']),
            'progress' => $progress
        ]);
    }

    /**
     * Export progress report
     */
    public function export(Request $request)
    {
        $request->validate([
            'format' => 'required|in:pdf,csv,json',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'include_details' => 'boolean'
        ]);

        $user = Auth::user();

        $data = $this->generateExportData($user, $request->all());

        switch ($request->format) {
            case 'pdf':
                return $this->exportToPdf($data, $request);
            case 'csv':
                return $this->exportToCsv($data, $request);
            case 'json':
                return response()->json($data);
            default:
                abort(400, 'Format tidak didukung');
        }
    }

    /**
     * Get study streak information
     */
    public function streaks(): JsonResponse
    {
        $user = Auth::user();

        $streaks = $this->calculateStreaks($user);

        return response()->json([
            'success' => true,
            'streaks' => $streaks
        ]);
    }

    /**
     * Compare progress with previous period
     */
    public function compare(Request $request): JsonResponse
    {
        $request->validate([
            'current_start' => 'required|date',
            'current_end' => 'required|date|after:current_start',
            'previous_start' => 'required|date',
            'previous_end' => 'required|date|after:previous_start'
        ]);

        $user = Auth::user();

        $currentStats = $this->getOverviewStats($user, $request->current_start, $request->current_end);
        $previousStats = $this->getOverviewStats($user, $request->previous_start, $request->previous_end);

        $comparison = $this->comparePeriods($currentStats, $previousStats);

        return response()->json([
            'success' => true,
            'comparison' => $comparison,
            'current_period' => [
                'start' => $request->current_start,
                'end' => $request->current_end
            ],
            'previous_period' => [
                'start' => $request->previous_start,
                'end' => $request->previous_end
            ]
        ]);
    }

    /**
     * Set focus score for a study session
     */
    public function setFocusScore(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|exists:study_sessions,id',
            'score' => 'required|integer|min:1|max:5',
            'notes' => 'nullable|string|max:500'
        ]);

        $user = Auth::user();

        $session = StudySession::where('user_id', $user->id)
            ->findOrFail($request->session_id);

        $session->update([
            'focus_score' => $request->score,
            'notes' => $request->notes ?? $session->notes
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Focus score updated',
            'session' => $session
        ]);
    }

    /**
     * Get productivity insights
     */
    public function insights(): JsonResponse
    {
        $user = Auth::user();

        $insights = $this->generateInsights($user);

        return response()->json([
            'success' => true,
            'insights' => $insights
        ]);
    }

    /**
     * PRIVATE HELPER METHODS
     *
     * ============================================
     * BAGAIMANA PROGRESS TERISI?
     * ============================================
     *
     * Progress tracking mengumpulkan data dari beberapa sumber:
     *
     * 1. TOTAL JAM BELAJAR (Study Hours):
     *    - Sumber: Tabel `generated_schedules`
     *    - Kondisi: activity_type = 'study' atau 'task' DAN is_completed = true
     *    - Perhitungan: Selisih waktu (end_time - start_time) dalam jam
     *    - Cara terisi: User mark complete event di kalender → is_completed = true
     *
     * 2. TINGKAT PENYELESAIAN TUGAS (Task Completion Rate):
     *    - Sumber: Tabel `tasks`
     *    - Kondisi: status_tasks = 'completed'
     *    - Perhitungan: (tugas selesai / total tugas) × 100%
     *    - Cara terisi: User complete task → status_tasks = 'completed'
     *
     * 3. RATA-RATA SKOR FOKUS (Avg Focus Score):
     *    - Sumber: Tabel `study_sessions`
     *    - Kondisi: focus_score IS NOT NULL
     *    - Perhitungan: Rata-rata focus_score (1-5)
     *    - Cara terisi: User mark complete dengan focus score di kalender
     *
     * 4. KONSISTENSI (Consistency):
     *    - Sumber: Tabel `generated_schedules`
     *    - Kondisi: is_completed = true, activity_type = 'study' atau 'task'
     *    - Perhitungan: (hari dengan study session / total hari) × 100%
     *    - Cara terisi: User mark complete minimal 1 event per hari
     *
     * 5. STREAK (Konsistensi Berkelanjutan):
     *    - Sumber: Tabel `generated_schedules`
     *    - Kondisi: is_completed = true, activity_type = 'study' atau 'task'
     *    - Perhitungan: Hari berturut-turut dengan study session
     *    - Cara terisi: User mark complete event setiap hari berturut-turut
     *
     * ============================================
     */

    private function getOverviewStats($user, $startDate, $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $days = $end->diffInDays($start) + 1;

        // Study hours - dari generated_schedules yang sudah completed
        $studyHours = GeneratedSchedule::where('user_id', $user->id)
            ->whereBetween('date', [$start, $end])
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

        // Task completion - dari tasks yang statusnya completed
        $totalTasks = Tasks::where('user_id', $user->id)
            ->whereBetween('deadline', [$start, $end])
            ->count();

        $completedTasks = Tasks::where('user_id', $user->id)
            ->whereBetween('deadline', [$start, $end])
            ->where('status_tasks', 'completed')
            ->count();

        $taskCompletionRate = $totalTasks > 0 ? ($completedTasks / $totalTasks) * 100 : 0;

        // Focus score average - dari study_sessions yang punya focus_score
        $avgFocusScore = StudySession::where('user_id', $user->id)
            ->whereBetween('actual_start_time', [$start->startOfDay(), $end->endOfDay()])
            ->whereNotNull('focus_score')
            ->avg('focus_score');

        // Consistency - hari-hari yang punya minimal 1 study session completed
        $studyDays = GeneratedSchedule::where('user_id', $user->id)
            ->whereBetween('date', [$start, $end])
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->distinct('date')
            ->count('date');

        $consistencyRate = $days > 0 ? ($studyDays / $days) * 100 : 0;

        // Get user targets
        $preferences = StudyPreferences::where('user_id', $user->id)->first();
        $dailyTarget = $preferences->preferred_study_hours_per_day ?? 4.0;
        $targetHours = $dailyTarget * $days;

        return [
            'study_hours' => round($studyHours, 1),
            'target_hours' => round($targetHours, 1),
            'achievement_percentage' => $targetHours > 0 ? round(($studyHours / $targetHours) * 100, 1) : 0,
            'task_completion' => $completedTasks,
            'total_tasks' => $totalTasks,
            'task_completion_rate' => round($taskCompletionRate, 1),
            'avg_focus_score' => round($avgFocusScore ?? 0, 1),
            'study_days' => $studyDays,
            'total_days' => $days,
            'consistency_rate' => round($consistencyRate, 1),
            'productivity_score' => $this->calculateProductivityScore($studyHours, $taskCompletionRate, $avgFocusScore)
        ];
    }

    private function getCourseProgress($user, $startDate, $endDate): array
    {
        $courses = $user->courses()->with(['tasks', 'classSchedules'])->get();

        $progress = [];

        foreach ($courses as $course) {
            // Study hours for this course
            $studyHours = GeneratedSchedule::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->whereBetween('date', [$startDate, $endDate])
                ->whereIn('activity_type', ['study', 'task'])
                ->where('is_completed', true)
                ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

            // Task completion for this course
            $courseTasks = $course->tasks()
                ->whereBetween('deadline', [$startDate, $endDate])
                ->get();

            $totalTasks = $courseTasks->count();
            $completedTasks = $courseTasks->where('status_tasks', 'completed')->count();
            $completionRate = $totalTasks > 0 ? ($completedTasks / $totalTasks) * 100 : 0;

            // Focus score for this course
            $avgFocusScore = StudySession::where('user_id', $user->id)
                ->whereHas('generatedSchedule', function ($query) use ($course) {
                    $query->where('course_id', $course->id);
                })
                ->whereBetween('actual_start_time', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ])
                ->whereNotNull('focus_score')
                ->avg('focus_score');

            $progress[] = [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'course_code' => $course->code,
                'color' => $course->color,
                'study_hours' => round($studyHours, 1),
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'completion_rate' => round($completionRate, 1),
                'avg_focus_score' => round($avgFocusScore ?? 0, 1),
                'priority_score' => $this->calculateCoursePriority($course, $completedTasks, $totalTasks),
                'next_deadline' => $course->tasks()
                    ->where('status_tasks', '!=', 'completed')
                    ->where('deadline', '>=', now())
                    ->orderBy('deadline')
                    ->first()
                    ?->deadline
                    ?->format('Y-m-d')
            ];
        }

        // Sort by priority (courses needing attention first)
        usort($progress, function ($a, $b) {
            return $b['priority_score'] <=> $a['priority_score'];
        });

        return $progress;
    }

    private function getStudyTrends($user, $period, $startDate, $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $trends = [];

        if ($period === 'day') {
            // Hourly trends for the day
            for ($hour = 0; $hour < 24; $hour++) {
                $hourStart = $start->copy()->setTime($hour, 0, 0);
                $hourEnd = $start->copy()->setTime($hour, 59, 59);

                $studyHours = GeneratedSchedule::where('user_id', $user->id)
                    ->whereBetween('start_time', [$hourStart, $hourEnd])
                    ->whereIn('activity_type', ['study', 'task'])
                    ->where('is_completed', true)
                    ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                $trends[] = [
                    'label' => sprintf('%02d:00', $hour),
                    'value' => round($studyHours, 2),
                    'hour' => $hour
                ];
            }
        } else {
            // Daily trends for the period
            $periodDays = CarbonPeriod::create($start, $end);

            foreach ($periodDays as $day) {
                $studyHours = GeneratedSchedule::where('user_id', $user->id)
                    ->whereDate('date', $day)
                    ->whereIn('activity_type', ['study', 'task'])
                    ->where('is_completed', true)
                    ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                $trends[] = [
                    'label' => $day->format('d M'),
                    'value' => round($studyHours, 1),
                    'date' => $day->format('Y-m-d'),
                    'day_name' => $day->translatedFormat('l'),
                    'is_weekend' => $day->isWeekend()
                ];
            }
        }

        return $trends;
    }

    private function getTaskStats($user, $startDate, $endDate): array
    {
        $tasks = Tasks::where('user_id', $user->id)
            ->whereBetween('deadline', [$startDate, $endDate])
            ->get();

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('status_tasks', 'completed')->count();
        $inProgressTasks = $tasks->where('status_tasks', 'in_progress')->count();
        $pendingTasks = $tasks->where('status_tasks', 'pending')->count();
        $overdueTasks = $tasks->where('deadline', '<', now())
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->count();

        // Tasks by priority
        $highPriority = $tasks->where('priority', 'high')->count();
        $mediumPriority = $tasks->where('priority', 'medium')->count();
        $lowPriority = $tasks->where('priority', 'low')->count();

        // Average completion time
        $completedTaskIds = $tasks->where('status_tasks', 'completed')->pluck('id');

        $avgCompletionTime = null;
        if ($completedTaskIds->isNotEmpty()) {
            $avgCompletionTime = GeneratedSchedule::where('user_id', $user->id)
                ->whereIn('task_id', $completedTaskIds)
                ->where('is_completed', true)
                ->avg(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));
        }

        return [
            'total' => $totalTasks,
            'completed' => $completedTasks,
            'in_progress' => $inProgressTasks,
            'pending' => $pendingTasks,
            'overdue' => $overdueTasks,
            'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0,
            'by_priority' => [
                'high' => $highPriority,
                'medium' => $mediumPriority,
                'low' => $lowPriority
            ],
            'avg_completion_hours' => round($avgCompletionTime ?? 0, 1),
            'efficiency_score' => $this->calculateTaskEfficiency($tasks, $avgCompletionTime)
        ];
    }

    private function getHeatmapData($user, $startDate, $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $heatmap = [];
        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $day) {
            $studyHours = GeneratedSchedule::where('user_id', $user->id)
                ->whereDate('date', $day)
                ->whereIn('activity_type', ['study', 'task'])
                ->where('is_completed', true)
                ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

            // Get user's daily target
            $preferences = StudyPreferences::where('user_id', $user->id)->first();
            $dailyTarget = $preferences->daily_study_target_hours ?? 4.0;

            // Calculate intensity level (0-4)
            $intensity = 0;
            if ($studyHours > 0) {
                $percentage = ($studyHours / $dailyTarget) * 100;
                if ($percentage >= 100) $intensity = 4;
                elseif ($percentage >= 75) $intensity = 3;
                elseif ($percentage >= 50) $intensity = 2;
                elseif ($percentage >= 25) $intensity = 1;
            }

            $heatmap[] = [
                'date' => $day->format('Y-m-d'),
                'day' => $day->day,
                'month' => $day->month,
                'year' => $day->year,
                'weekday' => $day->dayOfWeekIso, // 1=Monday
                'study_hours' => round($studyHours, 1),
                'intensity' => $intensity,
                'color' => $this->getHeatmapColor($intensity),
                'is_today' => $day->isToday(),
                'has_data' => $studyHours > 0
            ];
        }

        return $heatmap;
    }

    private function getAchievements($user): array
    {
        $achievements = [];

        // Consistency achievements
        $currentStreak = $this->calculateCurrentStreak($user);
        if ($currentStreak >= 7) {
            $achievements[] = [
                'name' => 'Consistency King',
                'description' => 'Belajar 7 hari berturut-turut',
                'icon' => '👑',
                'unlocked_at' => now()->subDays($currentStreak - 7)->format('Y-m-d'),
                'level' => $currentStreak >= 30 ? 'legendary' : ($currentStreak >= 14 ? 'epic' : 'rare')
            ];
        }

        // Study hours achievements
        $totalStudyHours = GeneratedSchedule::where('user_id', $user->id)
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

        if ($totalStudyHours >= 100) {
            $achievements[] = [
                'name' => 'Study Marathon',
                'description' => 'Total 100 jam belajar',
                'icon' => '🏆',
                'unlocked_at' => now()->format('Y-m-d'),
                'level' => 'legendary'
            ];
        } elseif ($totalStudyHours >= 50) {
            $achievements[] = [
                'name' => 'Study Enthusiast',
                'description' => 'Total 50 jam belajar',
                'icon' => '🥈',
                'unlocked_at' => now()->format('Y-m-d'),
                'level' => 'epic'
            ];
        } elseif ($totalStudyHours >= 25) {
            $achievements[] = [
                'name' => 'Study Beginner',
                'description' => 'Total 25 jam belajar',
                'icon' => '🥉',
                'unlocked_at' => now()->format('Y-m-d'),
                'level' => 'rare'
            ];
        }

        // Task completion achievements
        $completedTasks = Tasks::where('user_id', $user->id)
            ->where('status_tasks', 'completed')
            ->count();

        if ($completedTasks >= 50) {
            $achievements[] = [
                'name' => 'Task Destroyer',
                'description' => 'Selesaikan 50 tugas',
                'icon' => '💥',
                'level' => 'legendary'
            ];
        } elseif ($completedTasks >= 20) {
            $achievements[] = [
                'name' => 'Task Master',
                'description' => 'Selesaikan 20 tugas',
                'icon' => '🎯',
                'level' => 'epic'
            ];
        } elseif ($completedTasks >= 10) {
            $achievements[] = [
                'name' => 'Task Completer',
                'description' => 'Selesaikan 10 tugas',
                'icon' => '✅',
                'level' => 'rare'
            ];
        }

        // Focus achievements
        $highFocusSessions = StudySession::where('user_id', $user->id)
            ->where('focus_score', '>=', 4)
            ->count();

        if ($highFocusSessions >= 20) {
            $achievements[] = [
                'name' => 'Focus Master',
                'description' => '20 sesi dengan fokus tinggi (≥4)',
                'icon' => '🧠',
                'level' => 'epic'
            ];
        }

        return $achievements;
    }

    private function getRecommendations($user, $overview, $courseProgress): array
    {
        $recommendations = [];

        // Check study hours vs target
        if ($overview['achievement_percentage'] < 75) {
            $deficit = $overview['target_hours'] - $overview['study_hours'];
            $recommendations[] = [
                'type' => 'study_hours',
                'title' => 'Tingkatkan Jam Belajar',
                'message' => "Anda masih kurang {$deficit} jam dari target. Coba tambah 1-2 sesi belajar ekstra.",
                'priority' => 'high',
                'action' => 'generate_schedule'
            ];
        }

        // Check overdue tasks
        $overdueTasks = Tasks::where('user_id', $user->id)
            ->where('deadline', '<', now())
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->count();

        if ($overdueTasks > 0) {
            $recommendations[] = [
                'type' => 'overdue_tasks',
                'title' => 'Tugas Overdue',
                'message' => "Anda memiliki {$overdueTasks} tugas yang sudah melewati deadline. Prioritaskan sekarang!",
                'priority' => 'critical',
                'action' => 'view_tasks'
            ];
        }

        // Check courses with low completion rate
        foreach ($courseProgress as $course) {
            if ($course['completion_rate'] < 50 && $course['total_tasks'] > 0) {
                $recommendations[] = [
                    'type' => 'course_attention',
                    'title' => "Perhatian: {$course['course_name']}",
                    'message' => "Kompleksi tugas hanya {$course['completion_rate']}%. Butuh lebih banyak waktu.",
                    'priority' => 'medium',
                    'course_id' => $course['course_id'],
                    'action' => 'view_course'
                ];
            }
        }

        // Check consistency
        if ($overview['consistency_rate'] < 60) {
            $recommendations[] = [
                'type' => 'consistency',
                'title' => 'Tingkatkan Konsistensi',
                'message' => "Anda hanya belajar di {$overview['consistency_rate']}% hari. Coba jadwalkan belajar setiap hari.",
                'priority' => 'medium',
                'action' => 'set_reminder'
            ];
        }

        // Sort by priority
        $priorityOrder = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        usort($recommendations, function ($a, $b) use ($priorityOrder) {
            return $priorityOrder[$a['priority']] <=> $priorityOrder[$b['priority']];
        });

        return array_slice($recommendations, 0, 5); // Return top 5
    }

    private function calculateProductivityScore($studyHours, $taskCompletionRate, $avgFocusScore): int
    {
        $score = 0;

        // Study hours component (max 40 points)
        if ($studyHours >= 8) $score += 40;
        elseif ($studyHours >= 6) $score += 30;
        elseif ($studyHours >= 4) $score += 20;
        elseif ($studyHours >= 2) $score += 10;

        // Task completion component (max 40 points)
        if ($taskCompletionRate >= 90) $score += 40;
        elseif ($taskCompletionRate >= 75) $score += 30;
        elseif ($taskCompletionRate >= 60) $score += 20;
        elseif ($taskCompletionRate >= 40) $score += 10;

        // Focus score component (max 20 points)
        if ($avgFocusScore >= 4.5) $score += 20;
        elseif ($avgFocusScore >= 4.0) $score += 15;
        elseif ($avgFocusScore >= 3.5) $score += 10;
        elseif ($avgFocusScore >= 3.0) $score += 5;

        return min(100, $score);
    }

    private function calculateCoursePriority($course, $completedTasks, $totalTasks): float
    {
        $priority = 0.5; // Base priority

        // Adjust based on completion rate
        if ($totalTasks > 0) {
            $completionRate = $completedTasks / $totalTasks;
            if ($completionRate < 0.3) $priority += 0.3;
            elseif ($completionRate < 0.6) $priority += 0.2;
        }

        // Adjust based on upcoming deadlines
        $upcomingDeadlines = $course->tasks()
            ->where('status_tasks', '!=', 'completed')
            ->where('deadline', '<=', now()->addDays(3))
            ->count();

        if ($upcomingDeadlines > 0) {
            $priority += ($upcomingDeadlines * 0.1);
        }

        // Adjust based on course credit (more credits = more important)
        $priority += ($course->credit / 10); // 3 credits = +0.3

        return min(1.0, max(0.1, $priority));
    }

    /**
     * Calculate current streak only (for achievements)
     */
    private function calculateCurrentStreak($user): int
    {
        // Get all study days
        $studyDays = GeneratedSchedule::where('user_id', $user->id)
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->distinct('date')
            ->orderBy('date')
            ->pluck('date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        $currentStreak = 0;
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        // Calculate current streak
        if (in_array($today, $studyDays)) {
            $currentStreak = 1;
            $checkDate = $yesterday;

            while (in_array($checkDate, $studyDays)) {
                $currentStreak++;
                $checkDate = Carbon::parse($checkDate)->subDay()->format('Y-m-d');
            }
        } elseif (in_array($yesterday, $studyDays)) {
            $currentStreak = 1;
            $checkDate = Carbon::parse($yesterday)->subDay()->format('Y-m-d');

            while (in_array($checkDate, $studyDays)) {
                $currentStreak++;
                $checkDate = Carbon::parse($checkDate)->subDay()->format('Y-m-d');
            }
        }

        return $currentStreak;
    }

    private function calculateStreaks($user): array
    {
        // Get all study days
        $studyDays = GeneratedSchedule::where('user_id', $user->id)
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->distinct('date')
            ->orderBy('date')
            ->pluck('date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        $currentStreak = 0;
        $longestStreak = 0;
        $currentLongest = 0;

        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        // Calculate current streak
        if (in_array($today, $studyDays)) {
            $currentStreak = 1;
            $checkDate = $yesterday;

            while (in_array($checkDate, $studyDays)) {
                $currentStreak++;
                $checkDate = Carbon::parse($checkDate)->subDay()->format('Y-m-d');
            }
        } elseif (in_array($yesterday, $studyDays)) {
            $currentStreak = 1;
            $checkDate = Carbon::parse($yesterday)->subDay()->format('Y-m-d');

            while (in_array($checkDate, $studyDays)) {
                $currentStreak++;
                $checkDate = Carbon::parse($checkDate)->subDay()->format('Y-m-d');
            }
        }

        // Calculate longest streak
        $consecutive = 0;
        $previousDate = null;

        foreach ($studyDays as $studyDate) {
            if ($previousDate === null) {
                $consecutive = 1;
            } else {
                $prev = Carbon::parse($previousDate);
                $current = Carbon::parse($studyDate);

                if ($current->diffInDays($prev) === 1) {
                    $consecutive++;
                } else {
                    $consecutive = 1;
                }
            }

            $longestStreak = max($longestStreak, $consecutive);
            $previousDate = $studyDate;
        }

        return [
            'current' => $currentStreak,
            'longest' => $longestStreak,
            'study_days_total' => count($studyDays),
            'current_streak_start' => $currentStreak > 0 ?
                Carbon::parse($studyDays[count($studyDays) - $currentStreak])->format('Y-m-d') : null,
            'longest_streak_period' => $this->getLongestStreakPeriod($studyDays, $longestStreak)
        ];
    }

    private function getHeatmapColor($intensity): string
    {
        $colors = [
            0 => '#EBEDF0', // No data
            1 => '#9BE9A8', // Light green
            2 => '#40C463', // Medium green
            3 => '#30A14E', // Dark green
            4 => '#216E39'  // Very dark green
        ];

        return $colors[$intensity] ?? '#EBEDF0';
    }

    private function getStudyHoursData($user, $period, $groupBy = null): array
    {
        // Implementation for chart data
        return [];
    }

    private function getTaskCompletionData($user, $period): array
    {
        // Implementation for chart data
        return [];
    }

    private function getFocusScoreData($user, $period): array
    {
        // Implementation for chart data
        return [];
    }

    private function getConsistencyData($user, $period): array
    {
        // Implementation for chart data
        return [];
    }

    private function getCourseDetailedProgress($user, $course): array
    {
        // Detailed progress for a specific course
        return [];
    }

    private function generateExportData($user, $params): array
    {
        // Generate data for export
        return [];
    }

    private function exportToPdf($data, $request)
    {
        // PDF export implementation
        return response('PDF export not implemented');
    }

    private function exportToCsv($data, $request)
    {
        // CSV export implementation
        return response('CSV export not implemented');
    }

    private function comparePeriods($current, $previous): array
    {
        $comparison = [];

        foreach ($current as $key => $value) {
            if (is_numeric($value) && isset($previous[$key]) && is_numeric($previous[$key])) {
                $difference = $value - $previous[$key];
                $percentageChange = $previous[$key] != 0 ?
                    round(($difference / $previous[$key]) * 100, 1) : 0;

                $comparison[$key] = [
                    'current' => $value,
                    'previous' => $previous[$key],
                    'difference' => $difference,
                    'percentage_change' => $percentageChange,
                    'trend' => $difference > 0 ? 'up' : ($difference < 0 ? 'down' : 'stable'),
                    'improvement' => $difference > 0
                ];
            }
        }

        return $comparison;
    }

    private function generateInsights($user): array
    {
        $insights = [];

        // Get most productive time of day
        $productiveHours = GeneratedSchedule::where('user_id', $user->id)
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->selectRaw('EXTRACT(HOUR FROM start_time) as hour, COUNT(*) as sessions')
            ->groupBy('hour')
            ->orderBy('sessions', 'desc')
            ->first();

        if ($productiveHours) {
            $insights[] = [
                'type' => 'productive_time',
                'title' => 'Waktu Paling Produktif',
                'message' => "Anda paling produktif pada jam {$productiveHours->hour}:00",
                'icon' => '⏰'
            ];
        }

        // Get best study day
        $productiveDays = GeneratedSchedule::where('user_id', $user->id)
            ->whereIn('activity_type', ['study', 'task'])
            ->where('is_completed', true)
            ->selectRaw('EXTRACT(DOW FROM date) as day_of_week, COUNT(*) as sessions')
            ->groupBy('day_of_week')
            ->orderBy('sessions', 'desc')
            ->first();

        if ($productiveDays) {
            $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $insights[] = [
                'type' => 'productive_day',
                'title' => 'Hari Paling Produktif',
                'message' => "Hari {$dayNames[$productiveDays->day_of_week]} adalah hari paling produktif Anda",
                'icon' => '📅'
            ];
        }

        return $insights;
    }

    private function calculateTaskEfficiency($tasks, $avgCompletionTime): float
    {
        if ($tasks->isEmpty() || !$avgCompletionTime) {
            return 0.0;
        }

        $efficiency = 0.0;

        foreach ($tasks as $task) {
            if ($task->status_tasks === 'completed' && $task->estimated_hours > 0) {
                // Calculate how close actual completion was to estimate
                $taskStudyHours = GeneratedSchedule::where('task_id', $task->id)
                    ->where('is_completed', true)
                    ->sum(\DB::raw('EXTRACT(EPOCH FROM (end_time - start_time)) / 3600'));

                if ($taskStudyHours > 0) {
                    $accuracy = min($task->estimated_hours / $taskStudyHours, 2.0); // Cap at 200%
                    $efficiency += $accuracy;
                }
            }
        }

        $totalTasks = $tasks->where('status_tasks', 'completed')->count();

        return $totalTasks > 0 ? round(($efficiency / $totalTasks) * 50, 1) : 0.0; // Scale to 0-100
    }

    private function getLongestStreakPeriod($studyDays, $longestStreak): ?array
    {
        if ($longestStreak === 0 || count($studyDays) === 0) {
            return null;
        }

        $consecutive = 0;
        $streakStart = null;
        $bestStart = null;
        $bestEnd = null;

        foreach ($studyDays as $i => $studyDate) {
            if ($i === 0) {
                $consecutive = 1;
                $streakStart = $studyDate;
            } else {
                $prev = Carbon::parse($studyDays[$i - 1]);
                $current = Carbon::parse($studyDate);

                if ($current->diffInDays($prev) === 1) {
                    $consecutive++;
                } else {
                    if ($consecutive === $longestStreak) {
                        $bestStart = $streakStart;
                        $bestEnd = $studyDays[$i - 1];
                        break;
                    }
                    $consecutive = 1;
                    $streakStart = $studyDate;
                }
            }
        }

        // Check last streak
        if ($consecutive === $longestStreak) {
            $bestStart = $streakStart;
            $bestEnd = end($studyDays);
        }

        if ($bestStart && $bestEnd) {
            return [
                'start' => $bestStart,
                'end' => $bestEnd,
                'days' => $longestStreak
            ];
        }

        return null;
    }
}

