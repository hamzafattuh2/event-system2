param([string]$AdminEmail)
$ErrorActionPreference = 'Stop'
Push-Location $PSScriptRoot
try {
    if ($AdminEmail) {
        php artisan events:admin $AdminEmail
    } else {
        php artisan serve
    }
    if ($LASTEXITCODE) { throw 'Check the Laravel configuration and XAMPP MySQL service.' }
} finally {
    Pop-Location
}