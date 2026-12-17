/* ===== Dasar ===== */
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
let contoh = false, gudang = lokal, unduhan = null, dalamClaude = !!(window.claude && window.claude.use);
let sesi = null; /* {id, mentah, kunci} */ let akun = {}; /* dokumen akun per pengguna */ let akunLama = {};
const ui = {mode:'guru', layar:'dasbor', kelas:null, murid:null, ajar:null, sem:semIni(), tahun:tahunIni(), grafik:'isi'};
const K = () => S.kelas[ui.kelas], M = () => S.siswa[ui.murid], D = () => dataSem(M(),ui.sem), saya = () => S.guru[sesi.id] || {nama:'',id:''};
const A = {}, I = {}, C = {}, HAL = {admin:{}, guru:{}};
const IKON = {ujian:'M6 3h9l4 4v14H6zM9 12l2 2 4-4M9 17h6',tampilan:'M12 3a9 9 0 1 0 0 18c2 0 2-2 1-3s0-3 2-3h3c2 0 3-1 3-3 0-5-4-9-9-9zM7.500 12h.01M9 8h.01M14 7h.01',dasbor:'M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z',sekolah:'M3 10l9-6 9 6v10H3zM9 20v-6h6v6',guru:'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M17 8h5M19.500 5.500v5',murid:'M2 9l10-5 10 5-10 5zM6 11v5c3 3 9 3 12 0v-5M22 9v6',kelas:'M3 4h18v12H3zM8 20h8M12 16v4',mapel:'M12 6c-2-2-5-2-9-2v14c4 0 7 0 9 2 2-2 5-2 9-2V4c-4 0-7 0-9 2zM12 6v14',status:'M4 5h16v15H4zM8 3v4M16 3v4M8 13l3 3 5-6',cetak:'M7 8V3h10v5M7 17H4V8h16v9h-3M7 14h10v7H7z',tp:'M12 3a9 9 0 1 0 9 9M12 8a4 4 0 1 0 4 4M12 12l8-8M17 4h3v3',nilai:'M4 4h16v16H4zM4 9h16M9 9v11',rapor:'M14 3H6v18h12V7zM14 3v4h4M9 12h6M9 16h6',cari:'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l5 5',menu:'M4 6h16M4 12h16M4 18h16',naik:'M3 17l6-6 4 4 8-9M15 6h6v6',cek:'M5 12l5 5L20 6',kunci:'M6 11h12v10H6zM8 11V7a4 4 0 0 1 8 0v4',waktu:'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l4 2',bintang:'M12 3l3 6 6 1-4.500 4 1 6-5.500-3-5.500 3 1-6L3 10l6-1z',awas:'M12 3l10 18H2zM12 10v5M12 18v.5',kirim:'M3 11l18-8-6 18-4-7zM11 14l10-11'};
const ikon = n => `<svg class="ik" viewBox="0 0 24 24" aria-hidden="true"><path d="${IKON[n]}"/></svg>`;
for (const [jenis,peta] of [['click',A],['input',I],['change',C]]) document.addEventListener(jenis, e => { const n = {click:'a',input:'i',change:'c'}[jenis], t = e.target.closest && e.target.closest(`[data-${n}]`); if (t && !t.disabled && peta[t.dataset[n]]) peta[t.dataset[n]](t,e); });

/* ===== Simpan otomatis, satu antrean ===== */
const antre = new Map(); let jam, sedang = false;
function simpan(id){ if (contoh) return; const x = id.slice(2), p = id[0], v = id==='sekolah' ? S.sekolah : id==='log' ? {isi:S.log} : p==='f' ? (S.foto[x] ? {d:S.foto[x]} : null) : S[PETA[p]][x]; antre.set(id, v||null); status('Menyimpan…'); clearTimeout(jam); jam = setTimeout(kuras,500); }
const simpanM = () => simpan('s_'+ui.murid);
async function kuras(){ if (sedang || !sesi) return; const s = sesi; sedang = true; let gagal = false;
  while (antre.size && !gagal){ const a = [...antre].slice(0,8); a.forEach(x=>antre.delete(x[0])); if (antre.size>20) status(`Menyimpan, sisa ${antre.size}…`); await Promise.all(a.map(async ([id,v])=>{ try { v ? await gudang.tulis('db_'+id, await segelIsi(s.kunci,v)) : await gudang.hapus('db_'+id); } catch(e){ console.error(e); if (!antre.has(id)) antre.set(id,v); gagal = true; } })); }
  sedang = false; if (gagal){ status('Belum tersimpan, mencoba lagi…',1); jam = setTimeout(kuras,5000); } else { const t = new Date(); status(`Tersimpan ${String(t.getHours()).padStart(2,'0')}.${String(t.getMinutes()).padStart(2,'0')}`); } }
