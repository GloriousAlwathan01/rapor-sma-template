/* ===== Data dan aturan rapor ===== */
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const uid = () => Date.now().toString(36) + Math.random().toString(36).slice(2,7);
const gabung = a => { a = a.filter(Boolean); const p = a.some(x => x.includes(',')) ? ';' : ','; return a.length < 2 ? (a[0]||'') : a.length === 2 && p === ',' ? a.join(' dan ') : a.slice(0,-1).join(p+' ') + p + ' dan ' + a[a.length-1]; };
const tglIndo = v => { if (!v) return ''; const [y,m,d] = v.split('-').map(Number); return `${d} ${['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][m-1]} ${y}`; };
const tahunIni = () => { const d = new Date(), y = d.getFullYear(); return d.getMonth() >= 6 ? `${y}/${y+1}` : `${y-1}/${y}`; };
const semIni = () => new Date().getMonth() >= 6 ? 1 : 2;

/* Kurtilas: KKM, batas predikat B, B+, dan A, bobot nilai harian dan PTS (sisanya PAS), dan cara mengisi */
const KUR13 = {kkm:75,b:80,bp:86,a:90,ph:50,pts:25,cara:'rinci'};
const SEKOLAH0 = {nama:'',npsn:'',alamat:'',desa:'',kec:'',kota:'',prov:'',pos:'',telp:'',web:'',email:'',kementerian:'Kementerian Pendidikan Dasar dan Menengah',bplus:86,logo:LOGO,kktp:75,baik:80,sb:90,intensif:60,bobotSas:40,waliIsi:true,kurikulum:'merdeka',kur13:null,kertas:'a4',ekskul:[...EKSKUL0],...SEKOLAH_INI};
/* Kepala sekolah menurut masa jabatan. Yang dipakai adalah yang menjabat pada tanggal rapor. Tanggal yang kosong atau lewat dari semesternya dianggap akhir semester, jadi rapor lama yang telat dicetak tetap memakai nama lama. */
const tglRapor = (k, s) => { const y = +k.tahun.slice(0,4), akhir = s==1 ? `${y}-12-31` : `${y+1}-07-31`, t = k.tanggal[s]; return t && t<akhir ? t : akhir; };
const kepsekUntuk = (k, s) => { const l = [...S.sekolah.pimpinan].sort((a,b)=>a.mulai<b.mulai?1:-1), p = l.find(x=>x.mulai<=tglRapor(k,s)) || l[l.length-1] || {}; return {kepsek:p.nama||'', nipKepsek:p.nip||''}; };
/* data lama hanya punya satu kepala sekolah */
function rapiSekolah(o = {}){ const {kepsek, nipKepsek, ...a} = {...SEKOLAH0,...o}; /* aturan Kurtilas terpisah; data lama memakai batas bersama */ a.kur13 = {...KUR13,...(a.kur13||(o.kktp?{kkm:o.kktp,b:o.baik,bp:o.bplus||86,a:o.sb}:{}))}; if (!a.pimpinan) { a.pimpinan = PIMPINAN0(); const n = (kepsek||'').trim(); const p = a.pimpinan.findIndex(x=>n&&x.nama===n); if (p>=0) a.pimpinan[p].nip = nipKepsek||''; else if (n) a.pimpinan = a.nama===SEKOLAH0.nama&&a.pimpinan.length>1 ? [{...a.pimpinan[0],nama:n,nip:nipKepsek||''},...a.pimpinan.slice(1)] : [{nama:n,nip:nipKepsek||'',mulai:''}]; } a.pimpinan = a.pimpinan.map(p=>{ const m = /^(\d{4})\/\d{4}-([12])$/.exec(p.mulai); if (!m) return p; const b = PIMPINAN0().find(x=>x.nama&&x.nama===p.nama); /* isian lama per semester */ return {...p,mulai:b ? b.mulai : m[2]==='1' ? `${m[1]}-07-01` : `${+m[1]+1}-01-01`}; }); return a; }
const KOSONG = () => ({sekolah:rapiSekolah(), guru:{}, kelas:{}, siswa:{}, foto:{}, log:[]});
let S = KOSONG();

