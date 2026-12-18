/* Semua fungsi penting tetap jalan tanpa berkas ini. */
document.addEventListener('change', e => { if (e.target.matches('.saring select')) e.target.form.submit(); });
document.addEventListener('submit', e => { const t = e.submitter && e.submitter.dataset.tanya; if (t && !confirm(t)) e.preventDefault(); });
document.addEventListener('click', async e => {
  const t = e.target.closest('[data-salin]'); if (!t) return;
  const asal = t.textContent;
  try { await navigator.clipboard.writeText(t.dataset.salin); t.textContent = 'Tersalin'; } catch { t.textContent = 'Blok lalu Ctrl+C'; }
  setTimeout(() => t.textContent = asal, 2500);
});
/* sesi di server habis setelah diam; halaman yang ditinggal ikut ditutup supaya datanya tidak terbaca orang lain */
const menit = +document.body.dataset.sesi;
if (menit) { let mulai = Date.now(); window.sesiDipakai = () => { mulai = Date.now(); }; const cek = () => { if (Date.now() - mulai > menit * 60e3 + 5e3 && !window.antreanIsian?.()) location.href = '/'; }; setInterval(cek, 15e3); document.addEventListener('visibilitychange', cek); }
/* halaman tersimpan dari tombol Kembali setelah keluar */
addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

/* foto dikecilkan di browser dulu, supaya tidak kena batas ukuran unggahan hosting */
async function kecilkan(f, maks) {
  try {
    const b = await createImageBitmap(f, {imageOrientation: 'from-image'}), s = Math.min(1, maks / Math.max(b.width, b.height)), png = f.type === 'image/png';
    const c = Object.assign(document.createElement('canvas'), {width: Math.round(b.width * s), height: Math.round(b.height * s)}); c.getContext('2d').drawImage(b, 0, 0, c.width, c.height);
    const o = await new Promise(r => c.toBlob(r, png ? 'image/png' : 'image/jpeg', .9));
    return new File([o], f.name.replace(/\.[^.]+$/, png ? '.png' : '.jpg'), {type: o.type});
  } catch { return f; }
}
document.addEventListener('change', async e => {
  const t = e.target;
  if (t.dataset.kecil && t.files[0]) { const b = t.form.querySelector('button.utama'); b.disabled = true; const d = new DataTransfer(); d.items.add(await kecilkan(t.files[0], +t.dataset.kecil)); t.files = d.files; b.disabled = false; }
  if (t.closest('.petak')) { const r = t.closest('tr'); r.querySelector('[data-jumlah]').textContent = r.querySelectorAll('input:checked').length; }
  if (t.dataset.fotoMassal) {
    const h = document.getElementById('hasilFoto'), fs = [...t.files], gagal = []; let n = 0; t.disabled = true; h.className = 'pesan';
    for (const [i, f] of fs.entries()) {
      h.textContent = `Mengunggah ${i + 1} dari ${fs.length}…`;
      const d = new FormData(); d.append('nama', f.name); d.append('foto', await kecilkan(f, 900));
      try { const r = await fetch(t.dataset.fotoMassal, {method: 'POST', body: d, headers: {'X-CSRF-TOKEN': document.querySelector('[name=_token]').value, Accept: 'application/json'}}), o = await r.json().catch(() => ({})); r.ok ? n++ : gagal.push(`${f.name}: ${o.galat || o.message || 'gagal diunggah'}`); } catch { gagal.push(`${f.name}: koneksi terputus`); }
    }
    h.textContent = `${n} dari ${fs.length} foto terpasang. `;
    if (gagal.length) { const u = document.createElement('ul'); u.className = 'daftarGalat'; gagal.forEach(x => { const l = document.createElement('li'); l.textContent = x; u.append(l); }); h.append(u); }
    const a = document.createElement('a'); a.href = location.href; a.textContent = 'Muat ulang daftar'; h.append(a); t.disabled = false; t.value = '';
  }
});
/* menu di layar kecil bisa digeser; yang sedang dibuka harus terlihat */
{ const a = document.querySelector('.sisi nav [aria-current]'); if (a) a.parentNode.scrollLeft = a.offsetLeft - 16; }
