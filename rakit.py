"""Merakit situs dokumentasi RAPORA untuk GitHub Pages.

Pemakaian: python3 situs/rakit.py [folder-hasil]   (bawaan: _site)

Setiap berkas di situs/halaman/ adalah potongan HTML. Baris pertamanya:
<!-- judul: Judul halaman | ringkas: Kalimat pendek untuk mesin pencari -->
"""
import html
import re
import shutil
import sys
from pathlib import Path

AKAR = Path(__file__).resolve().parent
REPO = AKAR.parent
HASIL = Path(sys.argv[1] if len(sys.argv) > 1 else REPO / "_site").resolve()
SUMBER = "https://github.com/rapora-id/rapor-sma-template"
UNDUH = SUMBER + "/releases/latest"
# Tujuan tombol "Hubungi kami" untuk paket berbayar.
KONTAK = SUMBER + "/issues/new?title=Tanya%20paket%20berbayar%20RAPORA"

# Urutan menu panduan. Beranda tidak masuk menu samping.
PANDUAN = [
    ("pasang", "Memasang"),
    ("menyiapkan", "Menyiapkan tahun ajaran"),
    ("mengisi", "Mengisi nilai"),
    ("kunci-cetak", "Mengunci dan mencetak"),
    ("cadangan", "Cadangan dan pembaruan"),
    ("bantuan", "Bantuan"),
]

versi = re.search(r"'versi'\s*=>\s*'([^']+)'", (REPO / "aplikasi/config/rapor.php").read_text()).group(1)


def slug(teks):
    teks = re.sub(r"<[^>]+>", "", teks).lower()
    return re.sub(r"[^a-z0-9]+", "-", teks).strip("-")


def baca(nama):
    isi = (AKAR / "halaman" / f"{nama}.html").read_text()
    kepala, _, badan = isi.partition("\n")
    m = re.match(r"<!--\s*judul:\s*(.*?)\s*\|\s*ringkas:\s*(.*?)\s*-->", kepala)
    if not m:
        sys.exit(f"{nama}.html: baris pertama harus berisi judul dan ringkas")
    badan = badan.replace("{{versi}}", versi).replace("{{unduh}}", UNDUH).replace("{{sumber}}", SUMBER).replace("{{kontak}}", KONTAK)
    return m.group(1), m.group(2), badan


def beri_id(badan):
    """Memberi id pada setiap h2 dan mengembalikan daftar isinya."""
    daftar, dipakai = [], set()

    def ganti(m):
        atribut, teks = m.group(1), m.group(2)
        if "id=" in atribut:
            i = re.search(r'id="([^"]+)"', atribut).group(1)
        else:
            i = slug(teks)
            while i in dipakai:
                i += "-2"
            atribut += f' id="{i}"'
        dipakai.add(i)
        daftar.append((i, re.sub(r"<[^>]+>", "", teks)))
        return f'<h2{atribut}><a class="jangkar" href="#{i}" aria-hidden="true">#</a>{teks}</h2>'

    return re.sub(r"<h2([^>]*)>(.*?)</h2>", ganti, badan), daftar


def halaman(nama, judul, ringkas, badan, beranda=False):
    menu_atas = "".join(
        f'<a href="{n}.html"{" aria-current=\"page\"" if n == nama else ""}>{html.escape(t)}</a>'
        for n, t in PANDUAN
    )
    if beranda:
        tengah = f'<main id="isi" class="beranda">{badan}</main>'
    else:
        badan, daftar = beri_id(badan)
        urut = [n for n, _ in PANDUAN]
        i = urut.index(nama)
        sebelum = PANDUAN[i - 1] if i > 0 else None
        sesudah = PANDUAN[i + 1] if i + 1 < len(PANDUAN) else None
        samping = "".join(
            f'<li><a href="{n}.html"{" aria-current=\"page\"" if n == nama else ""}>{html.escape(t)}</a>'
            + (
                "<ul>" + "".join(f'<li><a href="#{a}">{html.escape(b)}</a></li>' for a, b in daftar) + "</ul>"
                if n == nama and daftar
                else ""
            )
            + "</li>"
            for n, t in PANDUAN
        )
        langkah = '<nav class="langkah" aria-label="Halaman sebelum dan sesudah">'
        langkah += f'<a href="{sebelum[0]}.html"><small>Sebelumnya</small>{sebelum[1]}</a>' if sebelum else "<span></span>"
        langkah += f'<a class="maju" href="{sesudah[0]}.html"><small>Berikutnya</small>{sesudah[1]}</a>' if sesudah else "<span></span>"
        langkah += "</nav>"
        tengah = (
            '<div class="tata">'
            f'<aside class="samping"><nav aria-label="Panduan"><p class="label">Panduan</p><ol>{samping}</ol></nav></aside>'
            f'<main id="isi" class="dok"><article>{badan}</article>{langkah}'
            f'<p class="sunting"><a href="{SUMBER}/blob/main/situs/halaman/{nama}.html">Perbaiki halaman ini di GitHub</a></p></main>'
            "</div>"
        )
    judul_tab = "RAPORA, Smart Academic Reporting System" if beranda else f"{judul} | RAPORA"
    return f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{html.escape(judul_tab)}</title>
