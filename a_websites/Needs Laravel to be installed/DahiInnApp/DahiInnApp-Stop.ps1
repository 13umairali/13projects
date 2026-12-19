$Root = 'C:\Laragon\www\DahiInnApp'
$Port = 8003
$DbPort = 3307
$Php = Join-Path $Root 'runtime\php\php.exe'
$Db = Join-Path $Root 'runtime\mariadb'
$WinProf = Join-Path $Root 'runtime\window-profile'
$ProgressPreference = 'SilentlyContinue'
function Port-Open([int]$p) { try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', $p); $c.Close(); return $true } catch { return $false } }Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.ExecutablePath -and ($_.ExecutablePath -like ($Root + '*')) } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
if (Port-Open $DbPort) {
    $m = Select-String -Path (Join-Path $Root '.env') -Pattern '^DB_PASSWORD=(.*)$' | Select-Object -First 1
    $pw = if ($m) { $m.Matches[0].Groups[1].Value } else { '' }
    $adm = @('mariadb-admin.exe', 'mysqladmin.exe') | ForEach-Object { Join-Path $Db ('bin\' + $_) } | Where-Object { Test-Path $_ } | Select-Object -First 1
    if ($adm) { & $adm '-h127.0.0.1' ('-P' + $DbPort) '-uroot' ('--password=' + $pw) 'shutdown' 2>$null | Out-Null }
    for ($i = 0; $i -lt 20 -and (Port-Open $DbPort); $i++) { Start-Sleep -Seconds 1 }
}
Get-CimInstance Win32_Process -Filter "Name='mariadbd.exe' OR Name='mysqld.exe'" | Where-Object { $_.ExecutablePath -and ($_.ExecutablePath -like ($Db + '*')) } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }