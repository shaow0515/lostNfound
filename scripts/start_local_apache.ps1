param([ValidateRange(1024,65535)][int]$Port = 8000)

$ErrorActionPreference = 'Stop'
$project = (Get-Item -LiteralPath (Join-Path $PSScriptRoot '..')).FullName
$apache = 'C:\laragon\bin\apache\httpd-2.4.71-261112-Win64-VS18'
$httpd = Join-Path $apache 'bin\httpd.exe'
$phpConfig = 'C:\laragon\etc\apache2\mod_php.conf'
if (!(Test-Path -LiteralPath $httpd) -or !(Test-Path -LiteralPath $phpConfig)) {
    throw 'The Laragon Apache and PHP setup used by this launcher is unavailable.'
}
$temporary = Join-Path ([IO.Path]::GetTempPath()) ('tulfms-apache-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $temporary | Out-Null
$conf = Join-Path $temporary 'httpd.conf'
$runtime = $temporary.Replace('\','/')
$source = $project.Replace('\','/')
$serverRoot = $apache.Replace('\','/')
$content = @"
ServerRoot "$serverRoot"
Listen 127.0.0.1:$Port
ServerName 127.0.0.1:$Port
PidFile "$runtime/httpd.pid"
ErrorLog "$runtime/error.log"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule env_module modules/mod_env.so
Include "C:/laragon/etc/apache2/mod_php.conf"
TypesConfig conf/mime.types
DocumentRoot "$source"
DirectoryIndex index.php
<Directory "$source">
    Options -Indexes
    AllowOverride All
    Require local
</Directory>
<FilesMatch "^\.">
    Require all denied
</FilesMatch>
"@
[IO.File]::WriteAllText($conf, $content)
& $httpd -t -f $conf
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Output "TULFMS local Apache: http://127.0.0.1:$Port/public"
Write-Output "Apache error log: $(Join-Path $temporary 'error.log')"
& $httpd -X -f $conf
exit $LASTEXITCODE
