# XAMPP Virtual Host Setup Guide for Windows

## Purpose
This guide explains how to set up a virtual host so you can access the InvoiceSystem-ServerSideProject via `http://nexttech-software.local` instead of using file paths or localhost.

## Steps

### Step 1: Add Virtual Host Configuration

1. Open: `C:\xampp\apache\conf\extra\httpd-vhosts.conf` with a text editor (Notepad++ or VS Code recommended)

2. Scroll to the bottom and add this configuration:

```apache
<VirtualHost *:80>
    ServerName nexttech-software.local
    ServerAlias nexttech-software
    DocumentRoot "C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject"
    
    <Directory "C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject">
        Options Indexes FollowSymLinks Includes ExecCGI
        AllowOverride All
        Require all granted
        
        # Enable rewrite engine for .htaccess
        <IfModule mod_rewrite.c>
            RewriteEngine On
        </IfModule>
    </Directory>
    
    # Error and Access logs (optional)
    ErrorLog "C:/xampp/apache/logs/nexttech-error.log"
    CustomLog "C:/xampp/apache/logs/nexttech-access.log" common
</VirtualHost>
```

3. Save the file (Ctrl+S)

### Step 2: Edit Windows Hosts File

1. Open Notepad **as Administrator**:
   - Right-click on Notepad → "Run as Administrator"

2. Open: `C:\Windows\System32\drivers\etc\hosts`

3. Scroll to the bottom and add these lines:

```
127.0.0.1       nexttech-software.local
127.0.0.1       nexttech-software
```

4. Save the file (Ctrl+S)

### Step 3: Enable Virtual Hosts Module in Apache

1. Open: `C:\xampp\apache\conf\httpd.conf`

2. Find this line (should be around line 113):
```
#Include conf/extra/httpd-vhosts.conf
```

3. Remove the `#` at the beginning:
```
Include conf/extra/httpd-vhosts.conf
```

4. Save the file

### Step 4: Restart Apache

1. Open **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`)

2. If Apache is running, click the **Stop** button

3. Wait a few seconds, then click **Start**

4. You should see "Running" in green

### Step 5: Test the Setup

1. Open your browser and go to:
   ```
   http://nexttech-software.local
   ```

2. You should see the InvoiceSystem-ServerSideProject home page

3. If you get a 403 error, check folder permissions:
   - Right-click `C:\Users\user\Documents\Projects\Codex\InvoiceSystem-ServerSideProject` folder
   - → Properties → Security → Edit
   - Select "Users" group
   - Check all boxes → Apply → OK

## Troubleshooting

### Virtual host not working?

**Check Apache error logs:**
- Open: `C:\xampp\apache\logs\error.log`
- Look for configuration errors

**Verify hosts file:**
```powershell
# In PowerShell (Run as Admin)
ping nexttech-software.local
# Should return 127.0.0.1
```

**Verify configuration:**
```powershell
# In PowerShell (in XAMPP directory)
cd C:\xampp\apache\bin
httpd -t
# Should say "Syntax OK"
```

### Getting 404 errors?

1. Verify DocumentRoot path uses forward slashes: `C:/Users/...` not `C:\Users\...`
2. Check that `.htaccess` is in the project root
3. Ensure `mod_rewrite` is enabled in Apache

### Permission Denied errors?

1. Ensure the Windows user has read/write access to the project folder
2. Right-click folder → Properties → Security → Edit
3. Select your user → Full Control → Apply

## Reverting to File Access

If you want to go back to direct file access:

1. **Edit hosts file** (`C:\Windows\System32\drivers\etc\hosts`):
   - Remove or comment out the lines you added:
   ```
   # 127.0.0.1       nexttech-software.local
   # 127.0.0.1       nexttech-software
   ```

2. **Restart Apache** in XAMPP Control Panel

3. Access via file path:
   ```
   file:///C:/Users/user/Documents/Projects/Codex/InvoiceSystem-ServerSideProject/index.php
   ```

## Useful Commands

```powershell
# Check if Apache is listening on port 80
netstat -an | findstr :80

# Check hosts file
Get-Content C:\Windows\System32\drivers\etc\hosts

# Flush DNS cache
ipconfig /flushdns

# Test Apache configuration
cd C:\xampp\apache\bin
httpd -t
```

## Security Notes

For development only! The virtual host above is not suitable for production.

For production, consider:
- Using HTTPS with SSL certificates
- Setting up proper firewall rules
- Restricting access by IP
- Using environment-specific configurations

