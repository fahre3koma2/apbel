from pydantic import BaseModel, Field
from typing import List, Optional, Dict
from datetime import date, time, datetime
from enum import Enum

# Enums
class PeriodType(str, Enum):
    DAILY = "daily"
    WEEKLY = "weekly"
    CUSTOM = "custom"

class PriorityType(str, Enum):
    LOW = "low"
    MEDIUM = "medium"
    HIGH = "high"

class ActivityType(str, Enum):
    STUDY = "study"
    TASK = "task"
    BREAK = "break"
    CLASS = "class"

# Models
class Course(BaseModel):
    id: str  # UUID string from Laravel
    name: str
    code: str
    color: Optional[str] = "#3B82F6"
    credit: Optional[int] = 3

class ClassSchedule(BaseModel):
    id: str  # UUID string from Laravel
    course_id: str  # UUID string from Laravel
    day_of_week: int = Field(ge=1, le=7)  # 1-7
    start_time: str  # "HH:MM:SS"
    end_time: str
    room: Optional[str] = None

class Task(BaseModel):
    id: str  # UUID string from Laravel
    course_id: Optional[str] = None  # UUID string from Laravel
    title: str
    description: Optional[str] = None
    deadline: str  # "YYYY-MM-DD HH:MM:SS"
    estimated_hours: float = Field(gt=0)
    priority: PriorityType = PriorityType.MEDIUM
    status: str = "pending"

class ExistingSchedule(BaseModel):
    date: str  # "YYYY-MM-DD"
    start_time: str  # "YYYY-MM-DD HH:MM:SS"
    end_time: str
    activity_type: ActivityType

class TimeRange(BaseModel):
    start: str  # "HH:MM:SS"
    end: str

class Constraints(BaseModel):
    include_weekend: bool = False
    max_study_hours_per_day: float = Field(default=4.5, ge=1, le=10)
    min_break_minutes: int = Field(default=15, ge=5, le=60)
    max_session_hours: float = Field(default=2.0, ge=0.5, le=4)
    preferred_time_range: Optional[TimeRange] = None

class ScheduleRequest(BaseModel):
    request_id: str
    user_id: str  # UUID string from Laravel
    period: PeriodType = PeriodType.WEEKLY
    start_date: str  # "YYYY-MM-DD"
    end_date: Optional[str] = None  # "YYYY-MM-DD"
    constraints: Constraints
    data: Dict[str, List]

class GeneratedSlot(BaseModel):
    date: str  # "YYYY-MM-DD"
    start_time: str  # "YYYY-MM-DD HH:MM:SS"
    end_time: str
    activity_type: ActivityType
    title: str
    course_id: Optional[str] = None  # UUID string from Laravel
    task_id: Optional[str] = None  # UUID string from Laravel
    priority_score: Optional[float] = None
    notes: Optional[str] = None

class ScheduleResponse(BaseModel):
    success: bool
    request_id: str
    schedule_id: str  # Schedule ID for Laravel
    user_id: str  # UUID string from Laravel
    period: str
    generated_slots: List[GeneratedSlot]
    metrics: Optional[Dict] = None
    message: Optional[str] = None
    error: Optional[str] = None

    def dict(self, **kwargs):
        """Override dict() to include 'slots' alias for Laravel compatibility"""
        # Use model_dump if available (Pydantic v2), otherwise use dict (Pydantic v1)
        if hasattr(super(), 'model_dump'):
            # Pydantic v2: use model_dump with mode='python' to convert nested models
            data = super().model_dump(mode='python', **kwargs)
        else:
            # Pydantic v1: use dict() which automatically converts nested models
            data = super().dict(**kwargs)
        # Add 'slots' alias for Laravel compatibility
        data['slots'] = data['generated_slots']
        return data
