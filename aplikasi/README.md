# RAPORA, versi server

Smart Academic Reporting System.

Dibuat dengan Laravel 13 dan MySQL atau MariaDB. Satu sekolah memakai satu pemasangan dan satu database sendiri.

**Status:** Tahap 6. Rapor sudah bisa diisi, diajukan, dikunci, dan dicetak. Hasil cetaknya belum diperiksa kurikulum, dan uji coba dengan data asli baru di Tahap 7, jadi jangan dipakai untuk data asli dulu.

## Syarat

- PHP 8.3 atau lebih baru, dengan ekstensi pdo_mysql, mbstring, openssl, fileinfo, ctype, dom, tokenizer, gd, zip, xmlreader, dan simplexml
- MySQL 8 atau MariaDB 10.6 ke atas
- Composer, hanya untuk mengunduh pustaka

## Menjalankan di laptop

Buat database kosong lebih dulu, lalu:

```bash
cd aplikasi
composer install
php -S localhost:8000 -t public jalankan.php
```

Buka http://localhost:8000. Halaman pemasangan muncul sendiri dan meminta kode dari file `storage/app/kode-pasang.txt`, isian database, nama sekolah, dan akun admin.

## Mencoba dengan Docker

Butuh Docker Desktop di Windows atau Mac, atau Docker Engine di Linux.

```bash
cd aplikasi
docker compose up -d --build
docker compose exec app cat storage/app/kode-pasang.txt
```

Buka http://localhost:8000, masukkan kode tadi, lalu isi database dengan host `db`, nama database `rapor`, pengguna `rapor`, dan kata sandi `coba-rapor-123`. Kata sandi itu bisa diganti lewat variabel `DB_PASSWORD` sebelum `docker compose up` pertama kali.

Untuk mengisi data contoh setelah pemasangan, tanpa menghapus akun admin yang baru dibuat:

```bash
docker compose exec app php artisan rapor:contoh --sandi=coba12345
```

Data tersimpan di volume `db` dan `storage`, jadi tidak hilang saat kontainer dimatikan. `docker compose down -v` menghapus semuanya.

Untuk dibuka dari luar jaringan, misalnya oleh guru lain, jalankan `cloudflared tunnel --url http://localhost:8000` di komputer yang sama, lalu bagikan alamat `https://...trycloudflare.com` yang muncul. Pakai data contoh saja, karena halaman masuknya terbuka ke internet selama tunnel menyala. Server bawaan PHP di kontainer ini cukup untuk mencoba bersama beberapa guru, bukan untuk dipakai seluruh sekolah.

## Paket Windows

Untuk sekolah tanpa hosting: satu pemasang `.exe` berisi aplikasi, Apache, PHP, dan database SQLite. Aplikasi menyala sendiri setiap komputer dinyalakan, dan guru membukanya lewat WiFi sekolah. Alamatnya ditampilkan di Dashboard admin. Pemasangnya dibuat dan diuji otomatis di GitHub Actions; caranya ada di [paket-windows/README.md](../paket-windows/README.md).

## Cadangan dan pindah data

Menu **Cadangan** untuk admin membuat, mengunduh, dan memulihkan cadangan seluruh data dalam satu berkas `.jsonl.gz`. Bentuknya sama untuk SQLite dan MySQL, jadi dipakai juga untuk pindah dari paket Windows ke hosting dan sebaliknya. Memulihkan mengganti seluruh data dalam satu transaksi: bila berkasnya rusak, data lama tetap utuh. Isi sebelumnya selalu dicadangkan dulu.

```bash
php artisan rapor:cadangan                 # ke storage/app/cadangan, 30 terakhir disimpan
php artisan rapor:pulihkan cadangan.jsonl.gz
```

Paket Windows membuat cadangan otomatis setiap hari pukul 13.00 dan setiap komputer dinyalakan. Di hosting, jalankan `php artisan schedule:run` lewat cron setiap menit supaya cadangan harian dibuat.

## Memasang di hosting

1. Jalankan `composer install --no-dev --optimize-autoloader` di laptop.
2. Unggah seluruh isi folder `aplikasi`, termasuk `vendor`. Jangan unggah file `.env` dari laptop.
3. Arahkan domain ke folder `public`. Bila hosting tidak bisa mengaturnya, taruh isi folder di folder utama domain. File `.htaccess` yang disertakan mengarahkan ke `public` dan menutup file lain. Ini hanya berlaku di Apache atau LiteSpeed. Di Nginx, domain harus diarahkan ke `public`.
4. Nyalakan HTTPS di panel hosting sebelum memasang, karena kata sandi dikirim lewat halaman itu.
5. Buat database kosong dan penggunanya di panel hosting.
6. Buka alamat domain, lalu isi halaman pemasangan.

