@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Master Data</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Jadwal Kuliah</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"> Jadwal Kuliah (Class Schedules)</h4>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#scheduleModal" onclick="resetForm()">
                        <i class="fa fa-plus"></i> Tambah Jadwal
                    </button>
                </div>
                <div class="card-body">
                    <!-- Filter by Course -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="filterCourse" class="form-label">Filter by Mata Kuliah:</label>
                            <select class="form-control" id="filterCourse" onchange="filterByCourse()">
                                <option value="">Semua Mata Kuliah</option>
                                @foreach($courses as $course)
                                <option value="{{ $course->id }}" {{ $selectedCourse == $course->id ? 'selected' : '' }}>
                                    {{ $course->code }} - {{ $course->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="schedulesTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Mata Kuliah</th>
                                    <th>Ruangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($schedules as $schedule)
                                <tr>
                                    <td>{{ $schedule->day_name }}</td>
                                    <td>
                                        @php
                                            $startTime = \Carbon\Carbon::parse($schedule->start_time)->format('H:i');
                                            $endTime = \Carbon\Carbon::parse($schedule->end_time)->format('H:i');
                                        @endphp
                                        {{ $startTime }} - {{ $endTime }}
                                    </td>
                                    <td>
                                        @if($schedule->course)
                                        <span class="badge" style="background-color: {{ $schedule->course->color }}; color: white; padding: 5px 10px;">
                                            {{ $schedule->course->code }} - {{ $schedule->course->name }}
                                        </span>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $schedule->room ?? '-' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-warning btn-sm" onclick="editSchedule('{{ $schedule->id }}')" title="Edit">
                                            <i class="fa fa-edit"></i> Edit
                                    </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteSchedule('{{ $schedule->id }}')" title="Delete">
                                            <i class="fa fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center">Tidak ada data jadwal kuliah</td>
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

<!-- Modal Tambah/Edit Schedule -->
<div class="modal fade" id="scheduleModal" tabindex="-1" aria-labelledby="scheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="scheduleModalLabel">Tambah Jadwal Kuliah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="scheduleForm">
                <div class="modal-body">
                    <input type="hidden" id="schedule_id" name="schedule_id">
                    <div class="mb-3">
                        <label for="course_id" class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
                        <select class="form-control" id="course_id" name="course_id" required>
                            <option value="">Pilih Mata Kuliah</option>
                            @foreach($courses as $course)
                            <option value="{{ $course->id }}" data-color="{{ $course->color }}">
                                {{ $course->code }} - {{ $course->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="day_of_week" class="form-label">Hari <span class="text-danger">*</span></label>
                        <select class="form-control" id="day_of_week" name="day_of_week" required>
                            <option value="">Pilih Hari</option>
                            <option value="1">Senin</option>
                            <option value="2">Selasa</option>
                            <option value="3">Rabu</option>
                            <option value="4">Kamis</option>
                            <option value="5">Jumat</option>
                            <option value="6">Sabtu</option>
                            <option value="7">Minggu</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="start_time" class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                                <input type="time" class="form-control" id="start_time" name="start_time" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="end_time" class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                                <input type="time" class="form-control" id="end_time" name="end_time" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="room" class="form-label">Ruangan</label>
                        <input type="text" class="form-control" id="room" name="room" placeholder="Lab. Komputer 1">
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
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Filter by course
    function filterByCourse() {
        const courseId = document.getElementById('filterCourse').value;
        const url = new URL(window.location.href);

        if (courseId) {
            url.searchParams.set('course_id', courseId);
        } else {
            url.searchParams.delete('course_id');
        }

        window.location.href = url.toString();
    }

    // Reset form
    function resetForm() {
        document.getElementById('scheduleForm').reset();
        document.getElementById('schedule_id').value = '';
        document.getElementById('scheduleModalLabel').textContent = 'Tambah Jadwal Kuliah';
    }

    // Handle form submit
    document.getElementById('scheduleForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const scheduleId = document.getElementById('schedule_id').value;
        const url = scheduleId ? `/schedules/${scheduleId}` : '/schedules';

        // Add _method for PUT request
        if (scheduleId) {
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

    // Edit schedule
    function editSchedule(id) {
        fetch(`/schedules/${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const schedule = data.schedule;
                    document.getElementById('schedule_id').value = schedule.id;
                    document.getElementById('course_id').value = schedule.course_id;
                    document.getElementById('day_of_week').value = schedule.day_of_week;

                    // Format time for input (HH:MM)
                    // Handle both H:i:s and H:i formats
                    let startTime = schedule.start_time;
                    let endTime = schedule.end_time;

                    // If time includes seconds, remove them
                    if (startTime.length > 5) {
                        startTime = startTime.substring(0, 5);
                    }
                    if (endTime.length > 5) {
                        endTime = endTime.substring(0, 5);
                    }

                    document.getElementById('start_time').value = startTime;
                    document.getElementById('end_time').value = endTime;
                    document.getElementById('room').value = schedule.room || '';
                    document.getElementById('scheduleModalLabel').textContent = 'Edit Jadwal Kuliah';

                    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
                    modal.show();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mengambil data');
            });
    }

    // Delete schedule
    function deleteSchedule(id) {
        if (confirm('Apakah Anda yakin ingin menghapus jadwal kuliah ini?')) {
            fetch(`/schedules/${id}`, {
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

