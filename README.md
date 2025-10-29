# BlurtFeed

A modern, lightweight microblogging platform built with pure PHP and PostgreSQL.

![BlurtFeed](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat&logo=php)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-14+-316192?style=flat&logo=postgresql)
![License](https://img.shields.io/badge/license-MIT-green)

## Features

- 🚀 **Zero Dependencies** - Pure PHP, no frameworks or libraries
- 👥 **Guest-Friendly** - Post without registration, verify later
- 🔐 **Secure** - CSRF protection, rate limiting, input sanitization
- 📱 **Responsive** - Mobile-first design with dark mode
- ⚡ **Real-time** - Server-Sent Events for live updates
- 🎨 **Themable** - CSS variables for easy customization
- 📝 **Rich Content** - Markdown-style formatting, hashtags, mentions
- 🖼️ **Media Support** - Image uploads with automatic resizing
- ✏️ **Edit Window** - 15-minute edit window with history tracking
- 🔔 **Notifications** - In-app and email notifications
- 👤 **User System** - Email verification, device tokens, magic links

## Quick Start

### Requirements

- PHP 8.2 or higher
- PostgreSQL 14 or higher
- Web server (Apache/Nginx)
- PHP extensions: PDO, pdo_pgsql, gd

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url> blurtfeed
   cd blurtfeed
   ```

2. **Create database**
   ```bash
   sudo -u postgres createdb blurtfeed
   sudo -u postgres createuser blurtfeed_user
   sudo -u postgres psql -c "ALTER USER blurtfeed_user WITH PASSWORD 'yourpassword';"
   sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE blurtfeed TO blurtfeed_user;"
   ```

3. **Configure web server**
   - Point document root to `public/` directory
   - Enable URL rewriting (see [QUICKSTART.md](QUICKSTART.md))

4. **Set permissions**
   ```bash
   chmod 755 public/uploads
   chown -R www-data:www-data public/uploads
   ```

5. **Run installation wizard**
   - Navigate to `http://your-domain.com/install.php`
   - Follow the step-by-step wizard
   - Create your admin account
   - Done!

For detailed instructions, see [INSTALLATION.md](INSTALLATION.md) or [QUICKSTART.md](QUICKSTART.md).

## Architecture

BlurtFeed follows a clean, modular architecture:

```
blurtfeed/
├── public/              # Web-accessible files
│   ├── index.php        # Main entry point
│   ├── install.php      # Installation wizard
│   ├── style.css        # Styles
│   ├── app.js           # Client-side JS
│   └── uploads/         # Media storage
├── src/
│   ├── core/            # Core framework
│   ├── models/          # Data models
│   ├── components/      # UI components
│   └── handlers/        # Request handlers
├── schema.sql           # Database schema
└── config.php           # Configuration (generated)
```

### Key Technologies

- **Backend**: PHP 8.2+ with native PDO
- **Database**: PostgreSQL with array columns, constraints, indexes
- **Frontend**: Vanilla JavaScript, no frameworks
- **Styling**: CSS3 with custom properties (variables)
- **Real-time**: Server-Sent Events (SSE)

## Core Concepts

### Users & Authentication

- **Guests**: Can post immediately with name/email
- **Verified Users**: Email verification unlocks verified badge
- **Admins**: Can create blurts, pin posts, manage content
- **Device Tokens**: Long-lived (10 years) authentication
- **Magic Links**: Passwordless login for verified users

### Content Types

- **Blurts**: Main posts (admin-only) with rich content
- **Replies**: Responses to blurts, support threading
- **Reactions**: Heart reactions on any content
- **Private Messages**: Direct messages to admins

### Content Features

- Markdown-style formatting (bold, italic, code)
- Automatic URL linking
- Hashtags (#topic) with indexing
- Mentions (@username) with notifications
- Image uploads (up to 4 per post)
- Edit window (15 minutes) with history
- Pin/unpin posts (admin)

## Security

BlurtFeed includes comprehensive security measures:

- ✅ CSRF protection on all forms
- ✅ SQL injection prevention (prepared statements)
- ✅ XSS prevention (output escaping)
- ✅ Rate limiting (posts, replies, logins)
- ✅ File upload validation
- ✅ Secure password-free authentication
- ✅ HTTP security headers
- ✅ Input validation and sanitization

## Configuration

After installation, customize `config.php`:

```php
return [
    'database' => [
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'blurtfeed',
        'username' => 'user',
        'password' => 'pass'
    ],
    'site_name' => 'BlurtFeed',
    'email_from' => 'noreply@example.com',
    // ... more options
];
```

## Customization

### Styling

Edit `public/style.css` to customize appearance. All colors use CSS variables:

```css
:root {
  --color-accent: #007bff;
  --color-bg-primary: #ffffff;
  /* ... */
}
```

Dark mode is automatic via `prefers-color-scheme`.

### Functionality

The modular architecture makes it easy to:

- Add new content types (extend models)
- Create custom components
- Add API endpoints
- Implement new features

## Documentation

- **[QUICKSTART.md](QUICKSTART.md)** - Get started in 5 minutes
- **[INSTALLATION.md](INSTALLATION.md)** - Detailed installation guide
- **[IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md)** - Technical overview
- **[DESIGN_SPEC.md](DESIGN_SPEC.md)** - Original comprehensive design

## Browser Support

- Chrome/Edge (latest)
- Firefox (latest)
- Safari (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

Server-Sent Events fallback to polling on older browsers.

## Performance

BlurtFeed is optimized for performance:

- Indexed database queries
- Image resizing and compression
- CSS and JS compression (via .htaccess)
- Efficient PostgreSQL queries
- Minimal HTTP requests

## Roadmap

Potential future enhancements:

- [ ] Drafts and scheduled posts
- [ ] Polls in posts
- [ ] Multi-admin roles/permissions
- [ ] REST/GraphQL API
- [ ] User-selectable themes
- [ ] Localization (i18n)
- [ ] Two-factor authentication
- [ ] ActivityPub federation
- [ ] Bookmarks
- [ ] User blocking/muting
- [ ] GDPR data export

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## Testing

Before deploying:

1. Test all user flows (guest, verified, admin)
2. Test security (SQL injection, XSS, CSRF)
3. Test on multiple browsers/devices
4. Load test with concurrent users
5. Verify backup/restore procedures

## Backup & Maintenance

Regular backups are essential:

```bash
# Database backup
pg_dump blurtfeed > backup_$(date +%Y%m%d).sql

# Media backup
tar -czf uploads_$(date +%Y%m%d).tar.gz public/uploads/
```

## License

MIT License - see LICENSE file for details

## Support

For issues, questions, or contributions:

- Open an issue on GitHub
- Check existing documentation
- Review the implementation summary

## Credits

Built with ❤️ using pure PHP and PostgreSQL.

---

**Ready to start blurting?** Run the installation wizard and join the conversation! 🎉
