# InvoiceSystem-ServerSideProject - Windows XAMPP Edition ✓

> **Status:** Successfully migrated from Mac to Windows  
> **Configuration:** Complete and ready to use  
> **Last Updated:** 2026-05-27

## 📋 Overview

You've successfully migrated **InvoiceSystem-ServerSideProject** (originally "project 2") from your Mac to Windows. This project is an **invoice and project management system** with image processing capabilities.

**Good news:** The project is already Windows-compatible! Only setup and configuration files were needed.

---

## 🚀 Quick Start (Choose One)

### ⚡ Fastest Way (2 minutes)

1. **Prepare directories:**
   - Double-click: `setup-windows.bat`

2. **Start XAMPP:**
   - Open `C:\xampp\xampp-control.exe`
   - Click **Start** for Apache

3. **Copy project to XAMPP:**
   - Copy this entire folder to: `C:\xampp\htdocs\`

4. **Access:**
   ```
   http://localhost/InvoiceSystem-ServerSideProject/
   ```

5. **Login:**
   - Username: `admin`
   - Password: `admin123`

### 🔧 Complete Setup (5 minutes)

Follow these guides in order:

1. **QUICK_START.md** - Overview and immediate access
2. **CONFIG_WINDOWS.md** - Detailed configuration options
3. **XAMPP_VIRTUALHOST_SETUP.md** - Virtual host setup (optional)

### ✅ Verify Everything Works

If image processing is unavailable, enable the GD extension in `C:\xampp\php\php.ini`.

---

## 📁 What's Inside

### Core Project Files (Unchanged)
- `index.php` - Main invoicing system
- `manager.html` - Manager dashboard
- `login.html` - Manager login page
- `shop.html` - Shop interface
- `*.js` - JavaScript functionality
- `*.css` - Styling

### New Configuration Files
| File | Purpose |
|------|---------|
| `.htaccess` | Apache routing configuration |
| `CONFIG_WINDOWS.md` | Comprehensive setup guide |
| `XAMPP_VIRTUALHOST_SETUP.md` | Virtual host instructions |
| `QUICK_START.md` | 5-min quick start (EN + AR) |
| `setup-windows.bat` | Directory setup script |
| `setup-windows.ps1` | PowerShell setup script |

### Auto-Created Directories
- `uploads/` - Generated invoices and watermarks
- `assets/` - Logo files (mark.svg)
- `skills/` - Additional resources

---

## 🎯 Key Features

✓ **Invoice Management** - Create and manage invoices  
✓ **Project Tracking** - Track multiple projects per company  
✓ **Image Processing** - Watermarks, logo uploads, background removal  
✓ **WhatsApp Integration** - Send invoices via WhatsApp  
✓ **Manager Dashboard** - Full inventory and sales management  
✓ **Customer Portal** - Customer order and returns tracking  
✓ **Arabic Support** - Full RTL interface  
✓ **Data Persistence** - Sessions + LocalStorage  

---

## 🔐 Demo Account

| Field | Value |
|-------|-------|
| Username | admin |
| Password | admin123 |

---

## 💾 Data Storage

**This project does NOT require MySQL.**

Data is stored via:
- **PHP Sessions** - Server-side temporary storage
- **Browser LocalStorage** - Client-side persistent storage
- **File Uploads** - Images saved to `/uploads/`

This makes it lightweight and perfect for development.

---

## 🛠️ System Requirements

✓ Windows 7 or newer  
✓ XAMPP with Apache + PHP 8.0+  
✓ ~50MB disk space  
✓ Modern web browser  
✓ GD library enabled in PHP  

---

## 🌐 Access Methods

### Method 1: Direct Folder (Easiest)
```
http://localhost/InvoiceSystem-ServerSideProject/
```
(If copied to `C:\xampp\htdocs\`)

### Method 2: Virtual Host (Recommended)
```
http://nexttech-software.local/
```
(Follow `XAMPP_VIRTUALHOST_SETUP.md`)

### Method 3: File URL (No PHP Features)
```
file:///C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject/index.html
```

---

## 📊 Project Structure

```
InvoiceSystem-ServerSideProject/
│
├── 📄 Main Files
│   ├── index.php                 ← Start here (invoice system)
│   ├── manager.html              ← Manager dashboard
│   ├── login.html                ← Manager login
│   ├── shop.html                 ← Shop interface
│   ├── index.html                ← Static backup
│   ├── README.md                 ← Original readme
│   │
│   ├── 🎨 Styling
│   ├── styles.css                ← Main styles
│   ├── store.css                 ← Shop styles
│   ├── bitnami.css               ← Additional styles
│   │
│   ├── ⚙️ Scripts
│   ├── script.js                 ← Main logic
│   ├── manager.js                ← Manager functionality
│   ├── login.js                  ← Login logic
│   ├── customer-login.js         ← Customer login
│   ├── store.js                  ← Shop logic
│   │
│   ├── 📁 Directories
│   ├── uploads/                  ← Generated files
│   ├── assets/                   ← SVG logos
│   ├── skills/                   ← Resources
│   │
│   └── 🔧 Configuration (New)
│       ├── .htaccess             ← Apache config
│       ├── CONFIG_WINDOWS.md     ← Setup guide
│       ├── XAMPP_VIRTUALHOST_SETUP.md
│       ├── QUICK_START.md        ← Quick guide
│       ├── setup-windows.bat     ← Setup script
│       ├── setup-windows.ps1     ← Setup script
│       └── README_WINDOWS.md     ← This file
```

---

## ⚡ First-Time Setup Checklist

- [ ] Run `setup-windows.bat` to create directories
- [ ] Start Apache in XAMPP Control Panel
- [ ] Go to `http://localhost/index.php`
- [ ] Click "Manager Dashboard"
- [ ] Login with admin/admin123
- [ ] Start creating invoices!

