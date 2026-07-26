# 🚀 Quick Start Guide - InvoiceSystem-ServerSideProject on Windows

**اللغة العربية أدناه**

---

## ⚡ Quick Start (5 Minutes)

### Step 1: Prepare Directories
Double-click one of these files to create required folders:

- **Option A (Batch):** `setup-windows.bat`
- **Option B (PowerShell):** Right-click `setup-windows.ps1` → Run with PowerShell

### Step 2: Start XAMPP

1. Open `C:\xampp\xampp-control.exe`
2. Click **Start** for:
   - ✓ Apache
   - ✓ MySQL (optional)

3. Wait until both show "Running" in green

### Step 3: Access the Project

**Option A - Direct Folder (Easiest)**
- Copy the project to: `C:\xampp\htdocs\`
- Open browser: `http://localhost/InvoiceSystem-ServerSideProject/`

**Option B - Virtual Host (Recommended)**
- Follow: `XAMPP_VIRTUALHOST_SETUP.md`
- Open browser: `http://nexttech-software.local/`

**Option C - File URL (No Server)**
- Open: `file:///C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject/index.html`
- Note: PHP features won't work

### Step 4: Verify Everything Works

1. Go to: `http://localhost/index.php` (or your configured URL)

3. Click **Manager Dashboard** button

4. Login with:
   - **Username:** admin
   - **Password:** admin123

### Step 5: Start Using

- Create invoices
- Upload watermarks
- Manage projects and companies
- Send via WhatsApp

---

## 📁 File Structure

```
InvoiceSystem-ServerSideProject/
├── index.php              ← Main file (PHP invoice system)
├── manager.html           ← Manager dashboard
├── login.html             ← Manager login
├── shop.html              ← Shop interface
├── styles.css             ← Styling
├── uploads/               ← Generated files (auto-created)
├── assets/                ← Logos (auto-created)
│   └── mark.svg
├── CONFIG_WINDOWS.md      ← Detailed configuration
├── XAMPP_VIRTUALHOST_SETUP.md
├── QUICK_START.md         ← This file
└── setup-windows.bat      ← Directory setup
```

---

## 🔧 Troubleshooting

### Issue: "Access Denied" or "403 Error"

**Solution:** Add folder permissions
1. Right-click project folder
2. Properties → Security → Edit
3. Select your user → Full Control → OK

### Issue: "PHP files show as download"

**Solution:** Apache not running or not configured
1. Start Apache in XAMPP Control Panel
2. Check `C:\xampp\apache\logs\error.log` for errors

### Issue: "Uploads not working"

**Solution:** Check uploads folder permissions
```
Right-click uploads/ → Properties → Security → Edit
Select Users → Full Control → OK
```

### Issue: "Images not processing"

**Solution:** GD library not enabled
1. Open: `C:\xampp\php\php.ini`
2. Find: `;extension=gd`
3. Remove the `;` → Save
4. Restart Apache

### Issue: "Can't find project URL"

**Checklist:**
- [ ] Apache is running (green in XAMPP)
- [ ] Project is in correct folder
- [ ] File permissions are set
- [ ] Browser cache cleared (Ctrl+Shift+Delete)

---

## 🎯 Demo Account

| Field | Value |
|-------|-------|
| **Username** | admin |
| **Password** | admin123 |
| **Role** | Manager |

---

## 📋 System Requirements

✓ Windows 7 or newer  
✓ XAMPP with Apache + PHP 8.0+  
✓ Modern web browser  
✓ ~50MB disk space  

---

## 🌐 Accessing from Other Devices

### Local Network (Same WiFi)

1. Find your computer's IP:
   ```
   Start → Settings → Network → View your network properties
   Look for "IPv4 Address" (usually 192.168.x.x)
   ```

2. On other device, open:
   ```
   http://[YOUR_IP]/InvoiceSystem-ServerSideProject/
   ```

### Port Forwarding (From Internet)

Not recommended for sensitive data. Use VPN instead.

---

## 🔒 Security Notes

**Development Only!**

This setup is NOT suitable for production. For production:
- Use HTTPS with SSL certificate
- Set strong passwords
- Restrict access
- Use proper database
- Enable security headers

---

## 📚 More Information