function status(t,buruk){ const e = $('#status'); e.textContent = t; e.classList.toggle('buruk',!!buruk); }
function catat(teks){ S.log.unshift({t:Date.now(),oleh:saya().nama,teks}); S.log = S.log.slice(0,80); simpan('log'); }
window.addEventListener('beforeunload', e => { if (antre.size || sedang) { e.preventDefault(); e.returnValue=''; } });

/* ===== Pesan dan dialog ===== */
let jamPesan; function pesan(t, aksi, fn){ const p = $('#pesan'); p.innerHTML = `<span>${esc(t)}</span>${aksi?`<button type="button">${esc(aksi)}</button>`:''}`; p.hidden = false; if (aksi) p.querySelector('button').onclick = () => { p.hidden = true; fn(); }; clearTimeout(jamPesan); jamPesan = setTimeout(()=>p.hidden=true, aksi?8000:4500); }
function bukaForm({judul, isi, tombol='Simpan', bahaya, batal='Batal', kirim}){ const d = $('#dForm'), f = $('#frForm'); f.innerHTML = `<h2 id="jForm">${esc(judul)}</h2>${isi}<p class="salah" role="alert" hidden></p><div class="kaki">${batal?`<button type="button" data-a="tutup">${batal}</button>`:''}<button type="button" class="${bahaya?'bahaya':'utama'}" id="bForm">${esc(tombol)}</button></div>`;
  const j = async () => { const b = $('#bForm'); if (b.disabled || !f.reportValidity()) return; b.disabled = true; try { if (await kirim(f) !== false) d.close(); } catch(e){ console.error(e); salah('#frForm','Belum berhasil. Coba lagi.'); } b.disabled = false; }; $('#bForm').onclick = j; f.onsubmit = e => e.preventDefault(); f.onkeydown = e => { if (e.key==='Enter' && e.target.tagName==='INPUT') { e.preventDefault(); j(); } }; if (!d.open) d.showModal(); ukur(); return f; }
const tanya = (judul, isi, tombol, fn) => bukaForm({judul, isi:`<p>${esc(isi)}</p>`, tombol, bahaya:true, kirim:fn});
A.tutup = t => t.closest('dialog').close();
function salah(s, t){ const e = $(s+' .salah'); e.textContent = t||''; e.hidden = !t; return false; }
const ukur = () => { if (!CSS.supports('field-sizing','content')) $$('textarea.pas').forEach(t=>{ t.style.height='auto'; t.style.height=t.scrollHeight+2+'px'; }); };
const opsi = (a, v, kosong) => (kosong!=null?`<option value="">${esc(kosong)}</option>`:'') + a.map(x=>{ const [i,l] = Array.isArray(x)?x:[x,x]; return `<option value="${esc(i)}" ${i===v?'selected':''}>${esc(l)}</option>`; }).join('');
const masukan = (n,l,v,o='') => `<label>${l}<input name="${n}" value="${esc(v)}" ${o}></label>`;

/* ===== Wajah ===== */
const inisial = n => (n||'?').split(/\s+/).filter(x=>!/\.$|,$/.test(x)||/^\w{3,},$/.test(x)).slice(0,2).map(x=>x[0]).join('').toUpperCase() || '?';
const rona = n => [...(n||'')].reduce((a,c)=>a+c.charCodeAt(0),0)%5;
const wajah = (foto, nama, kelas='') => foto ? `<img class="wajah ${kelas}" src="${esc(foto)}" alt="">` : `<span class="wajah r${rona(nama)} ${kelas}" aria-hidden="true">${esc(inisial(nama))}</span>`;
const wajahId = (id, kelas) => wajah(S.foto[id], (S.guru[id]||S.siswa[id]||{}).nama, kelas);

