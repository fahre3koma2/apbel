@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Pembelajaran</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Generate Jadwal</a></li>
        </ol>
    </div>

    <!-- Main Generator Card -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="card-title mb-0">
                        <i class="fa fa-sync-alt me-2"></i> GENERATE JADWAL BELAJAR
                    </h4>
                </div>
                <div class="card-body">
                    <form id="generateScheduleForm">
                        @csrf

                        <!-- Status Data Section -->
                        <div class="card mb-4 border-info">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i> STATUS DATA:</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-success me-2"><i class="fa fa-check"></i></span>
                                            <div>
                                                <small class="text-muted d-block">Mata Kuliah</small>
                                                <strong class="fs-5">{{ $coursesCount }} courses</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-success me-2"><i class="fa fa-check"></i></span>
                                            <div>
                                                <small class="text-muted d-block">Jadwal Kuliah</small>
                                                <strong class="fs-5">{{ $schedulesCount }} sessions</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-success me-2"><i class="fa fa-check"></i></span>
                                            <div>
                                                <small class="text-muted d-block">Tugas Aktif</small>
                                                <strong class="fs-5">{{ $activeTasksCount }} tasks</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-{{ $preferences ? 'success' : 'warning' }} me-2">
                                                @if($preferences)
                                                    <i class="fa fa-check"></i>
                                                @else
                                                    <i class="fa fa-exclamation-triangle"></i>
                                                @endif
                                            </span>
                                            <div>
                                                <small class="text-muted d-block">Preferensi</small>
                                                <strong class="fs-5">
                                                    @if($preferences)
                                                        <i class="fa fa-check"></i> Sudah di-set
                                                    @else
                                                        <i class="fa fa-exclamation-triangle"></i> Belum di-set
                                                    @endif
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Section -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-cog me-2"></i> PENGATURAN:</h5>
                            </div>
                            <div class="card-body">
                                <!-- Period Selection -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Periode:</label>
                                    <div class="row" id="periodOptions">
                                        <div class="col-12 text-center">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Date Range -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label for="start_date" class="form-label">Mulai:</label>
                                        <input type="date"
                                               class="form-control"
                                               id="start_date"
                                               name="start_date"
                                               value="{{ now()->format('Y-m-d') }}"
                                               min="{{ now()->format('Y-m-d') }}"
                                               required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="end_date" class="form-label">Selesai:</label>
                                        <input type="date"
                                               class="form-control"
                                               id="end_date"
                                               name="end_date"
                                               value="{{ now()->addDays(6)->format('Y-m-d') }}"
                                               required>
                                        <div class="form-text" id="dateRangeInfo">(otomatis 7 hari)</div>
                                    </div>
                                </div>

                                <!-- Options -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold"><i class="fas fa-tools me-2"></i> OPTIONS:</label>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                       name="prioritize_deadline" id="prioritize_deadline"
                                                       value="1" checked>
                                                <label class="form-check-label" for="prioritize_deadline">
                                                    Prioritaskan deadline terdekat
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                       name="use_preferred_time" id="use_preferred_time"
                                                       value="1" checked>
                                                <label class="form-check-label" for="use_preferred_time">
                                                    Sesuaikan dengan waktu favorit
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                       name="include_break" id="include_break"
                                                       value="1" checked>
                                                <label class="form-check-label" for="include_break">
                                                    Include waktu istirahat
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                       name="include_weekend" id="include_weekend"
                                                       value="1">
                                                <label class="form-check-label" for="include_weekend">
                                                    Include weekend
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                       name="overwrite_existing" id="overwrite_existing"
                                                       value="1" checked>
                                                <label class="form-check-label" for="overwrite_existing">
                                                    Overwrite jadwal existing
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Metode Section -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold"><i class="fas fa-brain me-2"></i> METODE:</label>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-2">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <strong>Algoritma:</strong> Priority-based Scheduling
                                                </li>
                                                <li class="mb-2">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <strong>Optimasi:</strong> Time Slot Maximization
                                                </li>
                                                <li class="mb-0">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <strong>AI:</strong> Predictive Time Estimation
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Generate Button -->
                        <div class="d-grid">
                            <button type="button"
                                    class="btn btn-primary btn-lg"
                                    id="generateNowBtn"
                                    onclick="handleGenerateClick(event)">
                                <i class="fas fa-rocket me-2"></i> GENERATE JADWAL SEKARANG
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Processing Modal -->
    <div class="modal fade" id="processingModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h5 class="mb-4"><i class="fa fa-spinner"></i> SEDANG MEMPROSES...</h5>
                    <div class="card">
                        <div class="card-body">
                            <div id="processingSteps">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>1. Mengumpulkan data...</span>
                                    <span class="badge bg-secondary" id="step1"><i class="fa fa-spinner"></i></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>2. Menghitung prioritas tugas...</span>
                                    <span class="badge bg-secondary" id="step2"><i class="fa fa-spinner"></i></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>3. Menganalisis jadwal kuliah...</span>
                                    <span class="badge bg-secondary" id="step3"><i class="fa fa-spinner"></i></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>4. Menyusun time slot optimal...</span>
                                    <span class="badge bg-secondary" id="step4"><i class="fa fa-spinner"></i></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>5. Menyimpan ke database...</span>
                                    <span class="badge bg-secondary" id="step5"><i class="fa fa-spinner"></i></span>
                                </div>
                            </div>
                            <hr class="my-3">
                            <p class="text-muted mb-0">
                                <small>Estimasi: 3-5 detik</small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Modal -->
    <div class="modal fade" id="resultsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle me-2"></i> JADWAL BERHASIL DIBUAT!
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="resultsContent">
                    <!-- Will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrfTokenEl = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfTokenEl ? csrfTokenEl.getAttribute('content') : null;
