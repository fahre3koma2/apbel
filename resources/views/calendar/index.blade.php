@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Pembelajaran</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Kalender Belajar</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <!-- Main Calendar -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                        <div class="flex-grow-1">
                            <h4 class="card-title mb-1 d-flex align-items-center">
                                <i class="fas fa-calendar-alt text-primary me-2"></i>
                                KALENDER BELAJAR
                            </h4>
                            <small class="text-muted d-block mt-1" id="currentPeriodLabel">
                                <i class="fas fa-clock me-1"></i>{{ $dateRange['period_label'] ?? '' }}
                            </small>
                        </div>

                            </div>
                      <div class="d-flex gap-2 flex-wrap">
                            <!-- Navigation -->
                            <!-- Actions -->
                            <div class="dropdown">
                                <button class="btn btn-sm btn-primary dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown">
                                    <i class="fas fa-plus me-1"></i> Tambah
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal"
                                           data-bs-target="#addEventModal">
                                        <i class="fas fa-plus-circle me-2"></i> Aktivitas Manual
                                    </a></li>
                                    <li><a class="dropdown-item" href="{{ route('schedules.generate') }}">
                                        <i class="fas fa-robot me-2"></i> Generate Jadwal
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="#" id="exportCalendarBtn">
                                        <i class="fas fa-download me-2"></i> Export ke Google Calendar
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    <!-- View Toggle - Moved below title -->
                    <div class="d-flex justify-content-start">
                           <div class="btn-group" role="group">
                                <a href="?view={{ $view }}&date={{ \Carbon\Carbon::parse($currentDate)->subDay()->format('Y-m-d') }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                                <a href="?view={{ $view }}&date={{ now()->format('Y-m-d') }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    Hari Ini
                                </a>
                                <a href="?view={{ $view }}&date={{ \Carbon\Carbon::parse($currentDate)->addDay()->format('Y-m-d') }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        <div class="btn-group shadow-sm" role="group">
                            <a href="?view=day&date={{ $currentDate }}"
                               class="btn btn-sm {{ $view === 'day' ? 'btn-success text-white' : 'btn-outline-success' }}">
                                <i class="fas fa-calendar-day me-1"></i> Hari
                            </a>
                            <a href="?view=week&date={{ $currentDate }}"
                               class="btn btn-sm {{ $view === 'week' ? 'btn-success text-white' : 'btn-outline-success' }}">
                                <i class="fas fa-calendar-week me-1"></i> Minggu
                            </a>
                            <a href="?view=month&date={{ $currentDate }}"
                               class="btn btn-sm {{ $view === 'month' ? 'btn-success text-white' : 'btn-outline-success' }}">
                                <i class="fas fa-calendar-alt me-1"></i> Bulan
                            </a>
                            <a href="?view=agenda&date={{ $currentDate }}"
                               class="btn btn-sm {{ $view === 'agenda' ? 'btn-success text-white' : 'btn-outline-success' }}">
                                <i class="fas fa-list me-1"></i> Agenda
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <!-- Calendar Container -->
                    <div id="calendarTimeline" class="calendar-timeline">
                        <!-- Will be populated by JavaScript -->
                        <div class="text-center p-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-xl-4 col-lg-5">
            <!-- Day Stats -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0 d-flex align-items-center">
                        <i class="fas fa-bullseye me-2"></i>HARI INI
                    </h5>
                </div>
                <div class="card-body" id="dayStats">
                    <div class="text-center py-3">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Upcoming Deadlines -->
            @if($upcomingDeadlines && $upcomingDeadlines->count() > 0)
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-danger text-white">
                    <h5 class="card-title mb-0 d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle me-2"></i>DEADLINE MENDATANG
                    </h5>
                </div>
                <div class="card-body">
                        <div class="list-group list-group-flush">
                        @foreach($upcomingDeadlines as $deadline)
                        <div class="list-group-item px-0 py-2 border-0 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold">{{ $deadline->title }}</h6>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-book me-1"></i>{{ $deadline->course->name ?? 'Umum' }}
                                    </small>
                                    <small class="text-danger d-block mt-1">
                                        <i class="fas fa-calendar-times me-1"></i>
                                        {{ \Carbon\Carbon::parse($deadline->deadline)->translatedFormat('d F Y, H:i') }}
                                        </small>
                                    </div>
                                <span class="badge bg-{{ $deadline->priority === 'high' ? 'danger' : ($deadline->priority === 'medium' ? 'warning' : 'secondary') }} ms-2">
                                    {{ strtoupper($deadline->priority) }}
                                </span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

<!-- Add Event Modal -->
<div class="modal fade" id="addEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle me-2"></i>Tambah Aktivitas Manual
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addEventForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="eventTitle" class="form-label">Judul Aktivitas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="eventTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="eventType" class="form-label">Jenis Aktivitas <span class="text-danger">*</span></label>
                        <select class="form-control" id="eventType" name="activity_type" required>
                            <option value="study">🟢 Study Session</option>
                            <option value="task">🟡 Tugas</option>
                            <option value="break">🔵 Istirahat</option>
                            <option value="personal">⚫ Aktivitas Personal</option>
                        </select>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="eventStart" class="form-label">Waktu Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="eventStart" name="start" required>
                        </div>
                        <div class="col-md-6">
                            <label for="eventEnd" class="form-label">Waktu Selesai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="eventEnd" name="end" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="eventCourse" class="form-label">Mata Kuliah (Opsional)</label>
                        <select class="form-control" id="eventCourse" name="course_id">
                            <option value="">Pilih Mata Kuliah</option>
                            @if(isset($courses) && $courses->count() > 0)
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="eventDescription" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="eventDescription" name="description" rows="3"></textarea>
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

<!-- Event Detail Modal -->
<div class="modal fade" id="eventDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Mark Complete Modal -->
<div class="modal fade" id="markCompleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle me-2"></i>Tandai Selesai
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="markCompleteForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Focus Score (Opsional)</label>
                        <div class="d-flex justify-content-center align-items-center gap-2" id="focusScoreContainer">
                            <input type="hidden" id="focusScore" name="focus_score" value="">
                            <span class="text-muted me-2">Rating:</span>
                            <div class="star-rating">
                                <i class="far fa-star star-icon" data-rating="1" style="font-size: 2rem; color: #ffc107; cursor: pointer; transition: all 0.2s;"></i>
                                <i class="far fa-star star-icon" data-rating="2" style="font-size: 2rem; color: #ffc107; cursor: pointer; transition: all 0.2s;"></i>
                                <i class="far fa-star star-icon" data-rating="3" style="font-size: 2rem; color: #ffc107; cursor: pointer; transition: all 0.2s;"></i>
                                <i class="far fa-star star-icon" data-rating="4" style="font-size: 2rem; color: #ffc107; cursor: pointer; transition: all 0.2s;"></i>
                                <i class="far fa-star star-icon" data-rating="5" style="font-size: 2rem; color: #ffc107; cursor: pointer; transition: all 0.2s;"></i>
                            </div>
                            <span class="text-muted ms-2" id="focusScoreText">Belum dinilai</span>
                        </div>
                        <small class="text-muted d-block text-center mt-2">Klik bintang untuk memberikan rating fokus (1-5)</small>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Aktivitas akan ditandai sebagai selesai dan dicatat dalam progress.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Tandai Selesai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastNotification" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto" id="toastTitle">Notifikasi</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toastBody">
            <!-- Toast message will be inserted here -->
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.calendar-timeline {
    min-height: 650px;
    background: #f8f9fa;
    padding: 20px;
}

.timeline-day {
    background: white;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    overflow: hidden;
}

.timeline-day:last-child {
    margin-bottom: 0;
}

.timeline-day-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    font-weight: 600;
    font-size: 1.05rem;
    padding: 18px 24px;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.timeline-day-header::before {
    content: '';
    width: 4px;
    height: 20px;
    background: white;
    border-radius: 2px;
    margin-right: 10px;
}

.timeline-day-content {
    padding: 20px 24px;
}

.event-card {
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.event-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-color: #d1d5db;
}

.event-card.completed {
    opacity: 0.7;
    background: #f9fafb;
}

.event-card.completed h5 {
    text-decoration: line-through;
    color: #9ca3af;
}

.timeline-panel {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 0;
}

.timeline-panel .media {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.25rem;
    color: white;
}

.timeline-panel .media-danger {
    background: #EF4444;
}

.timeline-panel .media-warning {
    background: #F59E0B;
}

.timeline-panel .media-success {
    background: #10B981;
}

.timeline-panel .media-info {
    background: #3B82F6;
}

.timeline-panel .media-secondary {
    background: #6B7280;
}

.timeline-panel .media-body {
    flex: 1;
    min-width: 0;
}

.timeline-panel .media-body h5 {
    font-size: 1rem;
    font-weight: 600;
    color: #111827;
    margin-bottom: 8px;
    line-height: 1.4;
}

.timeline-panel .media-body small {
    display: block;
    color: #6b7280;
    font-size: 0.875rem;
    line-height: 1.5;
}

.timeline-panel .dropdown {
    flex-shrink: 0;
}

.timeline-panel .btn.light {
    background: transparent;
    border: 1px solid #e5e7eb;
    padding: 6px 10px;
}

.timeline-panel .btn.light:hover {
    background: #f3f4f6;
}

.event-card-body {
    padding: 24px;
    display: flex;
    gap: 20px;
}

.event-card-time {
    min-width: 120px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
    border-radius: 12px;
    padding: 16px 12px;
    text-align: center;
}

.event-card-time .time-start {
    color: #059669;
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.3;
    margin-bottom: 4px;
}

.event-card-time .time-separator {
    color: #9ca3af;
    font-size: 0.8rem;
    margin: 6px 0;
    font-weight: 500;
}

.event-card-time .time-end {
    color: #dc2626;
    font-size: 1rem;
    font-weight: 600;
}

.event-card-content {
    flex: 1;
    min-width: 0;
    padding-left: 4px;
}

.event-card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 16px;
    gap: 16px;
}

