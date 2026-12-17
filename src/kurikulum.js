/* ===== Pilihan kurikulum =====
   Daftar mapel tiap kurikulum disimpan di k.arsip, dan nilai disimpan per mapel. Jadi ganti kurikulum tidak menghapus apa pun dan bisa dikembalikan. */
const KURIKULUM = [['merdeka','Kurikulum Merdeka'],['k13','Kurikulum 2013 (Kurtilas)']], namaKur = f => KURIKULUM.find(x=>x[0]===f)[1];
const SEPADAN = [['Pendidikan Pancasila','Pendidikan Pancasila dan Kewarganegaraan'],['Matematika','Matematika (Wajib)'],['Matematika Tingkat Lanjut','Matematika (Peminatan)'],['Sejarah','Sejarah Indonesia'],['Sejarah Tingkat Lanjut','Sejarah (Peminatan)'],['Seni dan Budaya','Seni Budaya'],['Seni, Budaya, dan Prakarya','Seni Budaya']];
const sepadan = (a, b) => a===b || SEPADAN.some(([x,y])=>(x===a&&y===b)||(x===b&&y===a));
const jurusanDari = (nama, lain='IPS') => /IPA/i.test(nama) ? 'IPA' : /IPS/i.test(nama) ? 'IPS' : lain;
const kunciKur = (f, j) => f==='k13' ? 'k13-'+j : f;
const bisaGanti = k => [1,2].every(s=>statusK(k,s)==='draf');
const catatan3T = (f, tahun) => f==='k13' && tahun>='2026/2027' ? 'Untuk tahun ajaran ini, Kurikulum 2013 hanya berlaku di daerah 3T. Pastikan dulu ke dinas.' : '';
/* false bila rapor kelas sudah diajukan atau dikunci */
function gantiKurikulum(k, format, jurusan){
  jurusan = format==='k13' ? jurusan||'IPS' : ''; if (k.format===format && k.jurusan===jurusan) return true; if (!bisaGanti(k)) return false;
  const lama = k.mapel, ke = kunciKur(format,jurusan), a = k.arsip = {...(k.arsip||{}),[kunciKur(k.format,k.jurusan)]:lama}, baru = a[ke] || kelasBaru({tingkat:k.tingkat,format,jurusan}).mapel; delete a[ke];
  const peta = lama.map(x=>[x,baru.find(y=>y.nama===x.nama)||baru.find(y=>sepadan(x.nama,y.nama))]).filter(p=>p[1]); peta.forEach(([x,y])=>{ if (!y.guruId) y.guruId = x.guruId||''; });
  Object.assign(k,{mapel:baru,format,jurusan});
  for (const m of muridKelas(k.id)) { let u = false; for (const s in m.sem) { const d = dataSem(m,+s); for (const j of ['nilai','ket']) for (const [x,y] of peta) if (angkaAda(d[j][x.id]) && !angkaAda(d[j][y.id])) { d[j][y.id] = format==='k13' ? d[j][x.id] : Math.round(d[j][x.id]); u = true; } } for (const s in m.sem) { const d = dataSem(m,+s); for (const i in d.ujian) for (const [x,y] of peta) if (angkaAda(d.ujian[i][x.id]) && !angkaAda(d.ujian[i][y.id])) { d.ujian[i][y.id] = d.ujian[i][x.id]; u = true; } } if (u) simpan('s_'+m.id); }
  simpan('k_'+k.id); catat(`mengganti kelas ${k.nama} ke ${namaKur(format)}`); return true;
}
A.gantiKurikulum = () => { const ks = kelasTahun(); bukaForm({judul:'Pilih kurikulum',isi:`<label>Kurikulum<select name="format">${opsi(KURIKULUM,S.sekolah.kurikulum)}</select></label><label>Jurusan bila tidak tertulis di nama kelas (hanya Kurtilas)<select name="jurusan">${opsi(['IPS','IPA'],'IPS')}</select></label><fieldset class="pilihKls"><legend>Terapkan ke kelas tahun ajaran ${esc(ui.tahun)}</legend>${ks.map(k=>`<label class="centang"><input type="checkbox" name="kls" value="${esc(k.id)}" ${bisaGanti(k)?'checked':'disabled'}><span>${esc(k.nama)}<small>${bisaGanti(k)?`Sekarang ${namaKur(k.format)}`:'Rapornya sudah diajukan atau dikunci'}</small></span></label>`).join('')}</fieldset><label class="centang"><input type="checkbox" name="bawaan" checked>Pakai juga untuk kelas yang dibuat nanti</label><p class="sub">Nilai mapel yang sama ikut terbawa. Nilai lain tetap tersimpan dan muncul lagi bila kurikulumnya dikembalikan.</p>`,tombol:'Terapkan',kirim:f=>{ const v = f.format.value; let n = 0; f.querySelectorAll('[name=kls]:checked').forEach(e=>{ const k = S.kelas[e.value], j = jurusanDari(k.nama,f.jurusan.value); if ((k.format!==v || (v==='k13'&&k.jurusan!==j)) && gantiKurikulum(k,v,j)) n++; }); if (f.bawaan.checked) { S.sekolah.kurikulum = v; simpan('sekolah'); } gambar(); pesan(`${n} kelas diganti ke ${namaKur(v)}. ${catatan3T(v,ui.tahun)}`); }}); };
C.kurikulumBawaan = t => { S.sekolah.kurikulum = t.value; simpan('sekolah'); pesan(`Kelas baru memakai ${namaKur(t.value)}. ${catatan3T(t.value,ui.tahun)}`); };
