import sys
import os

# Change to python-scheduler directory
os.chdir(os.path.join(os.path.dirname(__file__), 'python-scheduler'))

# Add python-scheduler to path
sys.path.insert(0, os.getcwd())

import uvicorn

if __name__ == "__main__":
    uvicorn.run(
        "app.main:app",
        host="0.0.0.0",
        port=8000,
        reload=True,  # Auto-reload during development
        log_level="info"
    )
