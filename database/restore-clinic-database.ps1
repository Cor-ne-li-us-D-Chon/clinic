param(
  [switch]$AllowDatabaseReset
)

$ErrorActionPreference = 'Stop'
$mysql = Get-Command mysql -ErrorAction SilentlyContinue
if (-not $mysql) {
  throw 'MySQL client is not installed or not available on PATH.'
}
if (-not $AllowDatabaseReset) {
  throw 'The clinic dump drops and recreates clinic_db. Rerun with -AllowDatabaseReset only after backup.'
}

$hostName = if ($env:DB_HOST) { $env:DB_HOST } else { 'localhost' }
$port = if ($env:DB_PORT) { $env:DB_PORT } else { '3306' }
$database = if ($env:DB_DATABASE) { $env:DB_DATABASE } else { 'clinic_db' }
$username = if ($env:DB_USERNAME) { $env:DB_USERNAME } else { 'root' }
$dumpPath = Join-Path $PSScriptRoot 'clinic_db.sql'
$portalMigrationPath = Join-Path $PSScriptRoot 'patient_portal_migration.sql'

if (-not (Test-Path $dumpPath) -or -not (Test-Path $portalMigrationPath)) {
  throw 'Required database files are missing.'
}

$previousMysqlPwd = $env:MYSQL_PWD
$env:MYSQL_PWD = if ($null -ne $env:DB_PASSWORD) { $env:DB_PASSWORD } else { '' }
try {
  Get-Content $dumpPath -Raw | & $mysql.Source --host=$hostName --port=$port --user=$username --default-character-set=utf8mb4
  if ($LASTEXITCODE -ne 0) { throw 'Populated clinic database restore failed.' }

  Get-Content $portalMigrationPath -Raw | & $mysql.Source --host=$hostName --port=$port --user=$username --database=$database --default-character-set=utf8mb4
  if ($LASTEXITCODE -ne 0) { throw 'Patient portal migration failed.' }
}
finally {
  $env:MYSQL_PWD = $previousMysqlPwd
}

Write-Output "Clinic database restored and portal migration applied to $database."