/* ===== Hak isi ===== */
const kelasTahun = () => urutKelas().filter(k=>k.tahun===ui.tahun);
const kelasWali = () => kelasTahun().filter(k=>k.waliId===sesi.id);
const kelasTampil = () => ui.mode==='admin' ? kelasTahun() : kelasWali();
const statusK = (k,s=ui.sem) => (k.status||{})[s] || 'draf';
const bolehWali = (k,s=ui.sem) => ui.mode==='guru' && k.waliId===sesi.id && statusK(k,s)==='draf';
const pengisi = (k,mp) => mp.guruId===sesi.id || (S.sekolah.waliIsi && k.waliId===sesi.id);
const bolehNilai = (k,mp,s=ui.sem) => ui.mode==='guru' && statusK(k,s)==='draf' && !(k.kirim[s]||{})[mp.id] && pengisi(k,mp);
const tugasAjar = () => kelasTahun().flatMap(k=>k.mapel.filter(mp=>mp.guruId===sesi.id).map(mp=>({k,mp})));
const tugasIsi = () => { const a = tugasAjar(); kelasWali().forEach(k=>k.mapel.forEach(mp=>{ if (S.sekolah.waliIsi && mp.guruId!==sesi.id) a.push({k,mp,bantu:true}); })); return a; };
const LENCANA = {draf:['Sedang diisi','abu'],diajukan:['Menunggu dikunci','emas'],dikunci:['Dikunci','hijau']};
const lencana = s => `<span class="lencana ${LENCANA[s][1]}">${LENCANA[s][0]}</span>`;

/* ===== Kerangka halaman ===== */
const MENU = {admin:[['dasbor','Dashboard'],['sekolah','Data sekolah'],['tampilan','Tampilan'],['guru','Guru dan akun'],['murid','Murid'],['kelas','Kelas'],['mapel','Mapel dan pengajar'],['status','Status penilaian'],['cetak','Cetak rapor']],
  guru:[['dasbor','Dashboard'],['#','Guru mapel'],['tp','Tujuan pembelajaran'],['nilai','Nilai mapel'],['#','Wali kelas','w'],['rapor','Rapor murid','w'],['ujian','Ujian sekolah','w'],['status','Status dan leger','w'],['cetak','Cetak rapor','w']]};
