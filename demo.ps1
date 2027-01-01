param([string]$AdminEmail)
$ErrorActionPreference = 'Stop'
Push-Location $PSScriptRoot
try {
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = Join-Path $PSScriptRoot 'database/seatbook-demo.sqlite'
    $env:APP_CONFIG_CACHE = Join-Path $PSScriptRoot 'bootstrap/cache/demo-config.php'
    if (!(Test-Path -LiteralPath $env:DB_DATABASE)) {
        New-Item -ItemType File -Path $env:DB_DATABASE | Out-Null
    }
    php artisan migrate --force
    if ($LASTEXITCODE) { throw 'Migration failed' }
    if ($AdminEmail) {
        php artisan events:admin $AdminEmail
    } else {
        php artisan db:seed --class=EventSeeder --force
        if ($LASTEXITCODE) { throw 'Seed failed' }
        php artisan serve
    }
} finally {
    Pop-Location
}