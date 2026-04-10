$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupDir = Join-Path $PSScriptRoot '..\tmp\backups'
$resolvedBackupDir = [System.IO.Path]::GetFullPath($backupDir)

if (-not (Test-Path -LiteralPath $resolvedBackupDir)) {
    New-Item -ItemType Directory -Path $resolvedBackupDir | Out-Null
}

$dbHost = if ($env:DB_HOST) { $env:DB_HOST } else { 'localhost' }
$dbName = if ($env:DB_NAME) { $env:DB_NAME } else { 'broiler_farm' }
$dbUser = if ($env:DB_USER) { $env:DB_USER } else { 'root' }
$dbPass = if ($env:DB_PASS) { $env:DB_PASS } else { '' }
$mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe'
$backupFile = Join-Path $resolvedBackupDir ("{0}-{1}.sql" -f $dbName, $timestamp)

if (-not (Test-Path -LiteralPath $mysqldump)) {
    throw "mysqldump was not found at $mysqldump"
}

$args = @("--host=$dbHost", "--user=$dbUser", "--result-file=$backupFile", "--single-transaction", "--quick", $dbName)
if ($dbPass -ne '') {
    $args = @("--password=$dbPass") + $args
}

& $mysqldump @args

if ($LASTEXITCODE -ne 0) {
    throw "Database backup failed with exit code $LASTEXITCODE"
}

Write-Output "Backup created: $backupFile"
