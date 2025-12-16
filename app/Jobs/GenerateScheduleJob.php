<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\ScheduleGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ScheduleGeneratedNotification;

class GenerateScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;
    public $backoff = [30, 60, 90];

    protected $user;
    protected $options;
    protected $notifyUser;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, array $options = [], bool $notifyUser = true)
    {
        $this->user = $user;
        $this->options = $options;
        $this->notifyUser = $notifyUser;
    }

    /**
     * Execute the job.
     */
    public function handle(ScheduleGeneratorService $generatorService): void
    {
        Log::info('Starting schedule generation job', [
            'user_id' => $this->user->id,
            'options' => $this->options
        ]);

        try {
            // Generate schedule
            $result = $generatorService->generateForUser($this->user, $this->options);

            if ($result['success']) {
                Log::info('Schedule generation job completed successfully', [
                    'user_id' => $this->user->id,
                    'schedule_id' => $result['schedule_id'],
                    'slots_generated' => $result['slots_generated']
                ]);

                // Notify user if requested
                if ($this->notifyUser) {
                    $this->user->notify(new ScheduleGeneratedNotification(
                        $result['schedule_id'],
                        $result['slots_generated'],
                        $result['metrics'] ?? []
                    ));
                }

                // Fire event (optional)
                event(new \App\Events\ScheduleGenerated(
                    $this->user,
                    $result['schedule_id'],
                    $result['metrics'] ?? []
                ));
            } else {
                Log::error('Schedule generation job failed', [
                    'user_id' => $this->user->id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);

                // Notify user about failure
                if ($this->notifyUser) {
                    $this->user->notify(new \App\Notifications\ScheduleGenerationFailedNotification(
                        $result['error'] ?? 'Unknown error'
                    ));
                }
            }
        } catch (\Exception $e) {
            Log::error('Schedule generation job crashed', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Retry logic is handled by Laravel queue
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical('Schedule generation job failed after all retries', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage()
        ]);

        // Send critical alert to admin
        // Notification::route('mail', config('app.admin_email'))
        //     ->notify(new \App\Notifications\JobFailedNotification($this, $exception));
    }
}