---

## 🔍 Troubleshooting

### "Access Denied" or "403 Error"
**Solution:** Set folder permissions
```
Right-click folder → Properties → Security → Edit
Select Users → Full Control → Apply
```

### "PHP files show as plain text"
**Solution:** Apache not running or not handling PHP
```
1. Start Apache in XAMPP Control Panel
2. Check: C:\xampp\apache\logs\error.log
3. Restart Apache
```

### "Images won't upload or process"
**Solution:** GD library not enabled
```
1. Edit: C:\xampp\php\php.ini
2. Find: ;extension=gd
3. Remove the semicolon: extension=gd
4. Restart Apache
```

### "Can't access the project"
**Checklist:**
- [ ] Apache is running (green in XAMPP)
- [ ] Project is in correct location
- [ ] Folder permissions are set correctly
- [ ] Browser cache cleared (Ctrl+Shift+Delete)

---

## 📚 Documentation

Read these in order:

1. **QUICK_START.md** - Get it running in 5 minutes
2. **CONFIG_WINDOWS.md** - Detailed configuration guide
3. **XAMPP_VIRTUALHOST_SETUP.md** - Virtual host setup (optional)

---

## 🔒 Security & Production

**⚠️ This setup is for DEVELOPMENT ONLY**

For production use:
- ✓ Set strong passwords
- ✓ Use HTTPS with SSL certificates
- ✓ Implement proper authentication
- ✓ Add database backup strategy
- ✓ Enable security headers
- ✓ Restrict file upload types
- ✓ Use environment variables for sensitive data

---

## ❓ FAQ

**Q: Do I need to install MySQL?**  
A: No. This project doesn't require a database.

**Q: Will my data be saved?**  
A: Yes, as long as the PHP server is running. Data is stored in sessions and browser storage.

**Q: Can I move the project folder?**  
A: Yes. Just copy it to a new location and update XAMPP configuration if needed.

**Q: How do I backup my data?**  
A: Export from the manager dashboard or save browser LocalStorage data.

**Q: Can multiple people use this at once?**  
A: Not simultaneously. The system is designed for single-user sessions.

**Q: What if I lose my data?**  
A: Without database backups, data is lost when sessions end. Consider exporting regularly.

---

## 📞 Need Help?

1. **Read CONFIG_WINDOWS.md** - Detailed troubleshooting
2. **Check Apache logs** - `C:\xampp\apache\logs\error.log`
4. **Clear browser cache** - Ctrl+Shift+Delete
5. **Restart XAMPP** - Stop and Start Apache

---

## 🎉 You're Ready!

Your InvoiceSystem-ServerSideProject is fully configured for Windows XAMPP.

**Next steps:**
1. Read QUICK_START.md for immediate access
2. Start creating invoices and managing projects!

---

## 📝 Notes

- **Project Origin:** Mac version ("project 2")
- **Migration Date:** 2026-05-27
- **OS:** Windows
- **Server:** XAMPP (Apache + PHP)
- **Database:** Not required
- **Status:** ✓ Ready for use

---

**Created with ❤️ for seamless Windows XAMPP integration**

For detailed setup instructions, see **CONFIG_WINDOWS.md** or **QUICK_START.md**