Setelah berhasil, halaman pemasangan tertutup selama file `storage/app/terpasang` ada.

## Data contoh

Berisi 1 sekolah, 16 guru, 7 kelas, dan 80 murid. Semua namanya rekaan.

```bash
php artisan rapor:contoh --ulang --sandi=rahasia-demo
```

`--ulang` menghapus seluruh isi database sebelum mengisinya lagi. Tanpa `--sandi`, setiap akun mendapat kata sandi acak yang ditampilkan sekali.

## Memindahkan data dari versi demo

Di versi demo, buka menu Data sekolah, lalu unduh cadangan. Database tujuan harus belum berisi kelas atau murid.

```bash
php artisan rapor:pindah cadangan.json
```

Nilai, deskripsi, foto, dan status rapor ikut pindah. Kata sandi tidak ikut, jadi setiap akun mendapat kata sandi awal baru. Data sekolah yang diisi saat pemasangan diganti dengan data dari cadangan. Akun admin dari pemasangan tetap ada.

## Menyiapkan satu tahun ajaran

1. **Data sekolah:** identitas, logo, kepala sekolah, batas nilai, dan bobot.
2. **Murid, Impor dari Excel:** satu file untuk seluruh sekolah. Kelas dan mapelnya dibuat otomatis. Kolom dikenali dari judulnya, jadi daftar dari Dapodik bisa langsung dipakai.
3. **Guru dan akun:** impor daftar guru dari Excel, termasuk wali kelasnya. Kata sandi awal tampil sekali, jadi langsung salin.
4. **Kelas dan mapel:** pilih pengajar, lalu salin ke kelas setingkat.
5. **Mapel pilihan:** untuk kelas XI dan XII Kurikulum Merdeka.

Hasil pemeriksaan file selalu ditampilkan sebelum disimpan, lengkap dengan baris yang ditolak dan alasannya. Murid dikenali dari NISN, jadi file yang sama bisa diperbaiki dan diimpor lagi tanpa menjadi ganda.

Di akhir tahun, menu **Kenaikan kelas** mendaftarkan murid ke kelas baru. Kelas dan nilai tahun lama tidak berubah. Murid yang pindah kelas di semester 2 tetap tercatat di kelas lamanya untuk semester 1.

## Mengisi rapor

| Yang mengisi | Isinya | Halaman |
|---|---|---|
| Guru mapel | Nilai TP atau penilaian harian, PTS, PAS, dan deskripsi | Dashboard, lalu pilih mapel |
| Wali kelas | Kehadiran dan ujian khusus sekolah | Kelas, Kehadiran dan ujian sekolah |
| Wali kelas | Kokurikuler atau sikap, ekstrakurikuler, prestasi, catatan, dan keputusan akhir tahun | Kelas, lalu pilih murid |

- **Tabel nilai:** Enter dan panah memindahkan baris. Satu atau beberapa kolom dari Excel bisa langsung ditempel. Format Excel per mapel juga bisa diunduh, diisi, lalu diimpor.
- **Simpan otomatis:** isian disimpan di perangkat dulu, lalu dikirim. Bila koneksi putus, halaman ditutup, atau sesi berakhir, isian dikirim saat orang yang sama membuka aplikasi lagi di perangkat itu.
- **Dua orang mengubah isian yang sama:** orang kedua diminta memilih isian mana yang dipakai. Isian orang pertama tidak tertimpa diam-diam.
- **Kirim nilai:** setelah dikirim, nilai mapel itu terkunci. Guru bisa menariknya lagi, dan wali kelas bisa mengembalikannya.

**Excel rapor lama Kurikulum 2013:** admin membuka Kelas dan mapel, lalu Impor Excel rapor lama. Satu file berisi satu kelas dan satu semester. Hasil bacanya ditampilkan sebelum disimpan.

## Mengunci dan mencetak

1. **Wali kelas** membuka kelasnya, lalu menekan **Ajukan ke admin**. Setelah diajukan, isian kelas itu tidak bisa diubah siapa pun.
2. **Admin** memeriksa, lalu menekan **Kunci rapor**, atau **Kembalikan ke wali kelas** dengan alasan.
3. Rapor yang dikunci hanya bisa dibuka admin, juga dengan alasan. Alasannya tercatat di Catatan perubahan dan ditampilkan ke wali kelas.

Saat dikunci, isi rapor, pelengkap, dan leger kelas itu disalin. Rapor yang dikunci selalu dicetak dari salinan itu, jadi perubahan data sekolah, murid, atau aturan nilai sesudahnya tidak ikut tercetak. Selain itu, setiap penyimpanan dan penghapusan yang menyentuh semester yang dikunci ditolak di tingkat model, termasuk ubah dan hapus massal (`app/Models/Concerns/DijagaKunci.php`).

Menu **Cetak rapor** di halaman kelas membuat:

