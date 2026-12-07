param([string]$XamppPath = 'C:\xampp', [string]$MySQLHome = 'C:\BrainLoop-MySQL', [switch]$NoBrowser)
# Starts BrainLoop on this computer (run by START_LOCAL.cmd): the local MySQL server,
# phpMyAdmin settings, XAMPP Apache, a check that the home page loads, then the browser.
$ErrorActionPreference = 'Stop'
$project = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$php = Join-Path $XamppPath 'php\php.exe'
if (!(Test-Path -LiteralPath $php)) { throw 'Install XAMPP in C:\xampp first, or run this script with -XamppPath pointing to your XAMPP folder.' }
# True when a program accepts TCP connections on 127.0.0.1 at this port (waits at most 0.5 seconds).
function Test-Port([int]$Port) {
    $client = New-Object Net.Sockets.TcpClient
    try { $task = $client.ConnectAsync('127.0.0.1',$Port); if (!$task.Wait(500)) { return $false }; return $client.Connected } catch { return $false } finally { $client.Dispose() }
}
# Ask PHP whether the default local connection (127.0.0.1:3306, root, no password) is configured.
$connectionInfo = & $php (Join-Path $PSScriptRoot 'check-server.php') --settings
if ($LASTEXITCODE -ne 0) { throw 'Could not read the local connection settings.' }
$connectionInfo = $connectionInfo | ConvertFrom-Json
# Start the private MySQL server only for the default connection and only when nothing listens on port 3306.
# It is installed first if missing; then the script waits up to about 10 seconds for the port.
if ($connectionInfo.defaultLocal -and !(Test-Port 3306)) {
    $mysqld = Join-Path $MySQLHome 'server\bin\mysqld.exe'
    if (!(Test-Path -LiteralPath $mysqld)) { & (Join-Path $PSScriptRoot 'install-mysql.ps1') -MySQLHome $MySQLHome }
    $options = Join-Path $MySQLHome 'my.ini'
    if (!(Test-Path -LiteralPath $options)) { throw 'MySQL settings are missing. Keep the existing data and review the installation.' }
    Start-Process -FilePath $mysqld -ArgumentList ('--defaults-file="' + $options + '"') -WindowStyle Hidden | Out-Null
    for ($attempt=0; $attempt -lt 40 -and !(Test-Port 3306); $attempt++) { Start-Sleep -Milliseconds 250 }
}
# Whichever server is configured, it must be a genuine MySQL server that accepts the connection.
& $php (Join-Path $PSScriptRoot 'check-server.php')
if ($LASTEXITCODE -ne 0) { throw 'Start the MySQL server selected in your connection settings. The default local setup uses port 3306; do not start the XAMPP database button on the same port.' }
& $php (Join-Path $PSScriptRoot 'configure-phpmyadmin.php') $XamppPath $MySQLHome
if ($LASTEXITCODE -ne 0) { throw 'Could not prepare phpMyAdmin. Read the message above; existing settings were preserved.' }
# Start XAMPP Apache only when nothing answers on port 80 yet, and wait for it the same way.
if (!(Test-Port 80)) {
    $apache = Join-Path $XamppPath 'apache\bin\httpd.exe'
    if (!(Test-Path -LiteralPath $apache)) { throw 'XAMPP Apache was not found.' }
    Start-Process -FilePath $apache -ArgumentList ('-d "' + (Join-Path $XamppPath 'apache') + '"') -WindowStyle Hidden | Out-Null
    for ($attempt=0; $attempt -lt 40 -and !(Test-Port 80); $attempt++) { Start-Sleep -Milliseconds 250 }
}
if (!(Test-Port 80)) { throw 'Apache did not become available on port 80. Open the XAMPP Control Panel and check its port and error log.' }
# Apache serves the copy of the project in XAMPP's htdocs\BrainLoop folder, so that copy must exist.
$htdocs = [IO.Path]::GetFullPath((Join-Path $XamppPath 'htdocs')).TrimEnd('\')
$installed = Join-Path $htdocs 'BrainLoop'
if (!(Test-Path -LiteralPath (Join-Path $installed 'index.php'))) { throw 'Copy the complete BrainLoop folder into C:\xampp\htdocs\BrainLoop before opening the website.' }
$url = 'http://localhost/BrainLoop/index.php'
# Load the home page once and check that it really is BrainLoop before opening the browser.
try {
    $page = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10
    if ([int]$page.StatusCode -ne 200 -or $page.Content -notmatch 'BrainLoop') { throw 'Unexpected response' }
} catch { throw "BrainLoop did not load from $url. Check Apache, the complete htdocs folder and the MySQL connection; other running servers were left unchanged." }
Write-Host "BrainLoop is available at $url"
if (!$NoBrowser) { Start-Process $url }