const generateUrl = "{{ route('schedules.generate.submit') }}";
const periodsUrl = "{{ route('schedules.periods') }}";
let processingModal, resultsModal;

// Global function for onclick handler
function handleGenerateClick(e) {
    e.preventDefault();
    e.stopPropagation();
    console.log('Generate button clicked (onclick handler)');
    if (typeof generateSchedule === 'function') {
        generateSchedule();
    } else {
        console.error('generateSchedule function not found');
        alert('Fungsi generate belum tersedia. Silakan refresh halaman.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize modals
    const processingModalEl = document.getElementById('processingModal');
    const resultsModalEl = document.getElementById('resultsModal');

    if (processingModalEl) {
        processingModal = new bootstrap.Modal(processingModalEl);
    }
    if (resultsModalEl) {
        resultsModal = new bootstrap.Modal(resultsModalEl);
    }

    // Load period options
    loadPeriodOptions();

    // Attach event listeners
    const generateBtn = document.getElementById('generateNowBtn');
    if (generateBtn) {
        // Remove any existing listeners
        const newBtn = generateBtn.cloneNode(true);
        generateBtn.parentNode.replaceChild(newBtn, generateBtn);

        // Add new listener
        document.getElementById('generateNowBtn').addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Generate button clicked');
            generateSchedule();
        });

        // Also try onclick as fallback
        document.getElementById('generateNowBtn').onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Generate button clicked (onclick)');
            generateSchedule();
        };
    } else {
        console.error('Generate button not found');
    }

    const startDateEl = document.getElementById('start_date');
    const endDateEl = document.getElementById('end_date');

    if (startDateEl) {
        startDateEl.addEventListener('change', updateDateRange);
    }
    if (endDateEl) {
        endDateEl.addEventListener('change', updateDateRange);
    }

    updateDateRange();

    // Prevent form submission
    const form = document.getElementById('generateScheduleForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Form submit prevented');
        });
    }
});

