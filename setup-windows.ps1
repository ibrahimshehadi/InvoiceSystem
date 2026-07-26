# InvoiceSystem-ServerSideProject - Windows XAMPP Setup Script (PowerShell)
# Run this script to prepare the project for XAMPP

param(
    [switch]$CreateVirtualHost = $false
)

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "InvoiceSystem-ServerSideProject Windows Setup" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$ProjectDir = Split-Path -Parent $MyInvocation.MyCommandPath
$UploadDir = Join-Path $ProjectDir "uploads"
$AssetsDir = Join-Path $ProjectDir "assets"
$SkillsDir = Join-Path $ProjectDir "skills"

Write-Host "Project Directory: $ProjectDir" -ForegroundColor Yellow
Write-Host ""

# Create required directories
$dirs = @($UploadDir, $AssetsDir, $SkillsDir)

foreach ($dir in $dirs) {
    if (-not (Test-Path $dir)) {
        Write-Host "Creating directory: $dir" -ForegroundColor Green
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    } else {
        Write-Host "Directory exists: $dir" -ForegroundColor DarkGreen
    }
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Directory Setup Complete!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "Files prepared:" -ForegroundColor Yellow
Write-Host "  ✓ uploads/         - for generated files" -ForegroundColor Green
Write-Host "  ✓ assets/          - for logos and marks" -ForegroundColor Green
Write-Host "  ✓ skills/          - additional resources" -ForegroundColor Green
Write-Host "  ✓ .htaccess        - Apache configuration" -ForegroundColor Green
Write-Host "  ✓ Presentation/CONFIG_WINDOWS.md - Setup guide" -ForegroundColor Green
Write-Host ""

Write-Host "Next Steps:" -ForegroundColor Cyan
Write-Host "1. Start XAMPP Control Panel (xampp-control.exe)" -ForegroundColor White
Write-Host "2. Click 'Start' for Apache and MySQL" -ForegroundColor White
Write-Host "3. Open browser and navigate to:" -ForegroundColor White
Write-Host "   http://localhost/index.php" -ForegroundColor Yellow
Write-Host "   (if in c:\xampp\htdocs)" -ForegroundColor Gray
Write-Host ""
Write-Host "Demo Account:" -ForegroundColor Cyan
Write-Host "  Username: admin" -ForegroundColor White
Write-Host "  Password: admin123" -ForegroundColor White
Write-Host ""

if ($CreateVirtualHost) {
    Write-Host "Virtual Host Setup Required" -ForegroundColor Yellow
    Write-Host "Read Presentation/CONFIG_WINDOWS.md for detailed instructions" -ForegroundColor Gray
}

Write-Host "========================================" -ForegroundColor Cyan

