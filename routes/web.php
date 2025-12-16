<?php

use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\TasksController;
use App\Http\Controllers\ScheduleGeneratorController;
use App\Http\Controllers\StudyPreferenceController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ProgressController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('auth.login');
});

Route::middleware(['auth:sanctum', 'verified'])->get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

// Logout route
Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::resource('courses', CourseController::class);

    Route::prefix('schedules')->name('schedules.')->group(function () {
        // Generator Page
        Route::get('/generate', [ScheduleGeneratorController::class, 'index'])->name('generate');
        // Generate Actions
        Route::post('/generate', [ScheduleGeneratorController::class, 'generate'])->name('generate.submit');
        Route::post('/generate/async', [ScheduleGeneratorController::class, 'generateAsync'])->name('generate.async');
        // Status & Preview
        Route::get('/generate/status', [ScheduleGeneratorController::class, 'generationStatus'])->name('generation-status');
        Route::get('/preview/{scheduleId}', [ScheduleGeneratorController::class, 'preview'])->name('preview');
        Route::delete('/generated/{scheduleId}', [ScheduleGeneratorController::class, 'destroy'])->name('generated.destroy');
        Route::post('/generated/{scheduleId}/regenerate', [ScheduleGeneratorController::class, 'regenerate'])->name('generated.regenerate');
        // API Test
        Route::get('/api/test', [ScheduleGeneratorController::class, 'testApi'])->name('api-test');
        // Get periods
        Route::get('/periods', [ScheduleGeneratorController::class, 'getPeriods'])->name('periods');
    });

    Route::resource('schedules', ScheduleController::class);

    Route::post('tasks/{task}/complete', [TasksController::class, 'complete'])->name('tasks.complete');
    Route::resource('tasks', TasksController::class);
    Route::get('study_preference', [StudyPreferenceController::class, 'index'])->name('study_preference.index');
    Route::post('study_preference', [StudyPreferenceController::class, 'store'])->name('study_preference.store');

    Route::prefix('calendar')->name('calendar.')->group(function () {
        Route::get('/', [CalendarController::class, 'index'])->name('index');
        Route::get('/events', [CalendarController::class, 'events'])->name('events');
        Route::get('/agenda/{date}', [CalendarController::class, 'agenda'])->name('agenda');
        Route::get('/event/{id}', [CalendarController::class, 'show'])->name('show');
        Route::put('/event/{id}', [CalendarController::class, 'update'])->name('update');
        Route::post('/event/{id}/complete', [CalendarController::class, 'complete'])->name('complete');
        Route::post('/event', [CalendarController::class, 'store'])->name('store');
        Route::delete('/event/{id}', [CalendarController::class, 'destroy'])->name('destroy');
        Route::get('/views', [CalendarController::class, 'getViews'])->name('views');
        Route::post('/export', [CalendarController::class, 'export'])->name('export');
        Route::get('/export/download', [CalendarController::class, 'downloadExport'])->name('export.download');
        Route::post('/toggle-visibility', [CalendarController::class, 'toggleVisibility'])->name('toggle-visibility');
    });

    Route::prefix('progress')->name('progress.')->group(function () {
        Route::get('/', [ProgressController::class, 'index'])->name('index');
        Route::get('/data', [ProgressController::class, 'data'])->name('data');
        Route::get('/course/{courseId}', [ProgressController::class, 'courseProgress'])->name('course');
        Route::get('/streaks', [ProgressController::class, 'streaks'])->name('streaks');
        Route::get('/insights', [ProgressController::class, 'insights'])->name('insights');
        Route::post('/focus-score', [ProgressController::class, 'setFocusScore'])->name('set-focus-score');
        Route::post('/compare', [ProgressController::class, 'compare'])->name('compare');
        Route::post('/export', [ProgressController::class, 'export'])->name('export');
    });
});
