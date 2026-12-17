/* ===== Rapor murid (wali kelas) ===== */
HAL.guru.rapor = {judul:'Rapor murid', kelas:true, sub:()=>'Lengkapi kehadiran, kegiatan, dan catatan, lalu periksa hasilnya'};
function daftarMurid(){
  const ms = muridKelas(ui.kelas), k = K(), d = $('#daftar');
  d.innerHTML = ms.map(m=>{ const c = kelengkapan(k,m,ui.sem), ok = !c.kurang.length; return `<button type="button" data-m="${esc(m.id)}" aria-current="${m.id===ui.murid}"><span class="cincin" style="--p:${c.total?Math.round(c.isi/c.total*100):0}">${wajah(S.foto[m.id],m.nama)}</span><span class="nm">${esc(m.nama||'Tanpa nama')}<small>${ok?'Lengkap':c.isi===c.total&&c.total?'Kurang '+c.kurang[0]:`${c.isi} dari ${c.total} nilai`}</small></span></button>`; }).join('');
  const a = d.querySelector('[aria-current=true]'); if (a) { const p = d, x = a.offsetLeft-p.offsetLeft, y = a.offsetTop-p.offsetTop; if (x < p.scrollLeft || x+a.offsetWidth > p.scrollLeft+p.clientWidth) p.scrollLeft = x-20; if (y < p.scrollTop || y+a.offsetHeight > p.scrollTop+p.clientHeight) p.scrollTop = y-60; }
}
const kotakNilai = (v,attr) => `<input class="n" ${attr} inputmode="numeric" maxlength="3" autocomplete="off" value="${esc(v??'')}">`;
function warnaNilai(e,v){ e.classList.toggle('merah', v!=='' && v!=null && v < aturK(ui.layar==='nilai'?(ajar()||{}).k:K()).kktp); }
function barisMapel(mp){
  if (is13(K())) return baris13(mp);
  const boleh = bolehNilai(K(),mp), hitung = adaSum(D(),mp.id,tpMapel(mp,M(),ui.sem)), g = S.guru[mp.guruId], kiriman = (K().kirim[ui.sem]||{})[mp.id];
  const k = K(), m = M(), d = D(), tps = tpMapel(mp,m,ui.sem), st = stTp(d,mp.id,tps), v = d.nilai[mp.id], nm = namaMapel(mp,m), manual = d.desk[mp.id] != null;
  return `<div class="mp" data-mp="${esc(mp.id)}"><label for="n_${esc(mp.id)}">${esc(nm)}</label>${kotakNilai(v,`id="n_${esc(mp.id)}" aria-label="Nilai ${esc(nm)}" ${!boleh||hitung?'readonly':''}`)}<span class="pita" data-ket="${esc((g?g.nama:'Belum ada pengajar')+(kiriman?', sudah dikirim':hitung?', dihitung dari sumatif':''))}">${v!=null&&v!==''?NAMA_PITA[pita(v)]:'Belum dinilai'}</span>
  <textarea class="pas" rows="2" ${boleh?'':'readonly'} aria-label="Deskripsi ${esc(nm)}" placeholder="Deskripsi muncul otomatis setelah nilai diisi">${esc(deskripsi(k,m,ui.sem,mp))}</textarea>
  <div class="alat" ${boleh?'':'hidden'}><details ${hitung?'hidden':''}><summary>Tandai materi</summary><div class="tps">${tps.map((t,i)=>`<div role="group" aria-label="${esc(t)}"><span>${esc(t)}</span><button type="button" data-tp="${i}" data-j="k" aria-pressed="${st.k.includes(t)}">Dikuasai</button><button type="button" data-tp="${i}" data-j="p" aria-pressed="${st.p.includes(t)}">Perlu ditingkatkan</button></div>`).join('') || '<p>Belum ada tujuan pembelajaran. Tambahkan di menu Tujuan pembelajaran.</p>'}</div></details><button type="button" class="tautan oto" ${manual?'':'hidden'}>Kembalikan deskripsi otomatis</button></div></div>`;
}
function lIsi(){
  daftarMurid(); const k = K(), m = M(), f = $('#form');
  $('#l-isi').classList.toggle('kosong',!m);
  if (!m){ f.innerHTML = `<div class="hampa"><h2>Kelas ${esc(k.nama)} belum punya murid</h2><p>Minta admin memasukkan daftar murid kelas ini.</p></div>`; $('#kertas').innerHTML=''; return; }
  const d = D(), mp = mapelMurid(k,m,ui.sem), pil = k.mapel.filter(x=>x.kel==='pilihan'), dp = pilihan(m,ui.sem);
  const kel = (n,j) => { const a = mp.filter(x=>x.kel===n); return a.length ? (j?`<h3>${j}</h3>`:'') + a.map(barisMapel).join('') : ''; };
  f.innerHTML = `<div class="profil">${wajah(S.foto[m.id],m.nama,'besar')}<div><h2>${esc(m.nama||'Tanpa nama')}</h2><p class="sub">Kelas ${esc(k.nama)}, semester ${ui.sem} ${ui.sem===1?'(ganjil)':'(genap)'}${m.nisn?', NISN '+esc(m.nisn):''}</p><div class="fotoAksi"><label class="pilihFile">${S.foto[m.id]?'Ganti foto':'Unggah foto murid'}<input type="file" id="fotoM" accept="image/*"></label>${S.foto[m.id]?'<button type="button" class="tautan" data-aksi="xfoto">Hapus foto</button>':''}</div></div></div>
  ${bannerStatus(k)}${pil.length?`<fieldset class="pil"><legend>Mata pelajaran pilihan murid${k.tingkat>10?' (4 sampai 5 mapel)':''}</legend><div class="cip">${pil.map(x=>`<label><input type="checkbox" data-pil="${esc(x.id)}" ${dp.includes(x.id)?'checked':''}>${esc(x.nama)}</label>`).join('')}</div><p class="ket" id="ketPil"></p><button type="button" class="tautan" data-aksi="pilsemua">Terapkan pilihan ini ke semua murid di kelas</button></fieldset>`:''}
  ${is13(k)?`${formSikap(d)}<h3>Nilai kelompok A</h3>${kel('A')}${kel('B','Nilai kelompok B')}${kel('C','Nilai kelompok C')}`:`<h3>${k.tingkat===10?'Nilai mata pelajaran':'Mata pelajaran wajib'}</h3>${kel('wajib')}${kel('pilihan','Mata pelajaran pilihan')}${kel('mulok','Muatan lokal')}`}
  ${is13(k)?'':`<h3>Kokurikuler</h3><div class="blok"><label>Tema kegiatan<input id="kTema" value="${esc(d.koku.tema||k.tema[ui.sem]||'')}" placeholder="Contoh: kearifan lokal"></label>
   <fieldset><legend>Dimensi yang sudah baik</legend><div class="cip">${DIMENSI.map((x,i)=>`<label><input type="checkbox" data-dim="baik" value="${i}" ${d.koku.baik.includes(x[0])?'checked':''}>${esc(x[0])}</label>`).join('')}</div></fieldset>
   <fieldset><legend>Dimensi yang perlu dilatih</legend><div class="cip">${DIMENSI.map((x,i)=>`<label><input type="checkbox" data-dim="perlu" value="${i}" ${d.koku.perlu.includes(x[0])?'checked':''}>${esc(x[0])}</label>`).join('')}</div></fieldset>
   <label>Deskripsi kokurikuler<textarea id="kTeks" class="pas" rows="3" placeholder="Muncul otomatis setelah dimensi dipilih">${esc(teksKoku(k,m,ui.sem))}</textarea></label><button type="button" class="tautan" id="kOto" ${d.koku.teks!=null?'':'hidden'}>Kembalikan deskripsi otomatis</button></div>`}
  <h3>Ekstrakurikuler</h3><div class="blok" id="eks"></div>
  <h3>Prestasi</h3><div class="blok" id="pres"></div>
  <h3>Ketidakhadiran (hari)</h3><div class="blok absen">${[['s','Sakit'],['i','Izin'],['a','Tanpa keterangan']].map(([a,b])=>`<label>${b}${kotakNilai(d.absen[a],`data-absen="${a}" id="ab_${a}"`)}</label>`).join('')}</div>
  <h3>Catatan wali kelas</h3><div class="blok"><textarea id="cat" class="pas" rows="4" aria-label="Catatan wali kelas" placeholder="Tulis perkembangan murid selama semester ini">${esc(d.catatan)}</textarea><button type="button" class="tautan" data-aksi="saran">Buatkan draf catatan dari nilai</button></div>
  ${ui.sem===2?`<h3>Keputusan akhir tahun</h3><div class="blok"><select id="put" aria-label="Keputusan"><option value="">Tidak dicantumkan</option>${opsiPutusan(k.tingkat).map(x=>`<option ${x===d.putusan?'selected':''}>${esc(x)}</option>`).join('')}</select></div>`:''}
  <button type="button" class="utama lanjut" data-aksi="lanjut">Lanjut ke murid berikutnya</button>`;
  lEkskul(); lPres(); ketPil(); $$('#form .mp .n').forEach(e=>warnaNilai(e, D()[e.dataset.as||'nilai'][e.closest('.mp').dataset.mp])); if (!bolehWali(k)) $$('#form input, #form select, #form textarea, #form button').forEach(e=>{ if (!e.closest('.mp') && !['lanjut'].includes(e.dataset.aksi) && !e.dataset.a) e.disabled = true; }); pratinjau();
}
function bannerStatus(k){ const s = statusK(k), b = (k.balik||{})[ui.sem]; return s==='draf' ? b?`<p class="info awas"><b>Dikembalikan admin:</b> ${esc(b)}</p>`:'' : `<p class="info">${s==='diajukan'?'Rapor kelas ini sudah diajukan dan menunggu dikunci admin. Isian tidak bisa diubah.':'Rapor kelas ini sudah dikunci admin. Isian tidak bisa diubah.'}</p>`; }
function lPres(){ $('#pres').innerHTML = D().prestasi.map((x,i)=>`<div class="ek pr" data-pr="${i}"><input aria-label="Jenis prestasi" placeholder="Contoh: Juara 2 lomba pidato" value="${esc(x.nama)}"><input aria-label="Keterangan prestasi" placeholder="Tingkat atau tahun" value="${esc(x.ket)}"><button type="button" class="tautan" aria-label="Hapus prestasi ${i+1}">Hapus</button></div>`).join('') + '<button type="button" data-aksi="prestasi">Tambah prestasi</button>'; }
function formSikap(d){ return `<h3>Sikap</h3><div class="blok">${[['sp','Sikap spiritual'],['so','Sikap sosial']].map(([j,l])=>`<div class="skp"><label>${l}<select data-sk="${j}">${opsi(['A','B','C','D'],d.sikap[j],'Predikat')}</select></label><textarea class="pas" rows="2" data-skt="${j}" aria-label="Deskripsi ${l}">${esc(teksSikap(d,j))}</textarea></div>`).join('')}</div>`; }
function baris13(mp){ const d = D(), m = M(), boleh = bolehNilai(K(),mp), g = S.guru[mp.guruId], kr = (K().kirim[ui.sem]||{})[mp.id], nm = namaMapel(mp,m); return `<div class="mp m13" data-mp="${esc(mp.id)}"><b>${esc(nm)}</b><span class="pita">${esc((g?g.nama:'Belum ada pengajar')+(kr?', sudah dikirim':''))}</span>${Object.entries(ASPEK).map(([a,l])=>`<div class="asp"><label>${l}${kotakNilai(desimal(d[a][mp.id]),`data-as="${a}" maxlength="5" ${!boleh||ada13(d,mp.id,a)?'readonly':''} ${ada13(d,mp.id,a)?'title="Dihitung dari rincian di menu Nilai mapel"':''}`)}</label><strong data-pd="${a}">${predikat13(d[a][mp.id])}</strong><textarea class="pas" rows="2" data-as="${a}" aria-label="Deskripsi ${l.toLowerCase()} ${esc(nm)}" placeholder="Deskripsi muncul otomatis" ${boleh?'':'readonly'}>${esc(deskripsi13(d,mp,a))}</textarea></div>`).join('')}<button type="button" class="tautan oto" ${d.desk[mp.id]!=null||d.desk[mp.id+'#k']!=null?'':'hidden'}>Kembalikan deskripsi otomatis</button></div>`; }
function segar13(el){ const d = D(), mp = K().mapel.find(x=>x.id===el.dataset.mp); for (const a in ASPEK) { warnaNilai(el.querySelector(`.n[data-as=${a}]`),d[a][mp.id]); el.querySelector(`[data-pd=${a}]`).textContent = predikat13(d[a][mp.id]); const t = el.querySelector(`textarea[data-as=${a}]`); if (document.activeElement!==t) t.value = deskripsi13(d,mp,a); } el.querySelector('.oto').hidden = d.desk[mp.id]==null&&d.desk[mp.id+'#k']==null; ukur(); }
function angka1(e){ let v = e.value.replace('.',',').replace(/[^\d,]/g,'').replace(/(,\d?).*$/,'$1'); if (v!=='' && bacaDesimal(v)==null) { v = '100'; pesan('Nilai paling tinggi 100.'); } if (e.value!==v) e.value = v; return v==='' ? '' : bacaDesimal(v); }
function ketPil(){ const e = $('#ketPil'); if (!e || K().tingkat===10) return; const n = pilihan(M(),ui.sem).length; e.textContent = n>=4&&n<=5 ? '' : `Baru ${n} mapel dipilih. Ketentuannya 4 sampai 5 mapel pilihan per murid.`; if (n>5) e.textContent = `${n} mapel dipilih. Ketentuannya 4 sampai 5 mapel pilihan per murid.`; }
function lEkskul(){ const d = D(); $('#eks').innerHTML = d.ekskul.map((e,i)=>`<div class="ek" data-e="${i}"><input aria-label="Nama ekstrakurikuler" list="dlEks" placeholder="Nama kegiatan" value="${esc(e.nama)}"><select aria-label="Predikat"><option value="">Predikat</option>${PRED.map(p=>`<option ${p===e.pred?'selected':''}>${p}</option>`).join('')}</select><button type="button" class="tautan" aria-label="Hapus ${esc(e.nama||'ekstrakurikuler')}">Hapus</button><textarea class="pas" rows="1" aria-label="Keterangan">${esc(ketEkskul(e)||'')}</textarea></div>`).join('') + '<button type="button" class="kedua" data-aksi="ekskul">Tambah ekstrakurikuler</button>'; ukur(); }

