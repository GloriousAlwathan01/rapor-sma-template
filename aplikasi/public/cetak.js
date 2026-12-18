/*
 * Membuat PDF dan Excel rapor di browser dari isi yang dikirim server. Bentuk halamannya sama dengan versi demo.
 * Fungsi pdfRapor, lembarRapor, pdfRapor13, lembar13, dan pdfPelengkap disalin dari src, jadi perubahan tata letak dikerjakan di sana juga.
 */
(() => {
const tglIndo = v => { if (!v) return ''; const [y,m,d] = v.split('-').map(Number); return `${d} ${['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][m-1]} ${y}`; };
const ASPEK = {nilai:'Pengetahuan',ket:'Keterampilan'};
/* rapor yang belum dikunci diberi tanda DRAF besar dan samar di setiap halaman */
let BEKU = false;
function tandaDraf(doc, r, dari, sampai){ if (BEKU || r.kosong) return; const W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight();
  for (let p=dari;p<=sampai;p++){ doc.setPage(p); doc.saveGraphicsState(); doc.setGState(new doc.GState({opacity:.07})); doc.setFont('helvetica','bold').setFontSize(120).setTextColor(0); const w = doc.getTextWidth('DRAF'), a = Math.PI/4; doc.text('DRAF', W/2-Math.cos(a)*w/2+Math.sin(a)*15, H/2+Math.sin(a)*w/2+Math.cos(a)*15, {angle:45}); doc.restoreGraphicsState(); } }
const HITAM = [0,0,0];

function pdfRapor(daftar, kertas){
  const F4 = [215,330], doc = new window.jspdf.jsPDF({unit:'mm', format:kertas==='f4'?F4:'a4', compress:true});
  const W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), X = 15, L = W-30, BAWAH = 16;
  daftar.forEach((r, idx) => {
    if (idx) doc.addPage();
    const mulai = doc.getNumberOfPages(); let y = 15;
    if (r.logo) { try { const p = doc.getImageProperties(r.logo), s = 15/Math.max(p.width,p.height); doc.addImage(r.logo, X, y-3, p.width*s, p.height*s); y += 4; } catch(e){} }
    doc.setFont('helvetica','bold').setFontSize(13).text(r.judul, W/2, y+3, {align:'center'}); y += r.logo ? 12 : 9;
    const gaya = {font:'helvetica', fontSize:9, cellPadding:1.4, lineColor:HITAM, lineWidth:.2, textColor:HITAM, fillColor:false, valign:'top', overflow:'linebreak'};
    const tabel = o => { doc.autoTable({startY:y, margin:{left:X,right:X,top:15,bottom:BAWAH}, theme:'grid', tableWidth:L, styles:gaya, headStyles:{fontStyle:'bold',halign:'center',valign:'middle',fillColor:[232,234,237],textColor:HITAM}, rowPageBreak:'avoid', ...o}); y = doc.lastAutoTable.finalY; };
    const muat = t => { if (y + t > H-BAWAH) { doc.addPage(); y = 15; } };
    tabel({theme:'plain', styles:{...gaya,lineWidth:0,cellPadding:.7,fontSize:9.5}, body:r.kiri.map((a,i)=>[a[0],':',a[1]||'',r.kanan[i][0],':',r.kanan[i][1]||'']), columnStyles:{0:{cellWidth:23},1:{cellWidth:3},2:{cellWidth:L-82},3:{cellWidth:24},4:{cellWidth:3},5:{cellWidth:29}}}); y += 3;
    const isi = []; r.grup.forEach(g=>{ if (g.judul) isi.push([{content:g.judul,colSpan:4,styles:{fontStyle:'bold',halign:'left',minCellHeight:6}}]); g.baris.forEach(b=>isi.push([b.no,b.nama,String(b.nilai),b.desk])); });
    tabel({head:[['No.','Mata Pelajaran','Nilai\nAkhir','Capaian Kompetensi']], body:isi, styles:{...gaya,minCellHeight:r.kosong?13:8}, columnStyles:{0:{cellWidth:10,halign:'center'},1:{cellWidth:47},2:{cellWidth:14,halign:'center',fontStyle:'bold'},3:{cellWidth:L-71}},
      didParseCell:c=>{ if (c.row.section==='body' && c.row.raw[0] && c.row.raw[0].colSpan) { c.cell.styles.minCellHeight = 6; c.cell.styles.halign = 'left'; } }}); y += 4;
    const tinggi = (t,w) => doc.setFontSize(9).splitTextToSize(t||'', w-3).length*3.7+4;
    muat(Math.max(16,tinggi(r.koku,L))+7);
    tabel({head:[['Kokurikuler']], body:[[r.koku]], styles:{...gaya,minCellHeight:6}, bodyStyles:{minCellHeight:16}}); y += 4;
    muat(7+r.eks.length*8);
    tabel({head:[['No.','Ekstrakurikuler','Keterangan']], body:r.eks.map(e=>[e.no,e.nama,e.ket]), columnStyles:{0:{cellWidth:10,halign:'center'},1:{cellWidth:47},2:{cellWidth:L-57}}}); y += 4;
    if (r.prestasi.length) { muat(7+r.prestasi.length*8); tabel({head:[['No.','Prestasi','Keterangan']], body:r.prestasi.map(e=>[e.no,e.nama,e.ket]), columnStyles:{0:{cellWidth:10,halign:'center'},1:{cellWidth:60},2:{cellWidth:L-70}}}); y += 4; }
    muat(Math.max(24, tinggi(r.catatan, L-65)+7));
    tabel({head:[[{content:'Ketidakhadiran',colSpan:2},'Catatan Wali Kelas']], body:r.absen.map((a,i)=> i ? [a[0],a[1]] : [a[0],a[1],{content:r.catatan||'',rowSpan:3}]), styles:{...gaya,minCellHeight:6.5}, columnStyles:{0:{cellWidth:38},1:{cellWidth:22},2:{cellWidth:L-60}}}); y += 4;
    if (r.putusan) { muat(12); tabel({body:[[{content:'Keputusan',styles:{fontStyle:'bold'}},r.putusan]], columnStyles:{0:{cellWidth:38},1:{cellWidth:L-38}}}); y += 4; }
    muat(26+48);
    tabel({head:[['Tanggapan Orang Tua/Wali Murid']], body:[['']], bodyStyles:{minCellHeight:20}}); y += 7;
    const t = r.ttd, c = [X+L/6, X+L/2, X+L*5/6]; doc.setFont('helvetica','normal').setFontSize(9.5).setTextColor(0);
    const tengah = (s,x,yy,tebal) => { doc.setFont('helvetica',tebal?'bold':'normal'); const b = doc.splitTextToSize(s, L/3-3); doc.text(b,x,yy,{align:'center'}); return b.length; };
    tengah(t.tempat,c[2],y); tengah('Orang Tua Murid',c[0],y+5); tengah('Kepala Sekolah',c[1],y+5); tengah('Wali Kelas',c[2],y+5);
    const g = '................................'; const ttd = (nm,nip,x) => { const n = tengah(nm||g,x,y+29,!!nm); if (nip!=null) tengah('NIP. '+(nip||(nm?'-':'........................')),x,y+29+n*4.2); };
    ttd('',null,c[0]); ttd(t.kepsek,t.nipKepsek,c[1]); ttd(t.wali,t.nipWali,c[2]);
    const akhir = doc.getNumberOfPages();
    for (let p=mulai;p<=akhir;p++){ doc.setPage(p); doc.setFont('helvetica','normal').setFontSize(7.5).setTextColor(90); doc.setDrawColor(150).setLineWidth(.2).line(X,H-11,W-X,H-11); doc.text(r.kaki,X,H-7.5); doc.text(`Halaman ${p-mulai+1} dari ${akhir-mulai+1}`,W-X,H-7.5,{align:'right'}); }
    tandaDraf(doc,r,mulai,akhir); doc.setTextColor(0); doc.setDrawColor(0);
  });
  return doc.output('arraybuffer');
}

const BATAS = {style:'thin',color:{argb:'FF000000'}}, KOTAK = {top:BATAS,left:BATAS,bottom:BATAS,right:BATAS};

const LEBAR = [5,14,18,10,24,14,24]; /* A..G */

function lembarRapor(wb, r, nama, kertas){
  if (r.k13) return lembar13(wb,r,nama,kertas);
  const ws = wb.addWorksheet(nama, {views:[{showGridLines:false}], pageSetup:{paperSize:kertas==='f4'?14:9,orientation:'portrait',scale:kertas==='f4'?87:84,horizontalCentered:true,margins:{left:.5,right:.5,top:.5,bottom:.6,header:.2,footer:.3}}, headerFooter:{oddFooter:`&L&8${r.kaki.replace(/&/g,'&&')}&R&8Halaman &P dari &N`}});
  ws.columns = LEBAR.map(width=>({width})); let n = 1;
  const lebar = (a,b) => LEBAR.slice(a-1,b).reduce((x,y)=>x+y,0);
  const baris = (t,w) => String(t??'').split('\n').reduce((a,p)=>{ let j=1,c=0; for (const k of p.split(' ')){ if (c && c+k.length+1 > w*1.02){ j++; c=k.length; } else c += k.length+(c?1:0); } return a+j; },0);
  const sel = (a,b,v,o={}) => { if (b>a) ws.mergeCells(n,a,n+(o.turun||0),b); const c = ws.getCell(n,a); c.value = v; c.font = {name:'Arial',size:o.size||10,bold:!!o.tebal}; c.alignment = {wrapText:true,vertical:o.v||'top',horizontal:o.h||'left'};
    if (o.garis!==false) for (let y=n;y<=n+(o.turun||0);y++) for (let x=a;x<=b;x++) ws.getCell(y,x).border = KOTAK; if (o.warna) c.fill = {type:'pattern',pattern:'solid',fgColor:{argb:'FFE8EAED'}}; };
  const tinggi = (...t) => { ws.getRow(n).height = Math.max(...t); };
  const K = {tebal:true,warna:true,h:'center',v:'middle'}, P = {garis:false};
  if (r.logo) { try { ws.addImage(wb.addImage({base64:r.logo,extension:'png'}),{tl:{col:0.1,row:0.1},ext:{width:48,height:48}}); } catch(e){} }
  sel(1,7,r.judul,{garis:false,tebal:true,size:13,h:'center',v:'middle'}); tinggi(r.logo?42:24); n+=2;
  r.kiri.forEach((a,i)=>{ sel(1,2,a[0],P); sel(3,5,': '+(a[1]||''),P); sel(6,6,r.kanan[i][0],P); sel(7,7,': '+(r.kanan[i][1]||''),P); tinggi(baris(a[1],lebar(3,5))*13.5+2); n++; }); n++;
  sel(1,1,'No.',K); sel(2,3,'Mata Pelajaran',K); sel(4,4,'Nilai Akhir',K); sel(5,7,'Capaian Kompetensi',K); tinggi(28); n++;
  r.grup.forEach(g=>{ if (g.judul){ sel(1,7,g.judul,{tebal:true}); tinggi(16); n++; }
    g.baris.forEach(b=>{ sel(1,1,b.no,{h:'center'}); sel(2,3,b.nama); sel(4,4,b.nilai===''?null:b.nilai,{h:'center',tebal:true}); sel(5,7,b.desk); tinggi(r.kosong?40:24, baris(b.desk,lebar(5,7))*13+5, baris(b.nama,lebar(2,3))*13+5); n++; }); }); ws.getRow(n-1).addPageBreak();
  sel(1,7,'Kokurikuler',K); tinggi(17); n++; sel(1,7,r.koku); tinggi(44, baris(r.koku,lebar(1,7))*13+5); n+=2;
  sel(1,1,'No.',K); sel(2,3,'Ekstrakurikuler',K); sel(4,7,'Keterangan',K); tinggi(17); n++;
  r.eks.forEach(e=>{ sel(1,1,e.no,{h:'center'}); sel(2,3,e.nama); sel(4,7,e.ket); tinggi(baris(e.ket,lebar(4,7))*13+5, baris(e.nama,lebar(2,3))*13+5); n++; }); n++;
  if (r.prestasi.length) { sel(1,1,'No.',K); sel(2,3,'Prestasi',K); sel(4,7,'Keterangan',K); tinggi(17); n++; r.prestasi.forEach(e=>{ sel(1,1,e.no,{h:'center'}); sel(2,3,e.nama); sel(4,7,e.ket); tinggi(baris(e.ket,lebar(4,7))*13+5, baris(e.nama,lebar(2,3))*13+5); n++; }); n++; }
  sel(1,3,'Ketidakhadiran',K); sel(4,7,'Catatan Wali Kelas',K); tinggi(17); n++;
  const hc = Math.max(18, (baris(r.catatan,lebar(4,7))*13+6)/3);
  r.absen.forEach((a,i)=>{ sel(1,2,a[0]); sel(3,3,a[1]); if (!i) sel(4,7,r.catatan||'',{turun:2}); tinggi(hc); n++; }); n++;
  if (r.putusan){ sel(1,3,'Keputusan',{tebal:true}); sel(4,7,r.putusan); tinggi(18); n+=2; }
  sel(1,7,'Tanggapan Orang Tua/Wali Murid',K); tinggi(17); n++; sel(1,7,''); tinggi(58); n+=2;
  const C = {garis:false,h:'center'}, t = r.ttd, tiga = (a,b,c,o={}) => { sel(1,3,a,{...C,...o}); sel(4,5,b,{...C,...o}); sel(6,7,c,{...C,...o}); };
  tiga('','',t.tempat); tinggi(baris(t.tempat,lebar(6,7))*13+2); n++; tiga('Orang Tua Murid','Kepala Sekolah','Wali Kelas'); n++; tinggi(58); n++;
  const g = '................................'; tiga(g,t.kepsek||g,t.wali||g,{tebal:true}); tinggi(Math.max(baris(t.kepsek,lebar(4,5)),baris(t.wali,lebar(6,7)))*13+2); n++; tiga('','NIP. '+(t.nipKepsek||'-'),'NIP. '+(t.nipWali||(t.wali?'-':'....................')));
  return ws;
}

function pdfRapor13(daftar, kertas){
  const doc = new window.jspdf.jsPDF({unit:'mm', format:kertas==='f4'?[215,330]:'a4', compress:true}), W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), X = 15, L = W-30; let y;
  const gaya = {font:'times',fontSize:9.5,cellPadding:1.3,lineColor:0,lineWidth:.2,textColor:0,fillColor:false,valign:'middle'}, tbl = o => { doc.autoTable({startY:y,margin:{left:X,right:X,top:15,bottom:16},theme:'grid',tableWidth:L,styles:gaya,headStyles:{fontStyle:'bold',halign:'center',fillColor:[217,217,217],textColor:0},rowPageBreak:'avoid',...o}); y = doc.lastAutoTable.finalY; };
  const teks = (s,x,yy,o={}) => { doc.setFont('times',o.b?'bold':'normal').setFontSize(o.u||10.5).setTextColor(0); doc.text(o.l?doc.splitTextToSize(String(s),o.l):String(s),x,yy,{align:o.h||'left'}); };
  const judul = s => { teks(s,X,y+4,{b:1}); y += 6; }, muat = t => { if (y+t > H-16) { doc.addPage(); y = 15; } };
  const kepala = r => { y = 13; tbl({theme:'plain',styles:{...gaya,lineWidth:0,cellPadding:.6,fontSize:10,valign:'top'},body:r.kiri.map((a,i)=>[a[0],':',a[1]||'',r.kanan[i][0],r.kanan[i][0]?':':'',r.kanan[i][1]||'']),columnStyles:{0:{cellWidth:36},1:{cellWidth:3},2:{cellWidth:L-91},3:{cellWidth:29},4:{cellWidth:3},5:{cellWidth:20}}}); doc.setLineWidth(.6).setDrawColor(0).line(X,y+1.5,W-X,y+1.5); y += 5; };
  const ttd = (j,nm,nip,x,yy) => { teks(j,x,yy,{h:'center'}); teks(nm||'................................',x,yy+24,{h:'center',b:!!nm,l:L/3}); if (nip!=null) teks('NIP. '+(nip||'-'),x,yy+29,{h:'center'}); }, kanan = W-X-32;
  daftar.forEach((r,i)=>{ if (i) doc.addPage(); const awal = doc.getNumberOfPages();
    kepala(r); teks('CAPAIAN HASIL BELAJAR',W/2,y+6,{h:'center',u:15}); y += 12; judul('A. SIKAP'); r.sikap.forEach(x=>{ judul(x[0]); tbl({head:[['Predikat','Deskripsi']],body:[[x[1]||'',x[2]]],columnStyles:{0:{cellWidth:38,halign:'center'},1:{cellWidth:L-38}},bodyStyles:{minCellHeight:38,fontSize:10.5}}); y += 8; }); teks(r.ttd.tempat,kanan,y+6,{h:'center'}); ttd('Wali Kelas',r.ttd.wali,r.ttd.nipWali,kanan,y+11);
    r.tabel.forEach(([j,l,g])=>{ doc.addPage(); kepala(r); judul(j); const b = []; g.forEach(x=>{ b.push([{content:x.judul,colSpan:6,styles:{fontStyle:'bold',halign:'left'}}]); x.baris.forEach(z=>b.push([z.no+'.',z.nama,z.kkm,z.nilai,z.pred,z.desk])); });
      tbl({head:[[{content:'No',rowSpan:2},{content:'Mata Pelajaran',rowSpan:2},{content:l,colSpan:4}],['KKM','Nilai','Predikat','Deskripsi']],body:b,styles:{...gaya,fontSize:9,cellPadding:1.05,minCellHeight:5},bodyStyles:{minCellHeight:r.kosong?8.4:5},columnStyles:{0:{cellWidth:9,halign:'center'},1:{cellWidth:50},2:{cellWidth:12,halign:'center'},3:{cellWidth:13,halign:'center'},4:{cellWidth:17,halign:'center'},5:{cellWidth:L-101}}}); muat(44); teks(r.ttd.tempat,kanan,y+6,{h:'center'}); ttd('Wali Kelas',r.ttd.wali,r.ttd.nipWali,kanan,y+11); });
    doc.addPage(); kepala(r); judul('D. EKSTRAKURIKULER'); tbl({head:[['No','Kegiatan Ekstrakurikuler','Predikat','Deskripsi']],body:r.eks.map(e=>[e.no+'.',e.nama,e.pred,e.ket]),columnStyles:{0:{cellWidth:9,halign:'center'},1:{cellWidth:48},2:{cellWidth:18,halign:'center'},3:{cellWidth:L-75}}}); y += 3;
    judul('E. PRESTASI'); tbl({head:[['No','Jenis Prestasi','Keterangan']],body:r.prestasi.map(e=>[e.no+'.',e.nama,e.ket]),columnStyles:{0:{cellWidth:9,halign:'center'},1:{cellWidth:66},2:{cellWidth:L-75}}}); y += 3;
    judul('F. KETIDAKHADIRAN'); tbl({body:r.absen.map(a=>[a[0],a[1]+' hari']),tableWidth:80,columnStyles:{0:{cellWidth:50},1:{cellWidth:30,halign:'center'}}}); y += 3;
    muat(30); judul('G. CATATAN WALI KELAS'); tbl({body:[[r.catatan]],bodyStyles:{minCellHeight:18,valign:'top'}}); y += 3; muat(28+62); judul('H. TANGGAPAN ORANG TUA/WALI'); tbl({body:[['']],bodyStyles:{minCellHeight:16}});
    y += 6; teks('Mengetahui,',X+32,y,{h:'center'}); teks(r.ttd.tempat,kanan,y,{h:'center'}); ttd('Orang Tua/Wali','',null,X+32,y+5); ttd('Wali Kelas',r.ttd.wali,r.ttd.nipWali,kanan,y+5); ttd('Kepala Sekolah',r.ttd.kepsek,r.ttd.nipKepsek,W/2,y+23);
    const n = doc.getNumberOfPages(); for (let p=awal;p<=n;p++){ doc.setPage(p); doc.setFont('times','normal').setFontSize(8).setTextColor(90); doc.text(r.kaki,X,H-7.5); doc.text(`Halaman ${p-awal+1} dari ${n-awal+1}`,W-X,H-7.5,{align:'right'}); } tandaDraf(doc,r,awal,n); });
  return doc.output('arraybuffer');
}