- **Detailed Setup:** See `CONFIG_WINDOWS.md`
- **Virtual Host:** See `XAMPP_VIRTUALHOST_SETUP.md`
- **XAMPP Docs:** https://www.apachefriends.org/

---

## ❓ Common Questions

**Q: Do I need MySQL?**  
A: No. This project uses PHP Sessions and LocalStorage.

**Q: Can I move the project folder?**  
A: Yes. Just update the Virtual Host path or copy to `htdocs/`

**Q: Will my data persist?**  
A: Data stored in browser (LocalStorage) persists. Session data persists while PHP server is running.

**Q: Can multiple users work on this?**  
A: Not simultaneously. Design is single-user per session.

**Q: How to backup data?**  
A: Export from Manager Dashboard or check browser's LocalStorage data.

---

## 📞 Support

For issues:
1. Read `CONFIG_WINDOWS.md`
2. Check XAMPP error logs: `C:\xampp\apache\logs\error.log`
4. Clear browser cache: Ctrl+Shift+Delete

---

---

# 🚀 دليل البدء السريع - InvoiceSystem-ServerSideProject على Windows

## ⚡ البدء السريع (5 دقائق)

### الخطوة 1: إعداد المجلدات

انقر مرتين على أحد هذه الملفات:

- **الخيار أ (Batch):** `setup-windows.bat`
- **الخيار ب (PowerShell):** انقر بزر الماوس الأيمن → `setup-windows.ps1` → Run with PowerShell

### الخطوة 2: تشغيل XAMPP

1. افتح `C:\xampp\xampp-control.exe`
2. انقر **Start** على:
   - ✓ Apache
   - ✓ MySQL (اختياري)

### الخطوة 3: الوصول إلى المشروع

**الطريقة السهلة:**
- انسخ المشروع إلى: `C:\xampp\htdocs\`
- افتح المتصفح: `http://localhost/InvoiceSystem-ServerSideProject/`

### الخطوة 4: التحقق

1. اذهب إلى: `http://localhost/index.php`
4. انقر على **لوحة التحكم**

### الخطوة 5: تسجيل الدخول

- **المستخدم:** admin
- **كلمة المرور:** admin123

ابدأ إنشاء الفواتير والمشاريع!

---

## 📁 هيكل الملفات

```
InvoiceSystem-ServerSideProject/
├── index.php              ← الملف الرئيسي
├── manager.html           ← لوحة المدير
├── login.html             ← تسجيل الدخول
├── uploads/               ← الملفات المُنشأة
├── assets/                ← الشعارات
└── ...
```

---

## 🔧 استكشاف الأخطاء

### المشكلة: "خطأ 403" أو "Access Denied"

**الحل:**
1. انقر بزر الماوس الأيمن على مجلد المشروع
2. الخصائص → الأمان → تحرير
3. حدد مستخدمك → كامل التحكم → OK

### المشكلة: "ملفات PHP تُحمل بدلاً من التنفيذ"

**الحل:** تشغيل Apache
1. ابدأ Apache في XAMPP
2. تحقق من السجلات: `C:\xampp\apache\logs\error.log`

### المشكلة: "الصور لا تُعالج"

**الحل:** فعّل GD
1. افتح: `C:\xampp\php\php.ini`
2. ابحث عن: `;extension=gd`
3. احذف `;` وأعد تشغيل Apache

---

## 📋 المتطلبات

✓ Windows 7 أو أحدث  
✓ XAMPP مع Apache + PHP 8.0+  
✓ متصفح ويب حديث  
✓ ~50MB مساحة  

---

## ❓ أسئلة شائعة

**س: هل أحتاج MySQL؟**  
ج: لا. المشروع يستخدم PHP Sessions فقط.

**س: هل يمكن نقل مجلد المشروع؟**  
ج: نعم. انسخه إلى `htdocs/` أو حدّث إعدادات Virtual Host.

**س: هل البيانات ستُحفظ؟**  
ج: نعم، طالما PHP يعمل.

---

## 📞 دعم تقني

للمساعدة:
1. اقرأ `CONFIG_WINDOWS.md`
2. افحص السجلات: `C:\xampp\apache\logs\error.log`

---

**Happy Coding! 🎉**

