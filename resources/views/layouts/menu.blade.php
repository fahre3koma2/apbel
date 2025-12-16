<li>
    <a href="{{ route('dashboard') }}" aria-expanded="false">
        <i class="flaticon-025-dashboard"></i>
        <span class="nav-text">Dashboard</span>
    </a>
</li>


<li><a class="has-arrow " href="javascript:void()" aria-expanded="false">
    <i class="flaticon-043-menu"></i>
    <span class="nav-text">Master Data</span>
</a>
<ul aria-expanded="false">
    <li><a href="{{ route('courses.index') }}">Course</a></li>
    <li><a href="{{ route('schedules.index') }}">Schedule</a></li>
    <li><a href="{{ route('tasks.index') }}">Task</a></li>
</ul>
</li>

<li><a class="has-arrow " href="javascript:void()" aria-expanded="false">
    <i class="flaticon-043-menu"></i>
    <span class="nav-text">Pembelajaran</span>
</a>
<ul aria-expanded="false">
    <li><a href="{{ route('study_preference.index') }}">Preferensi Belajar</a></li>
    <li><a href="{{ route('schedules.generate') }}"> Generate Jadwal</a></li>
    <li><a href="{{ route('calendar.index') }}">Calendar</a></li>
    <li><a href="{{ route('progress.index') }}">Progress</a></li>

</ul>
</li>