<meta name="description" content="{html.escape(ringkas)}">
<meta property="og:title" content="{html.escape(judul_tab)}">
<meta property="og:description" content="{html.escape(ringkas)}">
<meta property="og:image" content="rapora-180.png">
<link rel="icon" href="favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="rapora-180.png">
<link rel="stylesheet" href="gaya.css">
</head>
<body>
<a class="lompat" href="#isi">Langsung ke isi</a>
<header class="atas"><div class="atas-dalam">
<a class="merek" href="index.html"><img src="rapora-180.png" alt="" width="36" height="36"><span><b>RAPORA</b><small>Smart Academic Reporting System</small></span></a>
<details class="menu"><summary aria-label="Menu">Menu</summary><nav aria-label="Utama">{menu_atas}<a href="index.html#paket">Paket</a><a href="demo/">Demo</a><a href="{SUMBER}">GitHub</a></nav></details>
<nav class="menu-lebar" aria-label="Utama"><a href="pasang.html"{" aria-current=\"page\"" if not beranda else ""}>Panduan</a><a href="index.html#paket">Paket</a><a href="demo/">Demo</a><a href="{SUMBER}">GitHub</a><a class="tombol kecil" href="{UNDUH}">Unduh</a></nav>
</div></header>
{tengah}
<footer class="kaki"><div class="kaki-dalam">
<p><b>RAPORA {versi}</b>. Perangkat lunak bebas: versi server berlisensi AGPL-3.0, versi demo MIT.</p>
<p><a href="{SUMBER}">Kode sumber</a> · <a href="{SUMBER}/issues">Laporkan masalah</a> · <a href="{UNDUH}">Unduh</a></p>
</div></footer>
</body>
</html>
"""


def main():
    if HASIL.exists():
        shutil.rmtree(HASIL)
    HASIL.mkdir(parents=True)
    judul, ringkas, badan = baca("index")
    (HASIL / "index.html").write_text(halaman("index", judul, ringkas, badan, beranda=True))
    for nama, _ in PANDUAN:
        judul, ringkas, badan = baca(nama)
        (HASIL / f"{nama}.html").write_text(halaman(nama, judul, ringkas, badan))
    (HASIL / "404.html").write_text(
        halaman(
            "404",
            "Halaman tidak ditemukan",
            "Halaman tidak ditemukan.",
            '<section class="kosong"><h1>Halaman tidak ditemukan</h1><p>Alamatnya mungkin salah atau halamannya sudah dipindah.</p>'
            '<p><a class="tombol" href="index.html">Ke beranda</a></p></section>',
            beranda=True,
        # Halaman 404 bisa muncul di alamat bertingkat mana pun, jadi tautannya dibuat dari akar situs.
        ).replace("<head>", '<head>\n<base href="/rapor-sma-template/">', 1)
    )
    shutil.copy(AKAR / "gaya.css", HASIL)
    shutil.copytree(AKAR / "gambar", HASIL / "gambar")
    for f in ("rapora-180.png", "favicon.ico", "huruf.woff2"):
        shutil.copy(REPO / "aplikasi/public" / f, HASIL)
    demo = REPO / "dist/aplikasi-rapor-sma.html"
    (HASIL / "demo").mkdir()
    (HASIL / "demo/index.html").write_text(
        re.sub(r"<title>.*?</title>", "<title>Demo | RAPORA</title>", demo.read_text(), count=1, flags=re.S)
    )
    (HASIL / ".nojekyll").write_text("")
    print(f"Situs RAPORA {versi} dirakit di {HASIL}")


main()
