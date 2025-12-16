@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Master Data</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Tugas & Assignment</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Tugas & Assignment (Tasks)</h4>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#taskModal" onclick="resetForm()">
                        <i class="fa fa-plus"></i> Tambah Tugas
                    </button>
                </div>
                <div class="card-body">
                    <!-- Tab Navigation -->
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $statusFilter == 'all' ? 'active' : '' }}" href="{{ route('tasks.index', ['status' => 'all'] + request()->except('status')) }}">
                                <i class="fa fa-list"></i> Semua Tugas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $statusFilter == 'Pending' ? 'active' : '' }}" href="{{ route('tasks.index', ['status' => 'Pending'] + request()->except('status')) }}">
                                <i class="fa fa-clock"></i> Pending
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $statusFilter == 'In Progress' ? 'active' : '' }}" href="{{ route('tasks.index', ['status' => 'In Progress'] + request()->except('status')) }}">
                                <i class="fa fa-spinner"></i> In Progress
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $statusFilter == 'Completed' ? 'active' : '' }}" href="{{ route('tasks.index', ['status' => 'Completed'] + request()->except('status')) }}">
                                <i class="fa fa-check"></i> Completed
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $statusFilter == 'overdue' ? 'active' : '' }}" href="{{ route('tasks.index', ['status' => 'overdue'] + request()->except('status')) }}">
                                <i class="fa fa-exclamation-triangle"></i> Overdue
                            </a>
                        </li>
                    </ul>

                    <!-- Filters -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="filterCourse" class="form-label">Filter by Mata Kuliah:</label>
                            <select class="form-control" id="filterCourse" onchange="applyFilters()">
                                <option value="">Semua Mata Kuliah</option>
                                @foreach($courses as $course)
                                <option value="{{ $course->id }}" {{ $selectedCourse == $course->id ? 'selected' : '' }}>
                                    {{ $course->code }} - {{ $course->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="filterPriority" class="form-label">Filter by Prioritas:</label>
                            <select class="form-control" id="filterPriority" onchange="applyFilters()">
                                <option value="">Semua Prioritas</option>
                                <option value="High" {{ $selectedPriority == 'High' ? 'selected' : '' }}>🔴 High</option>
                                <option value="Medium" {{ $selectedPriority == 'Medium' ? 'selected' : '' }}>🟡 Medium</option>
                                <option value="Low" {{ $selectedPriority == 'Low' ? 'selected' : '' }}>🟢 Low</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="deadlineFrom" class="form-label">Deadline Dari:</label>
                            <input type="date" class="form-control" id="deadlineFrom" value="{{ $deadlineFrom }}" onchange="applyFilters()">
                        </div>
                        <div class="col-md-3">
                            <label for="deadlineTo" class="form-label">Deadline Sampai:</label>
                            <input type="date" class="form-control" id="deadlineTo" value="{{ $deadlineTo }}" onchange="applyFilters()">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">&nbsp;</label>
                            <button type="button" class="btn btn-secondary btn-block" onclick="clearFilters()">Clear</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="tasksTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Mata Kuliah</th>
                                    <th>Deadline</th>
                                    <th>Prioritas</th>
                                    <th>Status</th>
                                    <th>Estimasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tasks as $task)
                                <tr class="{{ $task->deadline < now() && $task->status_tasks != 'Completed' ? 'table-danger' : '' }}">
                                    <td>{{ $task->title }}</td>
                                    <td>
                                        @if($task->course)
                                        <span class="badge" style="background-color: {{ $task->course->color }}; color: white; padding: 5px 10px;">
                                            {{ $task->course->code }} - {{ $task->course->name }}
                                        </span>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ \Carbon\Carbon::parse($task->deadline)->format('d M Y H:i') }}
                                        @if($task->deadline < now() && $task->status_tasks != 'Completed')
                                        <span class="badge bg-danger">Overdue</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($task->priority == 'High')
                                        <span class="badge bg-danger"><i class="fas fa-triangle-exclamation"></i> High</span>
                                        @elseif($task->priority == 'Medium')
                                        <span class="badge bg-warning"><i class="fas fa-triangle-exclamation"></i> Medium</span>
                                        @else
                                        <span class="badge bg-success"><i class="fas fa-triangle-exclamation"></i> Low</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $status = $task->status_tasks ?? 'Pending';
                                            // Normalize status to handle case variations
                                            $statusNormalized = ucwords(strtolower(str_replace('_', ' ', $status)));
                                            if ($statusNormalized === 'In Progress') $statusNormalized = 'In Progress';
                                            if ($statusNormalized === 'Pending') $statusNormalized = 'Pending';
                                            if ($statusNormalized === 'Completed') $statusNormalized = 'Completed';
                                        @endphp
                                        @if(strtolower($status) == 'pending' || $status == 'Pending')
                                        <span class="badge bg-secondary"><i class="fas fa-hourglass-start"></i> Pending</span>
                                        @elseif(strtolower($status) == 'in progress' || strtolower($status) == 'in_progress' || $status == 'In Progress')
                                        <span class="badge bg-info"><i class="fas fa-clock"></i> In Progress</span>
                                        @elseif(strtolower($status) == 'completed' || $status == 'Completed')
                                        <span class="badge bg-success"><i class="fas fa-check"></i> Completed</span>
                                        @else
                                        <span class="badge bg-warning"><i class="fas fa-question"></i> {{ $status }}</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format($task->estimated_hours, 1) }} jam</td>
                                    <td>
                                        @if($task->status_tasks != 'Completed')
                                        <button type="button" class="btn btn-success btn-sm" onclick="completeTask('{{ $task->id }}')" title="Selesai">
                                            <i class="fa fa-check"></i> Selesai
                                        </button>
                                        @endif
                                        <button type="button" class="btn btn-info btn-sm" onclick="showDetail('{{ $task->id }}')" title="Detail">
                                            <i class="fa fa-eye"></i> Detail
                                        </button>
                                        <button type="button" class="btn btn-warning btn-sm" onclick="editTask('{{ $task->id }}')" title="Edit">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteTask('{{ $task->id }}')" title="Delete">
                                            <i class="fa fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada data tugas</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Task -->
