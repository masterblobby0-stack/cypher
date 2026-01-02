#!/bin/bash

# Quick deployment script for VPS
# Usage: bash deploy-vps.sh

set -e

echo "================================"
echo "Radiax Billing - VPS Deployment"
echo "================================"
echo ""

VPS_USER="ubuntu"
VPS_IP="13.247.108.230"
APP_PATH="/var/www/cypher"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${YELLOW}This script will deploy to: ${VPS_IP}${NC}"
echo ""
read -p "Continue? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    exit 1
fi

echo ""
echo -e "${YELLOW}Connecting to VPS...${NC}"

# Deploy steps
ssh ${VPS_USER}@${VPS_IP} << 'EOF'
set -e

echo "Updating system..."
sudo apt update && sudo apt upgrade -y

echo "Installing dependencies..."
sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-sqlite3 \
  php8.2-xml php8.2-gd php8.2-curl php8.2-mbstring php8.2-zip \
  nodejs npm composer nginx git

echo "Creating application directory..."
sudo mkdir -p /var/www
cd /var/www

if [ -d "cypher" ]; then
    echo "Updating existing repository..."
    cd cypher
    git pull origin main
else
    echo "Cloning repository..."
    git clone https://github.com/masterblobby0-stack/cypher.git
    cd cypher
fi

echo "Running setup script..."
bash setup.sh

echo "Setting permissions..."
sudo chown -R www-data:www-data /var/www/cypher
sudo chmod -R 755 storage bootstrap/cache

echo "Configuring Nginx..."
# Nginx configuration will be created manually due to complexity

echo -e "\n${GREEN}Deployment Complete!${NC}"
echo "Next steps:"
echo "1. Configure Nginx (see DEPLOYMENT.md)"
echo "2. Setup SSL with Let's Encrypt"
echo "3. Access application at http://13.247.108.230"
EOF

echo ""
echo -e "${GREEN}VPS deployment script completed!${NC}"