function kerangka(){
  const ks = kelasTampil(), wali = ui.mode==='admin' || ks.length; if (!S.kelas[ui.kelas] || !ks.includes(S.kelas[ui.kelas])) ui.kelas = ks[0] ? ks[0].id : null;
  if (!HAL[ui.mode][ui.layar] || (ui.mode==='guru' && !wali && ['rapor','ujian','status','cetak'].includes(ui.layar))) ui.layar = 'dasbor';
  const ms = ui.kelas ? muridKelas(ui.kelas) : []; if (!M() || M().kelasId !== ui.kelas) ui.murid = ms[0] ? ms[0].id : null;
  const u = saya(), h = HAL[ui.mode][ui.layar], peran = ui.mode==='admin' ? 'Administrator' : kelasWali().length ? `Wali kelas ${kelasWali().map(k=>k.nama).join(', ')}` : 'Guru mapel';
  document.body.dataset.mode = ui.mode; warnaiApp(); $('#nmSekolah').textContent = S.sekolah.nama || 'Nama sekolah'; $('#logoSisi').src = S.sekolah.logo || LOGO;
  $('#rel').innerHTML = MENU[ui.mode].filter(x=>!x[2]||wali).map(([i,l])=>i==='#'?`<p>${l}</p>`:`<button type="button" data-a="layar" data-l="${i}" ${i===ui.layar?'aria-current="page"':''}>${ikon(i)}${l}</button>`).join('');
  $('#kakiSisi').innerHTML = ui.mode==='admin' ? `${wajahId(u.id)}<span><b>${esc(u.nama)}</b><small>${peran}</small></span>` : tenggat();
  $('#jHal').textContent = h.judul; $('#sHal').textContent = typeof h.sub==='function' ? h.sub() : h.sub||'';
  const th = [...new Set([tahunIni(),...Object.values(S.kelas).map(k=>k.tahun)])].sort().reverse();
  $('#saring').innerHTML = `${h.kelas && ks.length?`<label>Kelas<select data-c="kelas" id="pKelas">${opsi(ks.map(k=>[k.id,k.nama]),ui.kelas)}</select></label>`:''}<label>Tahun ajaran<select data-c="tahun" id="pTahun">${opsi(th,ui.tahun)}</select></label><label>Semester<select data-c="sem" id="pSem">${opsi([['1','1 (Ganjil)'],['2','2 (Genap)']],String(ui.sem))}</select></label>`;
  $('#dlEks').innerHTML = S.sekolah.ekskul.map(x=>`<option>${esc(x)}</option>`).join(''); $('#pPeran').value = ui.mode==='admin'?'admin':sesi.id==='mtk'?'mapel':'wali'; $('#cari').hidden = ui.mode!=='admin'; $('#contoh').hidden = !contoh;
  $('#bAkun').innerHTML = wajahId(u.id); $('#bAkun').setAttribute('aria-label',`Akun ${u.nama}`); $('#mNama').textContent = u.nama; $('#mPeran').textContent = peran;
  const ganda = u.admin && (contoh || Object.values(S.kelas).some(k=>k.waliId===u.id||k.mapel.some(x=>x.guruId===u.id))); $('#mPindah').hidden = !ganda || contoh; $('#mPindah').textContent = ui.mode==='admin' ? 'Pindah ke tampilan guru' : 'Pindah ke tampilan admin';
  $('#mProfil').hidden = contoh; $('#mKeluar').textContent = contoh ? 'Tutup data contoh' : 'Keluar';
}
function tenggat(){ const k = kelasWali()[0], t = k && k.tanggal[ui.sem]; if (!t) return `<div class="tenggat"><small>Semester ${ui.sem}</small><b>${esc(ui.tahun)}</b></div>`; const [y,b,d] = t.split('-').map(Number), n = new Date(), h = Math.round((new Date(y,b-1,d)-new Date(n.getFullYear(),n.getMonth(),n.getDate()))/864e5); return `<div class="tenggat">${ikon('waktu')}<small>Pembagian rapor</small><b>${tglIndo(t)}</b><span>${h>1?`${h} hari lagi`:h===1?'Besok':h===0?'Hari ini':'Sudah lewat'}</span></div>`; }
function gambar(atas){ kerangka(); const h = HAL[ui.mode][ui.layar], r = ui.layar==='rapor'; $('#l-isi').hidden = !r; $('#layar').hidden = r; const y = scrollY; if (r) lIsi(); else { $('#layar').className = 'hal-'+ui.layar; $('#layar').innerHTML = h.isi(); h.sesudah && h.sesudah(); } ukur(); scrollTo(0, atas?0:y); }
const buka = (layar, u={}) => { Object.assign(ui,u); ui.layar = layar; document.body.classList.remove('laci'); gambar(true); };
A.layar = t => buka(t.dataset.l, t.dataset.k?{kelas:t.dataset.k}:{}); A.laci = () => document.body.classList.toggle('laci'); A.tutupLaci = () => document.body.classList.remove('laci');
C.kelas = t => { ui.kelas = t.value; ui.murid = null; gambar(); }; C.tahun = t => { ui.tahun = t.value; ui.kelas = ui.murid = null; gambar(); }; C.sem = t => { ui.sem = +t.value; gambar(); };
/* pencarian admin */
I.cari = t => { const q = t.value.trim().toLowerCase(), o = $('#hasilCari'); if (q.length<2) return o.hidden = true; const r = [...Object.values(S.siswa).filter(m=>(m.nama+' '+m.nisn).toLowerCase().includes(q)).slice(0,6).map(m=>[m.nama,'Murid '+((S.kelas[m.kelasId]||{}).nama||''),'murid',m.kelasId]), ...Object.values(S.guru).filter(g=>g.nama.toLowerCase().includes(q)).slice(0,4).map(g=>[g.nama,'Guru','guru','']), ...kelasTahun().filter(k=>k.nama.toLowerCase().includes(q)).slice(0,4).map(k=>[k.nama,'Kelas','status',k.id])]; o.innerHTML = r.length ? r.map(x=>`<button type="button" data-a="layar" data-l="${x[2]}" ${x[3]?`data-k="${esc(x[3])}"`:''}><b>${esc(x[0])}</b><small>${esc(x[1])}</small></button>`).join('') : '<p>Tidak ditemukan.</p>'; o.hidden = false; };
document.addEventListener('click', e => { if (!e.target.closest('#cari')||e.target.closest('#hasilCari button')) { $('#hasilCari').hidden = true; if (!e.target.closest('#cari input')) $('#cari input').value = $('#cari input').value && e.target.closest('#hasilCari') ? '' : $('#cari input').value; } if (!e.target.closest('#akun')) menu(false); });
document.addEventListener('keydown', e => { if (e.key==='Escape') { menu(false); $('#hasilCari').hidden = true; document.body.classList.remove('laci'); } });
const menu = b => { $('#menuAkun').hidden = !b; $('#bAkun').setAttribute('aria-expanded',b); };
A.menuAkun = () => menu($('#menuAkun').hidden);
A.pindah = () => { menu(false); ui.mode = ui.mode==='admin'?'guru':'admin'; buka('dasbor',{kelas:null}); };