const mapelBaru = (nama, kel, t, extra={}) => ({id:uid(), nama, kel, tp:{1:tpAwal(nama,t,1),2:tpAwal(nama,t,2)}, ...extra});
function kelasBaru(o){
  const t = +o.tingkat, k13 = o.format==='k13';
  return {id:uid(), tingkat:t, format:k13?'k13':'merdeka', jurusan:k13?o.jurusan||'IPS':'', nama:o.nama||ROMAWI[t]+'-1', tahun:o.tahun||tahunIni(), waliId:o.waliId||'', status:{1:'draf',2:'draf'}, kirim:{1:{},2:{}}, balik:{1:'',2:''}, tanggal:{1:'',2:''}, tema:{1:'',2:''},
    mapel:k13 ? [...MAPEL13.A.map((n,i)=>mapelBaru(n,'A',t,i?{}:{agama:true})),...MAPEL13.B.map(n=>mapelBaru(n,'B',t)),...MAPEL13[o.jurusan||'IPS'].map(n=>mapelBaru(n,'C',t))] : [...WAJIB[t].map((n,i)=>mapelBaru(n,'wajib',t,i?{}:{agama:true})), ...(t>10?BUKA_AWAL.map(n=>mapelBaru(n,'pilihan',t)):[]), mapelBaru(MULOK0,'mulok',t)], dibuat:Date.now()};
}
const IDENTITAS = [['nama','Nama lengkap'],['nis','NIS'],['nisn','NISN'],['jk','L/P'],['tempat','Tempat lahir'],['lahir','Tanggal lahir'],['agama','Agama'],['status','Status dalam keluarga'],['anakKe','Anak ke'],['alamat','Alamat'],['telp','Telepon'],['asal','Sekolah asal'],['terimaKelas','Diterima di kelas'],['terimaTgl','Diterima tanggal'],['ayah','Nama ayah'],['ibu','Nama ibu'],['kerjaAyah','Pekerjaan ayah'],['kerjaIbu','Pekerjaan ibu'],['alamatOrtu','Alamat orang tua'],['telpOrtu','Telepon orang tua'],['waliMurid','Nama wali'],['alamatWali','Alamat wali'],['telpWali','Telepon wali'],['kerjaWali','Pekerjaan wali']];
const siswaBaru = (kelasId, o) => ({id:uid(), kelasId, ...Object.fromEntries(IDENTITAS.map(x=>[x[0],''])), sem:{}, ...o});
const semKosong = () => ({nilai:{}, ket:{}, sum13:{}, sikap:{sp:'',so:'',spT:null,soT:null}, prestasi:[], sum:{}, tp:{}, desk:{}, koku:{baik:[],perlu:[],tema:'',teks:null}, ekskul:[], absen:{s:'',i:'',a:''}, catatan:'', putusan:''});
/* data semester murid; semester 2 memakai mapel pilihan semester 1 sampai diganti */
function dataSem(m, s){ if (!m.sem[s]) m.sem[s] = semKosong(); const d = m.sem[s], k = semKosong(); for (const x in k) if (d[x] === undefined) d[x] = k[x]; return d; }
const pilihan = (m, s) => (m.sem[s] && m.sem[s].pilihan) || (s == 2 && m.sem[1] && m.sem[1].pilihan) || [];
const urutKelas = () => Object.values(S.kelas).sort((a,b)=> a.tingkat-b.tingkat || a.nama.localeCompare(b.nama,'id',{numeric:true}));
const muridKelas = id => Object.values(S.siswa).filter(x=>x.kelasId===id).sort((a,b)=>a.nama.localeCompare(b.nama,'id'));
const namaMapel = (mp, m) => mp.agama ? namaAgama(m && m.agama) : mp.nama;
const tpMapel = (mp, m, s) => (mp.agama && m && m.agama && mp.tpAgama && mp.tpAgama[m.agama] && mp.tpAgama[m.agama][s]) || mp.tp[s] || [];
const mapelMurid = (k, m, s) => k.mapel.filter(x => x.kel !== 'pilihan' || pilihan(m,s).includes(x.id));

function pita(n, a=S.sekolah){ return n >= a.sb ? 'sb' : n >= a.baik ? 'b' : n >= a.kktp ? 'c' : n >= a.intensif ? 'k' : 'r'; }
const NAMA_PITA = {sb:'Sangat baik', b:'Baik', c:'Cukup', k:'Perlu pendampingan', r:'Perlu bimbingan intensif'};