/* pratinjau kertas */
function htmlRapor(r){
  if (r.k13) return html13(r);
  return `${r.logo?`<img src="${esc(r.logo)}" alt="Logo sekolah">`:''}<h4>${r.judul}</h4><dl>${r.kiri.map((a,i)=>`<dt>${a[0]}</dt><dd>${esc(a[1])}</dd><dt>${r.kanan[i][0]}</dt><dd>${esc(r.kanan[i][1])}</dd>`).join('')}</dl>
  <table><thead><tr><th>No.</th><th>Mata Pelajaran</th><th>Nilai Akhir</th><th>Capaian Kompetensi</th></tr></thead><tbody>${r.grup.map(g=>(g.judul?`<tr><td colspan="4"><b>${g.judul}</b></td></tr>`:'')+g.baris.map(b=>`<tr><td>${b.no}</td><td>${esc(b.nama)}</td><td class="t"><b>${esc(b.nilai)}</b></td><td>${esc(b.desk)}</td></tr>`).join('')).join('')}</tbody></table>
  <table><thead><tr><th>Kokurikuler</th></tr></thead><tbody><tr><td class="lega">${esc(r.koku)}</td></tr></tbody></table>
  <table><thead><tr><th>No.</th><th>Ekstrakurikuler</th><th>Keterangan</th></tr></thead><tbody>${r.eks.map(e=>`<tr><td>${e.no}</td><td>${esc(e.nama)}</td><td>${esc(e.ket)}</td></tr>`).join('')}</tbody></table>
  ${r.prestasi.length?`<table><thead><tr><th>No.</th><th>Prestasi</th><th>Keterangan</th></tr></thead><tbody>${r.prestasi.map(e=>`<tr><td>${e.no}</td><td>${esc(e.nama)}</td><td>${esc(e.ket)}</td></tr>`).join('')}</tbody></table>`:''}
  <table class="hd"><thead><tr><th colspan="2">Ketidakhadiran</th><th>Catatan Wali Kelas</th></tr></thead><tbody>${r.absen.map((a,i)=>`<tr><td>${a[0]}</td><td>${a[1]}</td>${i?'':`<td rowspan="3">${esc(r.catatan)}</td>`}</tr>`).join('')}</tbody></table>
  ${r.putusan?`<table><tbody><tr><td><b>Keputusan</b></td><td>${esc(r.putusan)}</td></tr></tbody></table>`:''}
  <table><thead><tr><th>Tanggapan Orang Tua/Wali Murid</th></tr></thead><tbody><tr><td class="lega"></td></tr></tbody></table>
  <div class="ttd"><div><br>Orang Tua Murid<i></i>....................</div><div><br>Kepala Sekolah<i></i><b>${esc(r.ttd.kepsek||'....................')}</b><br>NIP. ${esc(r.ttd.nipKepsek||'-')}</div><div>${esc(r.ttd.tempat)}<br>Wali Kelas<i></i><b>${esc(r.ttd.wali||'....................')}</b><br>NIP. ${esc(r.ttd.nipWali||'...............')}</div></div>`;
}
let jamP; function pratinjau(){ clearTimeout(jamP); jamP = setTimeout(()=>{ if (M()) $('#kertas').innerHTML = htmlRapor(susunRapor(K(),M(),ui.sem)); }, 60); }
let jamD; function ubahM(){ simpanM(); pratinjau(); clearTimeout(jamD); jamD = setTimeout(daftarMurid,200); }
function angka(e, maks){ let v = e.value.replace(/[^\d]/g,''); if (v !== '' && +v > maks){ v = String(maks); pesan(`Nilai paling tinggi ${maks}.`); } if (e.value !== v) e.value = v; return v === '' ? '' : +v; }
function setNilai(m, id, v){ const d = dataSem(m,ui.sem); if (v === '') delete d.nilai[id]; else d.nilai[id] = v; }
function segarkan(el){ if (is13(K())) return segar13(el); const mp = K().mapel.find(x=>x.id===el.dataset.mp), d = D(), v = d.nilai[mp.id], n = el.querySelector('.n'), t = el.querySelector('textarea');
  el.querySelector('.pita').textContent = v!=null&&v!=='' ? NAMA_PITA[pita(v)] : 'Belum dinilai'; warnaNilai(n,v); if (document.activeElement !== t) t.value = deskripsi(K(),M(),ui.sem,mp); el.querySelector('.oto').hidden = d.desk[mp.id] == null; ukur(); }

