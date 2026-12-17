/* ===== PDF ===== */
const HITAM = [0,0,0];
function pdfRapor(daftar, kertas){
  if (daftar[0].k13) return pdfRapor13(daftar,kertas);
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
    doc.setTextColor(0); doc.setDrawColor(0);
  });
  return doc.output('arraybuffer');
}

/* ===== Excel ===== */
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
const aspekK = k => is13(k) ? ['nilai','ket'] : ['nilai'];
function lembarLeger(wb, k, murid, s, kertas){ aspekK(k).forEach(asp=>legerAspek(wb,k,murid,s,kertas,asp)); }
function legerAspek(wb, k, murid, s, kertas, asp){
  const ws = wb.addWorksheet(is13(k)?`Leger ${ASPEK[asp].toLowerCase()}`:'Leger nilai', {views:[{state:'frozen',xSplit:2,ySplit:4}], pageSetup:{paperSize:kertas==='f4'?14:9,orientation:'landscape',fitToPage:true,fitToWidth:1,fitToHeight:0}});
  const mp = k.mapel.filter(x=>x.kel!=='pilihan'||murid.some(m=>pilihan(m,s).includes(x.id))), f = (b)=>({name:'Arial',size:10,bold:!!b});
  ws.getCell('A1').value = `Leger Nilai ${is13(k)?ASPEK[asp]+' ':''}Kelas ${k.nama}`; ws.getCell('A1').font = {name:'Arial',size:13,bold:true};
  ws.getCell('A2').value = `${S.sekolah.nama}, Semester ${s} (${s==1?'Ganjil':'Genap'}), Tahun Ajaran ${k.tahun}. ${namaKkm(k)} ${aturK(k).kktp}`; ws.getCell('A2').font = f();
  const kepala = ['No.','Nama Murid','NIS','NISN',...mp.map(x=>x.agama?'Pendidikan Agama dan Budi Pekerti':x.nama),'Jumlah','Rata-rata','Sakit','Izin','Tanpa Ket.'];
  ws.columns = kepala.map((h,i)=>({width:i===0?5:i===1?30:i===2?11:i===3?14:i<4+mp.length?12:10}));
  const hr = ws.getRow(4); kepala.forEach((h,i)=>{ const c = hr.getCell(i+1); c.value = h; c.font = f(1); c.border = KOTAK; c.alignment = {wrapText:true,horizontal:'center',vertical:'middle'}; c.fill = {type:'pattern',pattern:'solid',fgColor:{argb:'FFE8EAED'}}; }); hr.height = 92;
  const huruf = i => ws.getColumn(i).letter, a = huruf(5), z = huruf(4+mp.length);
  murid.forEach((m,i)=>{ const d = dataSem(m,s), rw = 5+i, ids = mapelMurid(k,m,s).map(x=>x.id), v = mp.map(x=>ids.includes(x.id)?(d[asp][x.id]??null):null), ada = v.filter(x=>x!=null&&x!==''), jml = ada.reduce((x,y)=>x+y,0);
    const isi = [i+1,m.nama,m.nis,m.nisn,...v,{formula:`IF(COUNT(${a}${rw}:${z}${rw})=0,"",SUM(${a}${rw}:${z}${rw}))`,result:ada.length?jml:''},{formula:`IF(COUNT(${a}${rw}:${z}${rw})=0,"",AVERAGE(${a}${rw}:${z}${rw}))`,result:ada.length?jml/ada.length:''},+d.absen.s||0,+d.absen.i||0,+d.absen.a||0];
    isi.forEach((x,j)=>{ const c = ws.getCell(rw,j+1); c.value = x; c.font = f(); c.border = KOTAK; c.alignment = {horizontal:j===1?'left':'center'}; if (j===5+mp.length) c.numFmt = '0.00'; }); });
  if (murid.length) ws.addConditionalFormatting({ref:`${a}5:${z}${4+murid.length}`,rules:[{type:'expression',priority:1,formulae:[`AND(ISNUMBER(${a}5),${a}5<${aturK(k).kktp})`],style:{font:{color:{argb:'FFC8102E'},bold:true}}}]});
}
async function excelRapor(k, murid, s, kertas, kosong, satu){
  const wb = new window.ExcelJS.Workbook(); wb.creator = 'Rapor SMA'; const pakai = new Set(['leger nilai','leger pengetahuan','leger keterampilan']);
  if (kosong) lembarRapor(wb, susunRapor(k,null,s), `Template ${k.nama}`.replace(/[\[\]:*?\/\\']/g,'-').slice(0,31), kertas);
  else { if (!satu) lembarLeger(wb,k,murid,s,kertas);
    murid.forEach((m,i)=>{ const b = (m.nama||'Murid').replace(/[\[\]:*?\/\\']/g,' ').trim().slice(0,26) || 'Murid'; let nm = satu ? b : `${i+1} ${b}`; while (pakai.has(nm.toLowerCase())) nm = nm.slice(0,28)+' 2'; pakai.add(nm.toLowerCase()); lembarRapor(wb,susunRapor(k,m,s),nm,kertas); }); }
  return wb.xlsx.writeBuffer();
}

/* ===== Pelengkap rapor: sampul, identitas sekolah, identitas murid ===== */
function pdfPelengkap(k, murid, kertas){
  const doc = new window.jspdf.jsPDF({unit:'mm', format:kertas==='f4'?[215,330]:'a4', compress:true}), W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), a = {...S.sekolah,...kepsekUntuk(k,ui.sem)}, g = '........................................................';
  const teks = (s,x,y,o={}) => { doc.setFont('times',o.tebal?'bold':'normal').setFontSize(o.u||11.5).setTextColor(0); const b = doc.splitTextToSize(String(s||''), o.l||W-40); doc.text(b,x,y,{align:o.h||'left'}); return b.length*(o.u||11.5)*.42; };
  const daftar = (b,y,xl,xi) => { b.forEach(([n,l,v])=>{ teks(n,22,y); teks(l,xl,y); if (v!==undefined) { teks(':',xi-4,y); y += Math.max(6.9, teks(v||g,xi,y,{l:W-xi-18})+2.4); } else y += 6.9; }); return y; };
  murid.forEach((m,i)=>{ if (i) doc.addPage(); const x = m || {}, T = {h:'center',tebal:1};
    /* sampul mengikuti contoh sampul sekolah */
    teks('RAPOR SISWA',W/2,H*.135,{...T,u:17}); teks(a.nama.toUpperCase(),W/2,H*.158,{...T,u:14,l:W-30});
    if (a.logo) { try { const p = doc.getImageProperties(a.logo), s = 58/Math.max(p.width,p.height); doc.addImage(a.logo, W/2-p.width*s/2, H*.33-p.height*s/2, p.width*s, p.height*s); } catch(e){} }
    doc.setDrawColor(0).setLineWidth(.6); const kt = (l,v,y) => { teks(l,W/2,y,{...T,u:10}); doc.rect(W/2-43,y+3,86,8.4); let u = 11; doc.setFont('times','bold').setFontSize(u); while (doc.getTextWidth(v||'')>82 && u>7) doc.setFontSize(--u); teks(v,W/2,y+8.5,{...T,u}); };
    kt('Nama Siswa',(x.nama||'').toUpperCase(),H*.54); kt('NISN :',x.nisn||'',H*.62); teks((a.kementerian||'').toUpperCase(),W/2,H*.82,{...T,u:12}); teks('REPUBLIK INDONESIA',W/2,H*.837,{...T,u:12});
    /* profil sekolah */
    doc.addPage(); ['LAPORAN',is13(k)?'PENCAPAIAN KOMPETENSI PESERTA DIDIK':'HASIL BELAJAR PESERTA DIDIK','SEKOLAH MENENGAH ATAS','(SMA)'].forEach((t,j)=>teks(t,W/2,34+j*8,{...T,u:16})); let y = 84; [['Nama Sekolah',a.nama],['NPSN',a.npsn],['Alamat Sekolah',a.alamat],['Kelurahan/Desa',a.desa],['Kecamatan',a.kec],['Kabupaten/Kota',a.kota],['Provinsi',a.prov],['Kode Pos',a.pos],['Telepon',a.telp],['Situs web',a.web],['Email',a.email]].filter((z,j)=>j<7||z[1]).forEach(([l,v])=>{ teks(l,26,y,{u:13}); teks(':',78,y,{u:13}); y += Math.max(13,teks(v||g,83,y,{u:13,l:W-100})+8); });
    /* data peserta didik, urutan sama dengan lembar identitas */
    doc.addPage(); teks('DATA PESERTA DIDIK',W/2,24,{...T,u:14}); y = daftar([['1.','Nama Lengkap',x.nama],['2.','NIS',x.nis],['','NISN',x.nisn],['3.','Tempat, Tanggal Lahir',m&&(x.tempat||x.lahir)?[x.tempat,tglIndo(x.lahir)].filter(Boolean).join(', '):''],['4.','Jenis Kelamin',{L:'Laki-laki',P:'Perempuan'}[x.jk]],['5.','Agama',x.agama],['6.','Status dalam Keluarga',x.status],['7.','Anak ke',x.anakKe],['8.','Alamat Peserta Didik',x.alamat],['9.','Nomor Telepon/HP',x.telp],['10.','Sekolah Asal',x.asal],['11.','Diterima di Sekolah Ini'],['','Di Kelas',x.terimaKelas],['','Pada Tanggal',tglIndo(x.terimaTgl)],['12.','Nama Orang Tua'],['','a. Ayah',x.ayah],['','b. Ibu',x.ibu],['13.','Alamat Orang Tua',x.alamatOrtu],['','Nomor Telepon/HP',x.telpOrtu],['14.','Pekerjaan Orang Tua'],['','a. Ayah',x.kerjaAyah],['','b. Ibu',x.kerjaIbu],['15.','Nama Wali',x.waliMurid],['16.','Alamat Wali',x.alamatWali],['','Nomor Telepon/HP',x.telpWali],['17.','Pekerjaan Wali',x.kerjaWali]],36,32,86);
    const yf = Math.min(y+4,H-58); doc.setLineWidth(.2).rect(46,yf,30,40); const f = m && S.foto[m.id]; if (f) { try { doc.addImage(f,46,yf,30,40); } catch(e){} } else { teks('foto',61,yf+19,{h:'center'}); teks('3 x 4',61,yf+24,{h:'center'}); }
    teks(`${a.kota||'....................'}, ${tglIndo(k.tanggal[ui.sem])||'....................'}`,W-58,yf+4,{h:'center',l:84}); teks('Kepala Sekolah,',W-58,yf+10,{h:'center'}); teks(a.kepsek||'................................',W-58,yf+34,{h:'center',tebal:1,l:84}); if (a.nipKepsek) teks('NIP. '+a.nipKepsek,W-58,yf+39,{h:'center'});
    if (contoh && m) { const n = doc.getNumberOfPages(); for (let p=n-2;p<=n;p++) { doc.setPage(p); doc.setFont('times','normal').setFontSize(8).setTextColor(90).text('DATA CONTOH',20,H-7.5); } } });
  return doc.output('arraybuffer');
}

/* ===== Leger ===== */
async function excelLeger(k, murid, s, kertas){ const wb = new window.ExcelJS.Workbook(); wb.creator = 'Rapor SMA'; lembarLeger(wb,k,murid,s,kertas); return wb.xlsx.writeBuffer(); }
function pdfLeger(k, murid, s, kertas){
  const doc = new window.jspdf.jsPDF({unit:'mm', orientation:'landscape', format:kertas==='f4'?[215,330]:'a4', compress:true}), W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight(), mp = k.mapel.filter(x=>x.kel!=='pilihan'||murid.some(m=>pilihan(m,s).includes(x.id)));
  aspekK(k).forEach((asp,ia)=>{ if (ia) doc.addPage();
  doc.setFont('helvetica','bold').setFontSize(13).text(`LEGER NILAI ${is13(k)?ASPEK[asp].toUpperCase()+' ':''}KELAS ${k.nama}`,12,14); doc.setFont('helvetica','normal').setFontSize(9).text(`${S.sekolah.nama}  |  Semester ${s}, Tahun Ajaran ${k.tahun}  |  ${namaKkm(k)} ${aturK(k).kktp}  |  Wali kelas: ${(S.guru[k.waliId]||{}).nama||'-'}`,12,20);
  const nilai = (m,x) => mapelMurid(k,m,s).includes(x) ? dataSem(m,s)[asp][x.id] ?? '' : '-', rm = m => { const v = mp.map(x=>nilai(m,x)).filter(y=>typeof y==='number'); return v.length ? (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1).replace('.',',') : ''; }, stat = f => mp.map(x=>{ const v = murid.map(m=>nilai(m,x)).filter(y=>typeof y==='number'); return v.length ? f(v) : ''; }), rt = v => (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1).replace('.',',');
  const isi = murid.map((m,i)=>{ const d = dataSem(m,s); return [i+1,m.nama,m.nisn,...mp.map(x=>nilai(m,x)),rm(m),+d.absen.s||0,+d.absen.i||0,+d.absen.a||0]; });
  doc.autoTable({startY:24, margin:{left:12,right:12,bottom:14}, theme:'grid', styles:{font:'helvetica',fontSize:8,cellPadding:1.2,lineColor:0,lineWidth:.15,textColor:0,halign:'center',valign:'middle',fillColor:false}, headStyles:{fillColor:[226,240,231],textColor:0,fontStyle:'bold',fontSize:7.5}, footStyles:{fillColor:[245,245,245],textColor:0,fontStyle:'bold'}, showFoot:'lastPage',
    head:[['No.','Nama Murid','NISN',...mp.map(x=>singkat(x.nama)),'Rata-rata','S','I','A']], body:isi, foot:[['','Rata-rata kelas','',...stat(rt),'','','',''],['','Tertinggi','',...stat(v=>Math.max(...v)),'','','',''],['','Terendah','',...stat(v=>Math.min(...v)),'','','','']], columnStyles:{1:{halign:'left',cellWidth:44}},
    didParseCell:c=>{ if (c.section==='body' && c.column.index>2 && c.column.index<3+mp.length && typeof c.cell.raw==='number' && c.cell.raw<aturK(k).kktp) { c.cell.styles.textColor = [184,28,43]; c.cell.styles.fontStyle = 'bold'; } if (c.section==='foot' && c.column.index===1) c.cell.styles.halign = 'left'; },
    didDrawPage:()=>{ doc.setFontSize(7.5).setTextColor(90).text(`Halaman ${doc.getNumberOfPages()}`,W-12,H-7,{align:'right'}); doc.setTextColor(0); }}); });
  return doc.output('arraybuffer');
}
const SINGKAT = {'Pendidikan Pancasila dan Kewarganegaraan':'PPKn','Matematika (Wajib)':'MTK W','Matematika (Peminatan)':'MTK P','Sejarah Indonesia':'Sej Ind','Sejarah (Peminatan)':'Sej P','Seni Budaya':'Seni','Bahasa Sunda':'B. Sun','Bahasa Arab':'B. Arab','Pendidikan Agama dan Budi Pekerti':'PABP','Pendidikan Pancasila':'PPKn','Bahasa Indonesia':'B. Indo','Bahasa Inggris':'B. Ing','Matematika':'Mat','Matematika Tingkat Lanjut':'Mat TL','Ilmu Pengetahuan Alam (Fisika, Kimia, Biologi)':'IPA','Ilmu Pengetahuan Sosial (Sosiologi, Ekonomi, Sejarah, Geografi)':'IPS','Pendidikan Jasmani, Olahraga, dan Kesehatan':'PJOK','Informatika':'Infor','Seni, Budaya, dan Prakarya':'Seni','Seni dan Budaya':'Seni','Prakarya dan Kewirausahaan':'PKWU','Koding dan Kecerdasan Artifisial':'KKA','Muatan Lokal':'Mulok','Antropologi':'Antro','Sosiologi':'Sosio'};
const singkat = n => SINGKAT[n] || n.replace('Tingkat Lanjut','TL').replace(/^Bahasa /,'B. ').slice(0,11);
const ringkas = n => /\((Wajib|Peminatan)\)/.test(n) ? n : n.replace(/ \(.*\)/,'');

/* ===== Format impor Excel ===== */
async function lembarImpor(judul, kolom, isi, ket){ const wb = new window.ExcelJS.Workbook(), ws = wb.addWorksheet(judul.slice(0,31),{views:[{state:'frozen',ySplit:3,xSplit:3}]}); ws.getCell('A1').value = ket; ws.getCell('A1').font = {name:'Arial',size:10,italic:true}; const h = ws.getRow(3); kolom.forEach((x,i)=>{ const c = h.getCell(i+1); c.value = x.l; c.font = {name:'Arial',size:10,bold:true}; c.alignment = {wrapText:true,vertical:'middle'}; c.fill = {type:'pattern',pattern:'solid',fgColor:{argb:'FFE2F0E7'}}; c.border = KOTAK; ws.getColumn(i+1).width = x.w||16; ws.getColumn(i+1).hidden = !!x.s; if (x.t) ws.getColumn(i+1).numFmt = '@'; }); isi.forEach((b,r)=>b.forEach((v,i)=>{ const c = ws.getCell(4+r,i+1); c.value = v===''||v==null?null:v; c.font = {name:'Arial',size:10}; c.border = KOTAK; })); return wb.xlsx.writeBuffer(); }
const isiSel = v => v==null ? '' : v instanceof Date ? `${v.getUTCFullYear()}-${String(v.getUTCMonth()+1).padStart(2,'0')}-${String(v.getUTCDate()).padStart(2,'0')}` : typeof v==='object' ? v.error ? '' : isiSel(v.result ?? v.text ?? (v.richText ? v.richText.map(x=>x.text).join('') : '')) : typeof v==='string' ? v.trim() : v;
async function bacaImpor(file){ const wb = new window.ExcelJS.Workbook(); await wb.xlsx.load(await file.arrayBuffer()); const ws = wb.worksheets[0], b = []; ws.eachRow((r,n)=>{ const a = []; for (let i=1;i<=ws.columnCount;i++) a.push(isiSel(r.getCell(i).value)); b.push({n,a}); }); return b; }
