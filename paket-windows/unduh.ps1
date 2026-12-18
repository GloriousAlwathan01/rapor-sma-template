# Mengunduh PHP, Apache, dan pustaka Visual C++ untuk paket Windows. Dipakai di GitHub Actions.
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$b = Join-Path $PSScriptRoot '..\build'
New-Item -ItemType Directory -Force $b | Out-Null
$ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'

# PHP versi thread safe, karena dipasang sebagai modul Apache
$rilis = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'
$php = $rilis.'8.4'.'ts-vs17-x64'.zip
Invoke-WebRequest "https://windows.php.net/downloads/releases/$($php.path)" -OutFile "$b\php.zip" -UserAgent $ua
if ((Get-FileHash "$b\php.zip" -Algorithm SHA256).Hash -ne $php.sha256.ToUpper()) { throw 'Sidik PHP tidak cocok' }
Expand-Archive "$b\php.zip" "$b\php" -Force
Write-Host "PHP $($rilis.'8.4'.version)"

# Apache dari Apache Lounge, dibuat dengan Visual Studio 17 atau 18, sama-sama memakai pustaka Visual C++ 14
$hal = Invoke-WebRequest 'https://www.apachelounge.com/download/' -UserAgent $ua -UseBasicParsing
$semua = @($hal.Links | ForEach-Object { $_.href } | Where-Object { $_ -match 'httpd-2\.4\.\d+-\d+-[Ww]in64-VS1[78]\.zip$' })
$tautan = ($semua | Sort-Object { if ($_ -match 'VS18') { 0 } else { 1 } } | Select-Object -First 1)
if (-not $tautan) { $hal.Links | ForEach-Object { $_.href } | Where-Object { $_ -match 'httpd|zip' } | Write-Host; throw 'Tautan Apache tidak ditemukan' }
if ($tautan -notmatch '^https?:') { $tautan = 'https://www.apachelounge.com' + $tautan }
Invoke-WebRequest $tautan -OutFile "$b\apache.zip" -UserAgent $ua
Expand-Archive "$b\apache.zip" "$b\apache-zip" -Force
Move-Item "$b\apache-zip\Apache24" "$b\apache"
Remove-Item -Recurse -Force "$b\apache\htdocs", "$b\apache\manual", "$b\apache\cgi-bin" -ErrorAction SilentlyContinue
Write-Host "Apache $tautan"

# pustaka Visual C++ terbaru, berlaku untuk PHP (VS17) dan Apache (VS17 atau VS18)
try { Invoke-WebRequest 'https://aka.ms/vs/18/release/vc_redist.x64.exe' -OutFile "$b\vc_redist.x64.exe" -UserAgent $ua }
catch { Invoke-WebRequest 'https://aka.ms/vs/17/release/vc_redist.x64.exe' -OutFile "$b\vc_redist.x64.exe" -UserAgent $ua }
Invoke-WebRequest 'https://raw.githubusercontent.com/jrsoftware/issrc/main/Files/Languages/Unofficial/Indonesian.isl' -OutFile "$b\Indonesian.isl"
