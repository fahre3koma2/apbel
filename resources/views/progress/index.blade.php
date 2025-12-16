@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <!-- Header -->
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Pembelajaran</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Progress Tracking</a></li>
        </ol>
    </div>

    <!-- Period Selector -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i> PROGRESS TRACKING
                    </h4>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('progress.index') }}" id="periodForm">
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="period" id="period_week" value="week"
                                   {{ $period === 'week' ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="btn btn-outline-primary" for="period_week">Minggu Ini</label>

                            <input type="radio" class="btn-check" name="period" id="period_month" value="month"
                                   {{ $period === 'month' ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="btn btn-outline-primary" for="period_month">Bulan Ini</label>

                            <input type="radio" class="btn-check" name="period" id="period_semester" value="semester"
                                   {{ $period === 'semester' ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="btn btn-outline-primary" for="period_semester">Semester</label>

                            <input type="radio" class="btn-check" name="period" id="period_custom" value="custom"
                                   {{ $period === 'custom' ? 'checked' : '' }} onchange="toggleCustomDates()">
                            <label class="btn btn-outline-primary" for="period_custom">Custom</label>
                        </div>

                        <div id="customDateRange" style="display: {{ $period === 'custom' ? 'block' : 'none' }};" class="mt-3">
                            <div class="row">
                                <div class="col-md-5">
                                    <label for="start_date" class="form-label">Tanggal Mulai</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date"
                                           value="{{ $startDate }}" onchange="this.form.submit()">
                                </div>
                                <div class="col-md-5">
                                    <label for="end_date" class="form-label">Tanggal Selesai</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date"
                                           value="{{ $endDate }}" onchange="this.form.submit()">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Utama -->
    <div class="row mb-4">
        <div class="col-12">
            <h5 class="mb-3"><i class="fas fa-chart-bar me-2"></i> STATISTIK UTAMA:</h5>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100 border-primary">
                <div class="card-body text-center">
                    <h6 class="card-title text-muted">Total Jam Belajar</h6>
                    <h2 class="mb-2">{{ $overview['study_hours'] ?? 0 }} jam</h2>
                    @php
                        $targetDiff = ($overview['study_hours'] ?? 0) - ($overview['target_hours'] ?? 0);
                        $targetPercent = ($overview['target_hours'] ?? 0) > 0
                            ? round((($overview['study_hours'] ?? 0) / ($overview['target_hours'] ?? 0) - 1) * 100, 1)
                            : 0;
                    @endphp
                    <small class="text-{{ $targetPercent >= 0 ? 'success' : 'danger' }}">
                        {{ $targetPercent >= 0 ? '+' : '' }}{{ $targetPercent }}% vs target
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100 border-success">
                <div class="card-body text-center">
                    <h6 class="card-title text-muted">Tingkat Penyelesaian Tugas</h6>
                    <h2 class="mb-2">{{ $overview['task_completion_rate'] ?? 0 }}%</h2>
                    <small class="text-muted">
                        ({{ $overview['task_completion'] ?? 0 }}/{{ $overview['total_tasks'] ?? 0 }})
                    </small>
                    <div class="mt-2">
                        <small class="text-success">+5% minggu lalu</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100 border-warning">
                <div class="card-body text-center">
                    <h6 class="card-title text-muted">Rata-rata Skor Fokus</h6>
                    <div class="mb-2">
                        @php
                            $focusScore = $overview['avg_focus_score'] ?? 0;
                            $fullStars = floor($focusScore);
                            $hasHalf = ($focusScore - $fullStars) >= 0.5;
                        @endphp
                        @for($i = 1; $i <= 5; $i++)
                            @if($i <= $fullStars)
                                ⭐
                            @elseif($i == $fullStars + 1 && $hasHalf)
                                ⭐
                            @else
                                ☆
                            @endif
                        @endfor
                    </div>
                    <h4 class="mb-0">{{ number_format($focusScore, 1) }}/5</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100 border-info">
                <div class="card-body text-center">
                    <h6 class="card-title text-muted">Konsistensi Berkelanjutan</h6>
                    <h2 class="mb-2">{{ $currentStreak ?? 0 }} hari</h2>
                    @if($currentStreak >= 7)
                        <span class="badge bg-danger"><i class="fa fa-fire"></i></span>
                    @elseif($currentStreak >= 3)
                        <span class="badge bg-warning"><i class="fa fa-bolt"></i></span>
                    @else
                        <span class="badge bg-secondary"><i class="fa fa-heart"></i></span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> GRAFIK:</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Jam Belajar per Hari ({{ count($studyTrends ?? []) }} hari terakhir):</h6>

                    <!-- Bar Chart -->
                    <div class="mb-4">
                        <canvas id="studyHoursChart" height="80"></canvas>
                    </div>

                    <!-- Target vs Aktual -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Target:</h6>
                                    @php
                                        $dailyTarget = ($overview['target_hours'] ?? 0) / max(1, ($overview['total_days'] ?? 1));
                                        $targetBars = min(20, round($dailyTarget * 2));
                                    @endphp
                                    <div class="text-primary">
                                        {{ str_repeat('█', $targetBars) }}{{ str_repeat('░', 20 - $targetBars) }}
                                    </div>
                                    <small>({{ number_format($dailyTarget, 1) }} jam/hari)</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Aktual:</h6>
                                    @php
                                        $dailyActual = ($overview['study_hours'] ?? 0) / max(1, ($overview['total_days'] ?? 1));
                                        $actualBars = min(20, round($dailyActual * 2));
                                    @endphp
                                    <div class="text-success">
                                        {{ str_repeat('█', $actualBars) }}{{ str_repeat('░', 20 - $actualBars) }}
                                    </div>
                                    <small>({{ number_format($dailyActual, 1) }} jam/hari)</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $gap = $dailyActual - $dailyTarget;
                        $gapPercent = $dailyTarget > 0 ? round(($gap / $dailyTarget) * 100, 1) : 0;
                    @endphp
                    <div class="mt-3 text-center">
                        <h6 class="text-{{ $gap >= 0 ? 'success' : 'danger' }}">
                            <i class="fa fa-arrow-right"></i> Gap: {{ $gap >= 0 ? '+' : '' }}{{ number_format($gap, 1) }} jam/hari ({{ $gapPercent >= 0 ? '+' : '' }}{{ $gapPercent }}%)
                        </h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Per Mata Kuliah -->
    <div class="row mb-4">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0 border-0 flex-wrap d-flex justify-content-between align-items-center">
                    <h4 class="fs-20 mb-0"><i class="fas fa-list me-2"></i> DETAIL PER MATA KULIAH:</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @forelse($courseProgress ?? [] as $index => $course)
                            <div class="col-xl-3 col-lg-4 col-md-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body text-center">
                                        <!-- Course Icon -->
                                        <div class="mb-3">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="71" height="71" viewBox="0 0 71 71">
                                                <g transform="translate(-457 -443)">
                                                    <rect width="71" height="71" rx="12" transform="translate(457 443)" fill="#c5c5c5"/>
                                                    <g transform="translate(457 443)">
                                                        <rect data-name="placeholder" width="71" height="71" rx="12" fill="{{ $course['color'] ?? '#007bff' }}"/>
                                                        <circle data-name="Ellipse 12" cx="18" cy="18" r="18" transform="translate(15 20)" fill="#fff"/>
                                                        <circle data-name="Ellipse 11" cx="11" cy="11" r="11" transform="translate(36 15)" fill="#ffe70c" style="mix-blend-mode: multiply;isolation: isolate"/>
                                                    </g>
                                                </g>
                                            </svg>
                                        </div>

                                        <!-- Course Name -->
                                        <h5 class="mb-1 fw-bold">{{ $course['course_name'] ?? 'N/A' }}</h5>

                                        <!-- Course Code Badge -->
                                        <span class="badge mb-3 d-block" style="background-color: {{ $course['color'] ?? '#007bff' }}; color: white;">
                                            {{ $course['course_code'] ?? '' }}
                                        </span>

                                        <!-- Course Details -->
                                        <div class="text-center small text-muted">
                                            <span class="d-block mb-1">
                                                <i class="fas fa-clock me-2"></i>{{ $course['study_hours'] ?? 0 }} jam belajar
                                            </span>
                                            <span class="d-block mb-1">
                                                <i class="fas fa-tasks me-2"></i>Tugas: {{ $course['completed_tasks'] ?? 0 }}/{{ $course['total_tasks'] ?? 0 }} ({{ $course['completion_rate'] ?? 0 }}%)
                                            </span>
                                            <span class="d-flex align-items-center justify-content-center">
                                                <i class="fas fa-star me-2"></i>
                                                <span class="me-1">{{ number_format($course['avg_focus_score'] ?? 0, 1) }}/5</span>
                                                @php
                                                    $courseFocus = $course['avg_focus_score'] ?? 0;
                                                    $courseFullStars = floor($courseFocus);
                                                @endphp
                                                @for($i = 1; $i <= 5; $i++)
                                                    @if($i <= $courseFullStars)
                                                        <i class="fa fa-star"></i>
                                                    @else
                                                        <i class="fa fa-star-o"></i>
                                                    @endif
                                                @endfor
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted text-center py-4">Belum ada data mata kuliah</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pencapaian & Badges -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-trophy me-2"></i> PENCAPAIAN & BADGES:</h5>
                </div>
                <div class="card-body">
                    @forelse($achievements ?? [] as $achievement)
                        <div class="card mb-3 border-{{ $achievement['level'] === 'legendary' ? 'danger' : ($achievement['level'] === 'epic' ? 'warning' : 'info') }}">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="me-3" style="font-size: 2rem;">
                                        {{ $achievement['icon'] ?? '🏅' }}
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">
                                            {{ $achievement['name'] ?? 'Achievement' }}
                                            @if($achievement['level'] === 'legendary')
                                                <span class="badge bg-danger">Legendaris</span>
                                            @elseif($achievement['level'] === 'epic')
                                                <span class="badge bg-warning">Epik</span>
                                            @else
                                                <span class="badge bg-info">Langka</span>
                                            @endif
                                        </h6>
                                        <p class="mb-0 text-muted">{{ $achievement['description'] ?? '' }}</p>
                                        @if(isset($achievement['unlocked_at']))
                                            <small class="text-muted">Dibuka: {{ $achievement['unlocked_at'] }}</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center">Belum ada pencapaian. Mulai belajar untuk mendapatkan badge pertama!</p>
                    @endforelse

                    @if(isset($recommendations) && count($recommendations) > 0)
                        <hr class="my-4">
                        <h6 class="mb-3"><i class="fa fa-lock"></i> Badge Berikutnya:</h6>
                        @foreach($recommendations as $rec)
                            @if(isset($rec['type']) && $rec['type'] === 'consistency')
                                <div class="alert alert-info mb-0">
                                    <strong>Prajurit Akhir Pekan:</strong> Belajar di akhir pekan untuk mendapatkan badge ini!
                                </div>
                                @break
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
function toggleCustomDates() {
    const customRange = document.getElementById('customDateRange');
    const periodCustom = document.getElementById('period_custom');
    if (periodCustom.checked) {
        customRange.style.display = 'block';
    } else {
        customRange.style.display = 'none';
    }
}

// Study Hours Chart
const studyTrendsData = @json($studyTrends ?? []);
const ctx = document.getElementById('studyHoursChart').getContext('2d');

const labels = studyTrendsData.map(item => item.label || item.day_name || '');
const values = studyTrendsData.map(item => item.value || 0);

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Jam Belajar',
            data: values,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Jam'
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Hari'
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Listen for calendar event completion to refresh charts
window.addEventListener('calendarEventCompleted', function() {
    // Reload page to refresh all charts and stats
    setTimeout(() => {
        window.location.reload();
    }, 500);
});
</script>
@endpush

