$ErrorActionPreference = 'Stop'

$project = Split-Path $PSScriptRoot -Parent
$laragon = Split-Path (Split-Path $project -Parent) -Parent
$runtime = Join-Path $project 'storage\integration-preview'
$mysqlPort = 13307
$webPort = 18892

function Find-Runtime([string]$Family, [string]$Executable) {
    $path = Join-Path $laragon "bin\$Family"
    $entry = Get-ChildItem -LiteralPath $path -Directory |
        Sort-Object Name -Descending |
        Where-Object { Test-Path -LiteralPath (Join-Path $_.FullName $Executable) } |
        Select-Object -First 1
    if (-not $entry) {
        throw "Laragon $Family executable was not found."
    }
    Join-Path $entry.FullName $Executable
}

function New-PreviewSecret {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $rng.GetBytes($bytes)
    } finally {
        $rng.Dispose()
    }
    [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
}

foreach ($port in @($mysqlPort, $webPort)) {
    $testSocket = [Net.Sockets.TcpClient]::new()
    try {
        $occupied = $testSocket.ConnectAsync('127.0.0.1', $port).Wait(500) -and $testSocket.Connected
    } catch {
        $occupied = $false
    } finally {
        $testSocket.Dispose()
    }
    if ($occupied) {
        throw "Port $port is already in use. Stop the previous preview first."
    }
}

$php = Find-Runtime 'php' 'php.exe'
$mysql = Find-Runtime 'mysql' 'bin\mysql.exe'
$mysqlBin = Split-Path $mysql -Parent
$mysqld = Join-Path $mysqlBin 'mysqld.exe'
$apache = Find-Runtime 'apache' 'bin\httpd.exe'
$apacheRoot = (Split-Path (Split-Path $apache -Parent) -Parent).Replace('\', '/')
$phpRoot = (Split-Path $php -Parent).Replace('\', '/')
$wwwRoot = (Split-Path $project -Parent).Replace('\', '/')
$projectRoot = $project.Replace('\', '/')
$runtimePath = $runtime.Replace('\', '/')
$folder = [Uri]::EscapeDataString((Split-Path $project -Leaf))
$dbData = Join-Path $runtime 'mysql'
$localSettings = Join-Path $runtime 'settings.json'

foreach ($folderPath in @($runtime, (Join-Path $runtime 'sessions'), (Join-Path $runtime 'tmp'))) {
    New-Item -ItemType Directory -Path $folderPath -Force | Out-Null
}
if (-not (Test-Path -LiteralPath $localSettings)) {
    @{
        apiKey = New-PreviewSecret
    } | ConvertTo-Json | Set-Content -LiteralPath $localSettings -Encoding ascii
}
$settings = Get-Content -LiteralPath $localSettings -Raw | ConvertFrom-Json
if (-not (Test-Path -LiteralPath (Join-Path $dbData 'mysql'))) {
    & $mysqld --no-defaults --initialize-insecure "--datadir=$dbData"
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not initialize the isolated MySQL preview.'
    }
}

$env:SHARED_INTEGRATION = 'true'
$env:SHARED_DB_HOST = '127.0.0.1'
$env:SHARED_DB_PORT = [string]$mysqlPort
$env:SHARED_TEAM_DB = 'lostnfound_preview_team'
$env:SHARED_CLAIM_DB = 'lostnfound_preview_claims'
$env:SHARED_DB_USER = 'root'
$env:SHARED_DB_PASSWORD = ''
$env:SHARED_API_KEY = $settings.apiKey
$env:APP_URL = "http://127.0.0.1:$webPort/$folder/public"
$env:SHARED_TEAM_URL = "$env:APP_URL/team"
$env:SHARED_CLAIM_URL = "$env:APP_URL/claim"
$env:SESSION_PATH = "/$folder/public"

$apacheConfig = Join-Path $runtime 'httpd.conf'
@"
ServerRoot "$apacheRoot"
Listen 127.0.0.1:$webPort
ServerName 127.0.0.1:$webPort
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule php_module "$phpRoot/php8apache2_4.dll"
PHPIniDir "$phpRoot"
TypesConfig conf/mime.types
DirectoryIndex index.php
DocumentRoot "$wwwRoot"
ErrorLog "$runtimePath/apache-errors.log"
PidFile "$runtimePath/httpd.pid"
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory "$projectRoot">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
<FilesMatch "\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
php_admin_value session.save_path "$runtimePath/sessions"
"@ | Set-Content -LiteralPath $apacheConfig -Encoding ascii

$mysqlProcess = $null
$apacheProcess = $null
try {
    $tmpDir = Join-Path $runtime 'tmp'
    $mysqlProcess = Start-Process -FilePath $mysqld -ArgumentList @(
        '--no-defaults',
        "--datadir=`"$dbData`"",
        "--tmpdir=`"$tmpDir`"",
        "--port=$mysqlPort",
        '--bind-address=127.0.0.1',
        '--mysqlx=0'
    ) -PassThru -WindowStyle Hidden
    $clientArguments = @(
        '--no-defaults',
        '--host=127.0.0.1',
        "--port=$mysqlPort",
        '--user=root'
    )
    $ready = $false
    for ($attempt = 0; $attempt -lt 20; $attempt++) {
        & $mysql @clientArguments --execute 'SELECT 1' 2>$null | Out-Null
        if ($LASTEXITCODE -eq 0) {
            $ready = $true
            break
        }
        if ($mysqlProcess.HasExited) {
            break
        }
        Start-Sleep -Milliseconds 300
    }
    if (-not $ready) {
        throw 'The isolated MySQL preview did not start.'
    }
    & $mysql @clientArguments --execute 'CREATE DATABASE IF NOT EXISTS lostnfound_preview_team; CREATE DATABASE IF NOT EXISTS lostnfound_preview_claims;'
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not create the preview schemas.'
    }
    & $php (Join-Path $PSScriptRoot 'schema.php') --apply
    if ($LASTEXITCODE -ne 0) {
        throw 'Preview schema installation failed.'
    }
    & $apache -f $apacheConfig -t
    if ($LASTEXITCODE -ne 0) {
        throw 'Preview Apache configuration failed.'
    }
    $apacheProcess = Start-Process -FilePath $apache -ArgumentList @('-f', "`"$apacheConfig`"") -PassThru -WindowStyle Hidden
    $ready = $false
    for ($attempt = 0; $attempt -lt 20; $attempt++) {
        try {
            $response = Invoke-WebRequest -Uri "$env:APP_URL/team/index.php?route=login" -UseBasicParsing -TimeoutSec 2
            if (
                $response.StatusCode -eq 200 -and
                $response.Content -match 'Sign in'
            ) {
                $ready = $true
                break
            }
        } catch { }
        if ($apacheProcess.HasExited) {
            break
        }
        Start-Sleep -Milliseconds 300
    }
    if (-not $ready) {
        throw 'The preview login page did not start.'
    }
    Write-Host "$env:APP_URL/"
    Write-Host 'Keep this terminal open while testing. Press Ctrl+C to stop the preview.'
    Wait-Process -InputObject $apacheProcess
} finally {
    if ($apacheProcess -and -not $apacheProcess.HasExited) {
        $apacheProcess.Kill($true)
    }
    if ($mysqlProcess -and -not $mysqlProcess.HasExited) {
        $mysqlAdmin = Join-Path $mysqlBin 'mysqladmin.exe'
        & $mysqlAdmin @clientArguments shutdown 2>$null | Out-Null
        if ($LASTEXITCODE -ne 0 -and -not $mysqlProcess.HasExited) {
            $mysqlProcess.Kill()
        }
    }
}
