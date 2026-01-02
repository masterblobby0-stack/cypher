# Radiax Billing System - Deployment Guide

## Quick Start for Local Development

### Windows
```bash
setup.bat
php artisan serve
# In another terminal:
npm run dev
```

### Linux/Mac
```bash
bash setup.sh
php artisan serve
# In another terminal:
npm run dev
```

Access the application at `http://localhost:8000`

---

## VPS Deployment (13.247.108.230)

### Prerequisites
- Ubuntu 20.04+ or similar Linux distribution
- SSH access to the VPS
- Root or sudo privileges

### Installation Steps

#### 1. Connect to VPS
```bash
ssh -i your-key.pem ubuntu@13.247.108.230
```

#### 2. Update System
```bash
sudo apt update && sudo apt upgrade -y
```

#### 3. Install Required Packages
```bash
sudo apt install -y \
  php8.2 php8.2-fpm php8.2-mysql php8.2-sqlite3 php8.2-xml \
  php8.2-gd php8.2-curl php8.2-mbstring php8.2-zip \
  nodejs npm composer nginx git
```

#### 4. Clone Repository
```bash
cd /var/www
git clone https://github.com/masterblobby0-stack/cypher.git
cd cypher
```

#### 5. Run Setup Script
```bash
bash setup.sh
```

#### 6. Configure Nginx
Create `/etc/nginx/sites-available/cypher`:

```nginx
server {
    listen 80;
    server_name 13.247.108.230;
    root /var/www/cypher/public;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    index index.php index.html index.htm;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

#### 7. Enable Nginx Site
```bash
sudo ln -s /etc/nginx/sites-available/cypher /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

#### 8. Set Proper Permissions
```bash
sudo chown -R www-data:www-data /var/www/cypher
sudo chmod -R 755 /var/www/cypher/storage /var/www/cypher/bootstrap/cache
```

#### 9. Configure UFW Firewall
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

#### 10. Setup SSL with Let's Encrypt (Optional but Recommended)
```bash
sudo apt install certbot python3-certbot-nginx -y
sudo certbot certonly --nginx -d 13.247.108.230
```

### Access Application
Navigate to: `http://13.247.108.230`

---

## Docker Deployment

### Using Docker Compose
```bash
docker-compose up -d
```

Application will be available at `http://localhost:8000`

Vite dev server at `http://localhost:5173`

---

## Environment Variables

Key environment variables for VPS:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://13.247.108.230
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
```

---

## Maintenance Commands

### Database
```bash
php artisan migrate          # Run migrations
php artisan db:seed         # Seed database
php artisan migrate:fresh   # Reset database
php artisan tinker          # Interactive shell
```

### Cache
```bash
php artisan cache:clear
php artisan config:cache
php artisan route:cache
```

### Logs
```bash
tail -f storage/logs/laravel.log
```

### Queue (if enabled)
```bash
php artisan queue:work
php artisan queue:failed
```

---

## Troubleshooting

### Permission Denied
```bash
sudo chown -R www-data:www-data /var/www/cypher
chmod -R 755 storage bootstrap/cache
```

### Database Locked (SQLite)
```bash
php artisan cache:clear
php artisan config:clear
```

### Assets Not Loading
```bash
npm run build
php artisan config:cache
sudo systemctl restart nginx
```

### PHP-FPM Issues
```bash
sudo systemctl restart php8.2-fpm
sudo systemctl status php8.2-fpm
```

---

## Monitoring

### Check Application Status
```bash
curl http://13.247.108.230/health
```

### View Logs
```bash
tail -f storage/logs/laravel.log
```

### Monitor Resources
```bash
htop
```

---

## Backup Strategy

### Database Backup
```bash
php artisan backup:run
```

### File Backup
```bash
tar -czf backup-$(date +%Y%m%d).tar.gz /var/www/cypher
```

---

For more information, visit: https://laravel.com/docs
