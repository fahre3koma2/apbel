<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\GenerateScheduleRequest;
use App\Services\ScheduleGeneratorService;
use App\Jobs\GenerateScheduleJob;
use App\Models\User;
use App\Models\GeneratedSchedule;
use App\Models\Courses;
use App\Models\Schedules;
use App\Models\Tasks;
use App\Models\StudyPreferences;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ScheduleGeneratorController extends Controller
{
    protected $generatorService;

    public function __construct(ScheduleGeneratorService $generatorService)
    {
        $this->generatorService = $generatorService;

        // Middleware: only authenticated users can generate schedules
        $this->middleware('auth');

        // Additional middleware for API rate limiting
        $this->middleware('throttle:10,1')->only(['generate', 'generateAsync']);
    }

    /**
     * Display the schedule generator page
     */
    public function index()
    {
        $user = Auth::user();

        // Get detailed stats for the UI
        $coursesCount = Courses::where('user_id', $user->id)->where('status', 'active')->count();
        $schedulesCount = Schedules::whereIn('course_id', function($query) use ($user) {
            $query->select('id')->from('courses')->where('user_id', $user->id);
        })->count();
        $activeTasksCount = Tasks::where('user_id', $user->id)
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->count();
        $preferences = StudyPreferences::where('user_id', $user->id)->first();

        // Check API connection
        $apiStatus = $this->generatorService->getApiStatus();

        // Get recent generated schedules
        // Use groupBy instead of distinct to avoid PostgreSQL ORDER BY issue
        $recentSchedules = GeneratedSchedule::where('user_id', $user->id)
            ->whereNotNull('schedule_id')
            ->select('schedule_id', DB::raw('MAX(created_at) as latest_created_at'))
            ->groupBy('schedule_id')
            ->orderBy('latest_created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($schedule) {
                $firstSchedule = GeneratedSchedule::where('schedule_id', $schedule->schedule_id)
                    ->orderBy('date')
                    ->first();

                return [
                    'id' => $schedule->schedule_id,
                    'date' => $firstSchedule ? $firstSchedule->date->format('d M Y') : 'N/A',
                    'slots_count' => GeneratedSchedule::where('schedule_id', $schedule->schedule_id)->count()
                ];
            });

        return view('schedules.generate', compact(
            'coursesCount',
            'schedulesCount',
            'activeTasksCount',
            'preferences',
            'apiStatus',
            'recentSchedules'
        ));
    }

    /**
     * Generate schedule synchronously (immediate response)
     */
    public function generate(GenerateScheduleRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            Log::info('Manual schedule generation requested', [
                'user_id' => $user->id,
                'period' => $request->period,
                'start_date' => $request->start_date
            ]);

            // Generate schedule
            $result = $this->generatorService->generateForUser($user, $request->validated());

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => [
                        'schedule_id' => $result['schedule_id'],
                        'slots_generated' => $result['slots_generated'],
                        'metrics' => $result['metrics'],
                        'preview_url' => route('schedules.preview', $result['schedule_id']),
                        'view_url' => route('calendar.index')
                    ]
                ], 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'error' => $result['error']
                ], 422);
            }
        } catch (\Exception $e) {
            Log::error('Schedule generation error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Generate schedule asynchronously (queue job)
     */
    public function generateAsync(GenerateScheduleRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            // Dispatch job to queue
            GenerateScheduleJob::dispatch(
                $user,
                $request->validated(),
                $request->boolean('notify_on_complete', true)
            )->onQueue('schedules');

            Log::info('Async schedule generation queued', [
                'user_id' => $user->id,
                'job_id' => $this->job->getJobId() ?? 'unknown'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Schedule generation telah dimulai. Anda akan mendapat notifikasi ketika selesai.',
                'data' => [
                    'job_queued' => true,
                    'estimated_time' => '1-2 menit',
                    'check_status_url' => route('schedules.generation-status')
                ]
            ], 202);
        } catch (\Exception $e) {
            Log::error('Failed to queue schedule generation: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengantri proses generate. Coba lagi nanti.'
            ], 500);
        }
    }

    /**
     * Check generation status
     */
    public function generationStatus(): JsonResponse
    {
        $user = Auth::user();

        // Get latest generated schedule
        $latestSchedule = GeneratedSchedule::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->first();

        $status = [
            'has_schedule' => !is_null($latestSchedule),
            'last_generated' => $latestSchedule ? $latestSchedule->created_at->diffForHumans() : null,
            'total_schedules' => GeneratedSchedule::where('user_id', $user->id)
                ->distinct('schedule_id')
                ->count('schedule_id'),
            'api_status' => $this->generatorService->getApiStatus()
        ];

        return response()->json($status);
    }

    /**
     * Preview a generated schedule
     */
    public function preview(string $scheduleId)
    {
        $user = Auth::user();

        $schedule = GeneratedSchedule::where('user_id', $user->id)
            ->where('schedule_id', $scheduleId)
            ->firstOrFail();

        $slots = GeneratedSchedule::where('schedule_id', $scheduleId)
            ->where('user_id', $user->id)
            ->orderBy('start_time')
            ->with(['course', 'task'])
            ->get()
            ->groupBy(function ($slot) {
                return Carbon::parse($slot->date)->format('Y-m-d');
            });

        // Calculate metrics
        $metrics = $this->calculateScheduleMetrics($slots);

        return view('schedules.preview', compact('slots', 'scheduleId', 'metrics'));
    }

    /**
     * Delete a generated schedule
     */
    public function destroy(string $scheduleId): JsonResponse
    {
        $user = Auth::user();

        $deleted = GeneratedSchedule::where('user_id', $user->id)
            ->where('schedule_id', $scheduleId)
            ->delete();

        if ($deleted) {
            Log::info('Schedule deleted', [
                'user_id' => $user->id,
                'schedule_id' => $scheduleId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil dihapus'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Jadwal tidak ditemukan'
        ], 404);
    }

    /**
     * Regenerate schedule (keep same settings)
     */
    public function regenerate(string $scheduleId): JsonResponse
    {
        try {
            $user = Auth::user();

            // Get original schedule settings
            $originalSchedule = GeneratedSchedule::where('schedule_id', $scheduleId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Extract date range from original schedule
            $dateRange = GeneratedSchedule::where('schedule_id', $scheduleId)
                ->where('user_id', $user->id)
                ->selectRaw('MIN(date) as start_date, MAX(date) as end_date')
                ->first();

            // Prepare options for regeneration
            $options = [
                'period' => 'custom',
                'start_date' => $dateRange->start_date,
                'end_date' => $dateRange->end_date,
                'overwrite_existing' => true
            ];

            // Generate new schedule
            $result = $this->generatorService->generateForUser($user, $options);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Jadwal berhasil digenerate ulang',
                    'data' => [
                        'new_schedule_id' => $result['schedule_id'],
                        'old_schedule_id' => $scheduleId
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal regenerate jadwal'
                ], 422);
            }
        } catch (\Exception $e) {
            Log::error('Regenerate schedule failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat regenerate'
            ], 500);
        }
    }

    /**
     * Test Python API connection
     */
    public function testApi(): JsonResponse
    {
        $status = $this->generatorService->getApiStatus();

        return response()->json([
            'success' => $status['connected'],
            'data' => $status,
            'message' => $status['connected']
                ? 'Python API connected successfully'
                : 'Python API connection failed'
        ]);
    }

    /**
     * Calculate metrics for schedule preview
     */
    private function calculateScheduleMetrics($groupedSlots): array
    {
        $totalStudyHours = 0;
        $totalSlots = 0;
        $tasksScheduled = [];
        $days = count($groupedSlots);

        foreach ($groupedSlots as $daySlots) {
            foreach ($daySlots as $slot) {
                $totalSlots++;

                if (in_array($slot->activity_type, ['task', 'study'])) {
                    $start = Carbon::parse($slot->start_time);
                    $end = Carbon::parse($slot->end_time);
                    $totalStudyHours += $end->diffInHours($start);

                    if ($slot->task_id) {
                        $tasksScheduled[$slot->task_id] = true;
                    }
                }
            }
        }

        return [
            'total_slots' => $totalSlots,
            'total_study_hours' => round($totalStudyHours, 1),
            'tasks_scheduled' => count($tasksScheduled),
            'days' => $days,
            'average_slots_per_day' => $days > 0 ? round($totalSlots / $days, 1) : 0,
            'average_hours_per_day' => $days > 0 ? round($totalStudyHours / $days, 1) : 0,
        ];
    }

    /**
     * Get available generation periods
     */
    public function getPeriods(): JsonResponse
    {
        $periods = [
            [
                'value' => 'daily',
                'label' => 'Harian',
                'description' => 'Generate jadwal untuk 1 hari',
                'default_days' => 1
            ],
            [
                'value' => 'weekly',
                'label' => 'Mingguan',
                'description' => 'Generate jadwal untuk 1 minggu (7 hari)',
                'default_days' => 7
            ],
            [
                'value' => 'custom',
                'label' => 'Custom',
                'description' => 'Pilih tanggal mulai dan selesai',
                'default_days' => null
            ]
        ];

        return response()->json($periods);
    }
}
