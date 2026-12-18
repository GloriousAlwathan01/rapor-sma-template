# RAPORA

**Smart Academic Reporting System.** Aplikasi rapor SMA sumber terbuka untuk Kurikulum Merdeka dan Kurikulum 2013 (Kurtilas), kelas 10, 11, dan 12. Guru mengisi nilai, deskripsinya ditulis otomatis, lalu rapor dicetak ke PDF atau Excel. Aplikasinya satu file HTML dan jalan tanpa internet.

Panduan lengkap: **https://gloriousalwathan01.github.io/rapor-sma-template/**

![Dashboard admin](gambar/dashboard.png)

![Pengisian rapor murid](gambar/rapor-murid.png)

![Pengaturan warna](gambar/tampilan.png)

## Dua versi

| Versi | Untuk | Folder |
|---|---|---|
| **Demo**, satu file HTML | Mencoba alurnya di satu laptop. Data tersimpan di browser | folder utama repo |
| **Server** | Dipakai seluruh sekolah dari laptop atau HP mana pun | [`aplikasi/`](aplikasi/README.md) |

Versi server bisa dipasang dengan dua cara:

- **Di satu komputer sekolah, gratis:** unduh **Pasang RAPORA** dari [halaman rilis](../../releases/latest), jalankan di komputer TU, lalu guru membukanya lewat WiFi sekolah. Aplikasi, server web, dan database ada dalam satu pemasang. Petunjuknya ada di halaman rilis itu.
- **Di hosting:** lihat [aplikasi/README.md](aplikasi/README.md).

Data bisa dipindah antara keduanya lewat menu Cadangan.

## Coba sekarang

1. Unduh [`dist/aplikasi-rapor-sma.html`](dist/aplikasi-rapor-sma.html). Klik tombol unduh di halaman file itu.
2. Buka di Chrome atau Edge.
3. Pilih **Admin**, **Guru mapel**, atau **Wali kelas** untuk melihat data contoh.

Semua nama di data contoh adalah rekaan.

## Yang bisa dilakukan

- Login untuk admin, guru mapel, dan wali kelas
- Tujuan pembelajaran, nilai sumatif, dan nilai akhir
- Deskripsi otomatis sesuai nilai, dan tetap bisa diedit
- Kokurikuler, ekstrakurikuler, prestasi, kehadiran, dan catatan wali kelas
- Cetak rapor, sampul, identitas murid, dan leger
- Impor murid satu sekolah dari Excel milik sekolah, kelasnya dibuat otomatis
- Impor guru beserta akunnya, dan impor nilai per mapel
- Pengajuan dan penguncian rapor
- Nama kepala sekolah mengikuti masa jabatan, jadi rapor lama tetap benar
- Kurikulum Merdeka atau Kurtilas, dipilih untuk satu sekolah atau per kelas, dengan aturan nilai dan cara mengisi sendiri-sendiri
- Warna admin, wali kelas, guru mapel, dan halaman masuk bisa disesuaikan dengan logo sekolah
- Foto sekolah di halaman masuk
- Setiap jenis nilai (harian, PTS, PAS, kehadiran, ujian sekolah) bisa dipilih memengaruhi nilai rapor atau hanya dicatat

## Batasannya

- **Versi demo menyimpan data di satu browser.** Guru perlu memakai laptop yang sama, atau memindahkan data lewat cadangan di menu Data sekolah. Untuk dipakai seluruh sekolah, pakai versi server.
- **Hak akses antarperan baru berupa batas tampilan.** Jangan mengandalkannya untuk data yang harus dirahasiakan antarguru.
- **Data bisa hilang** bila data browser dihapus. Unduh cadangan secara berkala.
- Tidak terhubung ke Dapodik atau e-Rapor. Ini bukan aplikasi resmi kementerian.
- Periksa format, tujuan pembelajaran, dan batas nilai dengan kurikulum sekolah sebelum dipakai.

## Menyesuaikan untuk sekolah sendiri

Tanpa mengubah kode: buat akun admin, lalu isi menu **Data sekolah**. Nama, logo, kepala sekolah, batas nilai, dan ekstrakurikuler bisa diubah di sana. Warna dan foto halaman masuk ada di menu **Tampilan**.

Supaya isian awalnya langsung cocok, ubah file berikut lalu rakit ulang.

| File | Isi |
|---|---|
| `src/sekolah.js` | Nama aplikasi, identitas sekolah, kepala sekolah, ekstrakurikuler, dan muatan lokal |
| `src/logo.js` | Logo bawaan |
| `src/bank.js` | Daftar mata pelajaran dan tujuan pembelajaran |
| `src/k13.js` | Format dan kalimat deskripsi Kurikulum 2013 |

## Merakit dan menguji

Butuh Node.js 20 atau lebih baru. Uji otomatis juga butuh Google Chrome.

```bash
npm ci
npm run build
npm test
```

Hasilnya ada di `dist/aplikasi-rapor-sma.html`.

| File | Isi |
|---|---|
| `src/inti.js` | Aturan rapor, penyimpanan, dan enkripsi |
| `src/ekspor.js` | Pembuat PDF dan Excel |
| `src/kerangka.js` | Login, akun, menu, dan simpan otomatis |
| `src/dasbor.js` | Dashboard |
| `src/kelola.js` | Menu admin |
| `src/impor.js` | Impor murid dan guru satu sekolah |
| `src/hitung.js` | Jenis nilai yang dihitung, bobot, dan ujian sekolah |
| `src/kurikulum.js` | Pilihan kurikulum dan penggantiannya |
| `src/tampilan.js` | Warna tiap peran dan halaman masuk |
| `src/mengajar.js` | Nilai mapel, status, dan leger |
| `src/rapor.js` | Rapor murid dan cetak |
| `src/contoh.js` | Data contoh |
| `uji/alur.mjs` | Uji alur ketiga peran |

## Ikut mengembangkan

Laporan masalah dan pull request dipersilakan. Jalankan `npm run build` dan `npm test` sebelum mengirim.

**Jangan pernah mengirim data murid asli**, termasuk di tangkapan layar, file cadangan, dan hasil cetak. Pakai data contoh.

## Lisensi

Versi demo: [MIT](LICENSE). Boleh dipakai, diubah, dan dibagikan. Pustaka yang ikut dibundel tercantum di [PUSTAKA.md](PUSTAKA.md).

Versi server (`aplikasi/` dan `paket-windows/`): [AGPL-3.0](aplikasi/LICENSE) atau versi sesudahnya. Siapa pun boleh memakai, mengubah, dan memasangnya. Pihak yang menjalankan versi ubahan untuk orang lain wajib menyediakan kode sumbernya.