function lembar13(wb, r, nama, kertas){
  const LB = [5,30,8,9,10,14,12,22], ws = wb.addWorksheet(nama,{views:[{showGridLines:false}],pageSetup:{paperSize:kertas==='f4'?14:9,orientation:'portrait',scale:kertas==='f4'?86:81,horizontalCentered:true,margins:{left:.5,right:.5,top:.5,bottom:.6,header:.2,footer:.3}},headerFooter:{oddFooter:`&L&8${r.kaki.replace(/&/g,'&&')}&R&8Halaman &P dari &N`}}); ws.columns = LB.map(width=>({width})); let n = 1;
  const lebar = (a,b) => LB.slice(a-1,b).reduce((x,z)=>x+z,0), baris = (t,w) => String(t??'').split('\n').reduce((a,p)=>a+Math.max(1,Math.ceil(p.length*.9/w)),0);
  const sel = (a,b,v,o={}) => { const z = n+(o.t||0); if (b>a||o.t) ws.mergeCells(n,a,z,b); const c = ws.getCell(n,a); c.value = v===''?null:v; c.font = {name:'Times New Roman',size:o.u||10.5,bold:!!o.b}; c.alignment = {wrapText:true,vertical:o.v||'middle',horizontal:o.h||'left'}; if (!o.x) for (let i=n;i<=z;i++) for (let j=a;j<=b;j++) ws.getCell(i,j).border = KOTAK; if (o.w) for (let j=a;j<=b;j++) ws.getCell(n,j).fill = {type:'pattern',pattern:'solid',fgColor:{argb:'FFD9D9D9'}}; }, tg = (...t) => ws.getRow(n).height = Math.max(...t), K = {b:1,h:'center',w:1}, P = {x:1}, T = {h:'center'};
  const kepala = () => { r.kiri.forEach((a,i)=>{ sel(1,2,a[0],P); sel(3,6,': '+(a[1]||''),P); if (r.kanan[i][0]) { sel(7,7,r.kanan[i][0],P); sel(8,8,': '+(r.kanan[i][1]||''),P); } tg(baris(a[1],lebar(3,6))*14+2, baris(r.kanan[i][0],12)*14+2); n++; }); for (let j=1;j<=8;j++) ws.getCell(n-1,j).border = {bottom:{style:'medium',color:{argb:'FF000000'}}}; n++; };
  const judul = s => { sel(1,8,s,{...P,b:1}); n++; }, wali = () => { n++; sel(6,8,r.ttd.tempat,{...P,...T}); n++; sel(6,8,'Wali Kelas',{...P,...T}); n++; tg(38); n++; sel(6,8,r.ttd.wali||'................................',{...P,...T,b:1}); n++; sel(6,8,'NIP. '+(r.ttd.nipWali||'-'),{...P,...T}); n++; }, pisah = () => ws.getRow(n-1).addPageBreak();
  kepala(); sel(1,8,'CAPAIAN HASIL BELAJAR',{...P,...T,u:15}); tg(26); n+=2; judul('A. SIKAP'); r.sikap.forEach(x=>{ judul(x[0]); sel(1,2,'Predikat',K); sel(3,8,'Deskripsi',K); n++; sel(1,2,x[1]||'',T); sel(3,8,x[2]); tg(90); n+=2; }); wali(); pisah();
  r.tabel.forEach(([j,l,g])=>{ kepala(); judul(j); sel(1,1,'No',{...K,t:1}); sel(2,2,'Mata Pelajaran',{...K,t:1}); sel(3,8,l,K); n++; sel(3,3,'KKM',K); sel(4,4,'Nilai',K); sel(5,5,'Predikat',K); sel(6,8,'Deskripsi',K); n++; g.forEach(x=>{ sel(1,8,x.judul,{b:1}); n++; x.baris.forEach(b=>{ sel(1,1,b.no,T); sel(2,2,b.nama); sel(3,3,b.kkm,T); sel(4,4,b.nilai===''?null:+b.nilai.replace(',','.'),T); sel(5,5,b.pred,T); sel(6,8,b.desk); tg(r.kosong?30:16,baris(b.desk,lebar(6,8))*13+3,baris(b.nama,lebar(2,2))*13+3); n++; }); }); wali(); pisah(); });
  kepala(); judul('D. EKSTRAKURIKULER'); sel(1,1,'No',K); sel(2,2,'Kegiatan Ekstrakurikuler',K); sel(3,4,'Predikat',K); sel(5,8,'Deskripsi',K); n++; r.eks.forEach(e=>{ sel(1,1,e.no,T); sel(2,2,e.nama); sel(3,4,e.pred,T); sel(5,8,e.ket); tg(18,baris(e.ket,lebar(5,8))*13.5+4); n++; }); n++;
  judul('E. PRESTASI'); sel(1,1,'No',K); sel(2,4,'Jenis Prestasi',K); sel(5,8,'Keterangan',K); n++; r.prestasi.forEach(e=>{ sel(1,1,e.no,T); sel(2,4,e.nama); sel(5,8,e.ket); tg(18,baris(e.ket,lebar(5,8))*13.5+4); n++; }); n++;
  judul('F. KETIDAKHADIRAN'); r.absen.forEach(a=>{ sel(1,2,a[0]); sel(3,4,a[1]+' hari',T); n++; }); n++; judul('G. CATATAN WALI KELAS'); sel(1,8,r.catatan,{v:'top'}); tg(46,baris(r.catatan,lebar(1,8))*14+5); n+=2; judul('H. TANGGAPAN ORANG TUA/WALI'); sel(1,8,''); tg(46); n+=2;
  sel(1,2,'Mengetahui,',{...P,...T}); sel(6,8,r.ttd.tempat,{...P,...T}); n++; sel(1,2,'Orang Tua/Wali',{...P,...T}); sel(3,5,'Kepala Sekolah',{...P,...T}); sel(6,8,'Wali Kelas',{...P,...T}); n++; tg(50); n++; sel(1,2,'................................',{...P,...T}); sel(3,5,r.ttd.kepsek||'................................',{...P,...T,b:1}); sel(6,8,r.ttd.wali||'................................',{...P,...T,b:1}); tg(30); n++; sel(3,5,'NIP. '+(r.ttd.nipKepsek||'-'),{...P,...T}); sel(6,8,'NIP. '+(r.ttd.nipWali||'-'),{...P,...T});
}

