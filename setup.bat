@echo off
REM Radiax Billing System - Setup Script for Windows
REM This script sets up the application for local or VPS deployment

echo ================================
echo Radiax Billing System - Setup
echo ================================
echo.

REM Check PHP version
echo Checking PHP version...
php -v | findstr /R "PHP"
echo.

REM Install Composer dependencies
echo Installing PHP dependencies...
call composer install --no-interaction
if errorlevel 1 goto error
echo.

REM Generate application key
echo Checking application key...
findstr /M "APP_KEY=$" .env >nul 2>&1
if errorlevel 1 goto skipkey
    echo Generating application key...
    php artisan key:generate
    if errorlevel 1 goto error
:skipkey
echo.

REM Run migrations
echo Running database migrations...
php artisan migrate --force
if errorlevel 1 goto error
echo.

REM Install Node dependencies
echo Installing Node.js dependencies...
call npm install
if errorlevel 1 goto error
echo.

REM Build frontend assets
echo Building frontend assets...
call npm run build
if errorlevel 1 goto error
echo.

REM Create necessary storage directories
echo Setting up storage permissions...
echo (Storage directories already exist on Windows)
echo.

REM Run seeders
echo Running database seeders...
php artisan db:seed --force
if errorlevel 1 goto error
echo.

echo ================================
echo Setup Complete!
echo ================================
echo.
echo To start the development server, run:
echo   php artisan serve
echo.
echo In another terminal, run:
echo   npm run dev
echo.
goto end

:error
echo.
echo Error occurred during setup!
echo Please check the error messages above.
exit /b 1

:end
