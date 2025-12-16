@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Dashboard</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <!-- Header -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <h2 class="mb-1">🏠 DASHBOARD - Selamat Datang, {{ Auth::user()->name }}!</h2>
                    <p class="text-muted mb-0">Hari ini: {{ ($today ?? now())->translatedFormat('l, d F Y') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-12">
            <h5 class="mb-3"><i class="fas fa-chart-line"></i> QUICK STATS:</h5>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h6 class="card-title">Today's Focus</h6>
                    <div class="display-6 mb-2">
                        @for($i = 1; $i <= 5; $i++)
                            @if($i <= floor($quickStats['today_focus_score']))
                                ⭐
                            @elseif($i - $quickStats['today_focus_score'] < 1)
                                ☆
                            @else
                                ☆
                            @endif
                        @endfor
                    </div>
                    <p class="mb-0"><strong>{{ $quickStats['today_focus_score'] }}</strong></p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h6 class="card-title">Study Streak</h6>
                    <div class="display-6 mb-2">{{ $quickStats['study_streak'] }} days</div>
                    <p class="mb-0"><i class="fas fa-fire"></i></p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h6 class="card-title">Weekly Target</h6>
                    <p class="mb-2"><strong>{{ $quickStats['weekly_progress'] }}/{{ $quickStats['weekly_target'] }} jam</strong></p>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar"
                             style="width: {{ $quickStats['weekly_progress_percent'] }}%">
                            {{ round($quickStats['weekly_progress_percent']) }}%
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h6 class="card-title">Tasks Due Soon</h6>
                    <div class="display-6 mb-2">{{ $quickStats['tasks_due_soon'] }}</div>
                    <p class="mb-0 text-muted">tasks < 3 days</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Today's Schedule -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">📅 TODAY'S SCHEDULE:</h4>
                </div>
                <div class="card-body">
                    @if(count($todaySchedule['events']) > 0)
                        <div class="timeline-schedule">
                            @foreach($todaySchedule['events'] as $event)
                                <div class="schedule-item mb-3 p-3 border-start border-4"
                                     style="border-color: {{ $event['color'] }};">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="fw-bold mb-1">
                                                {{ $event['start_time']->format('H:i') }} - {{ $event['end_time']->format('H:i') }}
                                                @if($event['type'] === 'class')
                                                    🔴 {{ $event['title'] }}
                                                @elseif($event['type'] === 'task')
                                                    🟡 {{ $event['title'] }}
                                                    @if(isset($event['priority']))
                                                        <span class="badge bg-{{ $event['priority'] === 'high' ? 'danger' : ($event['priority'] === 'medium' ? 'warning' : 'secondary') }}">
                                                            {{ strtoupper($event['priority']) }}
                                                        </span>
                                                    @endif
                                                @elseif($event['type'] === 'study')
                                                    🟢 {{ $event['title'] }}
                                                @elseif($event['type'] === 'break')
                                                    🔵 {{ $event['title'] }}
                                                @endif
                                            </div>
                                            @if(isset($event['room']))
                                                <small class="text-muted">📍 {{ $event['room'] }}</small>
                                            @endif
                                        </div>
                                        @if($event['is_completed'])
                                            <span class="badge bg-success">✓ Selesai</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>Progress hari ini:</strong>
                                <div class="progress mt-2" style="width: 200px; height: 20px;">
                                    <div class="progress-bar" role="progressbar"
                                         style="width: {{ $todaySchedule['progress_percent'] }}%">
                                        {{ round($todaySchedule['progress_percent']) }}%
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-primary" onclick="window.location.href='{{ route('calendar.index') }}?view=day&date={{ ($today ?? now())->format('Y-m-d') }}'">
                                <i class="fas fa-play me-2"></i> Lanjutkan sesi berikutnya
                            </button>
                        </div>
                    @else
                        <p class="text-muted text-center py-4">Tidak ada jadwal untuk hari ini. <a href="{{ route('schedules.generate') }}">Generate jadwal sekarang?</a></p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Upcoming Deadlines -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-clock"></i> UPCOMING DEADLINES:</h4>
                </div>
                <div class="card-body">
                    @if(count($upcomingDeadlines) > 0)
                        @foreach($upcomingDeadlines as $index => $deadline)
                            <div class="mb-4 {{ $index < count($upcomingDeadlines) - 1 ? 'border-bottom pb-3' : '' }}">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong>{{ $index + 1 }}. {{ $deadline['urgency_icon'] }} {{ $deadline['urgency_text'] }}</strong>
                                        <div class="text-muted small">
                                            ({{ $deadline['deadline']->translatedFormat('d M') }})
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <strong>• {{ $deadline['title'] }}</strong>
                                </div>
                                <div class="small text-muted mb-1">
                                    • Prioritas: <span class="text-{{ $deadline['priority'] === 'high' ? 'danger' : ($deadline['priority'] === 'medium' ? 'warning' : 'secondary') }}">
                                        {{ strtoupper($deadline['priority']) }}
                                    </span>
                                </div>
                                <div class="small text-muted">
                                    • Estimasi: {{ $deadline['remaining_hours'] }} jam tersisa
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-muted text-center py-4">
                            <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                            Tidak ada deadline mendatang
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Quick Actions & AI Recommendations -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-bolt"></i> QUICK ACTIONS:</h4>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2 mb-4">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
                            <i class="fas fa-plus me-2"></i> Tambah Tugas Cepat
                        </button>
                        <a href="{{ route('schedules.generate') }}" class="btn btn-outline-primary">
                            <i class="fas fa-sync me-2"></i> Generate untuk Besok
                        </a>
                        <a href="{{ route('progress.index') }}" class="btn btn-outline-info">
                            <i class="fas fa-chart-line me-2"></i> Lihat Progress Minggu Ini
                        </a>
                        <a href="{{ route('study_preference.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-cog me-2"></i> Edit Preferensi
                        </a>
                    </div>

                    <hr>

                    <h6 class="mb-3"><i class="fas fa-robot"></i> AI RECOMMENDATIONS:</h6>
                    @if(count($recommendations) > 0)
                        <ul class="list-unstyled">
                            @foreach($recommendations as $recommendation)
                                <li class="mb-2">
                                    <i class="fas fa-lightbulb text-warning me-2"></i>
                                    "{{ $recommendation }}"
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted small">Tidak ada rekomendasi saat ini. Tetap konsisten!</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Weekly Overview Heatmap -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-chart-line"></i> WEEKLY OVERVIEW (Heatmap):</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="text-center">S</th>
                                    <th class="text-center">S</th>
                                    <th class="text-center">R</th>
                                    <th class="text-center">K</th>
                                    <th class="text-center">J</th>
                                    <th class="text-center">S</th>
                                    <th class="text-center">M</th>
                                </tr>
                                <tr>
                                    <th></th>
                                    <th class="text-center small">1</th>
                                    <th class="text-center small">2</th>
                                    <th class="text-center small">3</th>
                                    <th class="text-center small">4</th>
                                    <th class="text-center small">5</th>
                                    <th class="text-center small">6</th>
                                    <th class="text-center small">7</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($heatmapData as $week)
                                    <tr>
                                        <td class="small">W{{ $week['week_number'] }}</td>
                                        @foreach($week['days'] as $day)
                                            <td class="text-center">
                                                @if($day['level'] === 'high')
                                                    <span class="badge bg-success">██</span>
                                                @elseif($day['level'] === 'medium')
                                                    <span class="badge bg-warning">░</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            <strong>Legenda:</strong>
                            <span class="badge bg-success">██</span> = >4 jam,
                            <span class="badge bg-warning">░</span> = 2-4 jam,
                            <span class="text-muted">-</span> = <2 jam
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Motivational Quote -->
    <div class="row">
        <div class="col-12">
            <div class="card bg-light">
                <div class="card-body text-center">
                    <blockquote class="blockquote mb-0">
                        <p class="mb-2">"{{ $quote['text'] }}"</p>
                        <footer class="blockquote-footer">
                            <cite title="Source Title">{{ $quote['author'] }}</cite>
                        </footer>
                    </blockquote>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Task Modal -->
<div class="modal fade" id="quickTaskModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Tugas Cepat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('tasks.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="quickTaskTitle" class="form-label">Judul Tugas</label>
                        <input type="text" class="form-control" id="quickTaskTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="quickTaskDeadline" class="form-label">Deadline</label>
                        <input type="date" class="form-control" id="quickTaskDeadline" name="deadline" required>
                    </div>
                    <div class="mb-3">
                        <label for="quickTaskPriority" class="form-label">Prioritas</label>
                        <select class="form-control" id="quickTaskPriority" name="priority">
                            <option value="low">Rendah</option>
                            <option value="medium" selected>Sedang</option>
                            <option value="high">Tinggi</option>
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
@endsection

@push('styles')
<style>
.schedule-item {
    background: #f9fafb;
    border-radius: 4px;
}

.timeline-schedule {
    max-height: 400px;
    overflow-y: auto;
}
</style>
@endpush