function pdfPelengkap(P, murid, kertas){
  const doc = new window.jspdf.jsPDF({unit:'mm', format:kertas==='f4'?[215,330]:'a4', compress:true}), W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), a = P.sekolah, g = '........................................................';
  const teks = (s,x,y,o={}) => { doc.setFont('times',o.tebal?'bold':'normal').setFontSize(o.u||11.5).setTextColor(0); const b = doc.splitTextToSize(String(s||''), o.l||W-40); doc.text(b,x,y,{align:o.h||'left'}); return b.length*(o.u||11.5)*.42; };
  const daftar = (b,y,xl,xi) => { b.forEach(([n,l,v])=>{ teks(n,22,y); teks(l,xl,y); if (v!==undefined) { teks(':',xi-4,y); y += Math.max(6.9, teks(v||g,xi,y,{l:W-xi-18})+2.4); } else y += 6.9; }); return y; };
  murid.forEach((m,i)=>{ if (i) doc.addPage(); const x = m || {}, T = {h:'center',tebal:1};
    /* sampul mengikuti contoh sampul sekolah */
    teks('RAPOR SISWA',W/2,H*.135,{...T,u:17}); teks(a.nama.toUpperCase(),W/2,H*.158,{...T,u:14,l:W-30});
    if (a.logo) { try { const p = doc.getImageProperties(a.logo), s = 58/Math.max(p.width,p.height); doc.addImage(a.logo, W/2-p.width*s/2, H*.33-p.height*s/2, p.width*s, p.height*s); } catch(e){} }
    doc.setDrawColor(0).setLineWidth(.6); const kt = (l,v,y) => { teks(l,W/2,y,{...T,u:10}); doc.rect(W/2-43,y+3,86,8.4); let u = 11; doc.setFont('times','bold').setFontSize(u); while (doc.getTextWidth(v||'')>82 && u>7) doc.setFontSize(--u); teks(v,W/2,y+8.5,{...T,u}); };
    kt('Nama Siswa',(x.nama||'').toUpperCase(),H*.54); kt('NISN :',x.nisn||'',H*.62); teks((a.kementerian||'').toUpperCase(),W/2,H*.82,{...T,u:12}); teks('REPUBLIK INDONESIA',W/2,H*.837,{...T,u:12});
    /* profil sekolah */
    doc.addPage(); ['LAPORAN',P.kelas.k13?'PENCAPAIAN KOMPETENSI PESERTA DIDIK':'HASIL BELAJAR PESERTA DIDIK','SEKOLAH MENENGAH ATAS','(SMA)'].forEach((t,j)=>teks(t,W/2,34+j*8,{...T,u:16})); let y = 84; [['Nama Sekolah',a.nama],['NPSN',a.npsn],['Alamat Sekolah',a.alamat],['Kelurahan/Desa',a.desa],['Kecamatan',a.kec],['Kabupaten/Kota',a.kota],['Provinsi',a.prov],['Kode Pos',a.pos],['Telepon',a.telp],['Situs web',a.web],['Email',a.email]].filter((z,j)=>j<7||z[1]).forEach(([l,v])=>{ teks(l,26,y,{u:13}); teks(':',78,y,{u:13}); y += Math.max(13,teks(v||g,83,y,{u:13,l:W-100})+8); });
    /* data peserta didik, urutan sama dengan lembar identitas */
    doc.addPage(); teks('DATA PESERTA DIDIK',W/2,24,{...T,u:14}); y = daftar([['1.','Nama Lengkap',x.nama],['2.','NIS',x.nis],['','NISN',x.nisn],['3.','Tempat, Tanggal Lahir',m&&(x.tempat||x.lahir)?[x.tempat,tglIndo(x.lahir)].filter(Boolean).join(', '):''],['4.','Jenis Kelamin',{L:'Laki-laki',P:'Perempuan'}[x.jk]],['5.','Agama',x.agama],['6.','Status dalam Keluarga',x.status],['7.','Anak ke',x.anakKe],['8.','Alamat Peserta Didik',x.alamat],['9.','Nomor Telepon/HP',x.telp],['10.','Sekolah Asal',x.asal],['11.','Diterima di Sekolah Ini'],['','Di Kelas',x.terimaKelas],['','Pada Tanggal',tglIndo(x.terimaTgl)],['12.','Nama Orang Tua'],['','a. Ayah',x.ayah],['','b. Ibu',x.ibu],['13.','Alamat Orang Tua',x.alamatOrtu],['','Nomor Telepon/HP',x.telpOrtu],['14.','Pekerjaan Orang Tua'],['','a. Ayah',x.kerjaAyah],['','b. Ibu',x.kerjaIbu],['15.','Nama Wali',x.waliMurid],['16.','Alamat Wali',x.alamatWali],['','Nomor Telepon/HP',x.telpWali],['17.','Pekerjaan Wali',x.kerjaWali]],36,32,86);
    const yf = Math.min(y+4,H-58); doc.setLineWidth(.2).rect(46,yf,30,40); const f = m && m.foto; if (f) { try { doc.addImage(f,46,yf,30,40); } catch(e){} } else { teks('foto',61,yf+19,{h:'center'}); teks('3 x 4',61,yf+24,{h:'center'}); }
    teks(`${a.kota||'....................'}, ${a.tanggal||'....................'}`,W-58,yf+4,{h:'center',l:84}); teks('Kepala Sekolah,',W-58,yf+10,{h:'center'}); teks(a.kepsek||'................................',W-58,yf+34,{h:'center',tebal:1,l:84}); if (a.nipKepsek) teks('NIP. '+a.nipKepsek,W-58,yf+39,{h:'center'});
    if (P.contoh && m) { const n = doc.getNumberOfPages(); for (let p=n-2;p<=n;p++) { doc.setPage(p); doc.setFont('times','normal').setFontSize(8).setTextColor(90).text('DATA CONTOH',20,H-7.5); } } });
  return doc.output('arraybuffer');
}

