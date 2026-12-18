# Paket Windows

Pemasang untuk paket gratis: aplikasi dipasang di satu komputer sekolah dan dibuka guru lewat WiFi sekolah.

| Bagian | Isi |
|---|---|
| Server web | Apache 2.4 dari Apache Lounge, dipasang sebagai layanan Windows "Rapor SMA" yang menyala sendiri |
| PHP | 8.4 thread safe, sebagai modul Apache |
| Database | SQLite, satu berkas di `data\rapor.sqlite` |
| Cadangan | Task Scheduler setiap hari pukul 13.00 dan setiap komputer dinyalakan |

Semua yang berubah ada di folder `data` di samping folder `app`: `.env`, database, cadangan, dan `storage`. Pembaruan mengganti `app`, `php`, dan `apache` saja, setelah membuat cadangan.

## Membuat pemasang

Dibuat otomatis oleh `.github/workflows/installer.yml` di Windows GitHub Actions, sekaligus diuji: memasang, menyelesaikan pemasangan lewat halaman web, mengisi data contoh, membuat cadangan, memperbarui di atasnya, lalu melepas. Hasilnya bisa diunduh dari halaman Actions, bagian Artifacts.

**Menerbitkan versi baru:** naikkan `versi` di `aplikasi/config/rapor.php`, lalu buat rilis baru di halaman Releases GitHub dengan tag `v` diikuti versinya, misalnya `v0.7.0`. Alur kerja ini membuat pemasangnya, mengujinya, lalu menempelkannya ke rilis itu. Bila catatan rilis dikosongkan, isinya diambil dari `CATATAN-RILIS.md`.

Untuk membuat sendiri di Windows: pasang Inno Setup 6 dan PHP 8.4 dengan Composer, lalu dari folder utama repo:

```powershell
cd aplikasi; composer install --no-dev --optimize-autoloader; cd ..
powershell -File paket-windows\unduh.ps1
powershell -File paket-windows\susun.ps1
$env:RAPOR_VERSI = '0.7.0'; & "C:\Program Files (x86)\Inno Setup 6\ISCC.exe" paket-windows\rapor.iss
```

| Berkas | Fungsi |
|---|---|
| `rapor.iss` | Naskah Inno Setup |
| `siapkan.php` | Menulis `php.ini` dan `httpd.conf` sesuai folder pemasangan, lalu memilih port 80 atau 8080 |
| `ikon.ico` | Ikon pintasan dan pemasang, dari `aplikasi/public/logo.svg` |
| `layanan.cmd` | Memasang dan melepas layanan, aturan firewall, dan jadwal cadangan |
| `unduh.ps1`, `susun.ps1` | Menyiapkan isi pemasang |
| `uji.ps1` | Uji di GitHub Actions |
