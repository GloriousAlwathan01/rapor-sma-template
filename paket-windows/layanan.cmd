@echo off
rem Memasang atau melepas layanan Windows RAPORA. Nama layanannya tetap RaporSMA supaya pembaruan dari versi lama berjalan. Dipanggil oleh pemasang.
setlocal
set "AKAR=%~dp0.."
for %%I in ("%AKAR%") do set "AKAR=%%~fI"
set "PORT=80"
if exist "%AKAR%\data\port.txt" set /p PORT=<"%AKAR%\data\port.txt"
if /i "%~1"=="hapus" goto hapus
if /i "%~1"=="henti" goto henti

"%AKAR%\apache\bin\httpd.exe" -k install -n RaporSMA -f "%AKAR%\apache\conf\httpd.conf"
sc config RaporSMA start= auto DisplayName= "RAPORA" >nul
sc description RaporSMA "RAPORA, Smart Academic Reporting System. Matikan hanya bila komputer ini tidak dipakai sebagai server rapor." >nul
sc failure RaporSMA reset= 86400 actions= restart/5000/restart/5000/restart/60000 >nul
reg add "HKLM\SYSTEM\CurrentControlSet\Services\RaporSMA" /v Environment /t REG_MULTI_SZ /d "PATH=%AKAR%\php;%SystemRoot%\system32;%SystemRoot%" /f >nul
sc start RaporSMA >nul
rem tunggu sampai benar-benar berjalan
for /l %%i in (1,1,30) do (
    sc query RaporSMA | find "RUNNING" >nul && goto berjalan
    timeout /t 1 /nobreak >nul
)
:berjalan

rem hanya perangkat di jaringan yang sama, misalnya WiFi sekolah, yang bisa membuka
netsh advfirewall firewall delete rule name="RAPORA" >nul 2>&1
netsh advfirewall firewall add rule name="RAPORA" dir=in action=allow protocol=TCP localport=%PORT% remoteip=localsubnet profile=any >nul

schtasks /Create /F /TN "RAPORA\Cadangan harian" /SC DAILY /ST 13:00 /RU SYSTEM /RL HIGHEST /TR "\"%AKAR%\php\php.exe\" \"%AKAR%\app\artisan\" rapor:cadangan" >nul
schtasks /Create /F /TN "RAPORA\Cadangan saat menyala" /SC ONSTART /DELAY 0010:00 /RU SYSTEM /RL HIGHEST /TR "\"%AKAR%\php\php.exe\" \"%AKAR%\app\artisan\" rapor:cadangan" >nul
exit /b 0

:henti
sc stop RaporSMA >nul 2>&1
for /l %%i in (1,1,30) do (
    sc query RaporSMA | find "STOPPED" >nul && exit /b 0
    sc query RaporSMA >nul 2>&1 || exit /b 0
    timeout /t 1 /nobreak >nul
)
exit /b 0

:hapus
call "%~f0" henti
sc delete RaporSMA >nul 2>&1
rem nama lama dan baru sama-sama dihapus
for %%n in ("Rapor SMA" "RAPORA") do (
    netsh advfirewall firewall delete rule name=%%n >nul 2>&1
    schtasks /Delete /F /TN "%%~n\Cadangan harian" >nul 2>&1
    schtasks /Delete /F /TN "%%~n\Cadangan saat menyala" >nul 2>&1
)
exit /b 0
