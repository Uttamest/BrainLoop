param([string]$MySQLHome = 'C:\BrainLoop-MySQL')
# Installs a private MySQL Community Server for BrainLoop: downloads the official ZIP once,
# checks its checksum, unpacks it into $MySQLHome\server and creates an empty data folder.
# Called by start-local.ps1 when the server is missing.
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$archiveUrl = 'https://dev.mysql.com/get/Downloads/MySQL-8.4/mysql-8.4.13.1-winx64.zip'
$expectedHash = 'D05E97A33B1BB0F49D88F09447BC3F9C'
$server = Join-Path $MySQLHome 'server'
$mysqld = Join-Path $server 'bin\mysqld.exe'
# Already installed: only check that it is MySQL and that its settings and data exist, then stop.
if (Test-Path -LiteralPath $mysqld) {
    $version = & $mysqld --version
    if ($LASTEXITCODE -ne 0 -or $version -notmatch 'MySQL Community Server') { throw 'An unexpected server already exists at this location.' }
    if (!(Test-Path -LiteralPath (Join-Path $MySQLHome 'my.ini')) -or !(Test-Path -LiteralPath (Join-Path $MySQLHome 'data\mysql.ibd'))) { throw 'The existing MySQL installation is incomplete. Keep its files and review initialize.log before continuing.' }
    Write-Host 'MySQL is already installed.'
    return
}
# Never build over a half-finished server folder or an existing data folder.
if (Test-Path -LiteralPath $server) { throw 'A partial server folder already exists. Keep it and review the installation before continuing.' }
if (Test-Path -LiteralPath (Join-Path $MySQLHome 'data')) { throw 'A data folder already exists. Keep it and review the installation before continuing.' }
Write-Host 'Downloading MySQL Community Server from mysql.com (about 270 MB). This is needed only once.'
# Use TLS 1.2 for the HTTPS download. An archive that was already downloaded is reused.
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
New-Item -ItemType Directory -Path (Join-Path $MySQLHome 'downloads') -Force | Out-Null
$archive = Join-Path $MySQLHome 'downloads\mysql-8.4.13.1-winx64.zip'
if (!(Test-Path -LiteralPath $archive)) { Invoke-WebRequest -Uri $archiveUrl -OutFile $archive -UseBasicParsing }
# Compare the file with the expected MD5 checksum before anything is unpacked.
if ((Get-FileHash -LiteralPath $archive -Algorithm MD5).Hash -ne $expectedHash) { throw 'The download checksum does not match the official release. Keep the file for review and download it again from mysql.com.' }
$unpacked = Join-Path $MySQLHome 'unpacked'
if (Test-Path -LiteralPath $unpacked) { throw 'An unfinished extraction exists. Review it before running setup again.' }
Expand-Archive -LiteralPath $archive -DestinationPath $unpacked
$extracted = Join-Path $unpacked 'mysql-8.4.13.1-winx64'
if (!(Test-Path -LiteralPath (Join-Path $extracted 'bin\mysqld.exe'))) { throw 'The server executable is missing from the downloaded package.' }
# Move the unpacked server into place only if its full path really is inside $MySQLHome.
$absoluteHome = [IO.Path]::GetFullPath($MySQLHome).TrimEnd('\')
$absoluteExtracted = [IO.Path]::GetFullPath($extracted)
if (!$absoluteExtracted.StartsWith($absoluteHome + '\',[StringComparison]::OrdinalIgnoreCase)) { throw 'Unexpected extraction path.' }
Move-Item -LiteralPath $absoluteExtracted -Destination $server
$portableHome = $absoluteHome.Replace('\','/')
# my.ini: connections from this computer only (127.0.0.1:3306), X Protocol off, utf8mb4 text,
# UTC time, and no loading or saving of files through SQL (local-infile and secure-file-priv).
$settings = @"
[mysqld]
basedir=$portableHome/server
datadir=$portableHome/data
port=3306
bind-address=127.0.0.1
mysqlx=0
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
default-time-zone=+00:00
local-infile=0
secure-file-priv=NULL
log-error=$portableHome/mysql-error.log
pid-file=$portableHome/mysql.pid
max_connections=50
"@
Set-Content -LiteralPath (Join-Path $MySQLHome 'my.ini') -Value $settings -Encoding ASCII
# --initialize-insecure creates the system tables and a root account with no password.
# All server output goes to initialize.log.
& $mysqld --no-defaults --initialize-insecure "--basedir=$portableHome/server" "--datadir=$portableHome/data" --console *> (Join-Path $MySQLHome 'initialize.log')
if ($LASTEXITCODE -ne 0) { throw 'MySQL initialization failed. Read initialize.log. The Microsoft Visual C++ 2019/2022 x64 runtime may be required.' }
Write-Host 'MySQL is ready with a blank local database password. It accepts connections from this computer only.'
