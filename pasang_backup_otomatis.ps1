$ErrorActionPreference = 'Stop'

$direktoriAplikasi = Split-Path -Parent $MyInvocation.MyCommand.Path
$direktoriXampp = Split-Path -Parent (Split-Path -Parent $direktoriAplikasi)
$php = Join-Path $direktoriXampp 'php\php.exe'
$skripBackup = Join-Path $direktoriAplikasi 'api\backup_database.php'

if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
    throw "PHP XAMPP tidak ditemukan: $php"
}
if (-not (Test-Path -LiteralPath $skripBackup -PathType Leaf)) {
    throw "Skrip backup tidak ditemukan: $skripBackup"
}

$identitas = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$pengaturan = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Minutes 30)
$aksi = New-ScheduledTaskAction `
    -Execute $php `
    -Argument ('"{0}" --otomatis' -f $skripBackup) `
    -WorkingDirectory $direktoriAplikasi
$pemilik = New-ScheduledTaskPrincipal -UserId $identitas -LogonType S4U -RunLevel Limited
$hariBackupSore = @('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')
$pemicuSore = New-ScheduledTaskTrigger -Weekly -DaysOfWeek $hariBackupSore -At '4:30PM'
$pemicuSabtu = New-ScheduledTaskTrigger -Weekly -DaysOfWeek Saturday -At '1:30PM'

Register-ScheduledTask `
    -TaskName 'Service Database Backup 16.30' `
    -Description 'Backup database Service setiap Minggu-Jumat pukul 16.30.' `
    -Action $aksi `
    -Trigger $pemicuSore `
    -Settings $pengaturan `
    -Principal $pemilik `
    -Force | Out-Null

Register-ScheduledTask `
    -TaskName 'Service Database Backup Sabtu 13.30' `
    -Description 'Backup database Service setiap Sabtu pukul 13.30.' `
    -Action $aksi `
    -Trigger $pemicuSabtu `
    -Settings $pengaturan `
    -Principal $pemilik `
    -Force | Out-Null

Write-Host 'Jadwal backup berhasil dipasang: Minggu-Jumat pukul 16.30 dan Sabtu pukul 13.30.'
Write-Host 'File backup tersimpan di folder backup_service pada direktori XAMPP.'