.event-card-title-section {
    flex: 1;
    min-width: 0;
}

.event-card-type-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
}

.event-card-title {
    font-weight: 600;
    font-size: 1.1rem;
    color: #111827;
    margin: 0;
    line-height: 1.5;
    word-wrap: break-word;
    padding-right: 8px;
}

.event-card-icon {
    font-size: 1.8rem;
    opacity: 0.85;
    margin-top: 4px;
}

.event-card-meta {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 2px solid #e5e7eb;
}

.event-card-meta-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.9rem;
    color: #4b5563;
    padding: 4px 0;
}

.event-card-meta-item i {
    width: 20px;
    text-align: center;
    font-size: 1rem;
}

.event-card-meta-item strong {
    color: #374151;
    font-weight: 600;
    margin-right: 4px;
}

.event-card-actions {
    margin-top: 18px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    padding-top: 16px;
    border-top: 2px solid #f3f4f6;
}

.event-card-actions .btn {
    font-size: 0.85rem;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 500;
}

.event-type-class {
    border-left-color: #EF4444;
    background: linear-gradient(90deg, rgba(239,68,68,0.05) 0%, rgba(239,68,68,0.02) 100%);
}
.event-type-task {
    border-left-color: #F59E0B;
    background: linear-gradient(90deg, rgba(245,158,11,0.05) 0%, rgba(245,158,11,0.02) 100%);
}
.event-type-study {
    border-left-color: #10B981;
    background: linear-gradient(90deg, rgba(16,185,129,0.05) 0%, rgba(16,185,129,0.02) 100%);
}
.event-type-break {
    border-left-color: #3B82F6;
    background: linear-gradient(90deg, rgba(59,130,246,0.05) 0%, rgba(59,130,246,0.02) 100%);
}
.event-type-personal {
    border-left-color: #8B5CF6;
    background: linear-gradient(90deg, rgba(139,92,246,0.05) 0%, rgba(139,92,246,0.02) 100%);
}
.event-type-deadline {
    border-left-color: #DC2626;
    background: linear-gradient(90deg, rgba(220,38,38,0.05) 0%, rgba(220,38,38,0.02) 100%);
}

