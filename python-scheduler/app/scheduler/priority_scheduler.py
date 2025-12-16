from datetime import datetime, time, timedelta
from typing import List, Dict, Optional
from app.models import Task, ClassSchedule, Constraints, GeneratedSlot, ActivityType
from .time_utils import parse_time_string, time_to_minutes, minutes_to_time

class PriorityScheduler:
    def __init__(self, constraints: Constraints):
        self.constraints = constraints
        self.scheduled_slots = []

    def calculate_task_priority(self, task: Task, current_date: datetime) -> float:
        """Calculate priority score for a task (0.1 to 1.0)"""
        deadline = datetime.strptime(task.deadline, "%Y-%m-%d %H:%M:%S")
        days_to_deadline = (deadline - current_date).days

        # Base priority based on deadline proximity
        if days_to_deadline <= 1:
            base_priority = 0.95  # Very high
        elif days_to_deadline <= 3:
            base_priority = 0.85  # High
        elif days_to_deadline <= 7:
            base_priority = 0.70  # Medium
        else:
            base_priority = 0.50  # Low

        # Adjust by user-assigned priority
        if task.priority == "high":
            base_priority += 0.15
        elif task.priority == "low":
            base_priority -= 0.10

        # Adjust by estimated hours (longer tasks get slightly higher priority)
        if task.estimated_hours > 4:
            base_priority += 0.05

        # Clamp between 0.1 and 1.0
        return max(0.1, min(base_priority, 1.0))

    def find_available_slots(self, date: datetime,
                            class_schedules: List[ClassSchedule]) -> List[Dict]:
        """Find available time slots for a given day"""
        available_slots = []

        # Define day boundaries (default: 06:00 to 23:00)
        day_start = time(6, 0, 0)
        day_end = time(23, 0, 0)

        # Use preferred time range if specified
        if self.constraints.preferred_time_range:
            day_start = parse_time_string(self.constraints.preferred_time_range.start)
            day_end = parse_time_string(self.constraints.preferred_time_range.end)

        # Convert class schedules to busy slots
        busy_slots = []
        for cs in class_schedules:
            if cs.day_of_week == date.weekday() + 1:  # weekday() is 0=Monday
                busy_start = parse_time_string(cs.start_time)
                busy_end = parse_time_string(cs.end_time)
                busy_slots.append((busy_start, busy_end))

        # Sort busy slots by start time
        busy_slots.sort(key=lambda x: time_to_minutes(x[0]))

        # Find gaps between busy slots
        current_time = day_start

        for busy_start, busy_end in busy_slots:
            if time_to_minutes(current_time) < time_to_minutes(busy_start):
                # Found an available slot
                gap_minutes = time_to_minutes(busy_start) - time_to_minutes(current_time)
                if gap_minutes >= 30:  # Minimum slot duration
                    available_slots.append({
                        "start": current_time,
                        "end": busy_start,
                        "duration_minutes": gap_minutes
                    })
            # Update current_time to after the busy slot
            busy_end_minutes = time_to_minutes(busy_end)
            current_time_minutes = time_to_minutes(current_time)
            if busy_end_minutes > current_time_minutes:
                current_time = busy_end

        # Check after last busy slot (or entire day if no busy slots)
        current_time_minutes = time_to_minutes(current_time)
        day_end_minutes = time_to_minutes(day_end)
        if current_time_minutes < day_end_minutes:
            gap_minutes = day_end_minutes - current_time_minutes
            if gap_minutes >= 30:
                available_slots.append({
                    "start": current_time,
                    "end": day_end,
                    "duration_minutes": gap_minutes
                })

        return available_slots

    def schedule_day(self, date: datetime,
                    tasks: List[Task],
                    class_schedules: List[ClassSchedule]) -> List[GeneratedSlot]:
        """Generate schedule for a single day"""
        day_slots = []

        # Filter tasks that are not yet past deadline
        valid_tasks = []
        for task in tasks:
            deadline = datetime.strptime(task.deadline, "%Y-%m-%d %H:%M:%S")
            if deadline >= date.replace(hour=0, minute=0, second=0):
                valid_tasks.append(task)

        if not valid_tasks:
            return day_slots  # No valid tasks for this day

        # Calculate priorities for all valid tasks
        task_priorities = []
        for task in valid_tasks:
            priority = self.calculate_task_priority(task, date)
            task_priorities.append({
                "task": task,
                "priority": priority,
                "hours_needed": task.estimated_hours
            })

        # Sort by priority (highest first)
        task_priorities.sort(key=lambda x: x["priority"], reverse=True)

        # Get available slots for this day
        available_slots = self.find_available_slots(date, class_schedules)

        if not available_slots:
            return day_slots  # No available slots for this day

        # Track study hours for the day
        study_hours_today = 0

        # Assign tasks to slots
        for tp in task_priorities:
            if study_hours_today >= self.constraints.max_study_hours_per_day:
                break  # Reached daily limit

            task = tp["task"]
            hours_needed = tp["hours_needed"]

            # Convert hours to minutes
            minutes_needed = int(hours_needed * 60)

            # Find slot(s) that can accommodate this task
            for slot in available_slots[:]:  # Copy for iteration
                slot_minutes = slot["duration_minutes"]

                # Skip if slot too small
                if slot_minutes < 30:
                    continue

                # Calculate how many minutes we can use from this slot
                # (respect max session hours)
                max_session_minutes = int(self.constraints.max_session_hours * 60)
                usable_minutes = min(slot_minutes, minutes_needed, max_session_minutes)

                if usable_minutes >= 30:  # Minimum study session
                    # Create study slot
                    start_datetime = datetime.combine(date, slot["start"])
                    end_datetime = start_datetime + timedelta(minutes=usable_minutes)

                    day_slots.append(GeneratedSlot(
                        date=date.strftime("%Y-%m-%d"),
                        start_time=start_datetime.strftime("%Y-%m-%d %H:%M:%S"),
                        end_time=end_datetime.strftime("%Y-%m-%d %H:%M:%S"),
                        activity_type=ActivityType.TASK,
                        title=task.title,
                        course_id=task.course_id,
                        task_id=task.id,
                        priority_score=tp["priority"]
                    ))

                    # Update counters
                    study_hours_today += usable_minutes / 60
                    minutes_needed -= usable_minutes

                    # Update slot duration
                    slot["duration_minutes"] -= usable_minutes
                    slot["start"] = minutes_to_time(
                        time_to_minutes(slot["start"]) + usable_minutes
                    )

                    # Add break if needed
                    if slot["duration_minutes"] >= self.constraints.min_break_minutes:
                        break_start = datetime.combine(date, slot["start"])
                        break_end = break_start + timedelta(
                            minutes=self.constraints.min_break_minutes
                        )

                        day_slots.append(GeneratedSlot(
                            date=date.strftime("%Y-%m-%d"),
                            start_time=break_start.strftime("%Y-%m-%d %H:%M:%S"),
                            end_time=break_end.strftime("%Y-%m-%d %H:%M:%S"),
                            activity_type=ActivityType.BREAK,
                            title="Istirahat",
                            notes=f"Break {self.constraints.min_break_minutes} menit"
                        ))

                        # Update slot after break
                        slot["duration_minutes"] -= self.constraints.min_break_minutes
                        slot["start"] = minutes_to_time(
                            time_to_minutes(slot["start"]) + self.constraints.min_break_minutes
                        )

                    if minutes_needed <= 0:
                        break  # Task fully scheduled

            # Remove exhausted slots
            available_slots = [s for s in available_slots if s["duration_minutes"] >= 30]

        return day_slots

    def generate_schedule(self, request_data: Dict) -> List[GeneratedSlot]:
        """Main scheduling function"""
        all_slots = []
        start_date = datetime.strptime(request_data["start_date"], "%Y-%m-%d")

        # Determine end date
        if request_data["period"] == "daily":
            end_date = start_date
        elif request_data["period"] == "weekly":
            end_date = start_date + timedelta(days=6)
        else:
            end_date = datetime.strptime(request_data["end_date"], "%Y-%m-%d")

        # Extract data
        tasks = [Task(**t) for t in request_data["data"].get("tasks", [])]
        class_schedules = [
            ClassSchedule(**cs)
            for cs in request_data["data"].get("class_schedules", [])
        ]

        # Schedule each day
        current_date = start_date
        while current_date <= end_date:
            # Skip weekend if not included
            if not self.constraints.include_weekend and current_date.weekday() >= 5:
                current_date += timedelta(days=1)
                continue

            day_slots = self.schedule_day(current_date, tasks, class_schedules)
            all_slots.extend(day_slots)

            current_date += timedelta(days=1)

        return all_slots