$('#form').addEventListener('input', e => { const t = e.target, d = M() && D(), mp = t.closest('.mp'); if (!d) return;
  if (mp && t.dataset.as) { const a = t.dataset.as, id = mp.dataset.mp; if (t.tagName==='TEXTAREA') d.desk[a==='ket'?id+'#k':id] = t.value; else { const v = angka1(t); if (v==='') delete d[a][id]; else d[a][id] = v; } segar13(mp); }
  else if (t.dataset.skt) { d.sikap[t.dataset.skt+'T'] = t.value; ukur(); }
  else if (t.closest('.pr')) { const w = t.closest('.pr'), x = d.prestasi[w.dataset.pr]; x[t===w.querySelector('input')?'nama':'ket'] = t.value; }
  else if (mp && t.classList.contains('n')) { setNilai(M(), mp.dataset.mp, angka(t,100)); segarkan(mp); }
  else if (mp && t.tagName==='TEXTAREA') { d.desk[mp.dataset.mp] = t.value; mp.querySelector('.oto').hidden = false; ukur(); }
  else if (t.dataset.absen) { d.absen[t.dataset.absen] = angka(t,200); if (aturH().hadir.p && hitungUlang(M(),K(),ui.sem)) $$('#form .mp').forEach(e=>segarkan(e)); }
  else if (t.id==='cat') { d.catatan = t.value; ukur(); } else if (t.id==='kTeks') { d.koku.teks = t.value; $('#kOto').hidden = false; ukur(); }
  else if (t.id==='kTema') { d.koku.tema = t.value.trim(); if (d.koku.teks==null) $('#kTeks').value = teksKoku(K(),M(),ui.sem); }
  else if (t.closest('.ek') && !t.closest('.pr') && t.tagName!=='SELECT') { const w = t.closest('.ek'), x = d.ekskul[w.dataset.e]; if (t.tagName==='INPUT') { x.nama = t.value; w.querySelector('textarea').value = ketEkskul(x)||''; } else x.ket = t.value; ukur(); }
  else return; ubahM(); });