.empty-slot {
    padding: 40px 20px;
    text-align: center;
    color: #9ca3af;
    font-style: italic;
    background: #f9fafb;
    border-radius: 8px;
    border: 2px dashed #e5e7eb;
}

.empty-slot i {
    font-size: 2rem;
    display: block;
    margin-bottom: 10px;
    opacity: 0.5;
}

.progress-bar-custom {
    height: 24px;
    border-radius: 12px;
    overflow: hidden;
    background: #e5e7eb;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
}

.priority-stars {
    color: #F59E0B;
    font-size: 0.9rem;
}

.stats-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
}

.stats-item:last-child {
    border-bottom: none;
}

.stats-item-label {
    color: #6b7280;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.stats-item-value {
    font-weight: 700;
    font-size: 1.1rem;
    color: #111827;
}

.card-header {
    border-bottom: none;
}

@media (max-width: 991px) {
    .col-xl-8, .col-xl-4 {
        margin-bottom: 20px;
    }
}

.star-rating .star-icon:hover {
    transform: scale(1.2);
}

.star-rating .star-icon.active {
    color: #ffc107 !important;
}

.star-rating .fa-star.active {
    font-weight: 900;
}

.quick-complete-btn {
    padding: 4px 12px;
    font-size: 0.85rem;
    border-radius: 6px;
    transition: all 0.2s;
}

.quick-complete-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.event-completed-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    background: #10B981;
    color: white;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: 8px;
}
</style>
@endpush

