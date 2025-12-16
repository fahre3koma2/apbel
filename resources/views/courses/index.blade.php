@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Master Data</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Mata Kuliah</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"> Mata Kuliah (Courses)</h4>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#courseModal" onclick="resetForm()">
                        <i class="fa fa-plus"></i> Tambah Mata Kuliah
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="coursesTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>SKS</th>
                                    <th>Semester</th>
                                    <th>Warna</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($courses as $course)
                                <tr>
                                    <td>{{ $course->code }}</td>
                                    <td>{{ $course->name }}</td>
                                    <td>{{ $course->credit }}</td>
                                    <td>{{ $course->semester }}</td>
                                    <td>
                                        <span class="badge" style="background-color: {{ $course->color }}; color: white; padding: 5px 10px;"></span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-info btn-sm" onclick="showDetail('{{ $course->id }}')" title="Detail"><i class="fa fa-eye"></i> Detail</button>
                                        <button type="button" class="btn btn-warning btn-sm" onclick="editCourse('{{ $course->id }}')" title="Edit"><i class="fa fa-edit"></i> Edit</button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteCourse('{{ $course->id }}')" title="Delete"><i class="fa fa-trash"></i> Delete</button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada data mata kuliah</td>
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

<!-- Modal Tambah/Edit Course -->
<div class="modal fade" id="courseModal" tabindex="-1" aria-labelledby="courseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="courseModalLabel">Tambah Mata Kuliah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="courseForm">
                <div class="modal-body">
                    <input type="hidden" id="course_id" name="course_id">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Mata Kuliah <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="code" class="form-label">Kode Mata Kuliah <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="code" name="code" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="credit" class="form-label">SKS <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="credit" name="credit" min="1" max="6" value="3" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                <select class="form-control" id="semester" name="semester" required>
                                    <option value="">Pilih Semester</option>
                                    @for($i = 1; $i <= 8; $i++)
                                    <option value="{{ $i }}">{{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="color" class="form-label">Warna <span class="text-danger">*</span></label>
                        <select class="form-control" id="color" name="color" required>
                            <option value="">Pilih Warna</option>
                            <option value="#EF4444" data-color-name="Merah">🔴 Merah (#EF4444) - Pemrograman</option>
                            <option value="#10B981" data-color-name="Hijau">🟢 Hijau (#10B981) - AI</option>
                            <option value="#3B82F6" data-color-name="Biru">🔵 Biru (#3B82F6) - Database</option>
                            <option value="#F59E0B" data-color-name="Kuning">🟡 Kuning (#F59E0B) - Matematika</option>
                            <option value="#8B5CF6" data-color-name="Ungu">🟣 Ungu (#8B5CF6) - Jaringan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Deskripsi mata kuliah (opsional)"></textarea>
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

<!-- Modal Detail Course -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Mata Kuliah</h5>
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

    // Reset form
    function resetForm() {
        document.getElementById('courseForm').reset();
        document.getElementById('course_id').value = '';
        document.getElementById('courseModalLabel').textContent = 'Tambah Mata Kuliah';
    }

    // Handle form submit
    document.getElementById('courseForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const courseId = document.getElementById('course_id').value;
        const url = courseId ? `/courses/${courseId}` : '/courses';

        // Add _method for PUT request
        if (courseId) {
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

    // Edit course
    function editCourse(id) {
        fetch(`/courses/${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const course = data.course;
                    document.getElementById('course_id').value = course.id;
                    document.getElementById('name').value = course.name;
                    document.getElementById('code').value = course.code;
                    document.getElementById('credit').value = course.credit;
                    document.getElementById('semester').value = course.semester;
                    document.getElementById('color').value = course.color;
                    document.getElementById('description').value = course.description || '';
                    document.getElementById('courseModalLabel').textContent = 'Edit Mata Kuliah';

                    const modal = new bootstrap.Modal(document.getElementById('courseModal'));
                    modal.show();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mengambil data');
            });
    }

    // Show detail
    function showDetail(id) {
        fetch(`/courses/${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const course = data.course;
                    const detailContent = `
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Kode</th>
                                <td>${course.code}</td>
                            </tr>
                            <tr>
                                <th>Nama</th>
                                <td>${course.name}</td>
                            </tr>
                            <tr>
                                <th>SKS</th>
                                <td>${course.credit}</td>
                            </tr>
                            <tr>
                                <th>Semester</th>
                                <td>${course.semester}</td>
                            </tr>
                            <tr>
                                <th>Warna</th>
                                <td>
                                    <span class="badge" style="background-color: ${course.color}; color: white; padding: 5px 10px;">
                                        ${course.color}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Deskripsi</th>
                                <td>${course.description || '-'}</td>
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

    // Delete course
    function deleteCourse(id) {
        if (confirm('Apakah Anda yakin ingin menghapus mata kuliah ini?')) {
            fetch(`/courses/${id}`, {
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

