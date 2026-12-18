@echo off
start "" "C:\xampp8\xampp_start.exe"
timeout /t 2 /nobreak >nul
start "" "http://localhost/QueueLess/login.php"