/* ===== Unduh ===== */
async function unduh(nama, data){
  if (dalamClaude) { unduhan = unduhan || await window.claude.use('downloads'); if (!unduhan) { pesan('Unduhan tidak tersedia di tampilan ini. Masuk ke akun Claude, atau pakai versi file HTML.'); return false; }
    try { await unduhan.save({filename:nama,data}); return true; } catch(e){ pesan(e.code==='declined' ? 'Unduhan dibatalkan.' : e.code==='rate_limited' ? 'Masih ada unduhan yang menunggu. Coba lagi sebentar.' : 'File belum bisa diunduh. Coba lagi.'); return false; } }
  const a = document.createElement('a'), u = URL.createObjectURL(new Blob([data])); a.href = u; a.download = nama; document.body.append(a); a.click(); a.remove(); setTimeout(()=>URL.revokeObjectURL(u),9000); return true;
}
const namaFile = x => x.replace(/[^\p{L}\p{N}._ -]/gu,'-');

/* ===== Masuk, akun, dan kata sandi ===== */
let panel = 'masuk'; const SESI = 'raporsma-sesi2', ingat = v => { try { v ? sessionStorage.setItem(SESI,v) : sessionStorage.removeItem(SESI); } catch {} }, ingatan = () => { try { return JSON.parse(sessionStorage.getItem(SESI)); } catch { return null; } };
const tahap = t => { document.body.dataset.tahap = t; scrollTo(0,0); };
async function bacaAkun(){ const o = await gudang.muat(); tampil = rapiTampil(o.tampilan); akun = {}; akunLama = {}; for (const k in o) { if (k.startsWith('pengguna_')) akun[o[k].id] = o[k]; if (k.startsWith('akun_')) akunLama[o[k].id] = o[k]; } return o; }
const adaAkun = () => Object.keys(akun).length || Object.keys(akunLama).length;
const LANGKAH = {masuk:[['Masuk dengan akun dari sekolah','Isi nilai, kehadiran, dan catatan','Periksa, kunci, lalu cetak rapor'],0],siap:[['Buat akun admin sekolah','Tambah guru, kelas, dan murid','Guru mulai mengisi nilai'],0]};
function lMasuk(){ for (const p of ['masuk','siap','lupa','kode','ganti']) $('#p-'+p).hidden = p !== panel; $$('#gerbang .salah').forEach(e=>e.hidden = true); const [l,n] = LANGKAH[panel==='siap'||(panel==='kode'&&Object.keys(S.guru).length<2)?'siap':'masuk']; $('#langkah').innerHTML = l.map((x,i)=>`<li class="${i===n?'kini':''}"><b>${i+1}</b>${x}</li>`).join(''); $('#jGerbang').textContent = panel==='siap' ? 'Siapkan rapor sekolah' : tampil.judul||'Rapor selesai tepat waktu'; $('#kGerbang').textContent = tampil.kalimat||'Nilai, catatan, dan rapor semester dalam satu tempat.'; warnaiMasuk(); $('#bKeMasuk').hidden = !adaAkun(); }
A.panel = t => { panel = t.dataset.p; lMasuk(); };
A.lihatSandi = t => { const i = t.parentNode.querySelector('input'), on = i.type==='password'; i.type = on?'text':'password'; t.textContent = on?'Tutup':'Lihat'; };
function kirim(s, fn){ const f = $(s), b = f.querySelector('.utama'), j = async () => { if (b.disabled || !f.reportValidity()) return; const t = b.textContent; b.disabled = true; b.textContent = 'Tunggu sebentar…'; salah(s); try { await fn(f); } catch(e){ console.error(e); salah(s,'Ada kendala saat membuka penyimpanan. Coba lagi.'); } b.disabled = false; b.textContent = t; }; b.onclick = j; f.onsubmit = e => e.preventDefault(); f.addEventListener('keydown', e => { if (e.key==='Enter' && e.target.tagName==='INPUT') { e.preventDefault(); j(); } }); }
const rapikanNama = s => s.trim().toLowerCase();
function namaPengguna(nama){ const d = nama.replace(/,.*$/,'').split(/\s+/).filter(x=>!/\.$/.test(x)).map(x=>x.toLowerCase().replace(/[^a-z0-9]/g,'')).filter(Boolean), pk = new Set(Object.values(akun).map(a=>a.username)); let u = d.slice(0,2).join('.') || 'guru', n = u, i = 2; while (pk.has(n)) n = u+i++; return n; }
const sandiAwal = () => [...acak(8)].map(x=>HURUF[x%32]).join('').toLowerCase().replace(/(.{4})/,'$1-');
async function tulisAkun(a){ akun[a.id] = a; if (!contoh) await gudang.tulis('pengguna_'+a.id,a); }

