/* ===== Tampilan sekolah: warna tiap peran dan halaman masuk =====
   Dari satu warna, semua turunannya dihitung di OKLCH dengan kontras minimal 4,5:1. Disimpan terpisah tanpa enkripsi karena dibaca sebelum login. */
const WARNA0 = '#007a3d', BAGIAN = [['admin','Admin'],['wali','Wali kelas'],['mapel','Guru mapel'],['masuk','Halaman masuk']];
const TAMPIL0 = () => ({warna:{admin:WARNA0,wali:WARNA0,mapel:WARNA0,masuk:WARNA0}, foto:'', posisi:'center', judul:'', kalimat:'', logo:'', nama:''});
let tampil = TAMPIL0(), tampilAsli = null;
const rapiTampil = o => { const t = {...TAMPIL0(),...(o||{})}; t.warna = {...TAMPIL0().warna,...((o||{}).warna||{})}; for (const i in t.warna) if (!/^#[0-9a-f]{6}$/i.test(t.warna[i])) t.warna[i] = WARNA0; if (t.foto && !/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/.test(t.foto)) t.foto = ''; return t; };

/* ----- hitung warna ----- */
const keLinear = v => v<=.04045 ? v/12.92 : ((v+.055)/1.055)**2.4, keSrgb = v => v<=.0031308 ? v*12.92 : 1.055*v**(1/2.4)-.055;
const rgbDari = h => [1,3,5].map(i=>keLinear(parseInt(h.slice(i,i+2),16)/255));
function oklch(h){ const [r,g,b] = rgbDari(h), l = Math.cbrt(.4122214708*r+.5363325363*g+.0514459929*b), m = Math.cbrt(.2119034982*r+.6806995451*g+.1073969566*b), s = Math.cbrt(.0883024619*r+.2817188376*g+.6299787005*b), L = .2104542553*l+.793617785*m-.0040720468*s, A = 1.9779984951*l-2.428592205*m+.4505937099*s, B = .0259040371*l+.7827717662*m-.808675766*s; return {L, C:Math.hypot(A,B), H:(Math.atan2(B,A)*180/Math.PI+360)%360}; }
function hexDari(L, C, H){ for (let c=C;;c-=.004) { const x = Math.max(0,c), a = x*Math.cos(H*Math.PI/180), b = x*Math.sin(H*Math.PI/180), l = (L+.3963377774*a+.2158037573*b)**3, m = (L-.1055613458*a-.0638541728*b)**3, s = (L-.0894841775*a-1.291485548*b)**3, v = [4.0767416621*l-3.3077115913*m+.2309699292*s,-1.2684380046*l+2.6097574011*m-.3413193965*s,-.0041960863*l-.7034186147*m+1.707614701*s]; if (x===0 || v.every(y=>y>-.0005&&y<1.0005)) return '#'+v.map(y=>Math.round(255*keSrgb(Math.min(1,Math.max(0,y)))).toString(16).padStart(2,'0')).join(''); } }
const terangnya = h => { const [r,g,b] = rgbDari(h); return .2126*r+.7152*g+.0722*b; };
const kontras = (a, b) => { const x = terangnya(a), y = terangnya(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
/* geser terang sampai terbaca di atas semua latar */
function terbaca(L, C, H, latar, arah, min=4.6){ let h = hexDari(L,C,H); for (let i=0;i<80 && latar.some(x=>kontras(h,x)<min);i++) { L = Math.min(1,Math.max(0,L+arah*.01)); h = hexDari(L,C,H); } return h; }
const jarak = (a, b) => { const d = Math.abs(a-b)%360; return d>180 ? 360-d : d; };

/* null berarti warna bawaan, jadi gaya asli dipakai apa adanya */
function tema(warna){
  if (warna.toLowerCase()===WARNA0) return null;
  const o = oklch(warna), abu = o.C<.03, H = o.H, C = abu ? o.C : Math.min(.17,Math.max(.07,o.C)), w = (L,k=1) => hexDari(L,C*k,H), d = (a,b) => `light-dark(${a},${b})`, v = {};
  const bg = w(.972,.06), kartu = '#ffffff', halus = w(.95,.16), bgG = w(.185,.14), kartuG = w(.24,.16), halusG = w(.295,.24);
  const utama = terbaca(Math.min(.56,Math.max(.3,o.L)),C,H,[bg,kartu,halus],-1), utamaG = terbaca(.8,C*.8,H,[bgG,kartuG,halusG],1), Lu = oklch(utama).L, atasPutih = (L,k=1) => terbaca(L,C*k,H,['#ffffff'],-1);
  Object.assign(v,{bg:d(bg,bgG), kartu:d(kartu,kartuG), ink:d(w(.25,.25),w(.95,.08)), redup:d(terbaca(.48,C*.2,H,[bg,halus],-1),terbaca(.76,C*.15,H,[kartuG,halusG],1)), garis:d(w(.9,.12),w(.36,.2)), halus:d(halus,halusG), hijau:d(utama,utamaG), di:d('#ffffff',w(.2,.4)), tua:w(.3,.7), putihAtas:utama,
    malam:w(.22,.5), glow:w(.84,.75), terang:w(.68), l1:w(.4), l2:w(.52), l3:w(.42), l4:w(.33,.8), s1:w(.29,.7), s2:w(.22,.5), a1:atasPutih(Math.min(.52,Lu+.02)), a2:atasPutih(.38), n1:atasPutih(Lu+.03), n2:atasPutih(Lu-.04), c1:atasPutih(.4), c2:atasPutih(.54), c3:atasPutih(.3,.7), c4:atasPutih(.44,.8), c5:atasPutih(.45), c6:atasPutih(.55)}); v.tiang = v.c2;
  /* tanda bahaya dan peringatan digeser bila mirip dengan warna pilihan */
  if (!abu && jarak(H,22)<30) Object.assign(v,{merah:d('#7a2fa6','#d9a6f5'), merahB:d('#f5ebfb','#33194a'), 'g-x':d('#7a2fa6','#b678dd'), b1:'#54207a', b2:'#8a3fb8', bahaya:d('#7a2fa6','#d9a6f5')});
  if (!abu && jarak(H,78)<26) Object.assign(v,{emas:d('#1d5fa8','#8fc3ff'), emasB:d('#e6f0fb','#14304d'), emasT:d('#174b85','#b3d6ff'), 'g-c':d('#2f7fd1','#5aa5ee'), e1:'#174b85', e2:'#2569b3'});
  return v;
}
const NAMA_VAR = ['bg','kartu','ink','redup','garis','halus','hijau','di','tua','putihAtas','malam','glow','terang','l1','l2','l3','l4','s1','s2','a1','a2','n1','n2','c1','c2','c3','c4','c5','c6','merah','merahB','g-x','b1','b2','bahaya','emas','emasB','emasT','g-c','e1','e2','tiang'];
const terpasang = new WeakMap();
function pasangTema(el, warna){ if (terpasang.get(el)===warna) return; terpasang.set(el,warna); const v = tema(warna)||{}; for (const n of NAMA_VAR) v[n] ? el.style.setProperty('--'+n,v[n]) : el.style.removeProperty('--'+n); }
const peranWarna = () => ui.mode==='admin' ? 'admin' : kelasWali().length ? 'wali' : 'mapel';
const warnaiApp = () => pasangTema(document.documentElement, tampil.warna[peranWarna()]);
function warnaiMasuk(){ pasangTema(document.documentElement, tampil.warna.masuk); hiasMasuk($('#muka'),tampil); $$('.logoApp').forEach(e=>e.src = tampil.logo||LOGO); }
function hiasMasuk(el, t){ el.classList.toggle('berfoto',!!t.foto); el.style.setProperty('--foto',t.foto?`url("${t.foto}")`:'none'); el.style.setProperty('--posisi',t.posisi); }

/* ----- simpan ----- */
async function simpanTampil(){ if (contoh) return true; tampil.logo = S.sekolah.logo===LOGO ? '' : S.sekolah.logo||''; try { status('Menyimpan…'); await gudang.tulis('tampilan',tampil); status('Semua tersimpan'); return true; } catch(e){ console.error(e); status('Tampilan belum tersimpan',1); pesan('Tampilan belum tersimpan. Periksa koneksi, lalu coba lagi.'); return false; } }

/* ----- warna dari logo: kelompokkan piksel berwarna menurut rona ----- */
async function warnaLogo(src){ const g = new Image(); g.src = src; await g.decode(); const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d',{willReadFrequently:true}); x.drawImage(g,0,0,64,64); const p = x.getImageData(0,0,64,64).data, k = {};
  for (let i=0;i<p.length;i+=4) { if (p[i+3]<200) continue; const h = '#'+[p[i],p[i+1],p[i+2]].map(y=>y.toString(16).padStart(2,'0')).join(''), o = oklch(h); if (o.C<.07||o.L<.2||o.L>.93) continue; const j = Math.round(o.H/30)%12, b = k[j] = k[j]||{n:0,L:0,C:0,x:0,y:0}; b.n++; b.L += o.L; b.C += o.C; b.x += Math.cos(o.H*Math.PI/180); b.y += Math.sin(o.H*Math.PI/180); }
  return Object.values(k).filter(b=>b.n>25).sort((a,b)=>b.n-a.n).slice(0,4).map(b=>hexDari(b.L/b.n,b.C/b.n,(Math.atan2(b.y,b.x)*180/Math.PI+360)%360)); }

/* ----- halaman pengaturan ----- */
const SIAP = [['#007a3d','Hijau'],['#0f5fb8','Biru'],['#123a7a','Biru tua'],['#0b7a86','Toska'],['#b3202e','Merah'],['#7a1f3d','Marun'],['#c25a00','Oranye'],['#a87900','Emas'],['#6a35a8','Ungu'],['#3d4a57','Abu-abu']];
const contohMini = p => p==='masuk' ? `<div class="mini miniM" data-mini="masuk"><div class="mMuka"><b>${esc(tampil.judul||'Rapor selesai tepat waktu')}</b></div><div class="mIsi"><i></i><i></i><span>Masuk</span></div></div>` : `<div class="mini" data-mini="${p}" data-mode="${p==='admin'?'admin':'guru'}"><div class="mSisi"><u></u><em>Dashboard</em><s></s><s></s></div><div class="mIsi"><div class="mK"><i class="k1">92</i><i class="k2">88</i><i class="k4">75</i><i class="k5">60</i></div><p>Teks dan <a>tautan</a></p><span>Simpan</span></div></div>`;
HAL.admin.tampilan = {judul:'Tampilan', sub:'Warna tiap peran dan halaman masuk', isi(){ const t = tampil; return `<section class="kartu"><h3>Warna</h3><p class="sub">Pilih satu warna, dan tombol, menu, kartu, serta mode gelap menyesuaikan sendiri. Warna yang sulit dibaca digelapkan otomatis, dan tanda peringatan diganti bila mirip dengan warna pilihan.</p>
    <div class="swatch"><span>Dari logo</span><div id="dariLogo"><small>Membaca logo…</small></div></div><p class="sub">Klik warna di atas untuk memakainya di semua peran, atau atur satu per satu di bawah.</p>
    <div class="temaG">${BAGIAN.map(([i,l])=>`<div class="temaK"><h4>${l}</h4><div class="miniW">${contohMini(i)}</div><div class="swKecil">${SIAP.map(([h,n])=>`<button type="button" class="sw" style="--w:${h}" data-a="warna" data-p="${i}" data-h="${h}" aria-pressed="${t.warna[i].toLowerCase()===h}" aria-label="${n}" title="${n}"></button>`).join('')}</div><label class="pilihWarna"><input type="color" data-i="warnaBebas" data-c="warnaBebas" data-p="${i}" value="${t.warna[i]}">Warna lain</label></div>`).join('')}</div><button type="button" class="tautan" data-a="warnaAwal">Kembalikan semua ke hijau bawaan</button></section>
    <section class="kartu"><h3>Halaman masuk</h3><div class="aturMasuk"><div id="pratMasuk" class="pratMasuk"><b>${esc(t.judul||'Rapor selesai tepat waktu')}</b><span>${esc(t.kalimat||'Nilai, catatan, dan rapor semester dalam satu tempat.')}</span></div><div class="kolomA"><div class="fotoAksi"><label class="tombolFile">${t.foto?'Ganti foto':'Pasang foto'}<input type="file" accept="image/*" data-c="fotoMasuk"></label>${t.foto?'<button type="button" class="tautan merah" data-a="hapusFotoMasuk">Hapus foto</button>':''}</div><p class="sub">Misalnya foto gedung sekolah. Foto ini terlihat sebelum login, jadi hindari foto yang menampilkan wajah murid.</p>${t.foto?`<label>Bagian foto yang diutamakan<select data-c="posisiFoto">${opsi([['center','Tengah'],['top','Atas'],['bottom','Bawah'],['left','Kiri'],['right','Kanan']],t.posisi)}</select></label>`:''}<label>Judul<input data-c="teksMasuk" name="judul" maxlength="60" value="${esc(t.judul)}" placeholder="Rapor selesai tepat waktu"></label><label>Kalimat<input data-c="teksMasuk" name="kalimat" maxlength="120" value="${esc(t.kalimat)}" placeholder="Nilai, catatan, dan rapor semester dalam satu tempat."></label></div></div></section>`; },
  sesudah(){ segarMini(); warnaLogo(S.sekolah.logo||LOGO).then(a=>{ const e = $('#dariLogo'); if (e) e.innerHTML = a.length ? a.map(h=>`<button type="button" class="sw besar" style="--w:${h}" data-a="warnaSemua" data-h="${h}" aria-label="Pakai warna ${h} untuk semua" title="${h}"></button>`).join('') : '<small>Logo ini tidak punya warna yang cukup jelas.</small>'; }).catch(()=>{ const e = $('#dariLogo'); if (e) e.innerHTML = '<small>Logo tidak bisa dibaca.</small>'; }); }};
function segarMini(){ $$('[data-mini]').forEach(e=>{ const w = tampil.warna[e.dataset.mini]; terpasang.delete(e); pasangTema(e,w); if (w===WARNA0) for (const n of NAMA_VAR) if (n!=='tiang') e.style.setProperty('--'+n,`var(--asli-${n})`); const k = e.closest('.temaK'); k.querySelectorAll('.sw').forEach(b=>b.setAttribute('aria-pressed',b.dataset.h===w.toLowerCase())); k.querySelector('[type=color]').value = w; if (e.dataset.mini==='masuk') hiasMasuk(e.querySelector('.mMuka'),tampil); }); const p = $('#pratMasuk'); if (p) { const m = $('[data-mini=masuk]'); p.style.cssText = m.style.cssText; hiasMasuk(p,tampil); } warnaiApp(); }
A.warna = t => { tampil.warna[t.dataset.p] = t.dataset.h; segarMini(); simpanTampil(); };
A.warnaSemua = t => { for (const i in tampil.warna) tampil.warna[i] = t.dataset.h; segarMini(); simpanTampil(); pesan('Warna dipakai di semua peran dan halaman masuk.'); };
A.warnaAwal = () => { tampil.warna = TAMPIL0().warna; segarMini(); simpanTampil(); };
I.warnaBebas = t => { tampil.warna[t.dataset.p] = t.value; segarMini(); };
C.warnaBebas = t => { tampil.warna[t.dataset.p] = t.value; segarMini(); simpanTampil(); };
C.fotoMasuk = async t => { const f = t.files[0]; t.value = ''; if (!f) return; try { const b = await createImageBitmap(f), c = document.createElement('canvas'); let sisi = 1400, u = ''; for (const q of [.82,.74,.66,.58,.5]) { const s = Math.min(1,sisi/Math.max(b.width,b.height)); c.width = Math.round(b.width*s); c.height = Math.round(b.height*s); c.getContext('2d').drawImage(b,0,0,c.width,c.height); u = c.toDataURL('image/jpeg',q); if (u.length<240000) break; sisi *= .85; } const lama = tampil.foto; tampil.foto = u; if (await simpanTampil()) pesan('Foto dipasang di halaman masuk.'); else tampil.foto = lama; gambar(); } catch(e){ console.warn(e); pesan('Foto tidak bisa dibaca. Pakai file JPG atau PNG.'); } };
A.hapusFotoMasuk = () => { tampil.foto = ''; simpanTampil(); gambar(); };
C.posisiFoto = t => { tampil.posisi = t.value; segarMini(); simpanTampil(); };
C.teksMasuk = t => { tampil[t.name] = t.value.trim(); simpanTampil(); gambar(); };