const SINGKAT = {'Pendidikan Pancasila dan Kewarganegaraan':'PPKn','Matematika (Wajib)':'MTK W','Matematika (Peminatan)':'MTK P','Sejarah Indonesia':'Sej Ind','Sejarah (Peminatan)':'Sej P','Seni Budaya':'Seni','Bahasa Sunda':'B. Sun','Bahasa Arab':'B. Arab','Pendidikan Agama dan Budi Pekerti':'PABP','Pendidikan Pancasila':'PPKn','Bahasa Indonesia':'B. Indo','Bahasa Inggris':'B. Ing','Matematika':'Mat','Matematika Tingkat Lanjut':'Mat TL','Ilmu Pengetahuan Alam (Fisika, Kimia, Biologi)':'IPA','Ilmu Pengetahuan Sosial (Sosiologi, Ekonomi, Sejarah, Geografi)':'IPS','Pendidikan Jasmani, Olahraga, dan Kesehatan':'PJOK','Informatika':'Infor','Seni, Budaya, dan Prakarya':'Seni','Seni dan Budaya':'Seni','Prakarya dan Kewirausahaan':'PKWU','Koding dan Kecerdasan Artifisial':'KKA','Muatan Lokal':'Mulok','Antropologi':'Antro','Sosiologi':'Sosio'};

