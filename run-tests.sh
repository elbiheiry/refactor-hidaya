#!/bin/bash
# API Test Suite Runner for Linux/Mac
# Run this script to execute all API tests

echo "====================================="
echo "  Hidaya API Test Suite Runner"
echo "====================================="
echo ""

# Check if vendor directory exists
if [ ! -d "vendor" ]; then
    echo "[ERROR] Vendor directory not found!"
    echo "Please run: composer install"
    exit 1
fi

# Check if .env file exists
if [ ! -f ".env" ]; then
    echo "[WARNING] .env file not found!"
    echo "Creating .env from .env.example..."
    cp .env.example .env
fi

echo "[1/4] Setting up test environment..."
php artisan config:clear
php artisan cache:clear

echo ""
echo "[2/4] Checking Laravel Passport..."
if [ ! -f "storage/oauth-private.key" ]; then
    echo "Installing Laravel Passport..."
    php artisan passport:install
fi

echo ""
echo "[3/4] Running migrations for test database..."
php artisan migrate --env=testing --force

echo ""
echo "[4/4] Running test suite..."
echo ""

# Run tests with optional arguments
php artisan test "$@"

echo ""
echo "====================================="
echo "  Test Suite Completed"
echo "====================================="
echo ""
