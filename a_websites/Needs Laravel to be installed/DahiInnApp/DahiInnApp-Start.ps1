$Root = 'C:\Laragon\www\DahiInnApp'
$Port = 8003
$DbPort = 3307
$Php = Join-Path $Root 'runtime\php\php.exe'
$Db = Join-Path $Root 'runtime\mariadb'
$WinProf = Join-Path $Root 'runtime\window-profile'
$ProgressPreference = 'SilentlyContinue'
function Port-Open([int]$p) { try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', $p); $c.Close(); return $true } catch { return $false } }Set-Location $Root
if (-not (Port-Open $DbPort)) {
    $exe = @('mariadbd.exe', 'mysqld.exe') | ForEach-Object { Join-Path $Db ('bin\' + $_) } | Where-Object { Test-Path $_ } | Select-Object -First 1
    Start-Process -FilePath $exe -ArgumentList ('--defaults-file="' + (Join-Path $Db 'my.ini') + '"') -WindowStyle Hidden
    for ($i = 0; $i -lt 60 -and -not (Port-Open $DbPort); $i++) { Start-Sleep -Seconds 1 }
}
if (-not (Port-Open $Port)) {
    Start-Process -FilePath $Php -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', ('--port=' + $Port)) -WorkingDirectory $Root -WindowStyle Hidden
    for ($i = 0; $i -lt 30 -and -not (Port-Open $Port); $i++) { Start-Sleep -Seconds 1 }
}
$url = 'http://127.0.0.1:' + $Port + '/'
$browser = @(
    "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe",
    "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe",
    "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
    "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1
if ($browser) {
    New-Item -ItemType Directory -Force -Path $WinProf | Out-Null
    Start-Process -FilePath $browser -ArgumentList @(('--app=' + $url), ('--user-data-dir="' + $WinProf + '"'), '--no-first-run', '--disable-features=msEdgeSidebarV2')
    Start-Sleep -Seconds 6
    while (Get-CimInstance Win32_Process -Filter "Name='msedge.exe' OR Name='chrome.exe'" | Where-Object { $_.CommandLine -and ($_.CommandLine -like ('*' + $WinProf + '*')) }) { Start-Sleep -Seconds 3 }
    & (Join-Path $Root 'DahiInnApp-Stop.ps1')
} else {
    Start-Process $url
}