; Pemasang paket gratis RAPORA. Dibuat oleh .github/workflows/installer.yml, lihat paket-windows/README.md.
#define Versi GetEnv("RAPOR_VERSI")
#if Versi == ""
  #define Versi "0.0.0"
#endif

[Setup]
AppId={{8763737F-4E54-4ABB-B4E0-88F7626CAA97}
AppName=RAPORA
AppVersion={#Versi}
AppVerName=RAPORA {#Versi}
AppPublisher=RAPORA
AppPublisherURL=https://github.com/GloriousAlwathan01/rapor-sma-template
DefaultDirName=C:\RaporSMA
DisableProgramGroupPage=yes
DirExistsWarning=no
UsePreviousAppDir=yes
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
OutputDir=..\build\keluaran
OutputBaseFilename=Pasang RAPORA {#Versi}
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
CloseApplications=no
RestartIfNeededByRun=no
UninstallDisplayName=RAPORA
SetupIconFile=ikon.ico
UninstallDisplayIcon={app}\paket\ikon.ico
LicenseFile=..\build\LISENSI.txt
SetupLogging=yes

[Languages]
Name: "id"; MessagesFile: "..\build\Indonesian.isl"

[Messages]
id.WelcomeLabel2=RAPORA, Smart Academic Reporting System, akan dipasang di komputer ini dan menyala sendiri setiap komputer dinyalakan. Guru lain membukanya lewat WiFi sekolah.%n%nBila sudah pernah dipasang, data rapor tetap ada dan dicadangkan dulu sebelum diperbarui.
id.SelectDirLabel3=Pilih folder tanpa spasi, di diska yang jarang diformat ulang. Data rapor disimpan di subfolder "data".
id.FinishedLabel=RAPORA sudah terpasang dan menyala. Buka pintasan "RAPORA" di desktop untuk mengisi nama sekolah dan akun admin.

[InstallDelete]
; versi lama dibuang dulu supaya tidak ada berkas sisa. Folder data tidak disentuh.
Type: filesandordirs; Name: "{app}\app"
Type: filesandordirs; Name: "{app}\php"
Type: filesandordirs; Name: "{app}\apache"
Type: filesandordirs; Name: "{app}\paket"
; pintasan dari versi sebelum bernama RAPORA
Type: files; Name: "{autodesktop}\Rapor SMA.lnk"
Type: filesandordirs; Name: "{autoprograms}\Rapor SMA"
Type: files; Name: "{app}\Buka Rapor SMA.url"

[Dirs]
Name: "{app}\data"; Flags: uninsneveruninstall

[Files]
Source: "..\build\app\*"; DestDir: "{app}\app"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "..\build\php\*"; DestDir: "{app}\php"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "..\build\apache\*"; DestDir: "{app}\apache"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "siapkan.php"; DestDir: "{app}\paket"; Flags: ignoreversion
Source: "*.templat"; DestDir: "{app}\paket"; Flags: ignoreversion
Source: "layanan.cmd"; DestDir: "{app}\paket"; Flags: ignoreversion
Source: "ikon.ico"; DestDir: "{app}\paket"; Flags: ignoreversion
Source: "PETUNJUK.txt"; DestDir: "{app}"; Flags: ignoreversion isreadme
Source: "..\build\vc_redist.x64.exe"; DestDir: "{tmp}"; Flags: deleteafterinstall

[Icons]
Name: "{autodesktop}\RAPORA"; Filename: "{app}\Buka RAPORA.url"; IconFilename: "{app}\paket\ikon.ico"
Name: "{autoprograms}\RAPORA\Buka RAPORA"; Filename: "{app}\Buka RAPORA.url"; IconFilename: "{app}\paket\ikon.ico"
Name: "{autoprograms}\RAPORA\Folder cadangan"; Filename: "{app}\data\storage\app\cadangan"
Name: "{autoprograms}\RAPORA\Petunjuk"; Filename: "{app}\PETUNJUK.txt"

[Run]
Filename: "{tmp}\vc_redist.x64.exe"; Parameters: "/install /quiet /norestart"; StatusMsg: "Memasang pustaka Microsoft Visual C++..."; Flags: runhidden waituntilterminated
Filename: "{app}\php\php.exe"; Parameters: "-n ""{app}\paket\siapkan.php"" ""{app}"""; StatusMsg: "Menyiapkan server..."; Flags: runhidden waituntilterminated
Filename: "{app}\php\php.exe"; Parameters: """{app}\app\artisan"" rapor:windows --no-interaction"; WorkingDir: "{app}\app"; StatusMsg: "Menyiapkan database..."; Flags: runhidden waituntilterminated
Filename: "{app}\paket\layanan.cmd"; StatusMsg: "Menyalakan aplikasi..."; Flags: runhidden waituntilterminated
Filename: "{app}\Buka RAPORA.url"; Description: "Buka RAPORA sekarang"; Flags: postinstall shellexec nowait skipifsilent

[UninstallRun]
Filename: "{app}\paket\layanan.cmd"; Parameters: "hapus"; RunOnceId: "HapusLayanan"; Flags: runhidden waituntilterminated

[UninstallDelete]
Type: files; Name: "{app}\Buka RAPORA.url"

[Code]
{ Sebelum berkas diganti: hentikan layanan dan buat cadangan dengan versi yang lama. }
function PrepareToInstall(var NeedsRestart: Boolean): String;
var
  Kode: Integer;
begin
  Result := '';
  if FileExists(ExpandConstant('{app}\paket\layanan.cmd')) then
    Exec(ExpandConstant('{app}\paket\layanan.cmd'), 'hapus', '', SW_HIDE, ewWaitUntilTerminated, Kode);
  if FileExists(ExpandConstant('{app}\php\php.exe')) and FileExists(ExpandConstant('{app}\data\rapor.sqlite')) then
  begin
    Exec(ExpandConstant('{app}\php\php.exe'), '"' + ExpandConstant('{app}\app\artisan') + '" rapor:cadangan --ket="sebelum pembaruan"', ExpandConstant('{app}\app'), SW_HIDE, ewWaitUntilTerminated, Kode);
    if Kode <> 0 then
      Result := 'Cadangan sebelum pembaruan gagal dibuat, jadi pembaruan dibatalkan supaya data aman. Hubungi pengelola aplikasi.';
  end;
end;

procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
begin
  if CurUninstallStep = usPostUninstall then
    MsgBox('Aplikasi sudah dilepas. Data rapor dan cadangannya tetap tersimpan di ' + ExpandConstant('{app}\data') + '. Hapus folder itu sendiri bila memang tidak dipakai lagi.', mbInformation, MB_OK);
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;
  if (CurPageID = wpSelectDir) and (Pos(' ', WizardDirValue) > 0) then
  begin
    MsgBox('Pilih folder yang namanya tanpa spasi, misalnya C:\RaporSMA.', mbError, MB_OK);
    Result := False;
  end;
end;