const singkat = n => SINGKAT[n] || n.replace('Tingkat Lanjut','TL').replace(/^Bahasa /,'B. ').slice(0,11);

/* ===== Leger ===== */
const angka = v => typeof v === 'number';
const ratakan = v => v.length ? (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1).replace('.',',') : '';
function lembarLeger(wb, P, kertas){ P.leger.aspek.forEach(([asp,judul])=>legerAspek(wb,P,kertas,asp,judul)); }
function legerAspek(wb, P, kertas, asp, judul){
  const L = P.leger, k = P.kelas, mp = L.mapel, murid = L.murid, f = b => ({name:'Arial',size:10,bold:!!b});
  const ws = wb.addWorksheet(judul?`Leger ${judul.toLowerCase()}`:'Leger nilai', {views:[{state:'frozen',xSplit:2,ySplit:4}], pageSetup:{paperSize:kertas==='f4'?14:9,orientation:'landscape',fitToPage:true,fitToWidth:1,fitToHeight:0}});
  ws.getCell('A1').value = `Leger Nilai ${judul?judul+' ':''}Kelas ${k.nama}`; ws.getCell('A1').font = {name:'Arial',size:13,bold:true};
  ws.getCell('A2').value = `${P.sekolah.nama}, Semester ${k.semester} (${k.semester==1?'Ganjil':'Genap'}), Tahun Ajaran ${k.tahun}. ${L.namaKkm} ${L.kktp}`; ws.getCell('A2').font = f();
  const kepala = ['No.','Nama Murid','NIS','NISN',...mp,'Jumlah','Rata-rata','Sakit','Izin','Tanpa Ket.'];
  ws.columns = kepala.map((h,i)=>({width:i===0?5:i===1?30:i===2?11:i===3?14:i<4+mp.length?12:10}));
  const hr = ws.getRow(4); kepala.forEach((h,i)=>{ const c = hr.getCell(i+1); c.value = h; c.font = f(1); c.border = KOTAK; c.alignment = {wrapText:true,horizontal:'center',vertical:'middle'}; c.fill = {type:'pattern',pattern:'solid',fgColor:{argb:'FFE8EAED'}}; }); hr.height = 92;
  const huruf = i => ws.getColumn(i).letter, a = huruf(5), z = huruf(4+mp.length);
  murid.forEach((m,i)=>{ const rw = 5+i, v = m.nilai[asp].map(x=>angka(x)?x:null), ada = v.filter(angka), jml = ada.reduce((x,y)=>x+y,0);
    const isi = [i+1,m.nama,m.nis,m.nisn,...v,{formula:`IF(COUNT(${a}${rw}:${z}${rw})=0,"",SUM(${a}${rw}:${z}${rw}))`,result:ada.length?jml:''},{formula:`IF(COUNT(${a}${rw}:${z}${rw})=0,"",AVERAGE(${a}${rw}:${z}${rw}))`,result:ada.length?jml/ada.length:''},...m.absen];
    isi.forEach((x,j)=>{ const c = ws.getCell(rw,j+1); c.value = x; c.font = f(); c.border = KOTAK; c.alignment = {horizontal:j===1?'left':'center'}; if (j===5+mp.length) c.numFmt = '0.00'; }); });
  if (murid.length && mp.length) ws.addConditionalFormatting({ref:`${a}5:${z}${4+murid.length}`,rules:[{type:'expression',priority:1,formulae:[`AND(ISNUMBER(${a}5),${a}5<${L.kktp})`],style:{font:{color:{argb:'FFC8102E'},bold:true}}}]});
}
function pdfLeger(P, kertas){
  const L = P.leger, k = P.kelas, doc = new window.jspdf.jsPDF({unit:'mm', orientation:'landscape', format:kertas==='f4'?[215,330]:'a4', compress:true}), W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), mp = L.mapel;
  L.aspek.forEach(([asp,judul],ia)=>{ if (ia) doc.addPage();
    doc.setFont('helvetica','bold').setFontSize(13).text(`LEGER NILAI ${judul?judul.toUpperCase()+' ':''}KELAS ${k.nama}`,12,14); doc.setFont('helvetica','normal').setFontSize(9).text(`${P.sekolah.nama}  |  Semester ${k.semester}, Tahun Ajaran ${k.tahun}  |  ${L.namaKkm} ${L.kktp}  |  Wali kelas: ${k.wali||'-'}${BEKU?'':'  |  DRAF, belum dikunci admin'}`,12,20);
    const nilai = (m,j) => { const v = m.nilai[asp][j]; return v === '-' ? '-' : v ?? ''; }, stat = f => mp.map((x,j)=>{ const v = L.murid.map(m=>m.nilai[asp][j]).filter(angka); return v.length ? f(v) : ''; });
    const isi = L.murid.map((m,i)=>[i+1,m.nama,m.nisn,...mp.map((x,j)=>nilai(m,j)),ratakan(m.nilai[asp].filter(angka)),...m.absen]);
    doc.autoTable({startY:24, margin:{left:12,right:12,bottom:14}, theme:'grid', styles:{font:'helvetica',fontSize:8,cellPadding:1.2,lineColor:0,lineWidth:.15,textColor:0,halign:'center',valign:'middle',fillColor:false}, headStyles:{fillColor:[226,240,231],textColor:0,fontStyle:'bold',fontSize:7.5}, footStyles:{fillColor:[245,245,245],textColor:0,fontStyle:'bold'}, showFoot:'lastPage',
      head:[['No.','Nama Murid','NISN',...mp.map(singkat),'Rata-rata','S','I','A']], body:isi, foot:[['','Rata-rata kelas','',...stat(ratakan),'','','',''],['','Tertinggi','',...stat(v=>Math.max(...v)),'','','',''],['','Terendah','',...stat(v=>Math.min(...v)),'','','','']], columnStyles:{1:{halign:'left',cellWidth:44}},
      didParseCell:c=>{ if (c.section==='body' && c.column.index>2 && c.column.index<3+mp.length && typeof c.cell.raw==='number' && c.cell.raw<L.kktp) { c.cell.styles.textColor = [184,28,43]; c.cell.styles.fontStyle = 'bold'; } if (c.section==='foot' && c.column.index===1) c.cell.styles.halign = 'left'; },
      didDrawPage:()=>{ doc.setFontSize(7.5).setTextColor(90).text(`Halaman ${doc.getNumberOfPages()}`,W-12,H-7,{align:'right'}); doc.setTextColor(0); }}); });
  return doc.output('arraybuffer');
}

