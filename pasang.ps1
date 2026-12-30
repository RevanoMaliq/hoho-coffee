# Memasang website HOHO Coffee di server Windows, lalu menyalakannya di belakang layar lewat Task Scheduler.
# Jalankan di PowerShell (Admin) milik server:
#   powershell -ExecutionPolicy Bypass -File C:\laragon\www\hoho-coffee\pasang.ps1
# Tidak mengubah Apache, php.ini, database, Laragon, atau website lain. Aman dijalankan ulang.
param([string]$Alamat = 'hoho.revanomaliq.my.id')

$ErrorActionPreference = 'Stop'
$tugas = 'HohoCoffee'
$folder = $PSScriptRoot

function Berhenti([string]$pesan) {
    Write-Host ''
    Write-Host "BERHENTI: $pesan" -ForegroundColor Red
    Write-Host 'Kirim tangkapan layar ini ke Claude.'
    exit 1
}

Write-Host ''
Write-Host "Memasang HOHO Coffee di $env:COMPUTERNAME" -ForegroundColor Green

if ($env:COMPUTERNAME -eq 'DESKTOP-S6JB2BS') { Berhenti 'Ini laptop, bukan server. Jalankan di dalam jendela Remote Desktop.' }
$saya = [Security.Principal.WindowsIdentity]::GetCurrent()
if (-not ([Security.Principal.WindowsPrincipal]$saya).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Berhenti 'Jendela ini belum Admin. Klik kanan Start, pilih PowerShell (Admin) atau Terminal (Admin).'
}

# PHP yang sama dengan Roti In. Kalau sudah berganti versi, dicari yang terbaru.
$php = $null
$calon = @('C:\laragon\bin\php\php-8.3.38-Win32-vs16-x64\php.exe')
$calon += @(Get-ChildItem 'C:\laragon\bin\php\php-8*\php.exe' -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | ForEach-Object { $_.FullName })
foreach ($p in $calon) {
    if (-not (Test-Path $p)) { continue }
    & $p -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'
    if ($LASTEXITCODE -eq 0) { $php = $p; break }
}
if (-not $php) { Berhenti 'PHP 8.3 tidak ditemukan di C:\laragon\bin\php.' }

# Hanya menghentikan HOHO Coffee sendiri, kalau sebelumnya sudah pernah dipasang.
if (Get-ScheduledTask -TaskName $tugas -ErrorAction SilentlyContinue) {
    Stop-ScheduledTask -TaskName $tugas
    Start-Sleep -Seconds 3
}

& $php "$folder\pasang.php" siapkan $Alamat
if ($LASTEXITCODE -ne 0) { Berhenti 'Pemasangan belum selesai. Penyebabnya tertulis di atas.' }
$server = Get-Content "$folder\storage\server.json" -Raw | ConvertFrom-Json

# Website berjalan tanpa hak admin, jadi folder ini perlu bisa ditulisi oleh akun biasa.
& icacls $folder /grant "$($saya.Name):(OI)(CI)M" /Q | Out-Null
if ($LASTEXITCODE -ne 0) { Berhenti 'Izin menulis untuk folder HOHO Coffee tidak bisa diatur.' }

Write-Host '  Menyalakan website'
$a = New-ScheduledTaskAction -Execute $php -Argument $server.argumen -WorkingDirectory "$folder\public"
$t = New-ScheduledTaskTrigger -AtStartup
$p = New-ScheduledTaskPrincipal -UserId $saya.Name -LogonType S4U
$s = New-ScheduledTaskSettingsSet -ExecutionTimeLimit 0 -RestartCount 99 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
Register-ScheduledTask -TaskName $tugas -Action $a -Trigger $t -Principal $p -Settings $s -Force | Out-Null
Start-ScheduledTask -TaskName $tugas

& $php "$folder\pasang.php" periksa
if ($LASTEXITCODE -ne 0) { Berhenti 'Website sudah dipasang, tetapi belum menjawab.' }

Write-Host ''
Write-Host 'BERHASIL. HOHO Coffee sudah menyala di server.' -ForegroundColor Green
Write-Host ''
Write-Host "  Buka di Chrome server : http://localhost:$($server.porta)"
Write-Host "  Akun panel            : $folder\AKUN-PANEL.txt"
Write-Host ''
Write-Host 'Jendela ini boleh ditutup.'
