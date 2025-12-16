from fastapi import FastAPI, HTTPException, status
from fastapi.middleware.cors import CORSMiddleware
from datetime import datetime
import logging
from typing import Dict

from app.models import ScheduleRequest, ScheduleResponse, GeneratedSlot
from app.scheduler.priority_scheduler import PriorityScheduler

# Setup logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Initialize FastAPI app
app = FastAPI(
    title="Study Schedule AI API",
    description="Intelligent scheduling engine for study planner",
    version="1.0.0"
)

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # In production, restrict to your Laravel domain
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# In-memory storage for request history (for demo only)
request_history = {}

@app.get("/")
async def root():
    """Root endpoint"""
    return {
        "message": "Study Schedule AI API",
        "status": "running",
        "endpoints": {
            "health": "/health",
            "generate": "/generate (POST)",
            "history": "/history/{request_id}"
        }
    }

@app.get("/health")
async def health_check():
    """Health check endpoint"""
    return {
        "status": "healthy",
        "timestamp": datetime.now().isoformat(),
        "service": "study-scheduler"
    }

@app.post("/generate")
async def generate_schedule(request: ScheduleRequest):
    """Main endpoint to generate study schedule"""
    try:
        logger.info(f"Received schedule request: {request.request_id}")
        logger.info(f"User ID: {request.user_id}")
        logger.info(f"Period: {request.period}")
        logger.info(f"Start date: {request.start_date}, End date: {request.end_date}")

        # Convert request to dict for scheduler
        request_dict = request.dict()

        # Log data summary
        tasks_count = len(request_dict.get("data", {}).get("tasks", []))
        class_schedules_count = len(request_dict.get("data", {}).get("class_schedules", []))
        logger.info(f"Tasks count: {tasks_count}, Class schedules count: {class_schedules_count}")

        if tasks_count > 0:
            logger.info(f"Sample task: {request_dict['data']['tasks'][0]}")

        # Log constraints
        logger.info(f"Constraints: include_weekend={request.constraints.include_weekend}, "
                   f"max_study_hours_per_day={request.constraints.max_study_hours_per_day}, "
                   f"max_session_hours={request.constraints.max_session_hours}")

        # Initialize scheduler
        scheduler = PriorityScheduler(request.constraints)

        # Generate schedule
        generated_slots = scheduler.generate_schedule(request_dict)
        logger.info(f"Generated {len(generated_slots)} slots")

        # Calculate metrics
        metrics = {
            "total_slots": len(generated_slots),
            "study_hours": sum(
                (datetime.strptime(s.end_time, "%Y-%m-%d %H:%M:%S") -
                 datetime.strptime(s.start_time, "%Y-%m-%d %H:%M:%S")).seconds / 3600
                for s in generated_slots if s.activity_type in ["task", "study"]
            ),
            "tasks_scheduled": len([s for s in generated_slots if s.task_id]),
            "computation_time": "0.5s"  # Would be calculated with time measurement
        }

        # Store in history
        request_history[request.request_id] = {
            "request": request_dict,
            "response": generated_slots,
            "timestamp": datetime.now().isoformat()
        }

        # Generate schedule_id (use request_id as schedule_id)
        schedule_id = f"schedule_{request.request_id}"

        # Create response object
        response = ScheduleResponse(
            success=True,
            request_id=request.request_id,
            schedule_id=schedule_id,
            user_id=request.user_id,
            period=request.period,
            generated_slots=generated_slots,
            metrics=metrics,
            message="Schedule generated successfully"
        )

        # Return as dict with 'slots' alias for Laravel compatibility
        return response.dict()

    except Exception as e:
        logger.error(f"Error generating schedule: {str(e)}")
        schedule_id = f"schedule_{request.request_id}"
        response = ScheduleResponse(
            success=False,
            request_id=request.request_id,
            schedule_id=schedule_id,
            user_id=request.user_id,
            period=request.period,
            generated_slots=[],
            error=f"Error: {str(e)}",
            message="Failed to generate schedule"
        )
        # Return as dict with 'slots' alias for Laravel compatibility
        return response.dict()

@app.get("/history/{request_id}")
async def get_request_history(request_id: str):
    """Get history of a specific request"""
    if request_id not in request_history:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Request ID not found"
        )

    return request_history[request_id]

@app.get("/requests")
async def list_requests(limit: int = 10):
    """List recent requests"""
    items = list(request_history.items())[-limit:]
    return {
        "total": len(request_history),
        "requests": [
            {
                "request_id": req_id,
                "timestamp": data["timestamp"],
                "user_id": data["request"]["user_id"]
            }
            for req_id, data in items
        ]
    }
