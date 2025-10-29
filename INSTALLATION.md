# BlurtFeed Installation Guide

## Requirements

- PHP 8.2 or higher
- PostgreSQL 14 or higher
- Web server (Apache/Nginx)
- PHP extensions: PDO, pdo_pgsql, gd or imagick (for image processing)

## Installation Steps

### 1. Clone or Download

Download the BlurtFeed files to your web server's document root or a subdirectory.

```bash
git clone <repository-url> blurtfeed
cd blurtfeed
```

### 2. Set Permissions

Make sure the web server can write to the uploads directory:

```bash
chmod 755 public/uploads
```

### 3. Configure Web Server

#### Apache

The included `.htaccess` file in the `public` directory should handle URL rewriting automatically. Make sure `mod_rewrite` is enabled:

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

Set your document root to the `public` directory, or create a virtual host:

```apache
<VirtualHost *:80>
    ServerName blurtfeed.local
    DocumentRoot /path/to/blurtfeed/public

    <Directory /path/to/blurtfeed/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### Nginx

For Nginx, add this configuration:

```nginx
server {
    listen 80;
    server_name blurtfeed.local;
    root /path/to/blurtfeed/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

### 4. Create Database

Create a PostgreSQL database for BlurtFeed:

```bash
sudo -u postgres psql
```

```sql
CREATE DATABASE blurtfeed;
CREATE USER blurtfeed_user WITH PASSWORD 'your_secure_password';
GRANT ALL PRIVILEGES ON DATABASE blurtfeed TO blurtfeed_user;
\q
```

### 5. Run Installation Wizard

Open your browser and navigate to:

```
http://your-domain.com/install.php
```

Follow the installation wizard steps:

1. **Welcome** - Click "Begin Installation"
2. **Database Configuration** - Enter your PostgreSQL credentials
3. **Database Setup** - Tables will be created automatically
4. **Admin Account** - Create your administrator account
5. **Site Configuration** - Configure site name and email settings
6. **Complete** - Installation finished!

### 6. Verify Email (Important!)

Check your email for the verification link. Click it to verify your admin account and enable full access.

**Note:** If email sending is not configured, the verification link will be displayed on the completion page.

### 7. Security Hardening (Production)

For production environments:

1. **Enable HTTPS**: Uncomment the HTTPS redirect in `public/.htaccess`
2. **Set secure headers**: Already configured in `.htaccess`
3. **Restrict file permissions**:
   ```bash
   chmod 644 config.php
   chmod 755 public/uploads
   ```
4. **Configure firewall**: Only allow HTTP/HTTPS traffic
5. **Regular backups**: Backup database and uploads directory regularly

## Post-Installation

### Email Configuration

If PHP's `mail()` function doesn't work, you can configure SMTP in `config.php`:

```php
'smtp_host' => 'smtp.example.com',
'smtp_port' => 587,
'smtp_username' => 'your_email@example.com',
'smtp_password' => 'your_password',
```

### Creating Additional Admins

Only existing admins can promote users to admin status through the admin panel.

### Customizing Appearance

Edit `public/style.css` to customize colors, fonts, and layout. The CSS uses CSS variables for easy theming.

### Backup

Regular backups are essential:

```bash
# Database backup
pg_dump blurtfeed > blurtfeed_backup_$(date +%Y%m%d).sql

# Uploads backup
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/uploads/
```

## Troubleshooting

### Database Connection Fails

- Verify PostgreSQL is running: `sudo systemctl status postgresql`
- Check credentials in `config.php`
- Ensure PostgreSQL allows connections from your web server

### Images Not Uploading

- Check upload directory permissions: `chmod 755 public/uploads`
- Verify PHP `upload_max_filesize` and `post_max_size` in `php.ini`
- Check PHP GD or Imagick extension is installed: `php -m | grep -i gd`

### 404 Errors on All Pages

- Apache: Enable `mod_rewrite` and check `.htaccess` is being read
- Nginx: Verify configuration and restart: `sudo systemctl restart nginx`

### Blank Page / White Screen

- Check PHP error logs: `tail -f /var/log/php-fpm/error.log`
- Enable error display temporarily in `public/index.php`:
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```

## Updating

To update BlurtFeed:

1. Backup your database and uploads
2. Replace all files except `config.php` and `public/uploads/`
3. Run any database migrations if provided
4. Clear browser cache

## Support

For issues, questions, or contributions, please visit the project repository or documentation.

## License

See LICENSE file for details.
