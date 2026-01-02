#!/bin/bash

# Radiax Billing System - Setup Script for Linux/Mac
# This script sets up the application for local or VPS deployment

set -e

echo "================================"
echo "Radiax Billing System - Setup"
echo "================================"
echo ""

# Check PHP version
echo "Checking PHP version..."
php -v | head -1
echo ""

# Install Composer dependencies
echo "Installing PHP dependencies..."
composer install --no-interaction
echo ""

# Generate application key if not exists
if ! grep -q "APP_KEY=" .env 2>/dev/null || grep -q "APP_KEY=$" .env 2>/dev/null; then
    echo "Generating application key..."
    php artisan key:generate
fi
echo ""

# Run migrations
echo "Running database migrations..."
php artisan migrate --force
echo ""

# Install Node dependencies
echo "Installing Node.js dependencies..."
npm install
echo ""

# Build frontend assets
echo "Building frontend assets..."
npm run build
echo ""

# Create necessary storage directories
echo "Setting up storage permissions..."
chmod -R 775 storage bootstrap/cache
echo ""

# Run seeders (optional - comment out if not needed)
echo "Running database seeders..."
php artisan db:seed --force
echo ""

echo "================================"
echo "Setup Complete!"
echo "================================"
echo ""
echo "To start the development server, run:"
echo "  php artisan serve"
echo ""
echo "In another terminal, run:"
echo "  npm run dev"
echo ""