$('#form').addEventListener('change', async e => { const t = e.target, d = M() && D(); if (!d) return;
  if (t.id==='fotoM') return fotoMurid(M(), t.files[0]);
  if (t.dataset.pil) { d.pilihan = [...pilihan(M(),ui.sem)].filter(x=>x!==t.dataset.pil); if (t.checked) d.pilihan.push(t.dataset.pil); const y = scrollY, id = t.dataset.pil; lIsi(); scrollTo(0,y); const b = $(`[data-pil="${id}"]`); b && b.focus({preventScroll:true}); }
  else if (t.dataset.dim) { const nm = DIMENSI[t.value][0], a = t.dataset.dim, b = a==='baik'?'perlu':'baik'; d.koku[a] = d.koku[a].filter(x=>x!==nm); if (t.checked) { d.koku[a].push(nm); d.koku[b] = d.koku[b].filter(x=>x!==nm); $(`[data-dim="${b}"][value="${t.value}"]`).checked = false; } if (d.koku.teks==null) { $('#kTeks').value = teksKoku(K(),M(),ui.sem); ukur(); } }
  else if (t.closest('.ek') && t.tagName==='SELECT') { const w = t.closest('.ek'), x = d.ekskul[w.dataset.e]; x.pred = t.value; x.ket = null; w.querySelector('textarea').value = ketEkskul(x)||''; ukur(); }
  else if (t.dataset.sk) { const j = t.dataset.sk; d.sikap[j] = t.value; d.sikap[j+'T'] = null; $(`[data-skt=${j}]`).value = teksSikap(d,j); ukur(); }
  else if (t.id==='put') d.putusan = t.value; else return; ubahM(); });