function loadPeriodOptions() {
    fetch(periodsUrl)
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('periodOptions');
            container.innerHTML = '';

            data.forEach(period => {
                const col = document.createElement('div');
                col.className = 'col-md-4 mb-3';

                const isChecked = period.value === 'weekly' ? 'checked' : '';
                const isActive = period.value === 'weekly' ? 'active' : '';

                col.innerHTML = `
                    <div class="form-check">
                        <input class="form-check-input" type="radio"
                               name="period" value="${period.value}"
                               id="period_${period.value}" ${isChecked}>
                        <label class="form-check-label w-100" for="period_${period.value}">
                            ${period.value === 'daily' ? '○' : period.value === 'weekly' ? '●' : '○'} ${period.label}
                        </label>
                    </div>
                `;

                col.querySelector('input').addEventListener('change', function() {
                    if (this.value === 'weekly') {
                        const startDate = document.getElementById('start_date').value;
                        if (startDate) {
                            const endDate = new Date(startDate);
                            endDate.setDate(endDate.getDate() + 6);
                            document.getElementById('end_date').value = endDate.toISOString().split('T')[0];
                            updateDateRange();
                        }
                    } else if (this.value === 'daily') {
                        const startDate = document.getElementById('start_date').value;
                        if (startDate) {
                            document.getElementById('end_date').value = startDate;
                            updateDateRange();
                        }
                    }
                });

                container.appendChild(col);
            });
        })
        .catch(error => {
            console.error('Error loading periods:', error);
            document.getElementById('periodOptions').innerHTML =
                '<div class="col-12"><div class="alert alert-danger">Gagal memuat opsi periode</div></div>';
        });
}

function updateDateRange() {
    const startDate = new Date(document.getElementById('start_date').value);
    const endDate = new Date(document.getElementById('end_date').value);

    if (startDate && endDate && !isNaN(startDate.getTime()) && !isNaN(endDate.getTime())) {
        const diffTime = Math.abs(endDate - startDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

        const startFormatted = startDate.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
        const endFormatted = endDate.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });

        document.getElementById('dateRangeInfo').textContent =
            `(otomatis ${diffDays} hari: ${startFormatted} - ${endFormatted})`;
    }
}

