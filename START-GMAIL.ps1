
$ErrorActionPreference = 'Stop'

Set-Location $PSScriptRoot

$php = "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe"

Write-Host "====================================" -ForegroundColor Cyan
Write-Host "       TULFMS Gmail Startup" -ForegroundColor Cyan
Write-Host "====================================" -ForegroundColor Cyan

# 1. Configure Gmail delivery
$env:TULFMS_PASSWORD_RESET_DELIVERY = 'gmail'

$env:TULFMS_GMAIL_ADDRESS = Read-Host "Enter your Gmail sender address"

$env:TULFMS_PASSWORD_RESET_BASE_URL = 'http://127.0.0.1:8000'

# 2. Securely enter Gmail App Password
Write-Host "`nEnter your NEW Gmail App Password." -ForegroundColor Yellow

$secure = Read-Host "App Password" -AsSecureString
$ptr = [IntPtr]::Zero

try {
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)

    $env:TULFMS_GMAIL_APP_PASSWORD =
        [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
}
finally {
    if ($ptr -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
    }

    $secure.Dispose()
}

# 3. Generate random throttle secret
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$bytes = New-Object byte[] 32

try {
    $rng.GetBytes($bytes)

    $env:TULFMS_PASSWORD_RESET_THROTTLE_SECRET =
        [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
}
finally {
    [Array]::Clear($bytes, 0, $bytes.Length)
    $rng.Dispose()
}

# 4. Check Gmail configuration
Write-Host "`nChecking Gmail configuration..." -ForegroundColor Cyan

$mode = $env:TULFMS_PASSWORD_RESET_DELIVERY
$address = $env:TULFMS_GMAIL_ADDRESS
$password = $env:TULFMS_GMAIL_APP_PASSWORD
$cleanPassword = $password -replace '\s+', ''
$baseUrl = $env:TULFMS_PASSWORD_RESET_BASE_URL

Write-Host "Delivery mode: $mode"

if ($address -match '^[^@\s]+@gmail\.com$') {
    Write-Host "Gmail address: PRESENT" -ForegroundColor Green
} else {
    Write-Host "Gmail address: INVALID" -ForegroundColor Red
}

if ($cleanPassword -match '^[A-Za-z0-9]{16}$') {
    Write-Host "App password: VALID FORMAT" -ForegroundColor Green
} else {
    Write-Host "App password: INVALID FORMAT" -ForegroundColor Red
}

Write-Host "Base URL: $baseUrl"

# 5. Check OpenSSL
& $php -r "echo 'OpenSSL: ' . (extension_loaded('openssl') ? 'ENABLED' : 'DISABLED') . PHP_EOL;"

if ($LASTEXITCODE -ne 0) {
    throw "PHP diagnostic failed."
}

# 6. Validate configuration
if ($mode -ne 'gmail' -or
    $address -notmatch '^[^@\s]+@gmail\.com$' -or
    $cleanPassword -notmatch '^[A-Za-z0-9]{16}$' -or
    $baseUrl -ne 'http://127.0.0.1:8000') {
    throw "Gmail configuration check failed. Please check the settings."
}

# 7. Start TULFMS
Write-Host "`nStarting TULFMS..." -ForegroundColor Green

& $php `
    -d upload_max_filesize=3M `
    -d post_max_size=4M `
    -S 127.0.0.1:8000 `
    -t public public/router.php

Read-Host "Press Enter to close"