| Dokumen | Format | Untuk |
|---|---|---|
| Rapor semester | PDF atau Excel, A4 atau F4 | Satu kelas, satu murid, atau template kosong |
| Pelengkap rapor: sampul, identitas sekolah, identitas murid | PDF | Satu kelas, satu murid, atau template kosong |
| Leger nilai | PDF atau Excel | Satu kelas |

Berkasnya dibuat di browser dengan jsPDF dan ExcelJS, dengan tata letak yang sama dengan versi demo. Rapor yang belum dikunci bertanda DRAF di setiap halaman. Leger juga bisa dilihat langsung di menu **Leger nilai**.

## Tampilan

Menu **Tampilan** untuk admin mengatur warna admin, wali kelas, guru mapel, dan halaman masuk, serta foto, judul, dan kalimat di halaman masuk. Warna turunannya dihitung otomatis supaya tetap terbaca, juga dalam mode gelap.

## Akun dan hak akses

| Hak | Yang bisa dibuka |
|---|---|
| Admin | Semua kelas, akun, dan catatan perubahan |
| Kepala sekolah | Semua kelas, hanya melihat |
| Wali kelas | Seluruh isi kelas yang diwalikan |
| Guru mapel | Hanya mapel yang diajar di tiap kelas |

Admin dan Kepala sekolah dicentang di menu Guru dan akun. Wali kelas dan guru mapel mengikuti penugasan di kelas. Aturannya ada di `app/Policies/` dan diperiksa di server untuk setiap alamat.

- Akun baru mendapat kata sandi acak yang tampil sekali dan wajib diganti saat pertama masuk.
- Setelah 5 kali salah, percobaan untuk akun itu dari jaringan yang sama berhenti 5 menit.
- Sesi berakhir setelah 30 menit tanpa aktivitas. Lamanya diatur lewat `SESSION_LIFETIME` di `.env`.
- Mengganti atau mengatur ulang kata sandi mengeluarkan perangkat lain. Menonaktifkan akun berlaku seketika.

### Admin lupa kata sandi

Lewat pengelola file hosting, buat file `storage/app/pulihkan-admin.txt` berisi kode buatan sendiri, minimal 12 karakter. Buka `/pulihkan` di alamat aplikasi, lalu ketik kode itu. File dihapus otomatis setelah berhasil.

Bila ada terminal, cukup jalankan `php artisan rapor:sandi nama.pengguna`.

## Uji otomatis

```bash
php vendor/bin/phpunit
```

`tests/Unit/ParitasTest.php`, `tests/Unit/TemaTest.php`, `tests/Feature/LembarTest.php`, dan `tests/Feature/CetakTest.php` membandingkan perhitungan, warna, isi rapor, dan isi cetakan di server dengan versi demo. `tests/Feature/CadanganTest.php` memindahkan seluruh data contoh ke database lain lalu kembali, dan memastikan isinya sama. Isi variabel `UJI_MYSQL_HOST`, `UJI_MYSQL_DATABASE`, `UJI_MYSQL_USERNAME`, dan `UJI_MYSQL_PASSWORD` supaya ikut diuji pindah dari SQLite ke MySQL. Bila aturan di `src` berubah, buat ulang acuannya:

```bash
node alat/ekspor-acuan.mjs
```

## Isi folder

| Lokasi | Isi |
|---|---|
| `app/Rapor/` | Perhitungan nilai, deskripsi otomatis, impor Excel, pindah kelas, dan pemindahan data |
| `app/Models/` | Satu berkas untuk setiap tabel |
| `app/Http/` | Semua halaman dan pengamannya |
| `public/cetak.js` | Pembuat PDF dan Excel, disalin dari `src/ekspor.js` dan `k13.js` |
| `public/pustaka/` | jsPDF, jsPDF-AutoTable, dan ExcelJS |
| `public/isian.js` | Simpan otomatis, antrean saat koneksi putus, dan tabel nilai |
| `jalankan.php` | Menjalankan aplikasi di satu komputer tanpa Apache atau Nginx |
| `app/Policies/` | Aturan siapa boleh melihat dan mengisi apa |
| `database/migrations/` | Susunan tabel |
| `database/data/contoh.json` | Data contoh |
| `resources/data/rapor.json` | Daftar mapel, tujuan pembelajaran, dan kalimat deskripsi kedua kurikulum |

## Lisensi

[AGPL-3.0](LICENSE) atau versi sesudahnya. Siapa pun boleh memakai, mengubah, dan memasangnya. Pihak yang menjalankan versi ubahan untuk orang lain wajib menyediakan kode sumbernya. Lisensi Laravel dan huruf Plus Jakarta Sans ada di [LISENSI-PIHAK-KETIGA.md](LISENSI-PIHAK-KETIGA.md).