/* Deskripsi otomatis: mengikuti nilai dan TP yang ditandai wali kelas */
function deskOtomatis(n, tps, st){
  if (n === '' || n == null) return '';
  const k = tps.filter(t => st.k.includes(t)), p = tps.filter(t => st.p.includes(t)), sisa = tps.filter(t => !p.includes(t));
  const semua = tps.length ? tps : ['seluruh tujuan pembelajaran semester ini'];
  const utama = k.length ? k : tps.length ? sisa : semua, b = pita(n);
  const hal = utama.length ? ' dalam hal ' + gabung(utama) : ' secara umum';
  const perlu = p.length ? `Perlu peningkatan dalam hal ${gabung(p)}.` : '';
  if (b === 'sb') return `Mencapai kompetensi dengan sangat baik${hal}. ${perlu || 'Dapat dikembangkan lebih lanjut melalui kegiatan pengayaan.'}`;
  if (b === 'b') return `Mencapai kompetensi dengan baik${hal}. ${perlu || 'Perlu latihan lanjutan agar penguasaannya semakin mantap.'}`;
  if (b === 'c') return `Mencapai kompetensi dengan cukup baik${hal}. ${perlu || 'Perlu penguatan melalui latihan rutin agar hasilnya terus meningkat.'}`;
  const kurang = p.length ? p : semua.filter(t => !k.includes(t));
  const awal = k.length ? `Mulai mencapai kompetensi dalam hal ${gabung(k)}.` : b === 'k' ? 'Mulai menunjukkan perkembangan dalam mengikuti pembelajaran.' : 'Masih berada pada tahap awal dalam mencapai kompetensi.';
  if (b === 'k') return `${awal} Perlu pendampingan ${kurang.length ? 'dalam hal ' + gabung(kurang) : 'agar penguasaannya konsisten'}.`;
  return `${awal} Perlu bimbingan intensif ${kurang.length ? 'dalam hal ' + gabung(kurang) : 'agar penguasaannya konsisten'}, disertai pendampingan belajar di rumah.`;
}
/* Nilai akhir dari sumatif: rata-rata TP digabung sumatif akhir semester sesuai bobot sekolah */
const angkaAda = v => v !== '' && v != null;
const sumatif = (d, id) => d.sum[id] || {tp:{}, sas:null};
const adaSum = (d, id, tps) => { const x = sumatif(d,id); return angkaAda(x.sas) || tps.some(t=>angkaAda(x.tp[t])); };
function hitungAkhir(d, id, tps){ const x = sumatif(d,id), v = tps.map(t=>x.tp[t]).filter(angkaAda), b = S.sekolah.bobotSas/100; if (!v.length) return angkaAda(x.sas) ? x.sas : null; const r = v.reduce((a,c)=>a+c,0)/v.length; return Math.round(angkaAda(x.sas) ? r*(1-b)+x.sas*b : r); }
/* TP tertinggi dan terendah diambil dari nilai sumatif; tanpa nilai TP, dipakai tanda yang dipilih guru */
function stTp(d, id, tps=[]){ const x = sumatif(d,id), v = tps.filter(t=>angkaAda(x.tp[t])); if (v.length < 2) return {k:((d.tp[id]||{}).k)||[], p:((d.tp[id]||{}).p)||[]}; const n = v.map(t=>x.tp[t]), a = Math.max(...n), b = Math.min(...n); return a === b ? {k:v, p:[]} : {k:v.filter(t=>x.tp[t]===a), p:b >= S.sekolah.sb ? [] : v.filter(t=>x.tp[t]===b)}; }
const deskripsi = (k, m, s, mp) => { const d = dataSem(m,s); return d.desk[mp.id] != null ? d.desk[mp.id] : deskOtomatis(d.nilai[mp.id], tpMapel(mp,m,s), stTp(d,mp.id,tpMapel(mp,m,s))); };

