# Daily backup on Windows (Laragon / XAMPP). Run from Task Scheduler:
#   powershell -ExecutionPolicy Bypass -File C:\laragon\www\school\scripts\backup.ps1
param(
    [string]$BackupDir = "C:\school-backups",
    [string]$CopyDir = "",   # e.g. "E:\school-backups" on an external disk
    [string]$MysqlDump = "mysqldump"   # full path to mysqldump.exe if it is not on PATH
)
$ErrorActionPreference = "Stop"
$AppDir = Split-Path -Parent $PSScriptRoot
$KeepDays = 30

function Get-Setting($Name) {
    $line = Get-Content "$AppDir\.env" | Where-Object { $_ -match "^$Name=" } | Select-Object -First 1
    if (-not $line) { return "" }
    return ($line -replace "^$Name=", "").Trim('"')
}

New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null
$stamp = Get-Date -Format "yyyy-MM-dd_HHmm"
$sql = "$BackupDir\db_$stamp.sql"

# MySQL (not MariaDB) must be told to leave replication IDs out, or a restore can fail.
$extra = @()
if ((& $MysqlDump --help | Out-String) -match "set-gtid-purged") { $extra += "--set-gtid-purged=OFF" }

$env:MYSQL_PWD = Get-Setting "DB_PASSWORD"
& $MysqlDump --host=$(Get-Setting "DB_HOST") --port=$(Get-Setting "DB_PORT") --user=$(Get-Setting "DB_USERNAME") `
    --single-transaction --no-tablespaces --default-character-set=utf8mb4 --result-file=$sql @extra $(Get-Setting "DB_DATABASE")
$env:MYSQL_PWD = ""
if ($LASTEXITCODE -ne 0) { throw "mysqldump failed" }

Compress-Archive -Path $sql, "$AppDir\.env", "$AppDir\storage\app" -DestinationPath "$BackupDir\backup_$stamp.zip" -Force
Remove-Item $sql

$old = (Get-Date).AddDays(-$KeepDays)
Get-ChildItem $BackupDir -Filter "backup_*.zip" | Where-Object { $_.LastWriteTime -lt $old } | Remove-Item

if ($CopyDir) {
    New-Item -ItemType Directory -Force -Path $CopyDir | Out-Null
    Copy-Item "$BackupDir\backup_$stamp.zip" $CopyDir
    Get-ChildItem $CopyDir -Filter "backup_*.zip" | Where-Object { $_.LastWriteTime -lt $old } | Remove-Item
}
Write-Host "Backup done: $BackupDir\backup_$stamp.zip"
