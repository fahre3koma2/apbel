<?php

namespace App\Services;

use App\Models\Courses;
use App\Models\Schedules;
use App\Models\Tasks;
use App\Models\StudyPreferences;
use App\Models\GeneratedSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ScheduleGeneratorService
{
    protected $apiUrl;

    public function __construct()
    {
        $this->apiUrl = config('services.scheduler_api.url', 'http://localhost:8000');
    }

    /**
     * Get API status
     */
    public function getApiStatus(): array
    {
        try {
            $response = Http::timeout(5)->get($this->apiUrl . '/health');
            return [
                'connected' => $response->successful(),
                'url' => $this->apiUrl,
                'status_code' => $response->status(),
                'response_time' => $response->transferStats?->getTransferTime() ?? null
            ];
        } catch (\Exception $e) {
            return [
                'connected' => false,
                'url' => $this->apiUrl,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Collect all data from master tables for a user
     */
    public function collectData(User $user): array
    {
        // Get courses
        $courses = Courses::where('user_id', $user->id)
            ->where('status', 'active')
            ->get()
            ->map(function ($course) {
                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'code' => $course->code,
                    'credit' => $course->credit ?? 0,
                    'color' => $course->color ?? '#EF4444'
                ];
            });

        // Get class schedules
        $classSchedules = Schedules::whereIn('course_id', $courses->pluck('id'))
            ->get()
            ->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'course_id' => $schedule->course_id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room ?? ''
                ];
            });

        // Get active tasks
        $tasks = Tasks::where('user_id', $user->id)
            ->whereIn('status_tasks', ['pending', 'in_progress'])
            ->get()
            ->map(function ($task) {
                return [
                    'id' => $task->id,
                    'course_id' => $task->course_id,
                    'title' => $task->title,
                    'description' => $task->description ?? '',
                    'deadline' => Carbon::parse($task->deadline)->format('Y-m-d H:i:s'),
                    'estimated_hours' => $task->estimated_hours ?? 1.0,
                    'priority' => $task->priority ?? 'medium',
                    'status' => $task->status_tasks ?? 'pending'
                ];
            });

        // Get study preferences
        $preferences = StudyPreferences::where('user_id', $user->id)->first();
        $preferencesData = null;

        if ($preferences) {
            $additionalSettings = $preferences->additional_settings ?? [];
            $preferencesData = [
                'preferred_study_hours_per_day' => $preferences->preferred_study_hours_per_day ?? 4.0,
                'preferred_start_time' => $preferences->preferred_start_time ?? '08:00:00',
                'preferred_end_time' => $preferences->preferred_end_time ?? '22:00:00',
                'break_duration_minutes' => $preferences->break_duration_minutes ?? 15,
                'max_study_session_hours' => $preferences->max_study_session_hours ?? 2.0,
                'days_off' => $preferences->days_off_array ?? [],
                'weekly_target_hours' => $additionalSettings['weekly_target_hours'] ?? 20.0,
                'session_duration_minutes' => $additionalSettings['session_duration_minutes'] ?? 90,
                'min_break_minutes' => $additionalSettings['min_break_minutes'] ?? 15,
                'include_weekend' => $additionalSettings['include_weekend'] ?? false
            ];
        }

        // Get existing generated schedules (for conflict detection)
        // Only get non-manual schedules
        $existingSchedules = GeneratedSchedule::where('user_id', $user->id)
            ->where(function($query) {
                $query->where('is_manual', false)
                      ->orWhereNull('is_manual')
                      ->orWhere('schedule_id', 'not like', 'manual_%');
            })
            ->get()
            ->map(function ($schedule) {
                return [
                    'date' => $schedule->date->format('Y-m-d'),
                    'start_time' => Carbon::parse($schedule->start_time)->format('H:i:s'),
                    'end_time' => Carbon::parse($schedule->end_time)->format('H:i:s')
                ];
            });

        return [
            'courses' => $courses->values()->all(),
            'class_schedules' => $classSchedules->values()->all(),
            'tasks' => $tasks->values()->all(),
            'preferences' => $preferencesData,
            'existing_schedules' => $existingSchedules->values()->all()
        ];
    }

    /**
     * Generate schedule for user
     */
    public function generateForUser(User $user, array $options): array
    {
        try {
            // Collect data from master tables
            $data = $this->collectData($user);

            // Check if there are tasks to schedule
            if (empty($data['tasks'])) {
                return [
                    'success' => false,
                    'message' => 'Tidak ada task yang perlu dijadwalkan. Pastikan Anda memiliki task dengan status "pending" atau "in_progress".',
                    'error' => 'No tasks available'
                ];
            }

            // Prepare constraints
            $constraints = $this->prepareConstraints($user, $options, $data['preferences']);

            // Prepare payload for Python API
            $payload = [
                'request_id' => 'req_' . time() . '_' . $user->id,
                'user_id' => $user->id,
                'period' => $options['period'] ?? 'weekly',
                'start_date' => $options['start_date'],
                'end_date' => $options['end_date'] ?? null,
                'constraints' => $constraints,
                'data' => [
                    'courses' => $data['courses'],
                    'class_schedules' => $data['class_schedules'],
                    'tasks' => $data['tasks'],
                    'existing_schedules' => $data['existing_schedules']
                ]
            ];

            // Log payload summary for debugging
            Log::info('Schedule generation payload', [
                'user_id' => $user->id,
                'tasks_count' => count($data['tasks']),
                'courses_count' => count($data['courses']),
                'class_schedules_count' => count($data['class_schedules']),
                'start_date' => $options['start_date'],
                'end_date' => $options['end_date'] ?? null
            ]);

            // Call Python API
            $response = Http::timeout(config('services.scheduler_api.timeout', 30))
                ->post($this->apiUrl . '/generate', $payload);

            if (!$response->successful()) {
                Log::error('Schedule API error: ' . $response->body());
                return [
                    'success' => false,
                    'message' => 'Gagal menghubungi API scheduler',
                    'error' => $response->body()
                ];
            }

            $apiResponse = $response->json();

            // Log API response for debugging
            Log::info('API Response received', [
                'user_id' => $user->id,
                'has_schedule_id' => isset($apiResponse['schedule_id']),
                'has_slots' => isset($apiResponse['slots']),
                'has_generated_slots' => isset($apiResponse['generated_slots']),
                'response_keys' => array_keys($apiResponse ?? []),
                'slots_count' => count($apiResponse['slots'] ?? $apiResponse['generated_slots'] ?? [])
            ]);

            // Handle both 'slots' and 'generated_slots' keys (for compatibility)
            $slots = $apiResponse['slots'] ?? $apiResponse['generated_slots'] ?? null;
            $scheduleId = $apiResponse['schedule_id'] ?? null;

            // Log detailed response structure
            Log::info('API Response structure', [
                'user_id' => $user->id,
                'schedule_id' => $scheduleId,
                'slots_type' => gettype($slots),
                'slots_is_array' => is_array($slots),
                'slots_count' => is_array($slots) ? count($slots) : 'N/A',
                'first_slot_sample' => is_array($slots) && count($slots) > 0 ? $slots[0] : null,
                'api_response_keys' => array_keys($apiResponse ?? [])
            ]);

            // Process response and save to database
            if ($scheduleId && $slots !== null) {
                // Convert slots to array if it's not already
                if (!is_array($slots)) {
                    Log::error('Slots is not an array', [
                        'user_id' => $user->id,
                        'slots_type' => gettype($slots),
                        'slots_value' => $slots
                    ]);
                    return [
                        'success' => false,
                        'message' => 'Format data dari API tidak valid',
                        'error' => 'Slots is not an array'
                    ];
                }

                // Check if slots array is empty
                if (empty($slots)) {
                    Log::warning('API returned empty slots array', [
                        'user_id' => $user->id,
                        'schedule_id' => $scheduleId,
                        'api_response' => $apiResponse
                    ]);
                    return [
                        'success' => false,
                        'message' => 'API tidak menghasilkan slot jadwal. Pastikan ada task yang perlu dijadwalkan.',
                        'error' => 'Empty slots array'
                    ];
                }

                // Delete existing schedules if overwrite is enabled
                if ($options['overwrite_existing'] ?? false) {
                    $deleted = GeneratedSchedule::where('user_id', $user->id)
                        ->where('is_manual', false)
                        ->whereBetween('date', [
                            Carbon::parse($options['start_date'])->toDateString(),
                            Carbon::parse($options['end_date'])->toDateString()
                        ])
                        ->delete();
                    Log::info('Deleted existing schedules', [
                        'user_id' => $user->id,
                        'deleted_count' => $deleted
                    ]);
                }

                // Save generated schedules
                $saveResult = $this->saveGeneratedSchedules($user, $scheduleId, $slots);
                $slotsSaved = $saveResult['saved'];
                $slotsFailed = $saveResult['failed'];
                $saveErrors = $saveResult['errors'];

                if ($slotsSaved === 0) {
                    Log::error('Failed to save any schedule slots', [
                        'user_id' => $user->id,
                        'schedule_id' => $scheduleId,
                        'slots_count' => count($slots),
                        'failed_count' => $slotsFailed,
                        'errors' => $saveErrors
                    ]);

                    // Build detailed error message
                    $errorSummary = "Tidak ada slot yang berhasil disimpan dari " . count($slots) . " slot yang diterima.";
                    if (!empty($saveErrors)) {
                        $firstError = $saveErrors[0];
                        $errorSummary .= " Error pertama: " . $firstError;
                    }

                    return [
                        'success' => false,
                        'message' => 'Gagal menyimpan jadwal ke database. ' . $errorSummary,
                        'error' => 'No slots saved',
                        'details' => [
                            'total_slots' => count($slots),
                            'saved' => $slotsSaved,
                            'failed' => $slotsFailed,
                            'error_count' => count($saveErrors)
                        ],
                        'debug' => config('app.debug') ? [
                            'errors' => array_slice($saveErrors, 0, 5), // Show first 5 errors
                            'first_slot_sample' => count($slots) > 0 ? $slots[0] : null
                        ] : null
                    ];
                }

                // Calculate metrics
                $metrics = $this->calculateMetrics($slots, $options);

                // Add total tasks count from collected data
                $data = $this->collectData($user);
                $metrics['total_tasks'] = count($data['tasks']);

                Log::info('Schedule generation completed successfully', [
                    'user_id' => $user->id,
                    'schedule_id' => $scheduleId,
                    'slots_saved' => $slotsSaved,
                    'slots_failed' => $slotsFailed,
                    'total_slots' => count($slots)
                ]);

                return [
                    'success' => true,
                    'message' => 'Jadwal berhasil digenerate!',
                    'schedule_id' => $scheduleId,
                    'slots_generated' => $slotsSaved,
                    'metrics' => $metrics
                ];
            } else {
                Log::error('Invalid API response format', [
                    'user_id' => $user->id,
                    'response' => $apiResponse
                ]);
                return [
                    'success' => false,
                    'message' => 'Response dari API tidak valid',
                    'error' => 'Invalid API response format: missing schedule_id or slots',
                    'debug' => config('app.debug') ? [
                        'has_schedule_id' => isset($apiResponse['schedule_id']),
                        'has_slots' => isset($apiResponse['slots']),
                        'has_generated_slots' => isset($apiResponse['generated_slots']),
                        'response_keys' => array_keys($apiResponse ?? [])
                    ] : null
                ];
            }
        } catch (\Exception $e) {
            Log::error('Schedule generation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat generate jadwal',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ];
        }
    }

    /**
     * Prepare constraints from options and preferences
     */
    protected function prepareConstraints(User $user, array $options, ?array $preferences): array
    {
        $constraints = [];

        // From options
        $constraints['include_weekend'] = $options['include_weekend'] ?? false;
        $constraints['prioritize_deadline'] = $options['prioritize_deadline'] ?? true;
        $constraints['use_preferred_time'] = $options['use_preferred_time'] ?? true;
        $constraints['include_break'] = $options['include_break'] ?? true;

        // From preferences if available
        if ($preferences) {
            $constraints['max_study_hours_per_day'] = $preferences['max_study_session_hours'] ?? 8.0;
            $constraints['min_break_minutes'] = $preferences['min_break_minutes'] ?? 15;
            $constraints['max_session_hours'] = ($preferences['session_duration_minutes'] ?? 90) / 60;

            if ($preferences['preferred_start_time'] && $preferences['preferred_end_time']) {
                $constraints['preferred_time_range'] = [
                    'start' => $preferences['preferred_start_time'],
                    'end' => $preferences['preferred_end_time']
                ];
            }
        } else {
            // Defaults
            $constraints['max_study_hours_per_day'] = 8.0;
            $constraints['min_break_minutes'] = 15;
            $constraints['max_session_hours'] = 2.0;
        }

        return $constraints;
    }

    /**
     * Save generated schedules to database
     * Returns array with 'saved' count and 'errors' array
     */
    protected function saveGeneratedSchedules(User $user, string $scheduleId, array $slots): array
    {
        $saved = 0;
        $failed = 0;
        $errors = [];

        Log::info('Starting to save generated schedules', [
            'user_id' => $user->id,
            'schedule_id' => $scheduleId,
            'total_slots' => count($slots)
        ]);

        // Log first few slots structure for debugging
        if (count($slots) > 0) {
            Log::info('Sample slots structure', [
                'first_slot' => $slots[0],
                'first_slot_type' => gettype($slots[0]),
                'first_slot_keys' => is_array($slots[0]) ? array_keys($slots[0]) : (is_object($slots[0]) ? get_object_vars($slots[0]) : 'unknown')
            ]);
        }

        foreach ($slots as $index => $slot) {
            try {
                // Convert slot to array if it's an object
                if (is_object($slot)) {
                    $slot = (array) $slot;
                }

                // Validate slot is array
                if (!is_array($slot)) {
                    $errorMsg = "Slot #{$index} is not an array or object";
                    $errors[] = $errorMsg;
                    Log::warning($errorMsg, ['slot' => $slot, 'slot_type' => gettype($slot)]);
                    $failed++;
                    continue;
                }

                // Validate required fields
                $slotDate = $slot['date'] ?? null;
                $slotStartTime = $slot['start_time'] ?? null;
                $slotEndTime = $slot['end_time'] ?? null;

                if (empty($slotDate) || empty($slotStartTime) || empty($slotEndTime)) {
                    $errorMsg = "Slot #{$index}: Missing required fields (date: " . ($slotDate ? 'OK' : 'MISSING') .
                                ", start_time: " . ($slotStartTime ? 'OK' : 'MISSING') .
                                ", end_time: " . ($slotEndTime ? 'OK' : 'MISSING') . ")";
                    $errors[] = $errorMsg;
                    Log::warning('Skipping slot with missing required fields', [
                        'index' => $index,
                        'slot' => $slot,
                        'has_date' => !empty($slotDate),
                        'has_start_time' => !empty($slotStartTime),
                        'has_end_time' => !empty($slotEndTime)
                    ]);
                    $failed++;
                    continue;
                }

                // Parse dates/times safely
                try {
                    $date = Carbon::parse($slotDate)->toDateString();
                    $startTime = Carbon::parse($slotStartTime);
                    $endTime = Carbon::parse($slotEndTime);
                } catch (\Exception $e) {
                    $errorMsg = "Slot #{$index}: Invalid date/time format - " . $e->getMessage();
                    $errors[] = $errorMsg;
                    Log::warning($errorMsg, [
                        'index' => $index,
                        'date' => $slotDate,
                        'start_time' => $slotStartTime,
                        'end_time' => $slotEndTime
                    ]);
                    $failed++;
                    continue;
                }

                // Ensure end_time is after start_time
                if ($endTime <= $startTime) {
                    $errorMsg = "Slot #{$index}: Invalid time range (end_time <= start_time)";
                    $errors[] = $errorMsg;
                    Log::warning($errorMsg, [
                        'index' => $index,
                        'start_time' => $slotStartTime,
                        'end_time' => $slotEndTime
                    ]);
                    $failed++;
                    continue;
                }

                // Extract slot data safely (handle both array and object)
                $getSlotValue = function($key, $default = null) use ($slot) {
                    if (is_array($slot)) {
                        return $slot[$key] ?? $default;
                    } elseif (is_object($slot)) {
                        return $slot->$key ?? $default;
                    }
                    return $default;
                };

                // Get description from slot, but store it in notes (since description column doesn't exist)
                $description = $getSlotValue('description', '');
                $notes = $getSlotValue('notes');
                // Combine description and notes if both exist
                $finalNotes = trim(($description ? $description . ' ' : '') . ($notes ? $notes : ''));

                $scheduleData = [
                    'user_id' => $user->id,
                    'schedule_id' => $scheduleId,
                    'date' => $date,
                    'start_time' => $startTime->toDateTimeString(),
                    'end_time' => $endTime->toDateTimeString(),
                    'activity_type' => $getSlotValue('activity_type', 'study'),
                    'title' => $getSlotValue('title', ''),
                    'course_id' => $getSlotValue('course_id'),
                    'task_id' => $getSlotValue('task_id'),
                    'notes' => $finalNotes ?: null,
                    'is_completed' => false,
                    'is_manual' => false
                ];

                // Note: ID will be auto-generated by UuidTrait
                $generatedSchedule = GeneratedSchedule::create($scheduleData);
                $saved++;

                // Log first few successful saves for debugging
                if ($saved <= 3) {
                    Log::debug('Successfully saved schedule slot', [
                        'slot_id' => $generatedSchedule->id,
                        'date' => $scheduleData['date'],
                        'title' => $scheduleData['title']
                    ]);
                }
            } catch (\Exception $e) {
                $failed++;
                $errorMsg = "Slot #{$index}: " . $e->getMessage();
                $errors[] = $errorMsg;
                Log::error('Failed to save schedule slot', [
                    'index' => $index,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'slot' => $slot
                ]);
            }
        }

        Log::info('Finished saving generated schedules', [
            'user_id' => $user->id,
            'schedule_id' => $scheduleId,
            'saved' => $saved,
            'failed' => $failed,
            'total' => count($slots),
            'errors' => $errors
        ]);

        return [
            'saved' => $saved,
            'failed' => $failed,
            'total' => count($slots),
            'errors' => $errors
        ];
    }

    /**
     * Calculate metrics from generated slots
     */
    protected function calculateMetrics(array $slots, array $options): array
    {
        $totalSlots = count($slots);
        $totalHours = 0;
        $tasksScheduled = [];
        $dailyHours = [];

        foreach ($slots as $slot) {
            $start = Carbon::parse($slot['start_time']);
            $end = Carbon::parse($slot['end_time']);
            $hours = $end->diffInMinutes($start) / 60;
            $totalHours += $hours;

            $date = Carbon::parse($slot['date'])->format('Y-m-d');
            if (!isset($dailyHours[$date])) {
                $dailyHours[$date] = 0;
            }
            $dailyHours[$date] += $hours;

            if (isset($slot['task_id'])) {
                $tasksScheduled[$slot['task_id']] = true;
            }
        }

        $startDate = Carbon::parse($options['start_date']);
        $endDate = Carbon::parse($options['end_date']);
        $days = $startDate->diffInDays($endDate) + 1;

        return [
            'total_slots' => $totalSlots,
            'total_hours' => round($totalHours, 1),
            'tasks_scheduled' => count($tasksScheduled),
            'days' => $days,
            'average_hours_per_day' => $days > 0 ? round($totalHours / $days, 1) : 0,
            'daily_distribution' => $dailyHours
        ];
    }

    /**
     * Test connection (legacy method)
     */
    public function testConnection(): bool
    {
        $status = $this->getApiStatus();
        return $status['connected'];
    }
}
