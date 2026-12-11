# BRSA Business Suite - local development stopper
# Stops the Laravel dev server and shuts MariaDB down cleanly.

$tools = "C:\BRSA_BM\.tools"

# --- Laravel (port 8000) ---
$web = Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue
if ($web) {
    $web | Select-Object -ExpandProperty OwningProcess -Unique | ForEach-Object {
        Write-Host "Stopping Laravel (PID $_)..."
        Stop-Process -Id $_ -Force -ErrorAction SilentlyContinue
    }
} else {
    Write-Host "Laravel is not running."
}

# --- MariaDB (clean shutdown) ---
$db = Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue
if ($db) {
    $mysqladmin = "$tools\mariadb-11.4.14-winx64\bin\mysqladmin.exe"
    Write-Host "Shutting MariaDB down..."
    & $mysqladmin --protocol=tcp -h 127.0.0.1 -P 3306 -u root -proot shutdown 2>$null
    Start-Sleep -Seconds 3
    if (Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue) {
        $db | Select-Object -ExpandProperty OwningProcess -Unique | ForEach-Object {
            Stop-Process -Id $_ -Force -ErrorAction SilentlyContinue
        }
    }
} else {
    Write-Host "MariaDB is not running."
}

Write-Host "Done."
