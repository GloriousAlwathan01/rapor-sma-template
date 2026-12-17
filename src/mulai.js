/* ===== Mulai ===== */
if (!dalamClaude) $$('claude-header').forEach(e=>e.remove());
$$('[data-app]').forEach(e=>e.textContent = NAMA_APP); $('#frSiap [name=sekolah]').setAttribute('value',SEKOLAH0.nama);
$$('.logoApp').forEach(e=>e.src = LOGO);
async function mulai(){ let catatan = '';
  if (dalamClaude) { try { const [db,user] = await Promise.race([Promise.all([window.claude.use('db'),window.claude.use('user')]), new Promise((_,n)=>setTimeout(()=>n(new Error('lama')),12000))]); const id = db && user && await user.id(); if (id) gudang = awan(db,id); else catatan = 'Anda belum masuk ke akun Claude, jadi data disimpan di browser ini saja.'; } catch(e){ console.warn(e); catatan = 'Penyimpanan akun Claude belum terhubung, jadi data disimpan di browser ini saja.'; } }
  try { if (!window.crypto || !crypto.subtle) throw new Error('kripto'); const o = await Promise.race([bacaAkun(), new Promise((_,n)=>setTimeout(()=>n(new Error('lama')),15000))]);
    if (gudang !== lokal && !Object.keys(o).length) { const l = await lokal.muat().catch(()=>({})); if (Object.keys(l).length) { for (const i in l) await gudang.tulis(i,l[i]); await bacaAkun(); } } }
  catch(e){ console.error(e); $('#muat p').textContent = e.message==='kripto' ? 'Browser ini belum mendukung penyimpanan aman. Buka dengan Chrome, Edge, atau Firefox versi terbaru lewat file langsung atau alamat https.' : 'Data belum bisa dibuka. Periksa koneksi internet, lalu muat ulang halaman ini.'; return; }
  $('#tempat').textContent = gudang===lokal ? 'Akun dan data tersimpan di browser perangkat ini.' : 'Akun dan data tersimpan di ruang pribadi akun Claude Anda.';
  const s = ingatan(), a = s && akun[s.id]; if (a && a.aktif) { try { await masukDengan(a,dariB64(s.k)); if (catatan) pesan(catatan); return; } catch(e){ console.warn(e); ingat(null); sesi = null; } }
  panel = adaAkun() ? 'masuk' : 'siap'; lMasuk(); tahap('masuk'); if (catatan) pesan(catatan);
}
mulai();