/* ===== Excel rapor ===== */
async function excelRapor(daftar, kertas, satu){
  const wb = new window.ExcelJS.Workbook(); wb.creator = 'Rapor SMA'; const pakai = new Set(['leger nilai','leger pengetahuan','leger keterampilan']);
  daftar.forEach((x,i)=>{ const b = (x.nama||'Murid').replace(/[\[\]:*?\/\\']/g,' ').trim().slice(0,26) || 'Murid'; let nm = satu||x.kosong ? b : `${i+1} ${b}`; while (pakai.has(nm.toLowerCase())) nm = nm.slice(0,28)+' 2'; pakai.add(nm.toLowerCase()); lembarRapor(wb,x.r,nm,kertas); });
  return wb;
}

/* ===== Halaman cetak ===== */
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)], akar = $('[data-cetak]');
if (!akar) return;
const f = $('#frCetak'), hasil = $('#hasilCetak'), tombol = $('#unduhCetak'), nilai = n => f.elements[n].value;
try { const k = localStorage.getItem('rapor-kertas'); if (k) f.kertas.value = k; } catch {}
function atur(){
  const d = nilai('dok'), c = nilai('cakup'); $('[data-untuk]').hidden = d === 'leger'; f.murid.disabled = c !== 'satu';
  const x = f.format.querySelector('[value=xlsx]'); x.disabled = d === 'pelengkap'; if (x.disabled) f.format.value = 'pdf';
  $$('[data-bila]').forEach(e=>e.hidden = e.dataset.bila !== d || (d!=='leger' && c==='kosong'));
  tombol.textContent = `Unduh ${f.format.value==='pdf'?'PDF':'Excel'}`;
}
f.addEventListener('change', e => { if (e.target.name === 'kertas') try { localStorage.setItem('rapor-kertas', e.target.value); } catch {} if (e.target.name === 'murid') f.cakup.value = 'satu'; atur(); }); atur();
const namaBerkas = s => s.replace(/[\\/:*?"<>|#&']+/g,' ').replace(/\s+/g,' ').trim();
function unduh(nama, data, jenis){ const u = URL.createObjectURL(new Blob([data],{type:jenis})), a = Object.assign(document.createElement('a'),{href:u,download:nama}); document.body.append(a); a.click(); a.remove(); setTimeout(()=>URL.revokeObjectURL(u), 60e3); }
tombol.addEventListener('click', async () => {
  const d = nilai('dok'), c = d === 'leger' ? 'kelas' : nilai('cakup'), fmt = nilai('format'), kt = nilai('kertas'), awal = tombol.textContent; tombol.disabled = true; tombol.textContent = 'Menyiapkan…'; hasil.textContent = '';
  try {
    if (!window.jspdf || !window.ExcelJS) throw new Error('pustaka belum termuat');
    const r = await fetch(akar.dataset.cetak, {headers:{Accept:'application/json'}}); if (r.status === 401 || r.status === 419) { hasil.textContent = 'Sesi Anda sudah berakhir. Muat ulang halaman, lalu masuk lagi.'; return; } if (!r.ok) throw new Error('server '+r.status);
    const P = await r.json(); BEKU = !!P.beku;
    const pilih = c === 'satu' ? P.rapor.filter(x=>x.a === +nilai('murid')) : P.rapor, apa = {rapor:'Rapor',pelengkap:'Pelengkap Rapor',leger:'Leger Nilai'}[d];
    if (c !== 'kosong' && !pilih.length) { hasil.textContent = 'Murid ini tidak terdaftar di semester ini.'; return; }
    const nama = namaBerkas(`${apa} ${akar.dataset.berkas}${d==='leger'?'':' '+(c==='satu'?pilih[0].nama:c==='kosong'?'Template Kosong':'Satu Kelas')}`)+'.'+fmt;
    let data;
    if (d === 'leger') { if (fmt === 'pdf') data = pdfLeger(P,kt); else { const wb = new window.ExcelJS.Workbook(); wb.creator = 'Rapor SMA'; lembarLeger(wb,P,kt); data = await wb.xlsx.writeBuffer(); } }
    else if (d === 'pelengkap') { const ids = new Set(pilih.map(x=>x.a)); data = pdfPelengkap(P, c === 'kosong' ? [null] : P.pelengkap.filter(x=>ids.has(x.a)), kt); }
    else { const daftar = c === 'kosong' ? [{nama:`Template ${P.kelas.nama}`,kosong:true,r:P.kosong}] : pilih; data = fmt === 'pdf' ? (daftar[0].r.k13 ? pdfRapor13 : pdfRapor)(daftar.map(x=>x.r),kt) : await (await excelRapor(daftar,kt,c!=='kelas')).xlsx.writeBuffer(); }
    unduh(nama, data, fmt === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); hasil.textContent = `${nama} sudah diunduh.`;
  } catch (x) { console.error(x); hasil.textContent = 'Berkas gagal dibuat. Muat ulang halaman, lalu coba lagi.'; }
  finally { tombol.disabled = false; tombol.textContent = awal; }
});
})();
