@echo off
REM InvoiceSystem-ServerSideProject - Windows XAMPP Setup Script
REM This script prepares the project for use with XAMPP on Windows

setlocal enabledelayedexpansion

echo ========================================
echo InvoiceSystem-ServerSideProject Windows Setup
echo ========================================
echo.

REM Get the current directory
set PROJECT_DIR=%~dp0
set UPLOADS_DIR=%PROJECT_DIR%uploads
set ASSETS_DIR=%PROJECT_DIR%assets

echo Project Directory: %PROJECT_DIR%
echo Uploads Directory: %UPLOADS_DIR%
echo.

REM Check if directories exist, create if not
if not exist "%UPLOADS_DIR%" (
    echo Creating uploads directory...
    mkdir "%UPLOADS_DIR%"
    echo Created: %UPLOADS_DIR%
) else (
    echo Uploads directory already exists: %UPLOADS_DIR%
)

if not exist "%ASSETS_DIR%" (
    echo Creating assets directory...
    mkdir "%ASSETS_DIR%"
    echo Created: %ASSETS_DIR%
) else (
    echo Assets directory already exists: %ASSETS_DIR%
)

echo.
echo ========================================
echo Directory Setup Complete!
echo ========================================
echo.
echo Next Steps:
echo 1. Start XAMPP Control Panel
echo 2. Click "Start" for Apache and MySQL
echo 3. Open browser and go to:
echo    http://localhost/index.php
echo    (if located in c:\xampp\htdocs)
echo.
echo    OR if using Virtual Host:
echo    http://nexttech-software.local/index.php
echo.
echo Demo Credentials:
echo   Username: admin
echo   Password: admin123
echo.
echo For more information, read Presentation\CONFIG_WINDOWS.md
echo ========================================
echo.
pause