@push('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
let currentView = '{{ $view }}';
let currentDate = '{{ $currentDate }}';

document.addEventListener('DOMContentLoaded', function() {
    loadCalendarData();
    loadDayStats('{{ $currentDate }}');

    // Event handlers
    document.getElementById('addEventForm').addEventListener('submit', handleAddEvent);
    document.getElementById('exportBtn').addEventListener('click', handleExport);
    document.getElementById('rescheduleBtn').addEventListener('click', handleReschedule);

    // Set default datetime for new event
    const now = new Date();
    const startTime = new Date(now.getTime() + 60 * 60 * 1000); // +1 hour
    const endTime = new Date(startTime.getTime() + 90 * 60 * 1000); // +90 minutes

    document.getElementById('eventStart').value = formatDateTimeLocal(startTime);
    document.getElementById('eventEnd').value = formatDateTimeLocal(endTime);
});

function loadCalendarData() {
    const view = '{{ $view }}';
    const date = '{{ $currentDate }}';

    fetch(`{{ route('calendar.events') }}?start={{ $dateRange['start'] ?? now()->format('Y-m-d') }}&end={{ $dateRange['end'] ?? now()->addDays(7)->format('Y-m-d') }}`)
        .then(response => response.json())
        .then(data => {
            if (view === 'agenda') {
                renderAgendaView(data);
            } else if (view === 'day') {
                renderDayView(data, date);
            } else if (view === 'week') {
                renderWeekView(data, date);
            } else if (view === 'month') {
                renderMonthView(data, date);
            }
        })
        .catch(error => {
            console.error('Error loading calendar:', error);
            document.getElementById('calendarTimeline').innerHTML =
                '<div class="alert alert-danger m-3">Gagal memuat data kalender</div>';
        });
}

function renderDayView(events, date) {
    const container = document.getElementById('calendarTimeline');
    const dateObj = new Date(date);
    const dayName = dateObj.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

    // Filter events for this day
    const dayEvents = events.filter(event => {
        const eventDate = new Date(event.start).toDateString();
        return eventDate === dateObj.toDateString();
    }).sort((a, b) => new Date(a.start) - new Date(b.start));

    let html = `<div class="timeline-day">
        <div class="timeline-day-header">
            <span>${dayName.toUpperCase()}</span>
            <span class="badge bg-light text-dark">${dayEvents.length} aktivitas</span>
        </div>
        <div class="timeline-day-content">`;

    if (dayEvents.length === 0) {
        html += '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas untuk hari ini</div>';
    } else {
        dayEvents.forEach(event => {
            html += renderEvent(event);
        });
    }

    html += '</div></div>';
    container.innerHTML = html;

    // Attach event listeners
    attachEventListeners();
}

function renderWeekView(events, startDate) {
    const container = document.getElementById('calendarTimeline');
    const start = new Date(startDate);
    const end = new Date(start);
    end.setDate(end.getDate() + 6);

    let html = '';

    for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
        const dayEvents = events.filter(event => {
            const eventDate = new Date(event.start).toDateString();
            return eventDate === d.toDateString();
        }).sort((a, b) => new Date(a.start) - new Date(b.start));

        const dayName = d.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

        html += `<div class="timeline-day">
            <div class="timeline-day-header">
                <span>${dayName.toUpperCase()}</span>
                <span class="badge bg-light text-dark">${dayEvents.length} aktivitas</span>
            </div>
            <div class="timeline-day-content">`;

        if (dayEvents.length === 0) {
            html += '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas</div>';
        } else {
            dayEvents.forEach(event => {
                html += renderEvent(event);
            });
        }

        html += '</div></div>';
    }

    container.innerHTML = html;
    attachEventListeners();
}

function renderMonthView(events, date) {
    // Simplified month view - show events grouped by day
    const container = document.getElementById('calendarTimeline');
    const start = new Date(date);
    start.setDate(1);
    const end = new Date(start);
    end.setMonth(end.getMonth() + 1);
    end.setDate(0);

    let html = '';
    const groupedEvents = {};

    events.forEach(event => {
        const eventDate = new Date(event.start).toDateString();
        if (!groupedEvents[eventDate]) {
            groupedEvents[eventDate] = [];
        }
        groupedEvents[eventDate].push(event);
    });

    for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
        const dayEvents = groupedEvents[d.toDateString()] || [];
        const dayName = d.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

        html += `<div class="timeline-day">
            <div class="timeline-day-header">
                <span>${dayName.toUpperCase()}</span>
                <span class="badge bg-light text-dark">${dayEvents.length} aktivitas</span>
            </div>
            <div class="timeline-day-content">`;

        if (dayEvents.length === 0) {
            html += '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas</div>';
        } else {
            dayEvents.forEach(event => {
                html += renderEvent(event);
            });
        }

        html += '</div></div>';
    }

    container.innerHTML = html;
    attachEventListeners();
}

