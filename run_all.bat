@echo off
echo ==========================================
echo STARTING FACE RECOGNITION PROJECT
echo ==========================================

echo [1/3] Starting AI Microservice on Port 8001...
start "AI_Service" cmd /k "cd ai_service && .\venv\Scripts\python main.py"

echo [2/3] Starting Laravel Server on http://127.0.0.1:8002...
start "Laravel_Server" cmd /k "php artisan serve --port=8002"

echo [3/3] Starting Laravel Queue Worker...
start "Queue_Worker" cmd /k "php artisan queue:work"

echo ==========================================
echo EVERYTHING IS STARTING!
echo Please wait a few seconds for models to load.
echo ==========================================
pause
