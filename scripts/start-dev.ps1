# AI Builds My Website - Local Startup Helper
# Starts XAMPP MySQL (if not running on 3306) and Laravel dev server (port 8000)

$mysqlRunning = Get-NetTCPConnection -LocalPort 3306 -ErrorAction SilentlyContinue
if (-not $mysqlRunning) {
    Write-Host "Starting XAMPP MySQL on port 3306..." -ForegroundColor Cyan
    Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=C:\xampp\mysql\bin\my.ini", "--standalone"
    Start-Sleep -Seconds 3
} else {
    Write-Host "MySQL is already running on port 3306." -ForegroundColor Green
}

$laravelRunning = Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue
if (-not $laravelRunning) {
    Write-Host "Starting Laravel server at http://127.0.0.1:8000 ..." -ForegroundColor Cyan
    Start-Process -FilePath "php" -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=8000" -WorkingDirectory (Split-Path $PSScriptRoot -Parent)
} else {
    Write-Host "Laravel server is already running on port 8000." -ForegroundColor Green
}
