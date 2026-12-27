@echo off
REM Start XAMPP Services Script
REM Run this file as Administrator

echo ========================================
echo XAMPP Service Startup
echo ========================================

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo.
    echo ERROR: Please run this script as Administrator!
    echo Right-click the file and select "Run as administrator"
    pause
    exit /b 1
)

echo.
echo Starting Apache Web Server...
cd /d C:\xampp\apache\bin
httpd.exe -k start
if %errorLevel% equ 0 (
    echo ✓ Apache started successfully
) else (
    echo ✗ Apache failed to start
)

echo.
echo Starting MySQL Database Server...
cd /d C:\xampp\mysql\bin
mysqld.exe --skip-grant-tables
if %errorLevel% equ 0 (
    echo ✓ MySQL started successfully
) else (
    echo ✗ MySQL failed to start
)

echo.
echo ========================================
echo Services starting in background...
echo Waiting 3 seconds for services to initialize...
echo ========================================
timeout /t 3 /nobreak

echo.
echo Open your browser and navigate to:
echo   http://localhost/Food%%20Delivery/index.php
echo.
echo Press any key to exit...
pause
