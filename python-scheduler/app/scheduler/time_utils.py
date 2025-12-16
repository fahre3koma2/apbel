from datetime import datetime, time, timedelta
from typing import Tuple, List

def parse_time_string(time_str: str) -> time:
    """Convert "HH:MM:SS" string to time object"""
    return datetime.strptime(time_str, "%H:%M:%S").time()

def parse_datetime_string(dt_str: str) -> datetime:
    """Convert "YYYY-MM-DD HH:MM:SS" string to datetime object"""
    return datetime.strptime(dt_str, "%Y-%m-%d %H:%M:%S")

def time_to_minutes(t: time) -> int:
    """Convert time object to minutes since midnight"""
    return t.hour * 60 + t.minute

def minutes_to_time(minutes: int) -> time:
    """Convert minutes since midnight to time object"""
    return time(hour=minutes // 60, minute=minutes % 60)

def time_range_to_slots(start_time: time, end_time: time,
                        slot_minutes: int = 30) -> List[Tuple[time, time]]:
    """Split time range into slots"""
    slots = []
    start_minutes = time_to_minutes(start_time)
    end_minutes = time_to_minutes(end_time)

    current = start_minutes
    while current + slot_minutes <= end_minutes:
        slot_start = minutes_to_time(current)
        slot_end = minutes_to_time(current + slot_minutes)
        slots.append((slot_start, slot_end))
        current += slot_minutes

    return slots

def is_time_between(check_time: time, start_time: time, end_time: time) -> bool:
    """Check if time is between start and end"""
    check_minutes = time_to_minutes(check_time)
    start_minutes = time_to_minutes(start_time)
    end_minutes = time_to_minutes(end_time)
    return start_minutes <= check_minutes < end_minutes
