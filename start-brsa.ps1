# BRSA Business Suite - local development launcher
# Starts MariaDB (if needed) and the Laravel dev server.

$ErrorActionPreference = "Stop"

$tools  = "C:\BRSA_BM\.tools"
$php    = "$tools\php83\php.exe"
$mysqld = "$tools\mariadb-11.4.14-winx64\bin\mysqld.exe"
$app    = "C:\BRSA_BM\BRSA Business Suite\brsa.dev"

# --- MariaDB ---
$db = Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue
if (-not $db) {
    Write-Host "Starting MariaDB..."
    Start-Process -FilePath $mysqld `
        -ArgumentList "--defaults-file=$tools\db-data\my.ini" `
        -WindowStyle Hidden `
        -RedirectStandardOutput "$tools\logs\mariadb.out.log" `
        -RedirectStandardError  "$tools\logs\mariadb.err.log"
    Start-Sleep -Seconds 6
    $db = Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue
}
if ($db) { Write-Host "MariaDB listening on 3306." } else { Write-Warning "MariaDB did not start. Check $tools\logs\mariadb.err.log" }

# --- Laravel ---
$web = Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue
if (-not $web) {
    Write-Host "Starting Laravel dev server..."
    Set-Location $app
    Start-Process -FilePath $php `
        -ArgumentList "artisan","serve","--host=127.0.0.1","--port=8000" `
        -WindowStyle Hidden `
        -RedirectStandardOutput "$tools\logs\serve.out.log" `
        -RedirectStandardError  "$tools\logs\serve.err.log"
    Start-Sleep -Seconds 4
    $web = Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue
}
if ($web) { Write-Host "Laravel listening on 8000." } else { Write-Warning "Laravel did not start. Check $tools\logs\serve.err.log" }

Write-Host ""
Write-Host "BRSA Business Suite -> http://127.0.0.1:8000"
Write-Host "Identifiants : voir docs\07-ACCES-LOCAUX.md"