function kokuOtomatis(d, tema){
  const b = DIMENSI.filter(x => d.koku.baik.includes(x[0])), p = DIMENSI.filter(x => d.koku.perlu.includes(x[0])); tema = d.koku.tema || tema;
  const t = [];
  if (b.length) t.push(`Ananda sudah baik dalam ${gabung(b.map(x=>x[0]))}, yang terlihat dari kemampuan ${b.map(x=>x[1]).join(' serta ')}${tema ? ` pada tema ${tema}` : ''}.`);
  if (p.length) t.push(`Ananda masih perlu berlatih dalam ${p.map(x=>x[2]).join(' serta ')}.`);
  return t.join(' ');
}
const teksKoku = (k,m,s) => { const d = dataSem(m,s); return d.koku.teks != null ? d.koku.teks : kokuOtomatis(d, k.tema[s]); };
const PRED = ['Sangat baik','Baik','Cukup','Perlu ditingkatkan'];
const ketEkskul = e => e.ket != null ? e.ket : !e.nama || !e.pred ? '' : (EKSKUL13[e.nama.trim().toLowerCase()]||[])[PRED.indexOf(e.pred)] || ({
  'Sangat baik':`Sangat baik, aktif dan disiplin dalam kegiatan ${e.nama}.`, 'Baik':`Baik, mengikuti kegiatan ${e.nama} dengan tertib.`,
  'Cukup':`Cukup baik, perlu lebih rutin mengikuti kegiatan ${e.nama}.`, 'Perlu ditingkatkan':`Perlu meningkatkan kehadiran dan keaktifan dalam kegiatan ${e.nama}.`})[e.pred];

function rata(k,m,s){ const d = dataSem(m,s), v = mapelMurid(k,m,s).flatMap(x=>is13(k)?[d.nilai[x.id],d.ket[x.id]]:[d.nilai[x.id]]).filter(x=>x!==''&&x!=null); return v.length ? v.reduce((a,b)=>a+b,0)/v.length : null; }
function saranCatatan(k,m,s){
  const d = dataSem(m,s), r = rata(k,m,s), nm = m.nama.split(' ')[0] || ''; if (r == null) return '';
  const daf = mapelMurid(k,m,s).filter(x=>d.nilai[x.id]!=null&&d.nilai[x.id]!=='').sort((a,b)=>d.nilai[b.id]-d.nilai[a.id]), rendah = daf.filter(x=>d.nilai[x.id] < S.sekolah.kktp);
  const b = pita(r), t = []; if (s==2 && /^Naik/.test(d.putusan)) t.push(`Selamat, Ananda naik ke kelas ${ROMAWI[k.tingkat+1]}.`);
  t.push({sb:`Ananda ${nm} menunjukkan hasil belajar yang sangat baik pada semester ini. Pertahankan semangat belajarnya.`, b:`Ananda ${nm} menunjukkan hasil belajar yang baik pada semester ini. Terus tingkatkan ketekunan agar hasilnya semakin optimal.`,
    c:`Ananda ${nm} sudah berusaha mengikuti pembelajaran dengan cukup baik. Perbanyak latihan dan jangan ragu bertanya kepada guru.`}[b] || `Ananda ${nm} memiliki potensi untuk berkembang. Diperlukan belajar yang lebih teratur serta dukungan orang tua di rumah.`);
  if (daf.length > 1) t.push(`Capaian tertinggi ada pada mata pelajaran ${namaMapel(daf[0],m)}.`);
  if (rendah.length) t.push(`Perlu perhatian lebih pada mata pelajaran ${gabung(rendah.slice(-3).map(x=>namaMapel(x,m)))}.`);
  if (+d.absen.a > 0) t.push('Kehadiran perlu ditingkatkan agar tidak tertinggal pelajaran.');
  return t.join(' ');
}
const opsiPutusan = t => t === 12 ? ['Lulus','Tidak lulus'] : [`Naik ke kelas ${ROMAWI[t+1]} (${EJA[t+1]})`, `Tinggal di kelas ${ROMAWI[t]} (${EJA[t]})`];

function kelengkapan(k,m,s){
  const d = dataSem(m,s), mp = mapelMurid(k,m,s), isi = mp.filter(x=>angkaAda(d.nilai[x.id])&&(!is13(k)||angkaAda(d.ket[x.id]))).length, kurang = [];
  if (isi < mp.length) kurang.push(`${mp.length-isi} nilai`);
  if (is13(k)) { if (!d.sikap.sp || !d.sikap.so) kurang.push('sikap'); if (!d.catatan) kurang.push('catatan'); return {isi, total:mp.length, kurang}; }
  if (k.tingkat > 10 && !pilihan(m,s).length) kurang.push('mapel pilihan');
  if (!teksKoku(k,m,s)) kurang.push('kokurikuler');
  if (!d.catatan) kurang.push('catatan');
  return {isi, total:mp.length, kurang};
}

