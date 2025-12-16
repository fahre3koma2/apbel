<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedules;
use App\Models\Courses;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Schedules::with('course');

        // Filter by course if provided
        if ($request->has('course_id') && $request->course_id) {
            $query->where('course_id', $request->course_id);
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $courses = Courses::orderBy('code')->get();

        $data = [
            'schedules' => $schedules,
            'courses' => $courses,
            'selectedCourse' => $request->course_id,
            'title' => 'Jadwal Kuliah',
            'menu' => 'Master Data',
            'submenu' => 'schedules',
            'breadcrumbs' => [
                ['url' => route('schedules.index'), 'title' => 'Jadwal Kuliah'],
            ],
        ];

        return view('schedule.index', $data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'day_of_week' => 'required|integer|between:1,7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:255',
        ]);

        try {
            $schedule = new Schedules();
            $schedule->course_id = $request->course_id;
            $schedule->day_of_week = (int) $request->day_of_week;
            $schedule->start_time = $request->start_time;
            $schedule->end_time = $request->end_time;
            $schedule->room = $request->room;
            $schedule->save();

            return response()->json([
                'success' => true,
                'message' => 'Jadwal kuliah berhasil ditambahkan',
                'schedule' => $schedule->load('course')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan jadwal kuliah: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $schedule = Schedules::with('course')->findOrFail($id);

        return response()->json([
            'success' => true,
            'schedule' => $schedule
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'day_of_week' => 'required|integer|between:1,7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:255',
        ]);

        try {
            $schedule = Schedules::findOrFail($id);
            $schedule->course_id = $request->course_id;
            $schedule->day_of_week = (int) $request->day_of_week;
            $schedule->start_time = $request->start_time;
            $schedule->end_time = $request->end_time;
            $schedule->room = $request->room;
            $schedule->save();

            return response()->json([
                'success' => true,
                'message' => 'Jadwal kuliah berhasil diperbarui',
                'schedule' => $schedule->load('course')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui jadwal kuliah: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $schedule = Schedules::findOrFail($id);
            $schedule->delete();

            return response()->json([
                'success' => true,
                'message' => 'Jadwal kuliah berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus jadwal kuliah: ' . $e->getMessage()
            ], 500);
        }
    }
}