async function masukDengan(a, mentah){
  const kunci = await kunciData(mentah), o = await gudang.muat(), isi = {}; for (const k in o) if (k.startsWith('db_')) isi[k.slice(3)] = await bukaIsi(kunci,o[k]);
  sesi = {id:a.id, mentah, kunci}; contoh = false; S = rakit(isi); const u = S.guru[a.id]; if (!u) throw new Error('pengguna hilang');
  ingat(JSON.stringify({id:a.id,k:b64(mentah)})); if (a.wajibGanti) { panel = 'ganti'; lMasuk(); tahap('masuk'); return; }
  const th = Object.values(S.kelas).map(k=>k.tahun); Object.assign(ui,{mode:u.admin?'admin':'guru',layar:'dasbor',kelas:null,murid:null,ajar:null,sem:semIni(),tahun:th.includes(tahunIni())||!th.length?tahunIni():th.sort().pop()}); tahap('app'); if (!antre.size) status('Semua tersimpan'); gambar(true); gerak();
}
kirim('#frMasuk', async f => { const n = rapikanNama(f.pengguna.value), a = Object.values(akun).find(x=>x.username===n || (x.nip && x.nip===f.pengguna.value.trim())), s = f.sandi.value;
  if (!a) { const l = !Object.keys(akun).length && Object.values(akunLama).find(x=>rapikanNama(x.nama)===n), m = l && await bukaKunci(l.sandi,s); if (m) { f.sandi.value = ''; return pindahkanLama(l,m,s); } }
  const m = a && a.aktif && await bukaKunci(a.sandi,s); if (!m) { f.sandi.select(); return salah('#frMasuk', a && !a.aktif ? 'Akun ini dinonaktifkan. Hubungi admin sekolah.' : 'Nama pengguna atau kata sandi belum cocok.'); } f.sandi.value = ''; await masukDengan(a,m); });
/* akun dari versi pertama aplikasi: jadikan admin sekaligus wali kelas, datanya ikut */
async function pindahkanLama(l, m, s){ const k = await kunciData(m), o = await gudang.muat(), d = `d_${l.id}_`, isi = {}; for (const x in o) if (x.startsWith(d)) isi[x.slice(d.length)] = await bukaIsi(k,o[x]); const P = rakit(isi); P.sekolah.logo = P.sekolah.logo || LOGO; Object.values(P.kelas).forEach(x=>{ x.waliId = l.id; x.mapel.forEach(y=>y.guruId=l.id); });
  await buatSekolah({P, id:l.id, nama:l.nama, nip:l.nip, foto:l.foto, username:namaPengguna(l.nama), sandi:s}); }