function renderAgendaView(events) {
    const container = document.getElementById('calendarTimeline');
    const sortedEvents = [...events].sort((a, b) => new Date(a.start) - new Date(b.start));

    let html = '';
    let currentDate = null;
    let dayEvents = [];

    sortedEvents.forEach((event, index) => {
        const eventDate = new Date(event.start);
        const dateStr = eventDate.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

        if (currentDate !== dateStr) {
            if (currentDate !== null) {
                html += `<div class="timeline-day-content">`;
                if (dayEvents.length === 0) {
                    html += '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas</div>';
                } else {
                    dayEvents.forEach(e => html += renderEvent(e));
                }
                html += '</div></div>';
                dayEvents = [];
            }
            html += `<div class="timeline-day">
                <div class="timeline-day-header">
                    <span>${dateStr.toUpperCase()}</span>
                    <span class="badge bg-light text-dark">${sortedEvents.filter(e => {
                        const eDate = new Date(e.start).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                        return eDate === dateStr;
                    }).length} aktivitas</span>
                </div>`;
            currentDate = dateStr;
        }

        dayEvents.push(event);
    });

    if (currentDate !== null) {
        html += `<div class="timeline-day-content">`;
        if (dayEvents.length === 0) {
            html += '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas</div>';
        } else {
            dayEvents.forEach(e => html += renderEvent(e));
        }
        html += '</div></div>';
    }

    container.innerHTML = html || '<div class="empty-slot"><i class="fas fa-calendar-times"></i><br>Tidak ada aktivitas</div>';
    attachEventListeners();
}