<div class="modal fade" id="taskModal" tabindex="-1" aria-labelledby="taskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="taskModalLabel">Tambah Tugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="taskForm">
                <div class="modal-body">
                    <input type="hidden" id="task_id" name="task_id">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Tugas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="course_id" class="form-label">Mata Kuliah</label>
                        <select class="form-control" id="course_id" name="course_id">
                            <option value="">Tugas Umum (Tidak ada mata kuliah)</option>
                            @foreach($courses as $course)
                            <option value="{{ $course->id }}">
                                {{ $course->code }} - {{ $course->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Deskripsi tugas (opsional)"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="deadline" class="form-label">Deadline <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="deadline" name="deadline" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="estimated_hours" class="form-label">Estimasi Pengerjaan (jam) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="estimated_hours" name="estimated_hours" step="0.5" min="0" placeholder="2.5" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Prioritas</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="priority" id="priorityHigh" value="High">
                                <label class="form-check-label" for="priorityHigh">🔴 High (deadline < 3 hari)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="priority" id="priorityMedium" value="Medium">
                                <label class="form-check-label" for="priorityMedium">🟡 Medium (deadline 3-7 hari)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="priority" id="priorityLow" value="Low">
                                <label class="form-check-label" for="priorityLow">🟢 Low (deadline > 7 hari)</label>
                            </div>
                            <small class="form-text text-muted">Prioritas akan dihitung otomatis berdasarkan deadline jika tidak dipilih</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="status_tasks" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-control" id="status_tasks" name="status_tasks" required>
                            <option value="Pending">⏳ Pending</option>
                            <option value="In Progress">🚧 In Progress</option>
                            <option value="Completed">✅ Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Task -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Tugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Apply filters
    function applyFilters() {
        const courseId = document.getElementById('filterCourse').value;
        const priority = document.getElementById('filterPriority').value;
        const deadlineFrom = document.getElementById('deadlineFrom').value;
        const deadlineTo = document.getElementById('deadlineTo').value;

        const url = new URL(window.location.href);
        url.searchParams.delete('course_id');
        url.searchParams.delete('priority');
        url.searchParams.delete('deadline_from');
        url.searchParams.delete('deadline_to');

        if (courseId) url.searchParams.set('course_id', courseId);
        if (priority) url.searchParams.set('priority', priority);
        if (deadlineFrom) url.searchParams.set('deadline_from', deadlineFrom);
        if (deadlineTo) url.searchParams.set('deadline_to', deadlineTo);

        window.location.href = url.toString();
    }

    // Clear filters
    function clearFilters() {
        const url = new URL(window.location.href);
        url.searchParams.delete('course_id');
        url.searchParams.delete('priority');
        url.searchParams.delete('deadline_from');
        url.searchParams.delete('deadline_to');
        window.location.href = url.toString();
    }

    // Reset form
    function resetForm() {
        document.getElementById('taskForm').reset();
        document.getElementById('task_id').value = '';
        document.getElementById('taskModalLabel').textContent = 'Tambah Tugas';
    }

    // Handle form submit
    document.getElementById('taskForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const taskId = document.getElementById('task_id').value;
        const url = taskId ? `/tasks/${taskId}` : '/tasks';

        // Add _method for PUT request
        if (taskId) {
            formData.append('_method', 'PUT');
        }

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Terjadi kesalahan'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menyimpan data');
        });
    });

    // Edit task
    function editTask(id) {
        fetch(`/tasks/${id}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => {
                    throw new Error(err.message || `HTTP error! status: ${response.status}`);
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const task = data.task;
                document.getElementById('task_id').value = task.id;
                document.getElementById('title').value = task.title || '';
                document.getElementById('course_id').value = task.course_id || '';
                document.getElementById('description').value = task.description || '';

                // Format datetime for input
                if (task.deadline) {
                    const deadline = new Date(task.deadline);
                    if (!isNaN(deadline.getTime())) {
                        const deadlineStr = deadline.toISOString().slice(0, 16);
                        document.getElementById('deadline').value = deadlineStr;
                    } else {
                        console.error('Invalid deadline:', task.deadline);
                        alert('Format deadline tidak valid');
                        return;
                    }
                }

                document.getElementById('estimated_hours').value = task.estimated_hours || 0;

                // Set priority radio
                if (task.priority) {
                    const priorityRadio = document.getElementById('priority' + task.priority);
                    if (priorityRadio) {
                        priorityRadio.checked = true;
                    }
                }

                // Set status - handle case sensitivity
                const statusSelect = document.getElementById('status_tasks');
                if (statusSelect && task.status_tasks) {
                    // Normalize status value
                    let statusValue = task.status_tasks;
                    if (statusValue === 'pending') statusValue = 'Pending';
                    if (statusValue === 'in_progress') statusValue = 'In Progress';
                    if (statusValue === 'completed') statusValue = 'Completed';

                    statusSelect.value = statusValue;
                }

                document.getElementById('taskModalLabel').textContent = 'Edit Tugas';

                const modal = new bootstrap.Modal(document.getElementById('taskModal'));
                modal.show();
            } else {
                alert('Error: ' + (data.message || 'Gagal mengambil data tugas'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengambil data: ' + error.message);
        });
    }

    // Show detail
    function showDetail(id) {
        fetch(`/tasks/${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const task = data.task;
                    const deadline = new Date(task.deadline);
                    const deadlineStr = deadline.toLocaleString('id-ID', {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    let priorityBadge = '';
                    if (task.priority == 'High') {
                        priorityBadge = '<span class="badge bg-danger">🔴 High</span>';
                    } else if (task.priority == 'Medium') {
                        priorityBadge = '<span class="badge bg-warning">🟡 Medium</span>';
                    } else {
                        priorityBadge = '<span class="badge bg-success">🟢 Low</span>';
                    }

                    let statusBadge = '';
                    if (task.status_tasks == 'Pending') {
                        statusBadge = '<span class="badge bg-secondary">⏳ Pending</span>';
                    } else if (task.status_tasks == 'In Progress') {
                        statusBadge = '<span class="badge bg-info">🚧 In Progress</span>';
                    } else {
                        statusBadge = '<span class="badge bg-success">✅ Completed</span>';
                    }

                    const detailContent = `
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Judul</th>
                                <td>${task.title}</td>
                            </tr>
                            <tr>
                                <th>Mata Kuliah</th>
                                <td>${task.course ? task.course.code + ' - ' + task.course.name : '-'}</td>
                            </tr>
                            <tr>
                                <th>Deskripsi</th>
                                <td>${task.description || '-'}</td>
                            </tr>
                            <tr>
                                <th>Deadline</th>
                                <td>${deadlineStr} ${task.deadline < new Date() && task.status_tasks != 'Completed' ? '<span class="badge bg-danger">Overdue</span>' : ''}</td>
                            </tr>
                            <tr>
                                <th>Prioritas</th>
                                <td>${priorityBadge}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>${statusBadge}</td>
                            </tr>
                            <tr>
                                <th>Estimasi Pengerjaan</th>
                                <td>${task.estimated_hours} jam</td>
                            </tr>
                        </table>
                    `;
                    document.getElementById('detailContent').innerHTML = detailContent;

                    const modal = new bootstrap.Modal(document.getElementById('detailModal'));
                    modal.show();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mengambil data');
            });
    }

    // Complete task
    function completeTask(id) {
        if (confirm('Apakah Anda yakin ingin menandai tugas ini sebagai selesai?')) {
            fetch(`/tasks/${id}/complete`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menyelesaikan tugas');
            });
        }
    }

    // Delete task
    function deleteTask(id) {
        if (confirm('Apakah Anda yakin ingin menghapus tugas ini?')) {
            fetch(`/tasks/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menghapus data');
            });
        }
    }
</script>
@endpush

