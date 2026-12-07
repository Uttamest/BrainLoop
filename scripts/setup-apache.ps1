param([string]$XamppPath = 'C:\xampp')
# Adds the BrainLoop virtual host (http://brainloop.localhost) to XAMPP's Apache configuration.
# The current configuration is tested first, backed up, and restored if Apache rejects the change.
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$httpd = Join-Path $XamppPath 'apache\bin\httpd.exe'
$vhosts = Join-Path $XamppPath 'apache\conf\extra\httpd-vhosts.conf'
$template = Join-Path $PSScriptRoot 'xampp-vhost.conf'
if (-not (Test-Path -LiteralPath $httpd) -or -not (Test-Path -LiteralPath $vhosts)) { throw 'XAMPP Apache was not found. Supply -XamppPath with your installation folder.' }
# httpd -t only checks the configuration. Stop now if it already has errors, before anything is changed.
& $httpd -t 2>&1 | ForEach-Object { "$PSItem" }
if ($LASTEXITCODE -ne 0) { throw 'Existing Apache configuration is invalid. It was not changed.' }
$existing = [IO.File]::ReadAllText($vhosts)
# The marker line shows that an earlier run already added the BrainLoop block.
$marker = '# BEGIN BrainLoop local host'
if ($existing.Contains($marker)) {
    Write-Output 'BrainLoop Apache configuration is already installed.'
    exit
}
# Apache paths use forward slashes. The template's example path is replaced with this project's public folder.
$publicRoot = (Join-Path $projectRoot 'public').Replace('\','/')
$defaultRoot = (Join-Path $XamppPath 'htdocs').Replace('\','/')
$definition = [IO.File]::ReadAllText($template).Replace('C:/Users/acer/OneDrive/Desktop/BrainLoop/public', $publicRoot)
$block = "`r`n$marker`r`n"
# When XAMPP has no active named hosts, retain its original localhost document root.
if (-not [regex]::IsMatch($existing, '(?im)^\s*<VirtualHost\s')) {
    $block += "<VirtualHost *:80>`r`n    ServerName localhost`r`n    DocumentRoot `"$defaultRoot`"`r`n</VirtualHost>`r`n`r`n"
}
$block += $definition + "`r`n# END BrainLoop local host`r`n"
# Keep a time-stamped backup, then write the new file as UTF-8 without a byte order mark.
$backup = $vhosts + '.brainloop-backup-' + (Get-Date -Format 'yyyyMMdd-HHmmssfff')
Copy-Item -LiteralPath $vhosts -Destination $backup
[IO.File]::WriteAllText($vhosts, $existing + $block, [Text.UTF8Encoding]::new($false))
# Test the new configuration. If Apache rejects it, copy the backup back over the changed file.
try {
    & $httpd -t 2>&1 | ForEach-Object { "$PSItem" }
    if ($LASTEXITCODE -ne 0) { throw 'Apache rejected the new configuration.' }
} catch {
    Copy-Item -LiteralPath $backup -Destination $vhosts -Force
    throw "Apache configuration was restored from backup: $($_.Exception.Message)"
}
Write-Output 'BrainLoop is configured at http://brainloop.localhost . Start or restart Apache in XAMPP.'
Write-Output "Original Apache configuration backup: $backup"
