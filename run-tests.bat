@echo off
REM API Test Suite Runner for Windows
REM Run this script to execute all API tests

echo =====================================
echo   Hidaya API Test Suite Runner
echo =====================================
echo.

REM Check if vendor directory exists
if not exist "vendor\" (
    echo [ERROR] Vendor directory not found!
    echo Please run: composer install
    pause
    exit /b 1
)

REM Check if .env file exists
if not exist ".env" (
    echo [WARNING] .env file not found!
    echo Creating .env from .env.example...
    copy .env.example .env
)

echo [1/4] Setting up test environment...
php artisan config:clear
php artisan cache:clear

echo.
echo [2/4] Checking Laravel Passport...
if not exist "storage\oauth-private.key" (
    echo Installing Laravel Passport...
    php artisan passport:install
)

echo.
echo [3/4] Running migrations for test database...
php artisan migrate --env=testing --force

echo.
echo [4/4] Running test suite...
echo.

REM Parse command line arguments
set TEST_FILTER=
set TEST_COVERAGE=
set TEST_PARALLEL=

if "%1"=="--coverage" set TEST_COVERAGE=--coverage
if "%1"=="--parallel" set TEST_PARALLEL=--parallel
if "%1"=="--filter" set TEST_FILTER=--filter=%2

REM Run tests
if defined TEST_FILTER (
    php artisan test %TEST_FILTER% %TEST_COVERAGE% %TEST_PARALLEL%
) else (
    php artisan test %TEST_COVERAGE% %TEST_PARALLEL%
)

echo.
echo =====================================
echo   Test Suite Completed
echo =====================================
echo.

pause
