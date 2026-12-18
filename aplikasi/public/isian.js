/*
 * Simpan otomatis. Setiap isian masuk antrean di browser dulu, baru dikirim ke server, dan dihapus dari antrean setelah server menerimanya.
 * Antrean bertahan saat koneksi putus, halaman ditutup, atau sesi habis, lalu dikirim dari halaman mana pun setelah masuk lagi.
 */
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const orang = document.body.dataset.pengguna, token = () => $('meta[name=csrf-token]').content, NAMA = 'rapor-antre-' + orang;
  const D = JSON.parse($('#dataIsian')?.textContent || 'null');
  let cadangan = {};
  const baca = () => { try { return JSON.parse(localStorage.getItem(NAMA) || '{}'); } catch { return cadangan; } };
  const tulis = o => { cadangan = o; try { Object.keys(o).length ? localStorage.setItem(NAMA, JSON.stringify(o)) : localStorage.removeItem(NAMA); } catch { /* penuh atau dilarang: tetap di memori */ } };
  const kunci = (u, s, a, m, k) => [u, s, a, m || 0, k].join('|');
  const sama = (x, y) => JSON.stringify(x ?? null) === JSON.stringify(y ?? null);
  const angka = t => t === '' ? null : parseFloat(t.replace(',', '.')), tampil = v => v == null ? '' : String(Math.round(v * 10) / 10).replace('.', ',');

  /* ----- keterangan status ----- */
  const st = $('#statusSimpan');
  const status = (t, j = '') => { if (st) { st.textContent = t; st.className = 'statusSimpan ' + j; } };
  const jam = () => new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'});

  /* ----- antrean ----- */
  const asli = {};
  let jalan = null, tunda, coba, gagal = 0, sesiHabis = false;
  function ubah(a, m, k, v, n) {
    const id = kunci(D.url, D.semester, a, m, k), o = baca(), ada = o[id];
    if (!ada && sama(asli[id], v)) return;
    o[id] = {u: D.url, s: D.semester, a, m: m || null, k, v, d: ada ? ada.d : asli[id] ?? null, n};
    tulis(o); tandai(id); status('Menyimpan…'); clearTimeout(tunda); tunda = setTimeout(kirim, 700);
  }
  const kirim = () => jalan ||= jalankan().finally(() => { jalan = null; });
  async function jalankan() {
    for (;;) {
      const o = baca(), antre = Object.entries(o).filter(([, x]) => !x.b);
      if (!antre.length) { gagal = 0; if (st && !Object.keys(o).length && st.textContent) status('Tersimpan ' + jam(), 'ok'); gambarBentrok(); return true; }
      const {u, s} = antre[0][1], kel = antre.filter(([, x]) => x.u === u && x.s === s).slice(0, 80);
      let r;
      try { r = await fetch(u, {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token()}, body: JSON.stringify({semester: s, ubah: kel.map(([id, x]) => ({id, a: x.a, m: x.m, k: x.k, v: x.v, d: x.d}))}), signal: AbortSignal.timeout ? AbortSignal.timeout(25000) : undefined}); } catch { return ulangi(); }
      if (r.status === 401 || r.status === 419) { sesiHabis = true; gambarSesi(); status(`${antre.length} isian belum terkirim`, 'awas'); return false; }
      if (r.status === 403 || r.status === 404 || r.status === 409 || r.status === 422) { const b = baca(); kel.forEach(([id]) => { batalkan(id, b[id]?.d); delete b[id]; }); tulis(b); tolak(kel.map(([, x]) => x.n), 'Anda tidak lagi punya akses ke isian ini.'); continue; }
      if (!r.ok) return ulangi();
      let h; try { h = await r.json(); } catch { return ulangi(); }
      gagal = 0; window.sesiDipakai?.(); terima(h, Object.fromEntries(kel));
    }
  }
  function ulangi() {
    const n = Object.keys(baca()).length; gagal++;
    status(`Koneksi terputus. ${n} isian disimpan di perangkat ini dan dikirim otomatis`, 'awas');
    clearTimeout(coba); coba = setTimeout(kirim, Math.min(30, 3 * gagal) * 1000); return false;
  }
  function terima(h, kel) {
    const o = baca(), ditolak = {};
    for (const x of h.hasil) {
      const e = o[x.id], lama = kel[x.id];
      if (x.status === 'ok') {
        asli[x.id] = x.v ?? null;
        if (e && sama(e.v, lama.v)) { delete o[x.id]; tulis(o); pasang(x.id, lama, x.v); } else if (e) e.d = x.v ?? null;
      } else if (x.status === 'bentrok') { if (e) e.b = {kini: x.kini, oleh: x.oleh, waktu: x.waktu}; }
      else { asli[x.id] = x.kini ?? null; delete o[x.id]; tulis(o); pasang(x.id, lama, x.kini); (ditolak[x.galat] ||= []).push(lama.n); }
      tulis(o); tandai(x.id);
    }
    if (D) for (const [a, x] of Object.entries(h.murid)) if (Object.values(kel)[0].u === D.url && Object.values(kel)[0].s === D.semester) {
      for (const [m, i] of Object.entries(x.mapel || {})) { (D.mapel[a] ||= {})[m] = i; segarMapel(a, m); }
      if (x.wali && D.wali && D.wali.a == a) { Object.assign(D.wali.oto, x.wali); segarWali(); }
    }
    Object.entries(ditolak).forEach(([g, n]) => tolak(n, g));
  }
  const batalkan = (id, v) => { const x = baca()[id]; x && pasang(id, x, v); };

  /* ----- pemberitahuan ----- */
  const kotak = (id, kelas) => { let e = document.getElementById(id); if (!e) { e = document.createElement('section'); e.id = id; e.className = kelas; e.setAttribute('role', 'alert'); $('main').prepend(e); } return e; };
  const buat = (t, teks, kelas = '') => { const e = document.createElement(t); e.textContent = teks; if (kelas) e.className = kelas; return e; };
  function tolak(n, galat) { const e = kotak('ditolak', 'galat'), p = buat('p', `Tidak tersimpan: ${n.slice(0, 5).join('; ')}${n.length > 5 ? `, dan ${n.length - 5} lainnya` : ''}. ${galat} `), b = buat('button', 'Tutup', 'kecil'); b.onclick = () => { p.remove(); e.children.length || e.remove(); }; p.append(b); e.append(p); }
  function gambarSesi() { const e = kotak('sesiHabis', 'info'); e.replaceChildren(buat('p', 'Sesi Anda sudah berakhir. Isian yang belum terkirim tetap tersimpan di perangkat ini, dan dikirim otomatis setelah Anda masuk lagi.')); const b = buat('button', 'Masuk lagi', 'utama'); b.onclick = () => location.reload(); e.append(b); }
  const sebut = v => v == null ? 'kosong' : typeof v === 'number' ? tampil(v) : typeof v === 'string' ? `"${v.length > 70 ? v.slice(0, 70) + '…' : v}"` : 'isian lain';
  function gambarBentrok() {
    const b = Object.entries(baca()).filter(([, x]) => x.b); if (!b.length) return $('#bentrok')?.remove();
    const e = kotak('bentrok', 'info rapat'); e.replaceChildren(buat('b', `${b.length} isian juga diubah orang lain. Pilih yang dipakai.`));
    b.slice(0, 20).forEach(([id, x]) => {
      const d = buat('div', '', 'bentrok'), t = buat('span', `${x.n}. Tersimpan ${sebut(x.b.kini)}${x.b.oleh ? `, oleh ${x.b.oleh}${x.b.waktu ? ' pukul ' + x.b.waktu : ''}` : ''}. Isian Anda ${sebut(x.v)}.`), p = buat('button', 'Pakai isian saya'), q = buat('button', 'Pakai yang tersimpan');
      p.onclick = () => { const o = baca(); if (o[id]) { o[id].d = o[id].b.kini; delete o[id].b; tulis(o); } gambarBentrok(); kirim(); };
      q.onclick = () => { const o = baca(); asli[id] = x.b.kini ?? null; delete o[id]; tulis(o); pasang(id, x, x.b.kini); tandai(id); gambarBentrok(); kirim(); };
      d.append(t, p, q); e.append(d);
    });
  }

  /* ----- menghubungkan antrean dengan kotak di layar ----- */
  const diSini = id => D && id.startsWith(`${D.url}|${D.semester}|`);
  const cari = (a, m, k) => $(`[data-a="${a}"][data-m="${m || 0}"][data-k="${k}"]`);
  function tandai(id) { if (!diSini(id)) return; const [, , a, m, k] = id.split('|'), e = cari(a, m, k), x = baca()[id]; if (e) { e.classList.toggle('tunda', !!x && !x.b); e.classList.toggle('silang', !!x?.b); } }
  function pasang(id, x, v) {
    if (!diSini(id)) return;
    if (['deskripsi', 'deskripsi_keterampilan', 'tanda'].includes(x.k)) { const i = D.mapel[x.a]?.[x.m]; if (i) { if (x.k === 'tanda') i.tanda = v || {k: [], p: []}; else i[x.k === 'deskripsi' ? 'akhir' : 'keterampilan'].manual = v ?? null; segarMapel(x.a, x.m); } return; }
    if (D.wali && x.k in D.wali.isi && typeof D.wali.isi[x.k] === 'object' && SUSUN[x.k]) { D.wali.isi[x.k] = v ?? null; SUSUN[x.k](); return; }
    const e = cari(x.a, x.m, x.k); if (e && e !== document.activeElement) { e.value = typeof v === 'number' ? tampil(v) : v ?? ''; warna(e); }
  }
  const warna = e => { if (e.classList.contains('n') && !e.dataset.hari) e.classList.toggle('merah', e.value !== '' && angka(e.value) < (D?.tuntas ?? 0)); };
  const nilaiKotak = e => e.classList.contains('n') ? angka(e.value) : e.value.trim() === '' ? null : e.value;

  if (D) {
    $$('[data-a][data-k]').forEach(e => { asli[kunci(D.url, D.semester, e.dataset.a, +e.dataset.m, e.dataset.k)] = nilaiKotak(e); warna(e); });
    for (const a in D.mapel) for (const m in D.mapel[a]) { const i = D.mapel[a][m]; asli[kunci(D.url, D.semester, a, m, 'deskripsi')] = i.akhir.manual; if (i.keterampilan) asli[kunci(D.url, D.semester, a, m, 'deskripsi_keterampilan')] = i.keterampilan.manual; asli[kunci(D.url, D.semester, a, m, 'tanda')] = i.otoTanda ? null : (i.tanda.k.length || i.tanda.p.length ? i.tanda : null); }
    if (D.wali) for (const k of ['kokurikuler', 'sikap', 'ekstrakurikuler', 'prestasi']) asli[kunci(D.url, D.semester, D.wali.a, 0, k)] = D.wali.isi[k];
  }

  document.addEventListener('input', e => {
    const t = e.target; if (!D || !t.dataset.k || !t.dataset.a) return;
    if (t.classList.contains('n')) {
      let v = t.dataset.hari ? t.value.replace(/\D/g, '') : t.value.replace('.', ',').replace(D.desimal ? /[^\d,]/g : /\D/g, '').replace(/(,\d?).*$/, '$1');
      if (v !== '' && angka(v) > (t.dataset.hari ? 200 : 100)) v = t.dataset.hari ? '200' : '100';
      if (t.value !== v) t.value = v; warna(t);
    }
    ubah(+t.dataset.a, +t.dataset.m, t.dataset.k, nilaiKotak(t), t.dataset.n || t.getAttribute('aria-label'));
  });

  /* ----- tabel nilai: pindah baris dan tempel dari Excel ----- */
  document.addEventListener('keydown', e => {
    const t = e.target, g = {Enter: 1, ArrowDown: 1, ArrowUp: -1}[e.key]; if (!g || t.dataset?.r === undefined) return;
    e.preventDefault(); const b = $(`[data-g="${t.dataset.g}"][data-r="${+t.dataset.r + g}"][data-c="${t.dataset.c}"]`); if (b) { b.focus(); b.select(); }
  });
  document.addEventListener('paste', e => {
    const t = e.target, x = e.clipboardData?.getData('text') || ''; if (t.dataset?.r === undefined || t.readOnly || !/[\t\n]/.test(x.trim())) return;
    e.preventDefault(); let n = 0, lewat = 0;
    x.replace(/\r/g, '').replace(/\n+$/, '').split('\n').forEach((b, i) => b.split('\t').forEach((v, j) => {
      if (!v.trim()) return; const c = $(`[data-g="${t.dataset.g}"][data-r="${+t.dataset.r + i}"][data-c="${+t.dataset.c + j}"]`), y = /^\s*\d+([.,]\d+)?\s*$/.test(v) ? angka(v.trim()) : null, maks = c?.dataset.hari ? 200 : 100;
      if (!c || c.readOnly || y == null || y > maks) return void lewat++;
      c.value = tampil(D.desimal && !c.dataset.hari ? Math.round(y * 10) / 10 : Math.round(y)); warna(c); ubah(+c.dataset.a, +c.dataset.m, c.dataset.k, nilaiKotak(c), c.getAttribute('aria-label')); n++;
    }));
    const p = $('#hasilTempel'); if (p) p.textContent = `${n} nilai ditempel${lewat ? `, ${lewat} dilewati karena bukan angka yang sah, di luar tabel, atau kolomnya terkunci` : ''}.`;
  });

  /* ----- nilai akhir dan deskripsi ----- */
  const antre = (a, m, k) => kunci(D.url, D.semester, a, m, k) in baca();
  function segarMapel(a, m) {
    const i = D.mapel[a]?.[m]; if (!i) return;
    for (const asp of ['akhir', 'keterampilan']) {
      const x = i[asp]; if (!x) continue; const e = cari(a, m, asp), kd = asp === 'akhir' ? 'deskripsi' : 'deskripsi_keterampilan';
      if (e) { const boleh = e.dataset.boleh === '1'; if (!antre(a, m, asp) && e !== document.activeElement || x.kunci) e.value = tampil(x.v); e.readOnly = !boleh || x.kunci; e.title = x.kunci ? 'Dihitung dari rinciannya' : ''; warna(e); if (!antre(a, m, asp)) asli[kunci(D.url, D.semester, a, m, asp)] = x.v ?? null; }
      $$(`[data-sebutan="${a}|${m}|${asp}"]`).forEach(s => s.textContent = x.sebutan || '-');
      $$(`[data-desk="${a}|${m}|${kd}"]`).forEach(t => { if (t === document.activeElement) return; if (t.tagName === 'TEXTAREA') { t.value = x.manual ?? x.oto; tinggi(t); } else t.textContent = x.manual ?? x.oto; });
      $$(`[data-oto="${a}|${m}|${kd}"]`).forEach(b => b.hidden = x.manual == null || b.dataset.boleh !== '1');
    }
    $$(`[data-tanda="${a}|${m}"]`).forEach(w => gambarTanda(w, a, m));
    $$('.jumlahNilai').forEach(e => e.textContent = Object.values(D.mapel).filter(x => x[m]?.akhir.v != null).length);
  }
  const tinggi = t => { t.style.height = 'auto'; t.style.height = t.scrollHeight + 3 + 'px'; };
  function gambarTanda(w, a, m) {
    const i = D.mapel[a][m]; w.hidden = i.otoTanda || !i.tp.length || w.dataset.boleh !== '1' || i.akhir.v == null; const isi = $('.tps', w); isi.replaceChildren();
    i.tp.forEach(t => { const d = buat('div', ''); d.append(buat('span', t)); [['k', 'Dikuasai'], ['p', 'Perlu ditingkatkan']].forEach(([j, l]) => { const b = buat('button', l, 'kecil'); b.type = 'button'; const on = i.tanda[j].includes(t); b.setAttribute('aria-pressed', on); b.onclick = () => { const baru = {k: i.tanda.k.filter(y => y !== t), p: i.tanda.p.filter(y => y !== t)}; if (!on) baru[j].push(t); for (const y of ['k', 'p']) baru[y] = i.tp.filter(z => baru[y].includes(z)); i.tanda = baru; ubah(a, m, 'tanda', baru.k.length || baru.p.length ? baru : null, w.dataset.n + ', tanda materi'); gambarTanda(w, a, m); }; d.append(b); }); isi.append(d); });
  }
  document.addEventListener('input', e => {
    const t = e.target; if (t.dataset?.desk && t.tagName === 'TEXTAREA') {
      const [a, m, k] = t.dataset.desk.split('|'), x = D.mapel[a][m][k === 'deskripsi' ? 'akhir' : 'keterampilan'], v = t.value.trim(); x.manual = v === '' || v === x.oto ? null : t.value.trim();
      ubah(+a, +m, k, x.manual, t.getAttribute('aria-label')); $$(`[data-oto="${t.dataset.desk}"]`).forEach(b => b.hidden = x.manual == null); $$(`[data-desk="${t.dataset.desk}"]:not(textarea)`).forEach(y => y.textContent = t.value); tinggi(t);
    }
  });
  document.addEventListener('focusout', e => { const t = e.target; if (t.dataset?.desk && t.value.trim() === '') { const [a, m] = t.dataset.desk.split('|'); setTimeout(() => segarMapel(a, m)); } });
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-oto]'); if (b) { const [a, m, k] = b.dataset.oto.split('|'); D.mapel[a][m][k === 'deskripsi' ? 'akhir' : 'keterampilan'].manual = null; ubah(+a, +m, k, null, b.dataset.n); segarMapel(a, m); return; }
    const u = e.target.closest('[data-ubah-desk]'); if (u) { const g = $('#dlgDesk'), [a, m] = u.dataset.ubahDesk.split('|'); $('#dlgJudul').textContent = u.dataset.n; for (const k of ['deskripsi', 'deskripsi_keterampilan']) { const t = $(`textarea[data-asp=${k}]`, g); if (!t) continue; t.dataset.desk = `${a}|${m}|${k}`; t.setAttribute('aria-label', `${u.dataset.n}, deskripsi${k === 'deskripsi' ? '' : ' keterampilan'}`); const o = $(`button[data-asp=${k}]`, g); o.dataset.oto = `${a}|${m}|${k}`; o.dataset.n = u.dataset.n + ', deskripsi'; } const w = $('[data-tanda]', g); if (w) { w.dataset.tanda = `${a}|${m}`; w.dataset.n = u.dataset.n; } g.showModal(); segarMapel(a, m); $$('textarea', g).forEach(tinggi); }
    if (e.target.closest('[data-tutup]')) e.target.closest('dialog').close();
  });

  /* ----- isian wali kelas yang bersusun ----- */
  const W = D?.wali, kirimSusun = (k, n) => ubah(W.a, 0, k, SUSUN_AMBIL[k](), n);
  const bersih = o => { const x = Object.fromEntries(Object.entries(o).sort(([a], [b]) => a < b ? -1 : 1).map(([k, v]) => [k, v === '' ? null : v])); return x; };
  const SUSUN_AMBIL = {
    kokurikuler: () => { const x = W.isi.kokurikuler || {}, v = bersih({baik: $$('[data-dim=baik]:checked').map(e => e.value), perlu: $$('[data-dim=perlu]:checked').map(e => e.value), teks: x.teks ?? null, tema: $('#kTema').value.trim()}); W.isi.kokurikuler = v; return v.baik.length || v.perlu.length || v.teks || v.tema ? v : null; },
    sikap: () => { const x = W.isi.sikap || {}, v = bersih({sp: $('[data-sk=sp]').value, so: $('[data-sk=so]').value, spT: x.spT ?? null, soT: x.soT ?? null}); W.isi.sikap = v; return Object.values(v).some(Boolean) ? v : null; },
    ekstrakurikuler: () => { const v = W.isi.ekstrakurikuler.filter(e => e.nama.trim()).map(e => bersih({nama: e.nama.trim(), pred: e.pred, ket: e.ket ?? null})); return v.length ? v : null; },
    prestasi: () => { const v = W.isi.prestasi.filter(e => e.nama.trim()).map(e => bersih({nama: e.nama.trim(), ket: e.ket.trim()})); return v.length ? v : null; },
  };
  const isiTeks = (e, v) => { if (e && e !== document.activeElement) { e.value = v; tinggi(e); } };
  function segarWali() {
    const o = W.oto, k = W.isi.kokurikuler, s = W.isi.sikap;
    if ($('#kTeks')) { isiTeks($('#kTeks'), k?.teks ?? o.kokurikuler); $('#kOto').hidden = !k?.teks || !W.boleh; }
    for (const j of ['sp', 'so']) isiTeks($(`[data-skt=${j}]`), s?.[j + 'T'] ?? o[j]);
    const isi = (W.isi.ekstrakurikuler || []).filter(e => e.nama.trim()); $$('#eks [data-e]').forEach(r => { const x = W.isi.ekstrakurikuler[r.dataset.e], i = isi.indexOf(x); if (i >= 0 && x.ket == null) isiTeks($('textarea', r), o.ekskul[i] ?? ''); });
  }
  const SUSUN = {
    kokurikuler: () => { const k = W.isi.kokurikuler || {}; for (const j of ['baik', 'perlu']) $$(`[data-dim=${j}]`).forEach(e => e.checked = (k[j] || []).includes(e.value)); if ($('#kTema') !== document.activeElement) $('#kTema').value = k.tema || ''; segarWali(); },
    sikap: () => { for (const j of ['sp', 'so']) $(`[data-sk=${j}]`).value = W.isi.sikap?.[j] || ''; segarWali(); },
    ekstrakurikuler: () => { if ($('#eks').contains(document.activeElement)) return; W.isi.ekstrakurikuler = (W.isi.ekstrakurikuler || []).map(e => ({nama: e.nama || '', pred: e.pred || '', ket: e.ket ?? null})); gambarEks(); },
    prestasi: () => { if ($('#pres').contains(document.activeElement)) return; W.isi.prestasi = (W.isi.prestasi || []).map(e => ({nama: e.nama || '', ket: e.ket || ''})); gambarPres(); },
  };
  const kolom = (l, e) => { e.setAttribute('aria-label', l); e.placeholder = l; return e; };
  function gambarEks() {
    $('#eks').replaceChildren(...W.isi.ekstrakurikuler.map((x, i) => { const r = buat('div', '', 'barisSusun'); r.dataset.e = i; const n = kolom('Nama kegiatan', buat('input', '')); n.value = x.nama; n.setAttribute('list', 'dlEks'); n.maxLength = 100; const p = buat('select', ''); p.setAttribute('aria-label', 'Predikat'); p.append(new Option('Predikat', ''), ...W.predikat.map(y => new Option(y, y))); p.value = x.pred; const k = buat('textarea', ''); k.rows = 1; k.maxLength = 500; k.setAttribute('aria-label', 'Keterangan ' + (x.nama || 'kegiatan')); k.value = x.ket ?? ''; const h = buat('button', 'Hapus', 'tautan merah'); h.type = 'button';
      n.oninput = () => { x.nama = n.value; kirimSusun('ekstrakurikuler', W.n + ', ekstrakurikuler'); }; p.onchange = () => { x.pred = p.value; x.ket = null; k.value = ''; kirimSusun('ekstrakurikuler', W.n + ', ekstrakurikuler'); }; k.oninput = () => { x.ket = k.value.trim() || null; tinggi(k); kirimSusun('ekstrakurikuler', W.n + ', ekstrakurikuler'); }; h.onclick = () => { W.isi.ekstrakurikuler.splice(i, 1); gambarEks(); kirimSusun('ekstrakurikuler', W.n + ', ekstrakurikuler'); };
      [n, p, k, h].forEach(e => e.disabled = !W.boleh); r.append(n, p, h, k); return r; })); segarWali(); $$('#eks textarea').forEach(tinggi);
  }
  function gambarPres() {
    $('#pres').replaceChildren(...W.isi.prestasi.map((x, i) => { const r = buat('div', '', 'barisSusun dua2'), n = kolom('Jenis prestasi, contoh: Juara 2 lomba pidato', buat('input', '')), k = kolom('Tingkat atau tahun', buat('input', '')), h = buat('button', 'Hapus', 'tautan merah'); h.type = 'button'; n.value = x.nama; k.value = x.ket; n.maxLength = k.maxLength = 200;
      n.oninput = () => { x.nama = n.value; kirimSusun('prestasi', W.n + ', prestasi'); }; k.oninput = () => { x.ket = k.value; kirimSusun('prestasi', W.n + ', prestasi'); }; h.onclick = () => { W.isi.prestasi.splice(i, 1); gambarPres(); kirimSusun('prestasi', W.n + ', prestasi'); }; [n, k, h].forEach(e => e.disabled = !W.boleh); r.append(n, k, h); return r; }));
  }
  if (W) {
    W.isi.ekstrakurikuler ||= []; W.isi.prestasi ||= []; SUSUN.ekstrakurikuler(); SUSUN.prestasi(); segarWali();
    document.addEventListener('change', e => { const t = e.target; if (t.dataset.dim) { if (t.checked) { const l = $$(`[data-dim=${t.dataset.dim === 'baik' ? 'perlu' : 'baik'}]`).find(x => x.value === t.value); l.checked = false; } kirimSusun('kokurikuler', W.n + ', kokurikuler'); } if (t.dataset.sk) { const s = W.isi.sikap ||= {}; s[t.dataset.sk + 'T'] = null; kirimSusun('sikap', W.n + ', sikap'); } });
    document.addEventListener('input', e => { const t = e.target; if (t.id === 'kTema') kirimSusun('kokurikuler', W.n + ', kokurikuler'); if (t.id === 'kTeks') { (W.isi.kokurikuler ||= {}).teks = t.value.trim() || null; kirimSusun('kokurikuler', W.n + ', kokurikuler'); $('#kOto').hidden = !t.value.trim(); tinggi(t); } if (t.dataset.skt) { (W.isi.sikap ||= {})[t.dataset.skt + 'T'] = t.value.trim() || null; kirimSusun('sikap', W.n + ', sikap'); tinggi(t); } if (t.id === 'cat') tinggi(t); });
    document.addEventListener('click', e => { const t = e.target; if (t.id === 'kOto') { W.isi.kokurikuler.teks = null; segarWali(); kirimSusun('kokurikuler', W.n + ', kokurikuler'); } if (t.id === 'tambahEks') { W.isi.ekstrakurikuler.push({nama: '', pred: '', ket: null}); gambarEks(); $$('#eks input').pop().focus(); } if (t.id === 'tambahPres') { W.isi.prestasi.push({nama: '', ket: ''}); gambarPres(); $$('#pres input').slice(-2)[0].focus(); }
      if (t.id === 'saran') { const c = $('#cat'); if (!W.oto.saran) return void (t.nextElementSibling.textContent = 'Isi nilai dulu supaya draf bisa dibuat.'); if (c.value.trim() && !confirm('Ganti catatan yang sudah ada dengan draf baru?')) return; c.value = W.oto.saran; tinggi(c); c.dispatchEvent(new Event('input', {bubbles: true})); t.nextElementSibling.textContent = 'Draf dibuat. Periksa dan sesuaikan dengan muridnya.'; } });
  }
  document.addEventListener('change', e => { if (e.target.matches('[data-lompat]')) location.href = e.target.value; if (e.target.matches('.unggahLangsung')) e.target.form.requestSubmit(); });

  /* ----- mulai: isian yang belum terkirim dipasang lagi di layar ----- */
  if (D) { for (const [id, x] of Object.entries(baca())) if (diSini(id)) { pasang(id, x, x.v); tandai(id); } for (const a in D.mapel) for (const m in D.mapel[a]) segarMapel(a, m); $$('main textarea').forEach(tinggi); }
  gambarBentrok(); if (Object.keys(baca()).length) kirim();
  window.antreanIsian = () => Object.keys(baca()).length;
  addEventListener('online', kirim); document.addEventListener('visibilitychange', () => { if (document.hidden) kirim(); });
  addEventListener('beforeunload', e => { if (Object.values(baca()).some(x => !x.b) && (gagal || sesiHabis)) e.preventDefault(); });
  /* kirim nilai, unggah Excel, dan keluar menunggu antrean kosong dulu */
  document.addEventListener('submit', async e => {
    const f = e.target; if (e.defaultPrevented || !f.matches('[data-tunggu]') || !antreanIsian()) return; e.preventDefault(); clearTimeout(tunda); await kirim(); const n = antreanIsian();
    if (!n) return f.submit();
    if (f.dataset.tunggu === 'keluar') { if (confirm(`${n} isian belum terkirim. Isian itu tetap di perangkat ini dan dikirim setelah Anda masuk lagi di sini. Keluar sekarang?`)) f.submit(); } else alert(`${n} isian belum tersimpan. Selesaikan dulu, lalu ulangi.`);
  });
})();
