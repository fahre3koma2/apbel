<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $courses = Courses::with('user')->orderBy('code')->get();

        $data = [
            'courses' => $courses,
            'title' => 'Mata Kuliah',
            'menu' => 'Master Data',
            'submenu' => 'courses',
            'breadcrumbs' => [
                ['url' => route('courses.index'), 'title' => 'Mata Kuliah'],
            ],
        ];

        return view('courses.index', $data);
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
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:courses,code',
            'credit' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'color' => 'required|string',
            'description' => 'nullable|string',
        ]);

        try {
            $course = new Courses();
            $course->user_id = Auth::id();
            $course->name = $request->name;
            $course->code = $request->code;
            $course->credit = $request->credit;
            $course->semester = $request->semester;
            $course->color = $request->color;
            $course->description = $request->description;
            $course->save();

            return response()->json([
                'success' => true,
                'message' => 'Mata kuliah berhasil ditambahkan',
                'course' => $course->load('user')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan mata kuliah: ' . $e->getMessage()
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
        $course = Courses::with('user')->findOrFail($id);

        return response()->json([
            'success' => true,
            'course' => $course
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
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:courses,code,' . $id,
            'credit' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'color' => 'required|string',
            'description' => 'nullable|string',
        ]);

        try {
            $course = Courses::findOrFail($id);
            $course->name = $request->name;
            $course->code = $request->code;
            $course->credit = $request->credit;
            $course->semester = $request->semester;
            $course->color = $request->color;
            $course->description = $request->description;
            $course->save();

            return response()->json([
                'success' => true,
                'message' => 'Mata kuliah berhasil diperbarui',
                'course' => $course->load('user')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui mata kuliah: ' . $e->getMessage()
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
            $course = Courses::findOrFail($id);
            $course->delete();

            return response()->json([
                'success' => true,
                'message' => 'Mata kuliah berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus mata kuliah: ' . $e->getMessage()
            ], 500);
        }
    }
}
