@echo off
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
  echo PHP CLI was not found. Install PHP and add php.exe to PATH.
  pause
  exit /b 1
)
php -S 127.0.0.1:8000 -t public