$('#form').addEventListener('click', e => { const t = e.target.closest('button'); if (!t || !M()) return; const d = D(), mp = t.closest('.mp');
  if (mp && t.dataset.j) { const x = K().mapel.find(a=>a.id===mp.dataset.mp), tp = tpMapel(x,M(),ui.sem)[t.dataset.tp], st = {k:[...((d.tp[x.id]||{}).k||[])],p:[...((d.tp[x.id]||{}).p||[])]}, on = t.getAttribute('aria-pressed')==='true', j = t.dataset.j; st.k = st.k.filter(a=>a!==tp); st.p = st.p.filter(a=>a!==tp); if (!on) st[j].push(tp); d.tp[x.id] = st;
    t.parentNode.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed', b===t && !on)); segarkan(mp); ubahM(); }
  else if (mp && t.classList.contains('oto')) { delete d.desk[mp.dataset.mp]; delete d.desk[mp.dataset.mp+'#k']; segarkan(mp); ubahM(); }
  else if (t.id==='kOto') { d.koku.teks = null; $('#kTeks').value = teksKoku(K(),M(),ui.sem); t.hidden = true; ukur(); ubahM(); }
  else if (t.closest('.pr')) { d.prestasi.splice(+t.closest('.pr').dataset.pr,1); lPres(); ubahM(); }
  else if (t.dataset.aksi==='prestasi') { d.prestasi.push({nama:'',ket:''}); lPres(); $$('#pres .pr input').slice(-2)[0].focus(); }
  else if (t.closest('.ek')) { const i = +t.closest('.ek').dataset.e, [x] = d.ekskul.splice(i,1), m = ui.murid, s = ui.sem; lEkskul(); ubahM(); pesan('Ekstrakurikuler dihapus.','Batalkan',()=>{ dataSem(S.siswa[m],s).ekskul.splice(i,0,x); simpan('s_'+m); if (ui.layar==='rapor') lIsi(); }); }
  else if (t.dataset.aksi==='ekskul') { d.ekskul.push({nama:'',pred:'',ket:null}); lEkskul(); $$('.ek input').pop().focus(); }
  else if (t.dataset.aksi==='saran') { const s = saranCatatan(K(),M(),ui.sem), lama = d.catatan; if (!s) return pesan('Isi nilai dulu supaya draf catatan bisa dibuat.'); d.catatan = s; $('#cat').value = s; ukur(); ubahM(); const m = ui.murid, sm = ui.sem; pesan('Draf catatan dibuat. Periksa dan sesuaikan dengan murid.', lama?'Batalkan':'', ()=>{ dataSem(S.siswa[m],sm).catatan = lama; simpan('s_'+m); if (ui.layar==='rapor') lIsi(); }); }
  else if (t.dataset.aksi==='pilsemua') { const p = [...pilihan(M(),ui.sem)], ms = muridKelas(ui.kelas); tanya('Terapkan ke semua murid?',`Mapel pilihan ${ms.length} murid di kelas ${K().nama} semester ${ui.sem} akan disamakan. Nilai yang sudah diisi tetap tersimpan.`,'Terapkan',()=>{ ms.forEach(m=>{ dataSem(m,ui.sem).pilihan=[...p]; simpan('s_'+m.id); }); gambar(); pesan('Mapel pilihan sudah disamakan.'); }); }
  else if (t.dataset.aksi==='xfoto') { const id = ui.murid, l = S.foto[id]; delete S.foto[id]; simpan('f_'+id); lIsi(); pesan('Foto dihapus.','Batalkan',()=>{ S.foto[id] = l; simpan('f_'+id); gambar(); }); }
  else if (t.dataset.aksi==='lanjut') geser(1); });
async function fotoMurid(m, file){ if (!file) return; try { S.foto[m.id] = await bacaFoto(file,240,320); simpan('f_'+m.id); gambar(); pesan(`Foto ${m.nama} disimpan.`); } catch { pesan('Foto tidak bisa dibaca. Pakai file JPG atau PNG.'); } }
function geser(a){ const ms = muridKelas(ui.kelas), i = ms.findIndex(m=>m.id===ui.murid)+a; if (i<0||i>=ms.length) return pesan(a>0?'Ini murid terakhir di kelas.':'Ini murid pertama di kelas.'); pilihMurid(ms[i].id); }
function pilihMurid(id){ ui.murid = id; lIsi(); $('#l-isi').scrollIntoView({block:'start'}); }
$('#form').addEventListener('keydown', e => { if (e.key==='Enter' && e.target.classList.contains('n')) { e.preventDefault(); const a = $$('#form .n'), b = a[a.indexOf(e.target)+(e.shiftKey?-1:1)]; b && (b.focus(), b.select()); } });
$('#daftar').onclick = e => { const b = e.target.closest('[data-m]'); b && pilihMurid(b.dataset.m); };
$('#sblm').onclick = () => geser(-1); $('#stlh').onclick = () => geser(1);
$('#bCetakIni').onclick = () => buka('cetak',{cetak:{dok:'rapor',cakup:'satu'}});
$('#bPrat').onclick = e => { const on = $('#l-isi').classList.toggle('lihat'); e.target.textContent = on ? 'Kembali mengisi' : 'Lihat rapor'; e.target.setAttribute('aria-pressed',on); };

const fmtRata = r => r==null ? '' : r.toFixed(1).replace('.',',');

/* ===== Cetak ===== */
const DOK = [['rapor','Rapor semester'],['pelengkap','Pelengkap rapor (sampul, identitas sekolah, identitas murid)'],['leger','Leger nilai kelas']];
const cetak = {judul:'Cetak rapor', sub:'Unduh sebagai PDF siap cetak atau Excel', kelas:true,
  isi(){ const k = K(); if (!k) return hampa('Belum ada kelas','Buat kelas dan masukkan murid lebih dulu.'); const c = ui.cetak = {dok:'rapor',cakup:'kelas',format:'pdf',...ui.cetak}, ms = muridKelas(k.id), s = ui.sem; if (c.dok==='pelengkap') c.format = 'pdf'; if (c.dok==='leger') c.cakup = 'kelas';
    const pl = c.cakup==='satu' ? [M()].filter(Boolean) : c.cakup==='kelas' ? ms : [], kr = c.dok==='pelengkap' ? pl.filter(m=>!m.lahir||!m.ayah||!m.nisn) : pl.filter(m=>kelengkapan(k,m,s).kurang.length);
    const info = c.cakup==='kosong' ? 'Format tanpa isian, siap ditulis tangan.' : !pl.length ? 'Belum ada murid di kelas ini.' : !kr.length ? 'Semua data lengkap.' : `${kr.length} dari ${pl.length} murid belum lengkap: ${kr.slice(0,5).map(m=>m.nama).join(', ')}${kr.length>5?', dan lainnya':''}.`;
    return `<div class="cetakan"><form id="frCetak"><fieldset class="ops"><legend>Dokumen</legend>${DOK.map(([i,l])=>`<label><input type="radio" name="dok" value="${i}" data-c="cetak" ${c.dok===i?'checked':''}>${l}</label>`).join('')}</fieldset>
    ${c.dok==='leger'?'':`<fieldset class="ops"><legend>Untuk</legend><label><input type="radio" name="cakup" value="kelas" data-c="cetak" ${c.cakup==='kelas'?'checked':''}>Semua murid kelas ${esc(k.nama)} (${ms.length})</label><label><input type="radio" name="cakup" value="satu" data-c="cetak" ${c.cakup==='satu'?'checked':''}>Satu murid</label>${c.cakup==='satu'?`<select data-c="cetakMurid" aria-label="Murid">${opsi(ms.map(m=>[m.id,m.nama]),ui.murid)}</select>`:''}<label><input type="radio" name="cakup" value="kosong" data-c="cetak" ${c.cakup==='kosong'?'checked':''}>Template kosong</label></fieldset>`}
    <div class="dua"><label>Format<select name="format" data-c="cetak">${opsi(c.dok==='pelengkap'?[['pdf','PDF']]:[['pdf','PDF'],['xlsx','Excel']],c.format)}</select></label><label>Ukuran kertas<select name="kertas" data-c="cetak">${opsi([['a4','A4'],['f4','F4 / Folio']],S.sekolah.kertas)}</select></label></div></form>
    <aside><div class="barisStatus">Status rapor ${lencana(statusK(k))}</div><p>${esc(info)}</p>${statusK(k)!=='dikunci'&&c.dok==='rapor'&&c.cakup!=='kosong'?'<p class="info awas">Rapor belum dikunci, jadi ada tanda DRAF di kaki halaman.</p>':''}<button type="button" class="utama" data-a="unduhCetak" ${c.cakup!=='kosong'&&!pl.length?'disabled':''}>Unduh ${c.format==='pdf'?'PDF':'Excel'}</button></aside></div>`; }};
HAL.guru.cetak = HAL.admin.cetak = cetak;
const hampa = (j,t,b='') => `<div class="hampa"><h2>${esc(j)}</h2><p>${esc(t)}</p>${b}</div>`;
C.cetak = t => { if (t.name==='kertas') { S.sekolah.kertas = t.value; simpan('sekolah'); } else ui.cetak[t.name] = t.value; gambar(); };
C.cetakMurid = t => { ui.murid = t.value; gambar(); };
A.unduhCetak = async t => { const l = t.textContent, c = ui.cetak, k = K(), s = ui.sem, kt = S.sekolah.kertas; t.disabled = true; t.textContent = 'Menyiapkan…'; await new Promise(r=>setTimeout(r,30));
  try { const ms = c.cakup==='satu' ? [M()] : muridKelas(k.id), ks = c.cakup==='kosong', apa = {rapor:'Rapor',pelengkap:'Pelengkap Rapor',leger:'Leger Nilai'}[c.dok], nama = namaFile(`${apa} ${k.nama} Semester ${s} ${k.tahun}${c.dok==='leger'?'':' '+(c.cakup==='satu'?M().nama:ks?'Template Kosong':'Satu Kelas')}`);
    const data = c.dok==='leger' ? (c.format==='pdf' ? pdfLeger(k,ms,s,kt) : await excelLeger(k,ms,s,kt)) : c.dok==='pelengkap' ? pdfPelengkap(k,ks?[null]:ms,kt) : c.format==='pdf' ? pdfRapor(ks?[susunRapor(k,null,s)]:ms.map(m=>susunRapor(k,m,s)),kt) : await excelRapor(k,ms,s,kt,ks,c.cakup==='satu');
    if (await unduh(`${nama}.${c.format}`,data)) pesan(`${nama}.${c.format} sudah diunduh.`); } catch(x){ console.error(x); pesan('File gagal dibuat. Muat ulang halaman, lalu coba lagi.'); } t.disabled = false; t.textContent = l; };
