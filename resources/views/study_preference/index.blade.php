@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="row page-titles">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><a href="javascript:void(0)">Pembelajaran</a></li>
            <li class="breadcrumb-item"><a href="javascript:void(0)">Preferensi Belajar</a></li>
        </ol>
    </div>
    <!-- row -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fa fa-book"></i> Preferensi Belajar</h4>
                </div>
                <div class="card-body">
                    <form id="preferenceForm">
                        @csrf

                        <!-- Target Belajar -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-target"></i> Target Belajar:</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="daily_target_hours" class="form-label">Target Harian: <span id="daily_target_display">4.0</span> jam</label>
                                    <input type="range" class="form-range" id="daily_target_hours" name="daily_target_hours"
                                           min="0" max="12" step="0.5" value="{{ $preference && $preference->preferred_study_hours_per_day ? $preference->preferred_study_hours_per_day : 4.0 }}"
                                           oninput="updateDailyTarget(this.value)">
                                    <div class="d-flex justify-content-between">
                                        <small>0 jam</small>
                                        <small>12 jam</small>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="weekly_target_hours" class="form-label">Target Mingguan: <span id="weekly_target_display">20.0</span> jam</label>
                                    <input type="range" class="form-range" id="weekly_target_hours" name="weekly_target_hours"
                                           min="0" max="84" step="0.5" value="{{ $preference && isset($preference->additional_settings['weekly_target_hours']) ? $preference->additional_settings['weekly_target_hours'] : 20.0 }}"
                                           oninput="updateWeeklyTarget(this.value)">
                                    <div class="d-flex justify-content-between">
                                        <small>0 jam</small>
                                        <small>84 jam</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Waktu Belajar Favorit -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-clock"></i> Waktu Belajar Favorit:</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="preferred_start_time" class="form-label">Mulai:</label>
                                    <div class="input-group">
                                        <input type="time" class="form-control" id="preferred_start_time" name="preferred_start_time"
                                               value="{{ $preference && $preference->preferred_start_time ? $preference->preferred_start_time : '19:00' }}" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustTime('start', -1)">◀</button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustTime('start', 1)">▶</button>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="preferred_end_time" class="form-label">Selesai:</label>
                                    <div class="input-group">
                                        <input type="time" class="form-control" id="preferred_end_time" name="preferred_end_time"
                                               value="{{ $preference && $preference->preferred_end_time ? $preference->preferred_end_time : '22:00' }}" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustTime('end', -1)">◀</button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustTime('end', 1)">▶</button>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="form-text">(Saya lebih suka belajar malam hari)</div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Durasi Sesi -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-clock"></i> Durasi Sesi:</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="session_duration_minutes" class="form-label">Per Sesi: <span id="session_duration_display">90</span> menit (<span id="session_hours_display">1.5</span> jam)</label>
                                    <input type="range" class="form-range" id="session_duration_minutes" name="session_duration_minutes"
                                           min="15" max="240" step="15" value="{{ $preference && isset($preference->additional_settings['session_duration_minutes']) ? $preference->additional_settings['session_duration_minutes'] : 90 }}"
                                           oninput="updateSessionDuration(this.value)">
                                    <div class="d-flex justify-content-between">
                                        <small>15 menit</small>
                                        <small>240 menit</small>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="break_duration_minutes" class="form-label">Istirahat Antar Sesi: <span id="break_duration_display">15</span> menit</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="break_duration_minutes" name="break_duration_minutes"
                                               min="5" max="120" step="5" value="{{ $preference && $preference->break_duration_minutes ? $preference->break_duration_minutes : 15 }}" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustBreak(-5)">◀</button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustBreak(5)">▶</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Batasan -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-ban"></i> Batasan:</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="max_study_hours_per_day" class="form-label">Maksimal Belajar per Hari: <span id="max_study_display">6.0</span> jam</label>
                                    <input type="range" class="form-range" id="max_study_hours_per_day" name="max_study_hours_per_day"
                                           min="0" max="12" step="0.5" value="{{ $preference && $preference->max_study_session_hours ? $preference->max_study_session_hours : 6.0 }}"
                                           oninput="updateMaxStudy(this.value)">
                                    <div class="d-flex justify-content-between">
                                        <small>0 jam</small>
                                        <small>12 jam</small>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="min_break_minutes" class="form-label">Minimal Istirahat: <span id="min_break_display">10</span> menit</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="min_break_minutes" name="min_break_minutes"
                                               min="5" max="120" step="5" value="{{ $preference && isset($preference->additional_settings['min_break_minutes']) ? $preference->additional_settings['min_break_minutes'] : 10 }}" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustMinBreak(-5)">◀</button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="adjustMinBreak(5)">▶</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Hari Aktif Belajar -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-calendar"></i> Hari Aktif Belajar:</h5>
                            <div class="row mb-3">
                                @php
                                    $allDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                                    $daysOff = [];
                                    if ($preference && $preference->days_off) {
                                        $daysOff = json_decode($preference->days_off, true);
                                        $daysOff = is_array($daysOff) ? $daysOff : [];
                                    }
                                    $selectedDays = array_diff($allDays, $daysOff);
                                    if (empty($selectedDays)) {
                                        $selectedDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
                                    }
                                @endphp
                                @foreach($allDays as $day)
                                    <div class="col-md-3 col-sm-4 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="active_days[]"
                                                   value="{{ $day }}" id="day_{{ $loop->index }}"
                                                   {{ in_array($day, $selectedDays) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="day_{{ $loop->index }}">
                                                {{ $day }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_weekend" id="include_weekend"
                                           {{ ($preference && isset($preference->additional_settings['include_weekend']) && $preference->additional_settings['include_weekend']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="include_weekend">
                                        Include Weekend
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Metode Prioritas -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-star"></i> Metode Prioritas:</h5>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="priority_method" id="priority_deadline"
                                       value="deadline" {{ ($preference && isset($preference->additional_settings['priority_method']) && $preference->additional_settings['priority_method'] == 'deadline') ? 'checked' : '' }}>
                                <label class="form-check-label" for="priority_deadline">
                                    Berdasarkan Deadline (urgensi)
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="priority_method" id="priority_difficulty"
                                       value="difficulty" {{ ($preference && isset($preference->additional_settings['priority_method']) && $preference->additional_settings['priority_method'] == 'difficulty') ? 'checked' : '' }}>
                                <label class="form-check-label" for="priority_difficulty">
                                    Berdasarkan Kesulitan (estimasi jam)
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="priority_method" id="priority_mixed"
                                       value="mixed" {{ (!$preference || ($preference->additional_settings['priority_method'] ?? 'mixed') == 'mixed') ? 'checked' : '' }}>
                                <label class="form-check-label" for="priority_mixed">
                                    Campuran (recommended)
                                </label>
                            </div>
                        </div>

                        <hr>

                        <!-- Fitur Cerdas -->
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="fa fa-robot"></i> Fitur Cerdas:</h5>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="auto_adjust" id="auto_adjust"
                                       {{ (!$preference || (isset($preference->additional_settings['auto_adjust']) && $preference->additional_settings['auto_adjust'])) ? 'checked' : '' }}>
                                <label class="form-check-label" for="auto_adjust">
                                    Auto-adjust jadwal jika ada perubahan
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="notification_reminder" id="notification_reminder"
                                       {{ (!$preference || (isset($preference->additional_settings['notification_reminder']) && $preference->additional_settings['notification_reminder'])) ? 'checked' : '' }}>
                                <label class="form-check-label" for="notification_reminder">
                                    Notifikasi reminder
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="skip_holidays" id="skip_holidays"
                                       {{ ($preference && isset($preference->additional_settings['skip_holidays']) && $preference->additional_settings['skip_holidays']) ? 'checked' : '' }}>
                                <label class="form-check-label" for="skip_holidays">
                                    Skip hari libur nasional
                                </label>
                            </div>
                        </div>

                        <hr>

                        <!-- Submit Button -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> SIMPAN PREFERENSI
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Initialize display values
    document.addEventListener('DOMContentLoaded', function() {
        updateDailyTarget(document.getElementById('daily_target_hours').value);
        updateWeeklyTarget(document.getElementById('weekly_target_hours').value);
        updateSessionDuration(document.getElementById('session_duration_minutes').value);
        updateMaxStudy(document.getElementById('max_study_hours_per_day').value);
    });

    function updateDailyTarget(value) {
        document.getElementById('daily_target_display').textContent = parseFloat(value).toFixed(1);
    }

    function updateWeeklyTarget(value) {
        document.getElementById('weekly_target_display').textContent = parseFloat(value).toFixed(1);
    }

    function updateSessionDuration(value) {
        const minutes = parseInt(value);
        const hours = (minutes / 60).toFixed(1);
        document.getElementById('session_duration_display').textContent = minutes;
        document.getElementById('session_hours_display').textContent = hours;
    }

    function updateMaxStudy(value) {
        document.getElementById('max_study_display').textContent = parseFloat(value).toFixed(1);
    }

    function adjustTime(type, minutes) {
        const input = document.getElementById('preferred_' + type + '_time');
        const time = input.value.split(':');
        let hours = parseInt(time[0]);
        let mins = parseInt(time[1]);

        mins += minutes;
        if (mins < 0) {
            mins += 60;
            hours--;
        } else if (mins >= 60) {
            mins -= 60;
            hours++;
        }

        if (hours < 0) hours = 23;
        if (hours > 23) hours = 0;

        input.value = String(hours).padStart(2, '0') + ':' + String(mins).padStart(2, '0');
    }

    function adjustBreak(change) {
        const input = document.getElementById('break_duration_minutes');
        let value = parseInt(input.value) + change;
        if (value < 5) value = 5;
        if (value > 120) value = 120;
        input.value = value;
        document.getElementById('break_duration_display').textContent = value;
    }

    function adjustMinBreak(change) {
        const input = document.getElementById('min_break_minutes');
        let value = parseInt(input.value) + change;
        if (value < 5) value = 5;
        if (value > 120) value = 120;
        input.value = value;
        document.getElementById('min_break_display').textContent = value;
    }

    // Update break display on input change
    document.getElementById('break_duration_minutes').addEventListener('input', function() {
        document.getElementById('break_duration_display').textContent = this.value;
    });

    document.getElementById('min_break_minutes').addEventListener('input', function() {
        document.getElementById('min_break_display').textContent = this.value;
    });

    // Handle form submit
    document.getElementById('preferenceForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        fetch('{{ route("study_preference.store") }}', {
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
            alert('Terjadi kesalahan saat menyimpan preferensi');
        });
    });
</script>
@endpush

