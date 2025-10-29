# BlurtFeed Quick Start Guide

Get BlurtFeed up and running in 5 minutes!

## Prerequisites

- PHP 8.2+ with extensions: pdo, pdo_pgsql, gd
- PostgreSQL 14+
- Apache or Nginx web server

## Quick Install

### 1. Database Setup

```bash
# Create database
sudo -u postgres createdb blurtfeed
sudo -u postgres createuser blurtfeed_user
sudo -u postgres psql -c "ALTER USER blurtfeed_user WITH PASSWORD 'yourpassword';"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE blurtfeed TO blurtfeed_user;"
```

### 2. Web Server Setup

**Apache (with mod_php)**
```bash
# Point document root to public/
sudo nano /etc/apache2/sites-available/blurtfeed.conf
```

```apache
<VirtualHost *:80>
    ServerName blurtfeed.local
    DocumentRoot /var/www/blurtfeed/public

    <Directory /var/www/blurtfeed/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

```bash
sudo a2enmod rewrite
sudo a2ensite blurtfeed
sudo systemctl reload apache2
```

**Nginx (with PHP-FPM)**
```bash
sudo nano /etc/nginx/sites-available/blurtfeed
```

```nginx
server {
    listen 80;
    server_name blurtfeed.local;
    root /var/www/blurtfeed/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/blurtfeed /etc/nginx/sites-enabled/
sudo systemctl reload nginx
```

### 3. File Permissions

```bash
cd /var/www/blurtfeed
chmod 755 public/uploads
chown -R www-data:www-data public/uploads  # or nginx:nginx
```

### 4. Run Installation Wizard

Open your browser:
```
http://blurtfeed.local/install.php
```

Follow the wizard:
1. Click "Begin Installation"
2. Enter database credentials
3. Wait for tables to be created
4. Create your admin account
5. Configure site settings
6. Done!

### 5. Verify Email & Start Using

Check your email for the verification link, click it, and you're ready to start posting!

## Development Setup (Local)

For local development, you can use PHP's built-in server:

```bash
cd blurtfeed/public
php -S localhost:8000
```

Then visit: `http://localhost:8000/install.php`

**Note:** Built-in server doesn't support .htaccess, so use full URLs like `/index.php?...`

## Default Credentials

After installation, you'll have created your own admin account. No default credentials exist.

## What's Next?

- Start creating blurts (admin only)
- Invite users to reply to your posts
- Check notifications
- Customize styles in `public/style.css`
- Configure email in `config.php`

## Troubleshooting

**Can't connect to database?**
```bash
# Check PostgreSQL is running
sudo systemctl status postgresql

# Test connection
psql -U blurtfeed_user -h localhost -d blurtfeed
```

**Images not uploading?**
```bash
# Check permissions
ls -la public/uploads
chmod 755 public/uploads

# Check PHP settings
php -i | grep upload_max_filesize
php -i | grep post_max_size
```

**Getting 404 errors?**
```bash
# Apache: Check mod_rewrite
apache2ctl -M | grep rewrite

# Nginx: Check configuration syntax
nginx -t
```

## Need Help?

See [INSTALLATION.md](INSTALLATION.md) for detailed instructions or [IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md) for technical details.

---

**Ready to Blurt!** 🎉
