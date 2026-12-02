@echo off
rem Generated educational scaffold. Contributor: ChatGPT; student author to review.
setlocal
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
  echo Run this file from Laragon Terminal.
  pause
  exit /b 1
)
if not exist "config\local.php" (
  echo Run SETUP.bat first.
  pause
  exit /b 1
)
echo Open http://127.0.0.1:8000 in your browser.
echo Keep this terminal open. Press Ctrl+C to stop.
php -d upload_max_filesize=3M -d post_max_size=4M -S 127.0.0.1:8000 -t public public/router.php