function renderEvent(event) {
    // Handle allDay events (deadline) - mereka hanya punya start date, tidak punya end time
    const isAllDay = event.allDay || event.type === 'deadline';
    const startTime = new Date(event.start);
    let endTime = null;
    let duration = 0;
    let durationText = '';

    if (isAllDay) {
        // Untuk allDay events, gunakan start date sebagai end date juga
        endTime = new Date(startTime);
        endTime.setHours(23, 59, 59);
        durationText = 'Sepanjang hari';
    } else {
        endTime = new Date(event.end);
        duration = Math.round((endTime - startTime) / (1000 * 60)); // duration in minutes

        // Format duration
        if (duration >= 60) {
            const hours = Math.floor(duration / 60);
            const mins = duration % 60;
            durationText = `${hours}j ${mins > 0 ? mins + 'm' : ''}`;
        } else {
            durationText = `${duration} menit`;
        }
    }

    const typeIcon = {
        'class': 'fa-chalkboard-teacher',
        'task': 'fa-tasks',
        'study': 'fa-book-reader',
        'break': 'fa-coffee',
        'personal': 'fa-user',
        'deadline': 'fa-exclamation-triangle'
    };

    const typeLabel = {
        'class': 'KULIAH',
        'task': 'TUGAS',
        'study': 'STUDY',
        'break': 'ISTIRAHAT',
        'personal': 'PERSONAL',
        'deadline': 'DEADLINE'
    };

    const typeMediaClass = {
        'class': 'media-danger',
        'task': 'media-warning',
        'study': 'media-success',
        'break': 'media-info',
        'personal': 'media-secondary',
        'deadline': 'media-danger'
    };

    const typeBtnClass = {
        'class': 'btn-danger',
        'task': 'btn-warning',
        'study': 'btn-success',
        'break': 'btn-info',
        'personal': 'btn-secondary',
        'deadline': 'btn-danger'
    };

    const icon = typeIcon[event.type] || 'fa-calendar';
    const mediaClass = typeMediaClass[event.type] || 'media-secondary';
    const btnClass = typeBtnClass[event.type] || 'btn-secondary';
    const label = typeLabel[event.type] || event.type.toUpperCase();
    const completed = event.is_completed ? 'completed' : '';
    // Task events BISA di-complete, tapi deadline events TIDAK bisa
    const canComplete = !event.is_completed && event.type !== 'class' && event.type !== 'deadline' && !event.is_fixed;

    // Format date time
    const dateTimeStr = isAllDay ?
        startTime.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) :
        formatDateTime(startTime);

    let html = `
        <div class="card event-card mb-3 ${completed}" data-event-id="${event.id}">
            <div class="card-body">
                <div class="timeline-panel ${completed}">
                    <div class="media me-2 ${mediaClass}">
                        <i class="fa ${icon}"></i>
                    </div>
                    <div class="media-body">
                        <h5 class="mb-1">
                            ${label}: ${event.title}
                            ${event.is_completed ? '<span class="event-completed-badge"><i class="fas fa-check-circle"></i> Selesai</span>' : ''}
                        </h5>
                        <small class="d-block mb-2">
                            ${isAllDay ?
                                `<i class="fas fa-calendar-day me-1"></i>${dateTimeStr}` :
                                `<i class="fas fa-clock me-1"></i>${formatTime(startTime)} - ${formatTime(endTime)} (${durationText})`
                            }
                        </small>`;

    // Additional info
    if (event.type === 'class' && event.room) {
        html += `<small class="d-block text-muted mb-1">
                    <i class="fas fa-map-marker-alt me-1"></i>${event.room}
                </small>`;
    }

    if (event.course) {
        html += `<small class="d-block text-muted mb-1">
                    <i class="fas fa-book me-1"></i>${event.course}
                </small>`;
    }

    if (event.type === 'task' && event.extendedProps?.priority) {
        const priority = event.extendedProps.priority;
        html += `<small class="d-block text-muted mb-1">
                    <i class="fas fa-star me-1"></i>Prioritas: ${priority.toUpperCase()}
                </small>`;
    }

    // Info dan tombol untuk deadline events
    if (event.type === 'deadline') {
        const taskId = event.extendedProps?.task_id;
        html += `<small class="d-block text-warning mb-2">
                    <i class="fas fa-info-circle me-1"></i>Deadline - Tandai tugas selesai di bawah ini
                </small>`;
        if (taskId) {
            html += `<button type="button" class="btn btn-sm btn-success mb-2" onclick="completeTaskFromCalendar('${taskId}'); return false;" title="Tandai Tugas Selesai">
                        <i class="fas fa-check-circle me-1"></i>Tandai Tugas Selesai
                    </button>`;
        }
    }

    html += `<small class="d-block text-muted">${dateTimeStr}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                    ${canComplete ? `
                        <button type="button" class="btn btn-sm btn-success quick-complete-btn" onclick="markComplete('${event.id}', true); return false;" title="Tandai Selesai">
                            <i class="fas fa-check"></i>
                        </button>
                    ` : ''}
                    <div class="dropdown">
                        <button type="button" class="btn ${btnClass} light sharp" data-bs-toggle="dropdown">
                            <svg width="18px" height="18px" viewBox="0 0 24 24" version="1.1">
                                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                    <rect x="0" y="0" width="24" height="24"/>
                                    <circle fill="#000000" cx="5" cy="12" r="2"/>
                                    <circle fill="#000000" cx="12" cy="12" r="2"/>
                                    <circle fill="#000000" cx="19" cy="12" r="2"/>
                                </g>
                            </svg>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">`;

    // Add complete option for all non-class, non-fixed events
    if (canComplete) {
        html += `<a class="dropdown-item" href="#" onclick="markComplete('${event.id}'); return false;">
                        <i class="fas fa-check me-2"></i>Tandai Selesai
                    </a>`;
    }

    if (event.type === 'study' && !event.is_completed) {
        html += `<a class="dropdown-item" href="#" onclick="startSession('${event.id}'); return false;">
                        <i class="fas fa-play me-2"></i>Mulai Session
                    </a>
                    <a class="dropdown-item" href="#" onclick="pauseSession('${event.id}'); return false;">
                        <i class="fas fa-pause me-2"></i>Jeda
                    </a>`;
    }

                    html += `<a class="dropdown-item" href="#" onclick="showEventDetail('${event.id}'); return false;">
                        <i class="fas fa-info-circle me-2"></i>Detail
                    </a>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>`;

    return html;
}

function attachEventListeners() {
    document.querySelectorAll('.event-card').forEach(eventEl => {
        eventEl.addEventListener('click', function(e) {
            // Don't trigger if clicking on dropdown
            if (e.target.closest('.dropdown')) {
                return;
            }
            const eventId = this.dataset.eventId;
            if (eventId) {
                showEventDetail(eventId);
            }
        });
    });
}