/* Satu model untuk pratinjau, PDF, dan Excel */
const kakiRapor = (k,m,s,kosong) => [k.nama,m.nama,m.nis,!kosong&&k.status[s]!=='dikunci'?'DRAF, belum dikunci admin':'',contoh&&!kosong?'DATA CONTOH':''].filter(Boolean).join('  |  ');
function susunRapor(k, m, s){
  const kosong = !m; m = m || siswaBaru(k.id,{}); if (is13(k)) return susun13(k,m,s,kosong); const d = dataSem(m,s), a = S.sekolah;
  const baris = kel => k.mapel.filter(x=>x.kel===kel && (kel!=='pilihan' || pilihan(m,s).includes(x.id))).map((x,i)=>({no:i+1, nama:namaMapel(x,m), nilai:d.nilai[x.id] ?? '', desk:deskripsi(k,m,s,x)}));
  let grup = [], w = baris('wajib'), p = baris('pilihan'), l = baris('mulok');
  if (kosong && k.tingkat > 10) p = [1,2,3,4,5].map(no=>({no,nama:'',nilai:'',desk:''}));
  if (k.tingkat === 10) { grup = [{judul:'', baris:[...w,...p,...l].map((x,i)=>({...x,no:i+1}))}]; }
  else { grup = [{judul:'A. Kelompok Mata Pelajaran Wajib',baris:w},{judul:'B. Kelompok Mata Pelajaran Pilihan',baris:p}]; if (l.length) grup.push({judul:'C. Muatan Lokal',baris:l}); }
  const eks = d.ekskul.filter(e=>e.nama).map((e,i)=>({no:i+1,nama:e.nama,ket:ketEkskul(e)||''}));
  while (eks.length < 2) eks.push({no:eks.length+1,nama:'',ket:''});
  const h = v => kosong ? '... hari' : `${v === '' || v == null ? 0 : v} hari`;
  return {kosong, logo:a.logo, judul:'LAPORAN HASIL BELAJAR (RAPOR)',
    kiri:[['Nama Murid',m.nama],['NISN',m.nisn],['Sekolah',a.nama],['Alamat',a.alamat]],
    kanan:[['Kelas',k.nama],['Fase',k.tingkat===10?'E':'F'],['Semester',s==1?'1 (Ganjil)':'2 (Genap)'],['Tahun Ajaran',k.tahun]],
    grup, koku:teksKoku(k,m,s), eks, absen:[['Sakit',h(d.absen.s)],['Izin',h(d.absen.i)],['Tanpa Keterangan',h(d.absen.a)]], catatan:d.catatan,
    putusan: s==2 ? (kosong && k.tingkat<12 ? '................................................' : d.putusan) : '',
    ttd:{tempat:`${a.kota||'....................'}, ${tglIndo(k.tanggal[s])||'....................'}`, wali:(S.guru[k.waliId]||{}).nama||'', nipWali:(S.guru[k.waliId]||{}).nip||'', ...kepsekUntuk(k,s)},
    prestasi:d.prestasi.filter(x=>x.nama).map((x,i)=>({no:i+1,...x})), kaki:kakiRapor(k,m,s,kosong)};
}

/* ===== Penyimpanan: akun Claude bila ada, selain itu browser ini ===== */
const idb = () => new Promise((ya,no)=>{ const r = indexedDB.open('raporsma',1); r.onupgradeneeded = () => r.result.createObjectStore('dok'); r.onsuccess = () => ya(r.result); r.onerror = () => no(r.error); });
const tunggu = r => new Promise((ya,no)=>{ r.onsuccess = () => ya(r.result); r.onerror = () => no(r.error); });
const lokal = {nama:'browser ini', db:null,
  async toko(m){ this.db = this.db || await idb(); return this.db.transaction('dok',m).objectStore('dok'); },
  async muat(){ const t = await this.toko('readonly'), [k,v] = await Promise.all([tunggu(t.getAllKeys()),tunggu(t.getAll())]); return Object.fromEntries(k.map((x,i)=>[x,v[i]])); },
  async tulis(id,v){ await tunggu((await this.toko('readwrite')).put(v,id)); }, async hapus(id){ await tunggu((await this.toko('readwrite')).delete(id)); }};
