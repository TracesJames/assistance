Write-Host "Starting XAMPP Services..." -ForegroundColor Green
Write-Host ""

# Check if services are already running
$mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
$apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue

if ($mysqlRunning) {
    Write-Host "MySQL is already running!" -ForegroundColor Yellow
} else {
    Write-Host "Starting MySQL..." -ForegroundColor Cyan
    Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList "--console" -WindowStyle Hidden
}

if ($apacheRunning) {
    Write-Host "Apache is already running!" -ForegroundColor Yellow
} else {
    Write-Host "Starting Apache..." -ForegroundColor Cyan
    Start-Process -FilePath "C:\xampp\apache\bin\httpd.exe" -WindowStyle Hidden
}

Write-Host ""
Write-Host "Services are starting..." -ForegroundColor Green
Write-Host "Please wait 10-15 seconds for them to fully start."
Write-Host ""

# Wait a bit and check status
Start-Sleep -Seconds 5

Write-Host "Checking service status..." -ForegroundColor Cyan
$mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
$apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue

if ($mysqlRunning) {
    Write-Host "✅ MySQL is running" -ForegroundColor Green
} else {
    Write-Host "❌ MySQL failed to start" -ForegroundColor Red
}

if ($apacheRunning) {
    Write-Host "✅ Apache is running" -ForegroundColor Green
} else {
    Write-Host "❌ Apache failed to start" -ForegroundColor Red
}

Write-Host ""
Write-Host "Alternative method:" -ForegroundColor Yellow
Write-Host "1. Open C:\xampp\xampp-control.exe"
Write-Host "2. Click 'Start' next to MySQL"
Write-Host "3. Click 'Start' next to Apache"
Write-Host ""
Write-Host "Press any key to continue..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