function showEventDetail(eventId) {
    fetch(`{{ route('calendar.show', '') }}/${eventId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const event = data.event;
                const modal = new bootstrap.Modal(document.getElementById('eventDetailModal'));
                const modalContent = document.querySelector('#eventDetailModal .modal-content');

                modalContent.innerHTML = `
                    <div class="modal-header">
                        <h5 class="modal-title">${event.title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Waktu:</strong> ${formatDateTime(new Date(event.start))} - ${formatDateTime(new Date(event.end))}</p>
                        <p><strong>Jenis:</strong> ${event.type}</p>
                        ${event.extendedProps?.description ? `<p><strong>Deskripsi:</strong> ${event.extendedProps.description}</p>` : ''}
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        ${!event.is_completed && event.type !== 'class' && event.type !== 'deadline' && !event.is_fixed ? `
                            <button type="button" class="btn btn-success" onclick="markComplete('${eventId}')">
                                <i class="fas fa-check me-2"></i>Tandai Selesai
                            </button>
                        ` : ''}
                        ${event.is_completed ? `
                            <span class="badge bg-success">
                                <i class="fas fa-check-circle me-1"></i>Selesai
                            </span>
                        ` : ''}
                    </div>
                `;

                modal.show();
            }
        });
}

let currentCompleteEventId = null;

function markComplete(eventId, skipModal = false) {
    currentCompleteEventId = eventId;

    if (skipModal) {
        // Quick complete without modal
        submitComplete(eventId, null);
    } else {
        // Show modal with focus score
        const modal = new bootstrap.Modal(document.getElementById('markCompleteModal'));
        document.getElementById('focusScore').value = '';
        document.getElementById('focusScoreText').textContent = 'Belum dinilai';

        // Reset stars
        document.querySelectorAll('.star-icon').forEach(star => {
            star.classList.remove('fas', 'active');
            star.classList.add('far');
        });

        modal.show();
    }
}

function submitComplete(eventId, focusScore) {
    const formData = new FormData();
    formData.append('_token', csrfToken);
    if (focusScore) {
        formData.append('focus_score', focusScore);
    }

    fetch(`{{ route('calendar.complete', '') }}/${eventId}`, {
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
            // Close modal if open
            const modal = bootstrap.Modal.getInstance(document.getElementById('markCompleteModal'));
            if (modal) {
                modal.hide();
            }

            // Show toast notification
            showToast('success', 'Berhasil!', 'Aktivitas ditandai sebagai selesai');

            // Reload calendar and stats
            loadCalendarData();
            loadDayStats(currentDate);

            // Refresh progress page if open (check if we're on progress page or if function exists)
            if (window.location.pathname.includes('/progress')) {
                // Reload the page to refresh all charts
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            } else if (typeof refreshProgressCharts === 'function') {
                refreshProgressCharts();
            } else {
                // Try to trigger a custom event that progress page might listen to
                window.dispatchEvent(new CustomEvent('calendarEventCompleted'));
            }
        } else {
            showToast('error', 'Error', data.message || 'Gagal menandai aktivitas sebagai selesai');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Error', 'Terjadi kesalahan saat memproses permintaan');
    });
}

// Star rating functionality
document.addEventListener('DOMContentLoaded', function() {
    const starIcons = document.querySelectorAll('.star-icon');
    starIcons.forEach(star => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            document.getElementById('focusScore').value = rating;

            // Update star display
            starIcons.forEach((s, index) => {
                if (index < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas', 'active');
                } else {
                    s.classList.remove('fas', 'active');
                    s.classList.add('far');
                }
            });

            // Update text
            const texts = ['Belum dinilai', 'Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi'];
            document.getElementById('focusScoreText').textContent = texts[rating] || 'Belum dinilai';
        });

        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            starIcons.forEach((s, index) => {
                if (index < rating) {
                    s.style.opacity = '1';
                } else {
                    s.style.opacity = '0.5';
                }
            });
        });
    });

        // Reset stars on mouse leave
        document.querySelector('.star-rating')?.addEventListener('mouseleave', function() {
            const currentRating = parseInt(document.getElementById('focusScore').value) || 0;
            starIcons.forEach((s, index) => {
                s.style.opacity = '1';
            });
        });

    // Handle form submission
    document.getElementById('markCompleteForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const focusScore = document.getElementById('focusScore').value || null;
        submitComplete(currentCompleteEventId, focusScore);
    });
});

function showToast(type, title, message) {
    const toast = document.getElementById('toastNotification');
    const toastTitle = document.getElementById('toastTitle');
    const toastBody = document.getElementById('toastBody');

    // Set type-based styling
    const typeClasses = {
        'success': 'bg-success text-white',
        'error': 'bg-danger text-white',
        'info': 'bg-info text-white',
        'warning': 'bg-warning text-dark'
    };

    toast.className = `toast ${typeClasses[type] || typeClasses.info}`;
    toastTitle.textContent = title;
    toastBody.textContent = message;

    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

function startSession(eventId) {
    // Implementation for starting study session
    alert('Fitur mulai session akan segera tersedia');
}

function pauseSession(eventId) {
    // Implementation for pausing study session
    alert('Fitur jeda session akan segera tersedia');
}

function handleAddEvent(e) {
    e.preventDefault();
    const formData = new FormData(e.target);

    fetch('{{ route("calendar.store") }}', {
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
            bootstrap.Modal.getInstance(document.getElementById('addEventModal')).hide();
            e.target.reset();
            loadCalendarData();
            loadDayStats(currentDate);
        } else {
            alert('Error: ' + (data.message || 'Gagal menambahkan aktivitas'));
        }
    });
}

function handleExport() {
    // Implementation for export
    alert('Fitur export akan segera tersedia');
}

function handleReschedule() {
    // Implementation for reschedule
    alert('Fitur reschedule akan segera tersedia');
}

function loadDayStats(date) {
    fetch(`{{ route('calendar.agenda', '') }}/${date}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatsDisplay(data.stats);
            }
        });
}