const awan = (db,u) => { const jalan = `data/users/${u}`; return {nama:'akun Claude',
  async muat(){ let q; for (let i=0;i<4;i++){ q = await db.collection(jalan).get(); if (q.docs.length || !(q.metadata && q.metadata.fromCache)) break; await new Promise(r=>setTimeout(r,1500)); }
    if (!q.docs.length && q.metadata && q.metadata.fromCache) throw new Error('offline'); const o = {}; q.docs.forEach(x=>{ o[x.id] = JSON.parse(x.data().isi); }); return o; },
  async tulis(id,v){ await db.doc(`${jalan}/${id}`).set({isi:JSON.stringify(v)}); }, async hapus(id){ await db.doc(`${jalan}/${id}`).delete(); }}; };
const PETA = {k:'kelas',s:'siswa',g:'guru'};
function rakit(o){ const D = KOSONG(); D.sekolah = rapiSekolah(o.sekolah); D.log = o.log ? o.log.isi : []; for (const k in o){ const p = k[0], id = k.slice(2); if (k[1] !== '_') continue; if (PETA[p]) D[PETA[p]][id] = o[k]; if (p === 'f') D.foto[id] = o[k].d; }
  for (const k of Object.values(D.kelas)) { k.status = k.status||{1:'draf',2:'draf'}; k.kirim = k.kirim||{1:{},2:{}}; k.balik = k.balik||{1:'',2:''}; k.waliId = k.waliId||''; k.format = k.format||'merdeka'; } return D; }

/* ===== Akun. Seluruh data sekolah dienkripsi AES-GCM dengan satu kunci, dan kunci itu dibungkus kata sandi tiap akun. ===== */
const PUTAR = 310000, b64 = u => { let s=''; new Uint8Array(u).forEach(x=>s+=String.fromCharCode(x)); return btoa(s); }, dariB64 = s => Uint8Array.from(atob(s),c=>c.charCodeAt(0)), acak = n => crypto.getRandomValues(new Uint8Array(n));
async function kunciDari(sandi, garam, putar){ const k = await crypto.subtle.importKey('raw', new TextEncoder().encode(sandi), 'PBKDF2', false, ['deriveKey']); return crypto.subtle.deriveKey({name:'PBKDF2',hash:'SHA-256',salt:dariB64(garam),iterations:putar}, k, {name:'AES-GCM',length:256}, false, ['encrypt','decrypt']); }
async function segel(kunci, bytes){ const iv = acak(12); return {iv:b64(iv), ct:b64(await crypto.subtle.encrypt({name:'AES-GCM',iv}, kunci, bytes))}; }
const bukaSegel = (kunci, s) => crypto.subtle.decrypt({name:'AES-GCM',iv:dariB64(s.iv)}, kunci, dariB64(s.ct));
async function bungkusKunci(mentah, sandi){ const garam = b64(acak(16)); return {garam, putar:PUTAR, ...(await segel(await kunciDari(sandi,garam,PUTAR), mentah))}; }
async function bukaKunci(b, sandi){ try { return new Uint8Array(await bukaSegel(await kunciDari(sandi,b.garam,b.putar), b)); } catch { return null; } }
const kunciData = mentah => crypto.subtle.importKey('raw', mentah, 'AES-GCM', false, ['encrypt','decrypt']);
const segelIsi = (k,v) => segel(k, new TextEncoder().encode(JSON.stringify(v))), bukaIsi = async (k,s) => JSON.parse(new TextDecoder().decode(await bukaSegel(k,s)));
const HURUF = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', kodeBaru = () => [...acak(16)].map(x=>HURUF[x%32]).join('').replace(/(.{4})(?=.)/g,'$1-'), rapikanKode = s => s.toUpperCase().replace(/[^A-Z0-9]/g,'');

/* foto: dipotong ke bingkai w x h dan dikecilkan sebelum disimpan */
async function bacaFoto(file, w, h){ const b = await createImageBitmap(file), s = Math.max(w/b.width, h/b.height), c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0,0,w,h); x.drawImage(b, (w-b.width*s)/2, (h-b.height*s)*.25, b.width*s, b.height*s); return c.toDataURL('image/jpeg',.84); }
