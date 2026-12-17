// Uji alur utama ketiga peran. Butuh Google Chrome; lokasi lain diatur lewat CHROME_PATH.
import assert from 'node:assert/strict';
import ExcelJS from 'exceljs';
import { chromium } from 'playwright-core';
const b = await chromium.launch(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH, args: ['--no-sandbox'] } : { channel: 'chrome' });
const h = await (await b.newContext({ acceptDownloads: true, viewport: { width: 1440, height: 900 } })).newPage(), galat = [], HASIL = process.env.HASIL;
h.on('pageerror', e => galat.push(String(e.stack))); h.on('console', m => m.type() === 'error' && !/ERR_/.test(m.text()) && galat.push(m.text()));
const tahap = t => h.waitForSelector(`body[data-tahap=${t}]`), ke = l => h.click(`#rel [data-l=${l}]`), tutup = () => h.waitForSelector('#dForm', { state: 'hidden' });
const form = async (isi, n = '#bForm') => { for (const [k, v] of Object.entries(isi)) { const e = h.locator(`#frForm [name=${k}]`); (await e.evaluate(x => x.tagName)) === 'SELECT' ? await e.selectOption(v) : await e.fill(v); } await h.click(n); };
const masuk = async (u, s) => { await h.fill('#frMasuk [name=pengguna]', u); await h.fill('#frMasuk [name=sandi]', s); await h.click('#frMasuk .utama'); };
const keluar = async () => { await h.click('#bAkun'); await h.click('#mKeluar'); await tahap('masuk'); };
const unduh = async (klik, akhiran) => { const [d] = await Promise.all([h.waitForEvent('download'), klik()]); assert.ok(d.suggestedFilename().endsWith(akhiran), d.suggestedFilename()); const p = (HASIL || '/tmp') + '/' + d.suggestedFilename(); await d.saveAs(p); return p; };
try {
  await h.goto(process.env.ALAMAT || new URL('../dist/aplikasi-rapor-sma.html', import.meta.url).href); await tahap('masuk');
  // Admin pertama
  for (const [k, v] of Object.entries({ sekolah: 'SMA Uji <b>', nama: 'Admin Uji', pengguna: 'admin', sandi: 'sandi-admin-1', ulang: 'sandi-admin-1' })) await h.fill(`#frSiap [name=${k}]`, v);
  await h.click('#frSiap .utama'); await h.waitForSelector('#p-kode:not([hidden])'); const kode = await h.innerText('#kodeP'); await h.check('#sudahCatat'); await h.click('#bKode'); await tahap('app');
  // Guru dan sandi awal
  await ke('guru'); await h.click('[data-a=tambahGuru]'); await h.fill('#frForm textarea', "Budi Wali, S.Pd.\t19800101\nCici Mapel, S.Si."); await h.click('#bForm'); await h.waitForSelector('#salinSandi');
  const sandi = await h.$$eval('#frForm code', a => a.map(x => x.textContent)); assert.equal(sandi.length, 4); assert.equal(sandi[0], 'budi.wali'); await h.click('#bForm'); await tutup();
  // Kelas, pengajar, murid
  await ke('kelas'); await h.click('.alatBaris [data-a=formKelas]'); await form({ nama: 'X-1', waliId: { label: 'Budi Wali, S.Pd.' }, t1: '2026-12-18' }); await tutup();
  await ke('mapel'); await h.locator('#layar tr', { has: h.locator('input[value=Matematika]') }).locator('[data-c=guruMapel]').selectOption({ label: 'Cici Mapel, S.Si.' });
  await ke('murid'); await h.click('[data-a=tempelMurid]'); await form({ isi: "Nama\tNIS\tNISN\nAni Satu\t101\t0000000101\tP\tIslam\nBeni Dua\t102\t0000000102\tL\tHindu" }); await tutup(); assert.equal(await h.locator('#layar tbody tr').count(), 2);
  const fm = await unduh(() => h.click('[data-a=formatMurid]'), '.xlsx'); await h.setInputFiles('[data-c=imporMurid]', fm); await h.waitForSelector('#dForm[open]'); assert.match(await h.innerText('#jForm'), /0 murid baru, 2 diperbarui/); await h.click('#bForm'); await tutup();
  await h.waitForFunction(() => /Tersimpan/.test(document.querySelector('#status').textContent)); await keluar();
  // Guru mapel: wajib ganti sandi, hanya melihat mapelnya
  await masuk('cici.mapel', 'salah-besar'); await h.waitForSelector('#frMasuk .salah:not([hidden])'); await masuk(sandi[2], sandi[3]); await h.waitForSelector('#p-ganti:not([hidden])');
  await h.fill('#frGanti [name=sandi]', 'sandi-cici-1'); await h.fill('#frGanti [name=ulang]', 'sandi-cici-1'); await h.click('#frGanti .utama'); await tahap('app');
  assert.deepEqual(await h.$$eval('#rel button', a => a.map(x => x.dataset.l)), ['dasbor', 'tp', 'nilai']); await ke('nilai'); assert.equal(await h.locator('#pAjar option').count(), 1);
  const sel = (r, k) => h.locator(`#grid [data-r="${r}"][data-k="${k}"]`); await sel(0, 0).fill('90'); await sel(0, 1).fill('70'); await sel(0, 2).fill('80'); await sel(0, 4).fill('100');
  assert.equal(await sel(0, 5).inputValue(), '88'); const desk = await h.locator('#grid .desk').first().innerText(); assert.match(desk, /dengan baik dalam hal menggunakan sifat-sifat eksponen.*Perlu peningkatan dalam hal menyelesaikan masalah barisan/); await sel(1, 5).fill('55');
  const fn = await unduh(() => h.click('[data-a=formatNilai]'), '.xlsx'); await h.setInputFiles('[data-c=imporNilai]', fn); await h.waitForSelector('#dForm[open]'); assert.match(await h.innerText('#jForm'), /5 nilai diimpor/); await h.click('#bForm'); await tutup();
  await h.click('[data-a=kirimNilai]'); await h.waitForSelector('[data-a=tarikNilai]'); assert.ok(await sel(0, 0).evaluate(e => e.readOnly)); await ke('tp'); assert.equal(await h.locator('[data-a=tambahTp]').count(), 0); await keluar();
  // Wali kelas: nilai terkirim terkunci, melengkapi, mengajukan
  await masuk(sandi[0], sandi[1]); await h.waitForSelector('#p-ganti:not([hidden])'); await h.fill('#frGanti [name=sandi]', 'sandi-budi-1'); await h.fill('#frGanti [name=ulang]', 'sandi-budi-1'); await h.click('#frGanti .utama'); await tahap('app');
  await ke('rapor'); const mat = h.locator('#form .mp', { hasText: 'Matematika' }); assert.ok(await mat.locator('.n').evaluate(e => e.readOnly)); assert.equal(await mat.locator('.n').inputValue(), '88');
  await h.locator('#form .mp .n').first().fill('95'); assert.match(await h.locator('#form .mp textarea').first().inputValue(), /sangat baik/); await h.fill('#ab_s', '2'); await h.click('[data-aksi=saran]'); assert.match(await h.inputValue('#cat'), /Ananda Ani/); await h.locator('[data-dim=baik]').first().check();
  await ke('cetak'); for (const [d, c, f] of [['rapor', 'kelas', 'pdf'], ['rapor', 'kelas', 'xlsx'], ['pelengkap', 'kelas', 'pdf'], ['leger', null, 'pdf'], ['leger', null, 'xlsx'], ['rapor', 'kosong', 'pdf']]) { await h.check(`#frCetak [name=dok][value=${d}]`); if (c) await h.check(`#frCetak [name=cakup][value=${c}]`); if (d !== 'pelengkap') await h.selectOption('#frCetak [name=format]', f); await unduh(() => h.click('[data-a=unduhCetak]'), '.' + f); await h.waitForFunction(() => !document.querySelector('[data-a=unduhCetak]').disabled); }
  await ke('status'); await h.click('[data-a=ajukan]'); await h.click('#bForm'); await tutup(); await ke('rapor'); assert.ok(await h.isDisabled('#cat')); await h.waitForFunction(() => /Tersimpan/.test(document.querySelector('#status').textContent)); await keluar();
  // Admin: kembalikan, kunci, nonaktifkan akun
  await masuk('admin', 'sandi-admin-1'); await tahap('app'); await ke('status'); await h.click('[data-a=kembalikan]'); await form({ alasan: 'Lengkapi nilai' }); await tutup(); assert.equal(await h.locator('[data-a=kunci]').count(), 0); assert.match(await h.innerText('#layar .info.awas'), /Lengkapi nilai/);
  await ke('guru'); await h.locator('#layar tr', { hasText: 'Cici' }).locator('button').click(); await h.uncheck('#frForm [name=aktif]'); await h.click('#bForm'); await tutup(); await h.waitForFunction(() => /Tersimpan|Semua/.test(document.querySelector('#status').textContent)); await keluar();
  await masuk('cici.mapel', 'sandi-cici-1'); await h.waitForFunction(() => /dinonaktifkan/.test(document.querySelector('#frMasuk .salah').textContent));
  // Isi penyimpanan tidak boleh terbaca, lalu pemulihan admin
  const isi = await h.evaluate(() => new Promise(r => { const q = indexedDB.open('raporsma'); q.onsuccess = () => { const a = q.result.transaction('dok').objectStore('dok').getAll(); a.onsuccess = () => r(JSON.stringify(a.result)); }; })); for (const x of ['Ani Satu', 'Budi Wali', 'sandi-', kode, 'SMA Uji']) assert.ok(!isi.includes(x), 'terbaca: ' + x);
  await h.click('[data-p=lupa]'); await h.fill('#frLupa [name=pengguna]', 'admin'); await h.fill('#frLupa [name=kode]', kode.toLowerCase()); await h.fill('#frLupa [name=sandi]', 'sandi-admin-2'); await h.click('#frLupa .utama'); await h.waitForSelector('#p-kode:not([hidden])'); await h.check('#sudahCatat'); await h.click('#bKode'); await tahap('app');
  // Format Kurikulum 2013: impor Excel rapor lama (data rekaan), predikat, deskripsi, dan cetak
  const wb = new ExcelJS.Workbook(), lb = (n, isi) => { const w = wb.addWorksheet(n); for (const [a, v] of Object.entries(isi)) w.getCell(a).value = v; return w; };
  lb('data siswa ', { A5: 1, B5: 'Dodi Lama', C5: '9001', D5: '0000009001', E5: 'Kota Contoh', F5: '05 Maret 2007', G5: 'Laki-Laki', H5: 'Islam', A6: 2, B6: 'Euis Lama', C6: '9002', D6: '0000009002', G6: 'Perempuan' });
  lb('SIKAP', { A5: 1, B5: '0000009001', C5: 'Dodi Lama', D5: 'A', F5: 'B', A6: 2, B6: '0000009002', C6: 'Euis Lama', D6: 'C', F6: 'D' });
  lb('RAPORT SIKAP ', { H2: 'XI - IPS', H3: '2/Genap', H4: '2023/2024', F22: 'Kota Contoh, 20 Juni 2024', F28: 'Wali Tidak Dikenal' });
  lb('PAI', { A6: 2, B6: '0000009001', C6: 'Dodi Lama', D6: 86.5, G6: 90, A7: 1, B7: '0000009002', C7: 'Euis Lama', D7: 74, G7: 85 }); // nomor urut sengaja tertukar
  lb('EKSDH', { D3: 'Pramuka', J3: 'Muhadoroh', A6: 1, B6: '0000009001', C6: 'Dodi Lama', D6: 'A', J6: 'B', N6: 2, O6: '-', P6: '-', Q6: 'Pertahankan.' });
  const lama = (HASIL || '/tmp') + '/uji-rapor-lama.xlsx'; await wb.xlsx.writeFile(lama);
  await ke('kelas'); await h.setInputFiles('[data-c=imporLama]', lama); await h.waitForSelector('#dForm[open]'); assert.match(await h.innerText('#frForm'), /2 murid[^]*XI - IPS[^]*2023\/2024[^]*belum terdaftar/); await h.click('#bForm'); await tutup();
  await ke('kelas'); await h.locator('#layar .kartu', { hasText: 'XI - IPS' }).locator('[data-a=formKelas]').click(); await form({ waliId: { label: 'Admin Uji' } }); await tutup(); await h.click('#bAkun'); await h.click('#mPindah'); await ke('rapor');
  const agama = h.locator('#form .m13').first(), pred = a => agama.locator(`[data-pd=${a}]`).innerText(), nil = a => agama.locator(`.n[data-as=${a}]`);
  assert.equal(await nil('nilai').inputValue(), '86,5'); assert.equal(await pred('nilai'), 'B+'); assert.equal(await pred('ket'), 'A'); assert.match(await agama.locator('textarea').first().inputValue(), /^Baik\. Dapat mengingat/);
  for (const [n, p] of [['90', 'A'], ['89,9', 'B+'], ['86', 'B+'], ['85,9', 'B'], ['80', 'B'], ['79,9', 'C'], ['75', 'C'], ['74,9', 'D']]) { await nil('nilai').fill(n); assert.equal(await pred('nilai'), p, n); }
  assert.equal(await h.inputValue('[data-sk=sp]'), 'A'); assert.match(await h.inputValue('[data-skt=so]'), /^Selalu bersyukur/); assert.match(await h.locator('#eks textarea').first().inputValue(), /kepramukaan/); assert.equal(await h.inputValue('#cat'), 'Pertahankan.'); assert.equal(await h.inputValue('#ab_s'), '2');
  await h.click('#daftar button >> nth=1'); assert.equal(await nil('nilai').inputValue(), '74'); assert.equal(await pred('nilai'), 'D');
  await ke('nilai'); const b1 = h.locator('#grid tbody tr').first(), ak = a => b1.locator(`[data-ak=${a}]`), isi13 = async (l, v) => b1.locator(`[aria-label$=", ${l}"]`).fill(v);
  await ak('nilai').fill('88,5'); assert.equal(await b1.locator('[data-pd=nilai]').innerText(), 'B+');
  // rincian Kurtilas: harian 50%, PTS 25%, PAS 25%; keterampilan rata-rata
  await isi13('penilaian harian 1', '80'); await isi13('penilaian harian 2', '90'); assert.equal(await ak('nilai').inputValue(), '85'); assert.equal(await ak('nilai').evaluate(e => e.readOnly), true); await isi13('penilaian tengah semester', '70'); await isi13('penilaian akhir semester', '100'); assert.equal(await ak('nilai').inputValue(), '85');
  await isi13('nilai praktik', '90'); await isi13('nilai proyek', '93'); assert.equal(await ak('ket').inputValue(), '92'); assert.equal(await b1.locator('[data-pd=ket]').innerText(), 'A');
  const f13 = await unduh(() => h.click('[data-a=formatNilai]'), '.xlsx'); await h.setInputFiles('[data-c=imporNilai]', f13); await h.waitForSelector('#dForm[open]'); assert.match(await h.innerText('#frForm'), /Semua baris terbaca/); await h.click('#bForm'); await tutup(); assert.equal(await ak('ket').inputValue(), '92');
  // aturan dua kurikulum terpisah
  await h.click('#bAkun'); await h.click('#mPindah'); await ke('sekolah'); await h.fill('[data-c=batas13][name=a]', '95'); await h.press('[data-c=batas13][name=a]', 'Tab'); assert.equal(await h.inputValue('[data-c=batas][name=sb]'), '90'); await h.uncheck('[data-c=hitungP][data-g=k13][data-n=pts]'); assert.match(await h.innerText('#kHitung'), /harian 67%, PAS 33%/);
  // ujian sekolah yang diisi wali kelas, ikut dihitung; kehadiran bisa dinyalakan
  await h.click('[data-a=tambahUjian]'); await h.fill('#frForm [name=nama]', 'Ujian praktik'); await h.check('#frForm [name=p]'); await h.fill('#frForm [name=b]', '25'); await h.click('#bForm'); await tutup();
  await h.click('#bAkun'); await h.click('#mPindah'); await ke('nilai'); assert.equal(await ak('nilai').inputValue(), '90'); assert.equal(await b1.locator('[data-pd=ket]').innerText(), 'B+');
  await ke('ujian'); await h.locator('#gridU .n').first().fill('50'); await ke('nilai'); assert.equal(await ak('nilai').inputValue(), '80'); // (85x50 + 100x25 + 50x25) / 100
  await h.click('#bAkun'); await h.click('#mPindah'); await ke('sekolah'); await h.uncheck('[data-c=hitungP][data-g=ujian]'); await h.check('[data-c=hitungP][data-g=hadir]'); await h.fill('[data-c=potongan][name=s]', '10'); await h.press('[data-c=potongan][name=s]', 'Tab'); await h.click('#bAkun'); await h.click('#mPindah'); await ke('nilai'); assert.equal(await ak('nilai').inputValue(), '89'); // sakit 2 hari: 80, bobot 10
  await h.click('#bAkun'); await h.click('#mPindah'); await ke('sekolah'); await h.uncheck('[data-c=hitungP][data-g=hadir]'); await h.click('#bAkun'); await h.click('#mPindah'); await ke('nilai'); assert.equal(await ak('nilai').inputValue(), '90');
  await ke('cetak'); for (const f of ['pdf', 'xlsx']) { await h.selectOption('#frCetak [name=format]', f); await unduh(() => h.click('[data-a=unduhCetak]'), '.' + f); await h.waitForFunction(() => !document.querySelector('[data-a=unduhCetak]').disabled); }
  await h.waitForFunction(() => /Tersimpan/.test(document.querySelector('#status').textContent)); await h.reload(); await tahap('app');
  // Data contoh: tahun lalu memakai kepala sekolah lama, tahun ini yang baru, lalu diganti lagi lewat Data sekolah
  const c = await (await b.newContext({ viewport: { width: 1440, height: 900 } })).newPage(); c.on('pageerror', e => galat.push(String(e.stack)));
  await c.goto(h.url()); await c.click('[data-a=coba][data-p=wali]:visible'); await c.waitForSelector('body[data-tahap=app]'); await c.click('#rel [data-l=rapor]');
  const kepala = async (th, ya, bukan) => { await c.selectOption('#pTahun', th); await c.click('#rel [data-l=rapor]'); await c.waitForFunction(r => new RegExp(r).test(document.querySelector('#kertas .ttd')?.innerText || ''), ya.source, { timeout: 3000 }).catch(() => {}); const x = await c.locator('#kertas .ttd').innerText(); assert.match(x, ya, th); assert.doesNotMatch(x, bukan, th); };
  // saklar di data contoh: tidak ada nilai rusak, dan mematikan lagi mengembalikan nilai semula
  const angkaG = async () => { await c.selectOption('#pPeran', 'mapel'); await c.click('#rel [data-l=nilai]'); return c.$$eval('#grid .n', x => x.map(e => e.value)); }, saklar = async v => { await c.selectOption('#pPeran', 'admin'); await c.click('#rel [data-l=sekolah]'); for (const g of ['ujian', 'hadir']) await c.setChecked(`[data-c=hitungP][data-g=${g}]`, v); };
  const g0 = await angkaG(); await saklar(true); const g1 = await angkaG(); assert.ok(g1.every(x => /^\d*$/.test(x))); assert.notDeepEqual(g1, g0); await saklar(false); assert.deepEqual(await angkaG(), g0);
  // Tampilan: warna tiap peran terpisah, foto halaman masuk, dan tanda bahaya digeser bila mirip warna pilihan
  const gaya = n => c.evaluate(x => document.documentElement.style.getPropertyValue('--' + x), n);
  await c.selectOption('#pPeran', 'admin'); await c.click('#rel [data-l=tampilan]'); assert.equal(await gaya('hijau'), ''); await c.waitForSelector('#dariLogo button'); await c.click('[data-a=warna][data-p=wali][data-h="#b3202e"]'); assert.equal(await gaya('hijau'), '');
  await c.setInputFiles('[data-c=fotoMasuk]', { name: 'foto.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64') }); await c.waitForSelector('[data-a=hapusFotoMasuk]'); assert.ok(await c.locator('#pratMasuk.berfoto').count()); await c.click('[data-a=hapusFotoMasuk]');
  await c.selectOption('#pPeran', 'wali'); assert.match(await gaya('hijau'), /#/); assert.match(await gaya('merah'), /#7a2fa6/); await c.selectOption('#pPeran', 'mapel'); assert.equal(await gaya('hijau'), '');
  await c.selectOption('#pPeran', 'admin'); await c.click('#rel [data-l=tampilan]'); await c.click('[data-a=warnaAwal]'); await c.selectOption('#pPeran', 'wali'); assert.equal(await gaya('merah'), '');
  // Ganti kurikulum: nilai mapel yang sepadan terbawa, bisa dikembalikan utuh, dan kelas terkunci tidak berubah
  const lihat = async () => { await c.selectOption('#pPeran', 'wali'); await c.click('#rel [data-l=rapor]'); await c.waitForTimeout(250); return c.evaluate(() => ({ k13: !!document.querySelector('#form .m13'), nilai: Object.fromEntries([...document.querySelectorAll('#kertas tr')].map(r => [...r.cells].map(x => x.innerText.trim())).filter(r => /^\d+$/.test(r[0]) && r.length >= 4).reverse().map(r => [r[1], r.length === 6 ? r[3] : r[2]])), cetak: document.querySelector('#kertas').innerText })); };
  const ganti = async v => { await c.selectOption('#pPeran', 'admin'); await c.click('#rel [data-l=kelas]'); await c.click('[data-a=gantiKurikulum]'); await c.selectOption('#frForm [name=format]', v); const mati = await c.locator('#frForm [name=kls]:disabled').count(); await c.click('#bForm'); await c.waitForSelector('#dForm', { state: 'hidden' }); return mati; };
  const n0 = await lihat(); assert.equal(n0.k13, false); assert.ok(await ganti('k13') >= 1); const n1 = await lihat(); assert.equal(n1.k13, true); assert.match(n0.nilai['Matematika'], /^\d+$/); assert.equal(n1.nilai['Matematika (Wajib)'], n0.nilai['Matematika']); assert.equal(n1.nilai['Pendidikan Pancasila dan Kewarganegaraan'], n0.nilai['Pendidikan Pancasila']); assert.match(n1.cetak, /KETERAMPILAN/);
  await ganti('merdeka'); const n2 = await lihat(); assert.deepEqual(n2.nilai, n0.nilai); assert.equal(n2.cetak, n0.cetak);
  // Impor satu sekolah: kelas dibuat otomatis, judul kolom dikenali, baris bermasalah dilaporkan (di data contoh, tidak tersimpan)
  const ws = new ExcelJS.Workbook(), s1 = ws.addWorksheet('Data'); s1.getCell('A1').value = 'DAFTAR SISWA'; s1.getRow(3).values = ['No', 'Nama Siswa', 'NISN', 'L/P', 'Tempat, Tgl Lahir', 'Kelas'];
  [[1, 'Impor Satu', 81234567, 'Laki-laki', 'Garut, 5 Mei 2010', 'Kelas X.9'], [2, 'Impor Dua', '0081234568', 'P', 'Garut, 06/05/2010', 'x-9'], [3, 'Impor Tiga', '0081234569', 'P', '', 'XI IPS 7'], [4, 'Impor Satu', 81234567, 'L', '', 'X-9'], [5, 'Impor Empat', '', 'L', '', 'Alumni']].forEach(r => s1.addRow(r));
  const satu = (HASIL || '/tmp') + '/uji-satu-sekolah.xlsx'; await ws.xlsx.writeFile(satu); await c.selectOption('#pPeran', 'admin'); await c.click('#rel [data-l=kelas]'); await c.setInputFiles('[data-c=imporSekolah]', satu); await c.waitForSelector('#dForm[open]');
  const pr = await c.innerText('#frForm'); assert.match(pr, /3 murid baru/); assert.match(pr, /X\.9\s+2\s+Kelas baru/); assert.match(pr, /dua kali/); assert.match(pr, /Alumni/); await c.click('#bForm'); await c.waitForSelector('#dForm', { state: 'hidden' });
  await c.locator('#layar .kartu', { hasText: 'X.9' }).locator('[data-l=murid]').click(); const br = await c.innerText('#layar tbody'); assert.match(br, /Impor Dua/); assert.match(br, /0081234567/); await c.locator('#layar tr', { hasText: 'Impor Satu' }).locator('[data-a=ubahMurid]').click(); assert.equal(await c.inputValue('#frForm [name=lahir]'), '2010-05-05'); assert.equal(await c.inputValue('#frForm [name=tempat]'), 'Garut'); await c.click('[data-a=tutup]');
  const wg = new ExcelJS.Workbook(), s2 = wg.addWorksheet('Guru'); s2.getRow(1).values = ['Nama Guru', 'NIP', 'Wali Kelas']; s2.addRow(['Impor Guru, S.Pd.', '1980', 'X-9']); s2.addRow(['Siti Rahmawati, S.Pd.', '', '']); const fg = (HASIL || '/tmp') + '/uji-guru.xlsx'; await wg.xlsx.writeFile(fg);
  await c.click('#rel [data-l=guru]'); await c.setInputFiles('[data-c=imporGuru]', fg); await c.waitForSelector('#dForm[open]'); assert.match(await c.innerText('#frForm'), /1 guru sudah terdaftar/); await c.click('#bForm'); await c.waitForSelector('#salinSandi'); assert.equal(await c.locator('#frForm tbody tr').count(), 1); await c.click('#bForm'); assert.match(await c.locator('#layar tr', { hasText: 'Impor Guru' }).innerText(), /Wali X\.9/);
  const halaman = async (p, l) => { await c.selectOption('#pPeran', p); await c.click(`#rel [data-l=${l}]`); };
  await halaman('admin', 'sekolah'); const [baru, dulu] = (await c.locator('.pimpin [name=nama]').evaluateAll(x => x.map(e => e.value))).map(x => new RegExp(x.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))), TH = await c.$$eval('#pTahun option', x => x.map(o => o.value).sort().reverse());
  const Y = +TH[0].slice(0, 4), mulai = async v => { await halaman('admin', 'sekolah'); await c.locator('.pimpin [type=date]').first().fill(v); await halaman('wali', 'rapor'); };
  await mulai(`${Y}-07-01`); await kepala(TH[0], baru, dulu); await kepala(TH[1], dulu, baru);
  await mulai(`${Y - 1}-12-20`); await kepala(TH[1], dulu, baru); // rapor semester 1 tertanggal 19 Desember
  await c.selectOption('#pSem', '2'); await kepala(TH[1], baru, dulu); await c.selectOption('#pSem', '1');
  await mulai(`${Y - 1}-12-19`); await kepala(TH[1], baru, dulu);
  await halaman('admin', 'sekolah'); await c.click('[data-a=pimpinanTambah]'); await c.fill('#frForm [name=nama]', 'Kepala Uji'); await c.fill('#frForm [name=mulai]', `${Y - 1}-12-19`); await c.click('#bForm'); assert.match(await c.innerText('#frForm'), /Sudah ada kepala sekolah lain/);
  await c.fill('#frForm [name=mulai]', `${Y}-07-01`); await c.click('#bForm'); await c.waitForSelector('#dForm', { state: 'hidden' }); assert.equal(await c.locator('.pimpin').count(), 3); await halaman('wali', 'rapor'); await kepala(TH[0], /Kepala Uji/, baru); await kepala(TH[1], baru, /Kepala Uji/);
  assert.deepEqual(galat, []); console.log('Semua alur lolos.');
} catch (e) { await h.screenshot({ path: '/tmp/gagal.png' }); console.log(galat); throw e; } finally { await b.close(); }
