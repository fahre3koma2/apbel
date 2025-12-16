<?php

namespace App\Http\Controllers;

use App\Models\StudyPreferences;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudyPreferenceController extends Controller
{
    /**
     * Display the study preferences form.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $preference = StudyPreferences::where('user_id', Auth::id())->first();

        $data = [
            'preference' => $preference,
            'title' => 'Preferensi Belajar',
            'menu' => 'Pembelajaran',
            'submenu' => 'study_preference',
            'breadcrumbs' => [
                ['url' => route('study_preference.index'), 'title' => 'Preferensi Belajar'],
            ],
        ];

        return view('study_preference.index', $data);
    }

    /**
     * Store or update study preferences.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'daily_target_hours' => 'required|numeric|min:0|max:24',
            'weekly_target_hours' => 'required|numeric|min:0|max:168',
            'preferred_start_time' => 'required|date_format:H:i',
            'preferred_end_time' => 'required|date_format:H:i|after:preferred_start_time',
            'session_duration_minutes' => 'required|integer|min:15|max:480',
            'break_duration_minutes' => 'required|integer|min:5|max:120',
            'max_study_hours_per_day' => 'required|numeric|min:0|max:24',
            'min_break_minutes' => 'required|integer|min:5|max:120',
            'active_days' => 'required|array',
            'active_days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'include_weekend' => 'nullable',
            'priority_method' => 'required|in:deadline,difficulty,mixed',
            'auto_adjust' => 'nullable',
            'notification_reminder' => 'nullable',
            'skip_holidays' => 'nullable',
        ]);

        try {
            // Prepare days_off (inverse of active_days)
            $allDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
            $activeDays = $request->active_days ?? [];
            $daysOff = array_values(array_diff($allDays, $activeDays));

            // Store additional settings in keterangan as JSON
            $additionalSettings = [
                'weekly_target_hours' => $request->weekly_target_hours,
                'session_duration_minutes' => $request->session_duration_minutes,
                'min_break_minutes' => $request->min_break_minutes,
                'include_weekend' => $request->has('include_weekend'),
                'priority_method' => $request->priority_method,
                'auto_adjust' => $request->has('auto_adjust'),
                'notification_reminder' => $request->has('notification_reminder'),
                'skip_holidays' => $request->has('skip_holidays'),
            ];

            $preference = StudyPreferences::where('user_id', Auth::id())->first();

            if ($preference) {
                // Update existing preference
                $preference->preferred_study_hours_per_day = $request->daily_target_hours;
                $preference->preferred_start_time = $request->preferred_start_time;
                $preference->preferred_end_time = $request->preferred_end_time;
                $preference->break_duration_minutes = $request->break_duration_minutes;
                $preference->max_study_session_hours = $request->max_study_hours_per_day;
                $preference->days_off = json_encode($daysOff);
                $preference->keterangan = json_encode($additionalSettings);
                $preference->status = 'active';
                $preference->save();
            } else {
                // Create new preference
                $preference = new StudyPreferences();
                $preference->user_id = Auth::id();
                $preference->preferred_study_hours_per_day = $request->daily_target_hours;
                $preference->preferred_start_time = $request->preferred_start_time;
                $preference->preferred_end_time = $request->preferred_end_time;
                $preference->break_duration_minutes = $request->break_duration_minutes;
                $preference->max_study_session_hours = $request->max_study_hours_per_day;
                $preference->days_off = json_encode($daysOff);
                $preference->keterangan = json_encode($additionalSettings);
                $preference->status = 'active';
                $preference->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Preferensi belajar berhasil disimpan',
                'preference' => $preference
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan preferensi: ' . $e->getMessage()
            ], 500);
        }
    }
}

