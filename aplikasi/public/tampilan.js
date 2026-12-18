/* Pratinjau warna di halaman Tampilan. Rumusnya disalin dari src/tampilan.js dan sama dengan app/Rapor/Tema.php. */
(() => {
const WARNA0 = '#007a3d';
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
const PETA = {bg:'bg',kartu:'kartu',ink:'ink',redup:'redup',garis:'garis',halus:'halus',hijau:'hijau',di:'di',merah:'merah',merahB:'merahB',emasB:'emasB',emasT:'emasT',sisi1:'s1',sisi2:'s2',sisiA1:'a1',sisiA2:'a2',muka1:'l3',muka2:'l2',muka3:'l4',wajahB:'glow',wajahT:'malam'};
const $ = s => document.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], f = $('#frTampilan');
if (!f) return;
function warnai(el, w){ const v = tema(w) || {}; for (const k in PETA) v[PETA[k]] ? el.style.setProperty('--'+k, v[PETA[k]]) : el.style.removeProperty('--'+k); }
function segar(){ $$('[data-peran]').forEach(k => { const w = k.querySelector('[type=color]').value.toLowerCase(); warnai(k.querySelector('.mini'), w); $$('.sw', k).forEach(b => b.setAttribute('aria-pressed', b.dataset.warna === w)); }); }
f.addEventListener('click', e => { const b = e.target.closest('.sw'); if (b) { const k = b.closest('[data-peran]'); (k ? [k] : $$('[data-peran]')).forEach(x => x.querySelector('[type=color]').value = b.dataset.warna); segar(); } if (e.target.id === 'warnaAwal') { $$('[type=color]', f).forEach(x => x.value = WARNA0); segar(); } });
f.addEventListener('input', e => { if (e.target.type === 'color') segar(); });
segar();
/* warna dari logo: kelompokkan piksel berwarna menurut rona */
(async () => { const t = $('#dariLogo'); try { const g = new Image(); g.src = t.dataset.logo; await g.decode(); const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d', {willReadFrequently: true}); x.drawImage(g, 0, 0, 64, 64); const p = x.getImageData(0, 0, 64, 64).data, k = {};
  for (let i = 0; i < p.length; i += 4) { if (p[i+3] < 200) continue; const h = '#'+[p[i],p[i+1],p[i+2]].map(y=>y.toString(16).padStart(2,'0')).join(''), o = oklch(h); if (o.C<.07||o.L<.2||o.L>.93) continue; const j = Math.round(o.H/30)%12, b = k[j] = k[j]||{n:0,L:0,C:0,x:0,y:0}; b.n++; b.L += o.L; b.C += o.C; b.x += Math.cos(o.H*Math.PI/180); b.y += Math.sin(o.H*Math.PI/180); }
  const a = Object.values(k).filter(b=>b.n>25).sort((a,b)=>b.n-a.n).slice(0,4).map(b=>hexDari(b.L/b.n,b.C/b.n,(Math.atan2(b.y,b.x)*180/Math.PI+360)%360));
  a.forEach(h => { const b = document.createElement('button'); b.type = 'button'; b.className = 'sw'; b.dataset.warna = h; b.style.setProperty('--w', h); b.title = b.ariaLabel = `Pakai ${h} untuk semua`; t.append(b); }); t.hidden = !a.length; } catch {} })();
})();