function generateSchedule() {
    console.log('generateSchedule function called');

    const form = document.getElementById('generateScheduleForm');
    if (!form) {
        console.error('Form not found');
        alert('Form tidak ditemukan');
        return;
    }

    const formData = new FormData(form);

    // Validate required fields
    const startDate = formData.get('start_date');
    const endDate = formData.get('end_date');
    const period = formData.get('period');

    if (!startDate || !endDate) {
        alert('Mohon isi tanggal mulai dan tanggal selesai');
        return;
    }

    if (!period) {
        alert('Mohon pilih periode jadwal');
        return;
    }

    console.log('Form data:', {
        start_date: startDate,
        end_date: endDate,
        period: period
    });

    // Show processing modal
    if (processingModal) {
        resetProcessingSteps();
        processingModal.show();
    }

    // Simulate processing steps
    simulateProcessing();

    console.log('Fetching URL:', generateUrl);
    console.log('CSRF Token:', csrfToken);

    fetch(generateUrl, {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            return response.json().then(err => {
                throw new Error(err.message || 'Server error');
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (processingModal) {
            processingModal.hide();
        }
        if (data.success) {
            showResultsModal(data);
        } else {
            showErrorMessage(data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (processingModal) {
            processingModal.hide();
        }
        showErrorMessage({
            message: error.message || 'Terjadi kesalahan jaringan. Silakan coba lagi.'
        });
    });
}

function simulateProcessing() {
    setTimeout(() => updateStep(1, '✓'), 500);
    setTimeout(() => updateStep(2, '✓'), 1000);
    setTimeout(() => updateStep(3, '⏳'), 1500);
    setTimeout(() => updateStep(4, '⌛'), 2000);
    setTimeout(() => updateStep(5, '⌛'), 2500);
}

function resetProcessingSteps() {
    for (let i = 1; i <= 5; i++) {
        document.getElementById(`step${i}`).textContent = '⌛';
        document.getElementById(`step${i}`).className = 'badge bg-secondary';
    }
}

function updateStep(step, status) {
    const stepEl = document.getElementById(`step${step}`);
    stepEl.textContent = status;
    if (status === '✓') {
        stepEl.className = 'badge bg-success';
    } else if (status === '⏳') {
        stepEl.className = 'badge bg-warning';
    }
}

function showResultsModal(data) {
    const metrics = data.data.metrics || {};
    const dailyDist = metrics.daily_distribution || {};

    // Format daily distribution
    const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    let dailyHtml = '';

    Object.keys(dailyDist).sort().forEach(date => {
        const dateObj = new Date(date);
        const dayName = dayNames[dateObj.getDay()];
        const hours = dailyDist[date];
        const bars = Math.round(hours * 2); // 1 bar = 0.5 hours
        const barHtml = '█'.repeat(bars) + '░'.repeat(Math.max(0, 20 - bars));

        dailyHtml += `
            <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span>${dayName}:</span>
                    <span class="fw-bold">${hours} jam</span>
                </div>
                <div class="text-muted small">${barHtml}</div>
            </div>
        `;
    });

    const startDate = new Date(document.getElementById('start_date').value);
    const endDate = new Date(document.getElementById('end_date').value);
    const startFormatted = startDate.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    const endFormatted = endDate.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });

    const optimalPercent = metrics.total_hours && metrics.days
        ? Math.round((metrics.total_hours / (metrics.days * 8)) * 100)
        : 0;

    document.getElementById('resultsContent').innerHTML = `
        <div class="mb-4">
            <h6 class="fw-bold mb-3">📊 RINGKASAN:</h6>
            <ul class="list-unstyled">
                <li class="mb-2">• <strong>Periode:</strong> ${startFormatted} - ${endFormatted}</li>
                <li class="mb-2">• <strong>Total Sesi:</strong> ${metrics.total_slots || 0} sesi belajar</li>
                <li class="mb-2">• <strong>Total Jam:</strong> ${metrics.total_hours || 0} jam</li>
                <li class="mb-2">• <strong>Tugas Terjadwal:</strong> ${metrics.tasks_scheduled || 0}/${metrics.total_tasks || 0} tasks</li>
                <li class="mb-2">• <strong>Waktu Terpakai:</strong> ${optimalPercent}% optimal</li>
            </ul>
        </div>

        <div class="mb-4">
            <h6 class="fw-bold mb-3"> DISTRIBUSI HARIAN:</h6>
            ${dailyHtml || '<p class="text-muted">Tidak ada data distribusi</p>'}
        </div>

        <div class="mb-4">
            <h6 class="fw-bold mb-3"> CATATAN:</h6>
            <ul class="list-unstyled text-muted small">
                <li>• Weekend tidak di-include</li>
                <li>• Tidak ada konflik jadwal</li>
            </ul>
        </div>

        <div class="d-grid gap-2 d-md-flex">
            <a href="${data.data.preview_url || '#'}"
               class="btn btn-outline-primary flex-fill">
                <i class="fas fa-eye me-2"></i> PREVIEW JADWAL
            </a>
            <a href="${data.data.view_url || '#'}"
               class="btn btn-success flex-fill">
                <i class="fas fa-calendar-alt me-2"></i> LIHAT DI KALENDER
            </a>
            <button type="button"
                    class="btn btn-outline-secondary flex-fill"
                    onclick="location.reload()">
                <i class="fas fa-redo me-2"></i> GENERATE ULANG
            </button>
        </div>
    `;

    resultsModal.show();
}

function showErrorMessage(data) {
    alert('Error: ' + (data.message || 'Terjadi kesalahan saat generate jadwal'));
}
</script>
@endpush
