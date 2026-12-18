# Menyalin aplikasi (dengan vendor tanpa pustaka pengembangan) ke build\app, lalu menyusun berkas lisensi.
$ErrorActionPreference = 'Stop'
$akar = Resolve-Path (Join-Path $PSScriptRoot '..')
$b = Join-Path $akar 'build'
$app = Join-Path $b 'app'
Remove-Item -Recurse -Force $app -ErrorAction SilentlyContinue
robocopy (Join-Path $akar 'aplikasi') $app /E /NFL /NDL /NJH /NJS /XD tests node_modules .git /XF .env .phpunit.result.cache phpunit.xml Dockerfile compose.yaml .dockerignore | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy gagal $LASTEXITCODE" }
Get-ChildItem "$app\bootstrap\cache\*.php" -ErrorAction SilentlyContinue | Remove-Item
Get-ChildItem "$app\storage" -Recurse -File | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item
'Paket Windows: .env, database, dan storage ada di folder data di samping folder app.' | Set-Content "$app\paket-windows.txt"
$lisensi = @(
  'Rapor SMA dirilis dengan lisensi GNU AGPL versi 3 atau sesudahnya. Kode sumber: https://github.com/GloriousAlwathan01/rapor-sma-template', '',
  (Get-Content "$app\LICENSE" -Raw), '', '===== Pustaka pihak ketiga =====', (Get-Content "$app\LISENSI-PIHAK-KETIGA.md" -Raw),
  '', '===== PHP =====', (Get-Content "$b\php\license.txt" -Raw), '', '===== Apache HTTP Server =====', (Get-Content "$b\apache\LICENSE.txt" -Raw)
)
$lisensi -join "`r`n" | Set-Content "$b\LISENSI.txt" -Encoding UTF8
