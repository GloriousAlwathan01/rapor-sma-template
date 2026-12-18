# Situs dokumentasi

Sumber situs https://gloriousalwathan01.github.io/rapor-sma-template/. Diterbitkan otomatis oleh `.github/workflows/situs.yml` setiap ada perubahan di `main`.

- `halaman/`: isi setiap halaman, potongan HTML. Baris pertamanya berisi judul dan ringkasan.
- `gambar/`: tangkapan layar versi server dengan data contoh. Jangan pernah memakai data murid asli.
- `gaya.css`: tampilan.
- `rakit.py`: menyatukan semuanya beserta demo dari `dist/`.

Melihat hasilnya di komputer sendiri:

```bash
python3 situs/rakit.py _site
cd _site && python3 -m http.server 8000
```
