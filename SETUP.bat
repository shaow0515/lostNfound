@echo off
rem Generated educational scaffold. Contributor: ChatGPT; student author to review.
setlocal
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
  echo Open Laragon Terminal, enter this project folder, and run SETUP.bat.
  pause
  exit /b 1
)
if not exist "vendor\autoload.php" (
  call composer install --no-dev --prefer-dist --no-interaction
  if errorlevel 1 exit /b 1
)
php scripts\setup.php
if errorlevel 1 (
  pause
  exit /b 1
)
echo.
echo Next: run START.bat in this terminal.
pause