async function buatSekolah({P, id=uid(), nama, nip='', foto='', username, sandi}){ const mentah = acak(32), kode = kodeBaru(), kunci = await kunciData(mentah); P.guru[id] = {id,nama,nip,admin:true,username}; if (foto) P.foto[id] = foto;
  const tulis = {sekolah:P.sekolah}; for (const p in PETA) for (const i in P[PETA[p]]) tulis[`${p}_${i}`] = P[PETA[p]][i]; for (const i in P.foto) tulis['f_'+i] = {d:P.foto[i]}; for (const i in tulis) await gudang.tulis('db_'+i, await segelIsi(kunci,tulis[i]));
  const a = {id,username,nip,admin:true,aktif:true,wajibGanti:false,sandi:await bungkusKunci(mentah,sandi),pulih:await bungkusKunci(mentah,rapikanKode(kode))}; await tulisAkun(a);
  const o = await gudang.muat(); for (const x in o) if (x.startsWith('akun_'+id) || x.startsWith(`d_${id}_`)) await gudang.hapus(x); if (gudang===lokal && navigator.storage && navigator.storage.persist) navigator.storage.persist().catch(()=>{}); await bacaAkun(); tampilKode(kode, username, () => masukDengan(a,mentah)); }
kirim('#frSiap', async f => { const s = f.sandi.value; if (s.length<8) return salah('#frSiap','Kata sandi minimal 8 karakter.'); if (s!==f.ulang.value) return salah('#frSiap','Kedua kata sandi belum sama.'); const P = KOSONG(); P.sekolah.nama = f.sekolah.value.trim(); P.sekolah.kurikulum = f.kurikulum.value; await buatSekolah({P,nama:f.nama.value.trim(),username:rapikanNama(f.pengguna.value),sandi:s}); f.reset(); });
kirim('#frLupa', async f => { const a = Object.values(akun).find(x=>x.username===rapikanNama(f.pengguna.value) && x.pulih), s = f.sandi.value; if (s.length<8) return salah('#frLupa','Kata sandi baru minimal 8 karakter.'); const m = a && await bukaKunci(a.pulih,rapikanKode(f.kode.value)); if (!m) return salah('#frLupa','Nama pengguna admin atau kode pemulihan belum cocok.'); const kode = kodeBaru(); await tulisAkun({...a,sandi:await bungkusKunci(m,s),pulih:await bungkusKunci(m,rapikanKode(kode))}); f.reset(); tampilKode(kode,a.username,()=>masukDengan(akun[a.id],m)); });
kirim('#frGanti', async f => { const s = f.sandi.value, a = akun[sesi.id]; if (s.length<8) return salah('#frGanti','Kata sandi minimal 8 karakter.'); if (s!==f.ulang.value) return salah('#frGanti','Kedua kata sandi belum sama.'); if (await bukaKunci(a.sandi,s)) return salah('#frGanti','Pakai kata sandi yang berbeda dari sandi awal.'); const b = {...a,wajibGanti:false,sandi:await bungkusKunci(sesi.mentah,s)}; await tulisAkun(b); f.reset(); await masukDengan(b,sesi.mentah); });
function tampilKode(kode, nama, lanjut){ panel = 'kode'; lMasuk(); tahap('masuk'); $('#kodeP').textContent = kode; $('#kodeNama').textContent = nama; const c = $('#sudahCatat'), b = $('#bKode'); c.checked = false; b.disabled = true; c.onchange = () => b.disabled = !c.checked; b.onclick = async () => { b.disabled = true; await lanjut(); $('#kodeP').textContent = ''; }; }
async function salin(teks, t){ const l = t.textContent; try { await navigator.clipboard.writeText(teks); t.textContent = 'Tersalin'; } catch { t.textContent = 'Blok teksnya, lalu Ctrl+C'; } setTimeout(()=>t.textContent=l,2500); }
A.salinKode = t => salin($('#kodeP').textContent,t);
A.coba = t => { tampil = rapiTampil(JSON.parse(JSON.stringify(tampil))); S = dataContoh(); contoh = true; const p = t.dataset.p; sesi = {id:{admin:'admin',wali:'bindo',mapel:'mtk'}[p]}; akun = Object.fromEntries(Object.values(S.guru).map(g=>[g.id,{id:g.id,username:g.username,aktif:true,admin:g.admin}])); Object.assign(ui,{mode:p==='admin'?'admin':'guru',layar:'dasbor',kelas:null,murid:null,ajar:null,sem:1,tahun:tahunIni()}); tahap('app'); status(''); gambar(true); };
C.peranContoh = t => { const p = t.value; sesi = {id:{admin:'admin',wali:'bindo',mapel:'mtk'}[p]}; Object.assign(ui,{mode:p==='admin'?'admin':'guru',layar:'dasbor',kelas:null,murid:null,ajar:null}); gambar(true); };

