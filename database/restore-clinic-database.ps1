param(
  [switch]$AllowDatabaseReset
)

$ErrorActionPreference = 'Stop'
$psql = Get-Command psql -ErrorAction SilentlyContinue
if (-not $psql) {
  throw 'PostgreSQL psql client is not installed or not available on PATH.'
}
if (-not $AllowDatabaseReset) {
  throw 'PostgreSQL restore requires -AllowDatabaseReset only after the target database has been backed up.'
}

$connectionString = $env:DATABASE_URL
if (-not $connectionString) {
  throw 'DATABASE_URL must contain the PostgreSQL connection string.'
}

$schemaPath = Join-Path $PSScriptRoot 'clinic_schema.postgresql.sql'
$portalMigrationPath = Join-Path $PSScriptRoot 'patient_portal_migration.postgresql.sql'

if (-not (Test-Path $schemaPath) -or -not (Test-Path $portalMigrationPath)) {
  throw 'Required PostgreSQL schema files are missing.'
}

& $psql.Source $connectionString --single-transaction --file=$schemaPath
if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL clinic schema restore failed.' }

& $psql.Source $connectionString --single-transaction --file=$portalMigrationPath
if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL patient portal migration failed.' }

Write-Output 'PostgreSQL clinic schema and patient portal migration applied.'
