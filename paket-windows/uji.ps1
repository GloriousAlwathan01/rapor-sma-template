# Memasang di Windows GitHub Actions, menyelesaikan pemasangan lewat halaman web, lalu menguji cadangan, pembaruan, dan pelepasan.
param([string]$Pemasang)
$ErrorActionPreference = 'Stop'
$akar = 'C:\RaporSMA'
$hasil = @()
function Cek($nama, $syarat) { if (-not $syarat) { throw "GAGAL: $nama" }; $script:hasil += "ok    $nama"; Write-Host "ok    $nama" }
function Pasang() {
  Write-Host 'Memasang...'
  # WaitForExit, bukan -Wait, karena -Wait ikut menunggu proses turunan seperti layanan
  $p = Start-Process -FilePath $Pemasang -ArgumentList '/VERYSILENT', '/SUPPRESSMSGBOXES', '/NORESTART', "/LOG=$env:RUNNER_TEMP\pasang.log" -PassThru
  if (-not $p.WaitForExit(600000)) { throw 'Pemasang tidak selesai dalam 10 menit' }
  Cek "pemasang selesai (kode $($p.ExitCode))" ($p.ExitCode -eq 0)
}
function Menyala() { $b = (Get-Date).AddSeconds(30); while ((Get-Date) -lt $b -and (Get-Service RaporSMA -ErrorAction SilentlyContinue).Status -ne 'Running') { Start-Sleep 1 }; (Get-Service RaporSMA).Status -eq 'Running' }
function Php($perintah) { & "$akar\php\php.exe" -r $perintah }
function Jumlah($tabel) { [int](Php "echo (new PDO('sqlite:C:/RaporSMA/data/rapor.sqlite'))->query('select count(*) from $tabel')->fetchColumn();") }
function Buka($jalur, $sesi, $isi = $null) {
  $u = "http://localhost:$port$jalur"
  Write-Host "  buka $jalur"
  if ($isi) { return Invoke-WebRequest $u -Method Post -Body $isi -WebSession $sesi -UseBasicParsing -MaximumRedirection 5 -TimeoutSec 120 }
  Invoke-WebRequest $u -WebSession $sesi -UseBasicParsing -TimeoutSec 120
}
function Token($h) { [regex]::Match($h.Content, 'name="_token" value="([^"]+)"').Groups[1].Value }

Pasang
$port = (Get-Content "$akar\data\port.txt").Trim()
Cek "layanan berjalan" (Menyala)
Cek "layanan menyala otomatis" ((Get-Service RaporSMA).StartType -eq 'Automatic')
Cek "aturan firewall" ($null -ne (Get-NetFirewallRule -DisplayName 'Rapor SMA' -ErrorAction SilentlyContinue))
Cek "jadwal cadangan" ($null -ne (Get-ScheduledTask -TaskPath '\Rapor SMA\' -ErrorAction SilentlyContinue))
Cek "pintasan desktop" (Test-Path "$env:PUBLIC\Desktop\Rapor SMA.lnk")

$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$h = Buka '/pasang' $s
Cek "halaman pemasangan tanpa kode dan tanpa isian database" ($h.Content -match 'Pasang aplikasi rapor' -and $h.Content -notmatch 'Kode pemasangan' -and $h.Content -notmatch 'Nama database')
$h = Buka '/pasang' $s @{ _token = (Token $h); sekolah = 'SMA Uji Windows'; kurikulum = 'merdeka'; nama = 'Admin Uji'; nama_pengguna = 'admin'; sandi = 'sandi-uji-panjang'; sandi_confirmation = 'sandi-uji-panjang' }
Cek "pemasangan lewat halaman web selesai" ($h.Content -match 'Pemasangan berhasil')
$h = Buka '/masuk' $s @{ _token = (Token $h); nama_pengguna = 'admin'; sandi = 'sandi-uji-panjang' }
Cek "masuk sebagai admin dan alamat WiFi tampil" ($h.Content -match 'Alamat untuk guru lain')
& "$akar\php\php.exe" "$akar\app\artisan" rapor:contoh --sandi=sandi-contoh-1 | Out-Host
$murid = Jumlah 'murid'
Cek "data contoh masuk ($murid murid)" ($murid -gt 50)
$h = Buka '/kelas/1/cetak/data?semester=1' $s
Cek "isi cetakan terbaca" ($h.Content -match '"rapor"')
$h = Buka '/cetak.js' $s
Cek "berkas statis dilayani Apache" ($h.StatusCode -eq 200 -and $h.Headers['Content-Type'] -match 'javascript')

Start-ScheduledTask -TaskPath '\Rapor SMA\' -TaskName 'Cadangan harian'
$batas = (Get-Date).AddSeconds(90)
while ((Get-Date) -lt $batas -and -not (Get-ChildItem "$akar\data\storage\app\cadangan\*.jsonl.gz" -ErrorAction SilentlyContinue)) { Start-Sleep 3 }
Cek "cadangan harian dibuat" ((Get-ChildItem "$akar\data\storage\app\cadangan\*.jsonl.gz").Count -ge 1)

# pembaruan: pasang ulang di atas yang lama
Pasang
Cek "data tetap ada setelah pembaruan" ((Jumlah 'murid') -eq $murid)
Cek "cadangan sebelum pembaruan" ((Get-ChildItem "$akar\data\storage\app\cadangan\*sebelum pembaruan*").Count -ge 1)
Cek "layanan menyala lagi" (Menyala)
Cek "port tetap $port" ((Get-Content "$akar\data\port.txt").Trim() -eq $port)
$s2 = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$h = Buka '/masuk' $s2
$h = Buka '/masuk' $s2 @{ _token = (Token $h); nama_pengguna = 'admin'; sandi = 'sandi-uji-panjang' }
Cek "akun lama tetap bisa masuk" ($h.Content -match 'Alamat untuk guru lain')

# pelepasan: data tetap tersimpan
$p = Start-Process -FilePath "$akar\unins000.exe" -ArgumentList '/VERYSILENT', '/SUPPRESSMSGBOXES', '/NORESTART' -PassThru
$p.WaitForExit(300000) | Out-Null
Start-Sleep 5
Cek "layanan dilepas" ($null -eq (Get-Service RaporSMA -ErrorAction SilentlyContinue))
Cek "data tetap ada setelah dilepas" (Test-Path "$akar\data\rapor.sqlite")
Write-Host ($hasil.Count.ToString() + ' pemeriksaan lolos')