async function keluar(alasan){ menu(false); if (contoh) { contoh = false; sesi = null; S = KOSONG(); await bacaAkun().catch(()=>{}); panel = adaAkun()?'masuk':'siap'; lMasuk(); return tahap('masuk'); }
  clearTimeout(jam); for (let i=0; i<40 && (antre.size || sedang); i++) { await kuras(); clearTimeout(jam); if (antre.size || sedang) await new Promise(r=>setTimeout(r,200)); }
  if (antre.size) { jam = setTimeout(kuras,3000); return pesan('Belum bisa keluar karena ada perubahan yang belum tersimpan. Periksa koneksi internet.'); }
  $$('dialog[open]').forEach(d=>d.close()); sesi = null; S = KOSONG(); ingat(null); for (const x of ['#form','#kertas','#daftar','#layar','#frForm','#kakiSisi']) $(x).innerHTML = ''; clearTimeout(jamDiam); await bacaAkun().catch(()=>{}); panel = 'masuk'; lMasuk(); tahap('masuk'); if (alasan) pesan(alasan); }
A.keluar = () => keluar(); let jamDiam; const gerak = () => { if (!sesi || contoh) return; clearTimeout(jamDiam); jamDiam = setTimeout(()=>keluar('Anda keluar otomatis setelah 30 menit tidak aktif. Semua isian sudah tersimpan.'),30*60e3); }; ['pointerdown','keydown'].forEach(x=>document.addEventListener(x,gerak,{passive:true}));

/* profil saya */
const gProfil = () => { $('#wProfil').innerHTML = wajahId(sesi.id,'besar'); $('#xFotoG').hidden = !S.foto[sesi.id]; };
A.profil = () => { menu(false); const u = saya(); bukaForm({judul:'Profil saya', isi:`<div class="baris"><span id="wProfil"></span><div class="fotoAksi"><label class="pilihFile">Unggah foto<input type="file" data-c="fotoSaya" accept="image/*"></label><button type="button" class="tautan" id="xFotoG" data-a="xFotoSaya">Hapus foto</button></div></div><div class="dua">${masukan('nama','Nama lengkap dan gelar',u.nama,'required')}${masukan('nip','NIP',u.nip)}</div><p class="ket">Nama pengguna: <b>${esc(akun[u.id].username)}</b></p><details><summary>Ganti kata sandi</summary><div class="dua">${masukan('lama','Kata sandi lama','','type="password" autocomplete="current-password"')}${masukan('baru','Kata sandi baru','','type="password" autocomplete="new-password"')}</div></details>`,
  kirim: async f => { const s = f.baru.value; if (s) { if (s.length<8) return salah('#frForm','Kata sandi baru minimal 8 karakter.'); if (!await bukaKunci(akun[u.id].sandi,f.lama.value)) return salah('#frForm','Kata sandi lama belum cocok.'); await tulisAkun({...akun[u.id],sandi:await bungkusKunci(sesi.mentah,s)}); } Object.assign(u,{nama:f.nama.value.trim(),nip:f.nip.value.trim()}); await tulisAkun({...akun[u.id],nip:u.nip}); simpan('g_'+u.id); gambar(); pesan('Profil diperbarui.'); }}); gProfil(); };
C.fotoSaya = async t => { const x = t.files[0]; t.value = ''; if (!x) return; try { S.foto[sesi.id] = await bacaFoto(x,320,320); simpan('f_'+sesi.id); gProfil(); kerangka(); } catch { salah('#frForm','Foto tidak bisa dibaca. Pakai file JPG atau PNG.'); } };
A.xFotoSaya = () => { delete S.foto[sesi.id]; simpan('f_'+sesi.id); gProfil(); kerangka(); };
