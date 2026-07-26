# InvoiceSystem-ServerSideProject - Windows XAMPP Setup

## Project Configuration for Windows

### Project Information
- **Original Name**: project 2
- **Current Name**: InvoiceSystem-ServerSideProject
- **Current Path**: `C:\Users\user\Documents\Projects\Codex\InvoiceSystem-ServerSideProject`
- **Server**: XAMPP (PHP + MySQL)
- **OS**: Windows

### Directory Structure
```
C:\Users\user\Documents\Projects\Codex\InvoiceSystem-ServerSideProject/
├── index.php              (Main invoicing system)
├── index.html             (Backup static version)
├── manager.html           (Manager dashboard)
├── login.html             (Manager login)
├── shop.html              (Shop interface)
├── styles.css             (Main styling)
├── store.css              (Shop styling)
├── assets/                (SVG marks and logos)
├── uploads/               (Generated invoices and watermarks)
├── skills/                (Additional resources)
└── CONFIG_WINDOWS.md      (This file)
```

### How to Access the Project

#### Option 1: Direct File Access
```
file:///C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject/index.html
```

#### Option 2: Via XAMPP Virtual Host (Recommended)

1. **Add Virtual Host to XAMPP** (`c:\xampp\apache\conf\extra\httpd-vhosts.conf`):
```apache
<VirtualHost *:80>
    ServerName nexttech-software.local
    ServerAlias nexttech-software
    DocumentRoot "C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject"
    
    <Directory "C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

2. **Add to Windows hosts file** (`C:\Windows\System32\drivers\etc\hosts`):
```
127.0.0.1       nexttech-software.local
127.0.0.1       nexttech-software
```

3. **Restart Apache** in XAMPP Control Panel

4. **Access via browser**:
```
http://nexttech-software.local/index.php
http://localhost:80/.../ (if using DocumentRoot)
```

### Required Directories
- `uploads/` - Must be writable (755 permissions)
- `assets/` - Contains SVG resources

### PHP Version Requirements
- PHP 8.0+
- GD Library (for image processing)
- Session support enabled
- File upload support enabled

### Features
- Invoice management system
- Project tracking
- Image watermarking with background removal
- WhatsApp integration for invoices
- Manager dashboard
- Customer portal
- Arabic language support

### Demo Credentials
- **Manager Username**: admin
- **Manager Password**: admin123

### Data Storage
- Uses PHP `$_SESSION` for persistent data
- LocalStorage for browser-side data
- File uploads saved to `uploads/` directory

### Browser Support
- Modern browsers with ES6 support
- LocalStorage support required
- File API support required
- Camera access for watermark capture (optional)

### Important Notes
- Data is session-based, not database-backed (no MySQL needed)
- All file paths are relative and Windows-compatible
- Image processing requires PHP GD library
- No database migration needed from Mac version

### Troubleshooting

**If you see "uploads" permission errors:**
```
Right-click uploads folder → Properties → Security → Edit
Select Users → Full Control → Apply
```

**If PHP doesn't process:**
- Ensure Apache is running in XAMPP
- Check if index.php is being called (not index.html)
- Verify PHP is installed: `php -v` in terminal

**If images aren't processing:**
- Check if GD library is enabled in `php.ini`
- Look for `extension=gd` line (should not be commented)