function updateStatsDisplay(stats) {
    // Update day stats
    document.getElementById('dayStats').innerHTML = `
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-chalkboard-teacher text-danger"></i>
                Jadwal kuliah
            </span>
            <span class="stats-item-value text-danger">${stats.class_count || 0}</span>
        </div>
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-tasks text-warning"></i>
                Tugas
            </span>
            <span class="stats-item-value text-warning">${stats.task_count || 0}</span>
        </div>
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-book-reader text-success"></i>
                Sesi belajar
            </span>
            <span class="stats-item-value text-success">${stats.study_events || 0}</span>
        </div>
    `;

    // Update progress
    const completionRate = Math.round(stats.study_completion_rate || 0);
    const progressColor = completionRate >= 80 ? 'bg-success' : completionRate >= 50 ? 'bg-warning' : 'bg-danger';
    document.getElementById('progressStats').innerHTML = `
        <div class="progress-bar-custom mb-3">
            <div class="progress-bar ${progressColor}" style="width: ${completionRate}%">
                <span class="visually-hidden">${completionRate}%</span>
        </div>
        </div>
        <div class="text-center">
            <h4 class="mb-0 ${completionRate >= 80 ? 'text-success' : completionRate >= 50 ? 'text-warning' : 'text-danger'}">${completionRate}%</h4>
            <small class="text-muted">Tingkat Penyelesaian</small>
        </div>
    `;

    // Update time stats
    const totalHours = (parseFloat(stats.total_study_hours || 0) + parseFloat(stats.class_hours || 0)).toFixed(1);
    document.getElementById('timeStats').innerHTML = `
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-book-reader text-success"></i>
                Belajar
            </span>
            <span class="stats-item-value text-success">${stats.total_study_hours || 0} jam</span>
        </div>
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-chalkboard-teacher text-danger"></i>
                Kuliah
            </span>
            <span class="stats-item-value text-danger">${stats.class_hours || 0} jam</span>
        </div>
        <div class="stats-item">
            <span class="stats-item-label">
                <i class="fas fa-clock text-primary"></i>
                Total
            </span>
            <span class="stats-item-value text-primary">${totalHours} jam</span>
        </div>
    `;
}

function formatTime(date) {
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}

function formatDateTime(date) {
    return date.toLocaleString('id-ID', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatDateTimeLocal(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Complete task from calendar (for deadline events)
function completeTaskFromCalendar(taskId) {
    if (!confirm('Apakah Anda yakin ingin menandai tugas ini sebagai selesai?\n\nStatus tugas akan berubah menjadi "Completed" dan deadline akan hilang dari kalender.')) {
        return;
    }

    fetch(`/tasks/${taskId}/complete`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', 'Berhasil!', data.message || 'Tugas berhasil diselesaikan. Status: Completed');

            // Reload calendar to remove completed deadline events
            setTimeout(() => {
                loadCalendarData();
                loadDayStats(currentDate);

                // Refresh progress page if open
                if (window.location.pathname.includes('/progress')) {
                    window.location.reload();
                } else if (typeof refreshProgressCharts === 'function') {
                    refreshProgressCharts();
                } else {
                    window.dispatchEvent(new CustomEvent('calendarEventCompleted'));
                }
            }, 500);
        } else {
            showToast('error', 'Error', data.message || 'Gagal menyelesaikan tugas');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Error', 'Terjadi kesalahan saat menyelesaikan tugas');
    });
}
</script>
@endpush
