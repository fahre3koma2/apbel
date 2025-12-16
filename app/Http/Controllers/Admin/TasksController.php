<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tasks;
use App\Models\Courses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TasksController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Tasks::with(['course', 'user']);

        // Filter by status tab
        $statusFilter = $request->get('status', 'all');
        if ($statusFilter !== 'all') {
            if ($statusFilter === 'overdue') {
                $query->where('deadline', '<', now())
                    ->where('status_tasks', '!=', 'Completed');
            } else {
                $query->where('status_tasks', $statusFilter);
            }
        }

        // Filter by course
        if ($request->has('course_id') && $request->course_id) {
            $query->where('course_id', $request->course_id);
        }

        // Filter by priority
        if ($request->has('priority') && $request->priority) {
            $query->where('priority', $request->priority);
        }

        // Filter by deadline range
        if ($request->has('deadline_from') && $request->deadline_from) {
            $query->where('deadline', '>=', $request->deadline_from);
        }
        if ($request->has('deadline_to') && $request->deadline_to) {
            $query->where('deadline', '<=', $request->deadline_to . ' 23:59:59');
        }

        // Filter by user (current user)
        $query->where('user_id', Auth::id());

        $tasks = $query->orderBy('deadline', 'asc')->get();

        // Calculate priority for each task if not set (only for non-completed tasks to avoid unnecessary updates)
        foreach ($tasks as $task) {
            if (!$task->priority && $task->status_tasks !== 'Completed') {
                $task->priority = $this->calculatePriority($task->deadline);
                $task->save();
            }
        }

        $courses = Courses::orderBy('code')->get();

        $data = [
            'tasks' => $tasks,
            'courses' => $courses,
            'statusFilter' => $statusFilter,
            'selectedCourse' => $request->course_id,
            'selectedPriority' => $request->priority,
            'deadlineFrom' => $request->deadline_from,
            'deadlineTo' => $request->deadline_to,
            'title' => 'Tugas & Assignment',
            'menu' => 'Master Data',
            'submenu' => 'tasks',
            'breadcrumbs' => [
                ['url' => route('tasks.index'), 'title' => 'Tugas & Assignment'],
            ],
        ];

        return view('tasks.index', $data);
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
            'title' => 'required|string|max:255',
            'course_id' => 'nullable|exists:courses,id',
            'description' => 'nullable|string',
            'deadline' => 'required|date',
            'estimated_hours' => 'required|numeric|min:0',
            'priority' => 'nullable|in:High,Medium,Low',
            'status_tasks' => 'required|in:Pending,In Progress,Completed',
        ]);

        try {
            $deadline = Carbon::parse($request->deadline);
            $priority = $request->priority ?: $this->calculatePriority($deadline);

            $task = new Tasks();
            $task->user_id = Auth::id();
            $task->course_id = $request->course_id;
            $task->title = $request->title;
            $task->description = $request->description;
            $task->deadline = $deadline;
            $task->estimated_hours = $request->estimated_hours;
            $task->priority = $priority;
            $task->status_tasks = $request->status_tasks;
            $task->save();

            return response()->json([
                'success' => true,
                'message' => 'Tugas berhasil ditambahkan',
                'task' => $task->load(['course', 'user'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan tugas: ' . $e->getMessage()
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
        try {
            $task = Tasks::with(['course', 'user'])->findOrFail($id);

            // Check if user owns this task
            if ($task->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'task' => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'course_id' => $task->course_id,
                    'deadline' => $task->deadline ? $task->deadline->toISOString() : null,
                    'estimated_hours' => $task->estimated_hours,
                    'priority' => $task->priority,
                    'status_tasks' => $task->status_tasks,
                    'course' => $task->course ? [
                        'id' => $task->course->id,
                        'name' => $task->course->name,
                        'code' => $task->course->code
                    ] : null
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan'
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Error fetching task', [
                'task_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data tugas: ' . $e->getMessage()
            ], 500);
        }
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
            'title' => 'required|string|max:255',
            'course_id' => 'nullable|exists:courses,id',
            'description' => 'nullable|string',
            'deadline' => 'required|date',
            'estimated_hours' => 'required|numeric|min:0',
            'priority' => 'nullable|in:High,Medium,Low',
            'status_tasks' => 'required|in:Pending,In Progress,Completed',
        ]);

        try {
            $task = Tasks::findOrFail($id);

            // Check if user owns this task
            if ($task->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $deadline = Carbon::parse($request->deadline);
            $priority = $request->priority ?: $this->calculatePriority($deadline);

            $task->course_id = $request->course_id;
            $task->title = $request->title;
            $task->description = $request->description;
            $task->deadline = $deadline;
            $task->estimated_hours = $request->estimated_hours;
            $task->priority = $priority;
            $task->status_tasks = $request->status_tasks;
            $task->save();

            return response()->json([
                'success' => true,
                'message' => 'Tugas berhasil diperbarui',
                'task' => $task->load(['course', 'user'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui tugas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update task status to completed.
     *
     * @param  string  $task
     * @return \Illuminate\Http\Response
     */
    public function complete($task)
    {
        try {
            $task = Tasks::findOrFail($task);

            // Check if user owns this task
            if ($task->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            // Update task status to Completed
            $task->status_tasks = 'Completed';
            $task->save();

            \Log::info('Task completed', [
                'task_id' => $task->id,
                'user_id' => Auth::id(),
                'status' => $task->status_tasks
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tugas berhasil diselesaikan',
                'task' => $task->load(['course', 'user'])
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to complete task', [
                'task_id' => $task->id ?? null,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan tugas: ' . $e->getMessage()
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
            $task = Tasks::findOrFail($id);

            // Check if user owns this task
            if ($task->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $task->delete();

            return response()->json([
                'success' => true,
                'message' => 'Tugas berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus tugas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate priority based on deadline.
     *
     * @param  Carbon|string  $deadline
     * @return string
     */
    private function calculatePriority($deadline)
    {
        $deadline = $deadline instanceof Carbon ? $deadline : Carbon::parse($deadline);
        $daysUntilDeadline = now()->diffInDays($deadline, false);

        if ($daysUntilDeadline < 3) {
            return 'High';
        } elseif ($daysUntilDeadline <= 7) {
            return 'Medium';
        } else {
            return 'Low';
        }
    }
}

