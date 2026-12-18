<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('judul') | RAPORA</title><link rel="icon" href="/favicon.ico" sizes="any"><link rel="apple-touch-icon" href="/rapora-180.png">
<style>
:root{color-scheme:light dark;--bg:light-dark(#f3f7f4,#0c1611);--kartu:light-dark(#fff,#14221a);--ink:light-dark(#10241a,#e8f2ec);--redup:light-dark(#52675b,#a3b8ab);--garis:light-dark(#d8e3dc,#2a3d32);--halus:light-dark(#e8f5ed,#1b3125);--hijau:light-dark(#007a3d,#4fcf8b);--di:light-dark(#fff,#04210f);--merah:light-dark(#b81c2b,#ff8f98);--merahB:light-dark(#fdeaec,#41161b)}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,"Segoe UI",sans-serif}main{max-width:720px;margin:0 auto;padding:32px 18px 64px}h1{font-size:30px;line-height:1.15;margin:0 0 8px}h2{font-size:19px;margin:0 0 4px}p{margin:0 0 12px}.sub,small{color:var(--redup)}small{display:block;font-weight:400}
.kartu{background:var(--kartu);border:1px solid var(--garis);border-radius:18px;padding:22px;margin-top:18px}.dua{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:16px;align-items:start}label{display:grid;gap:6px;font-weight:600;font-size:15px}input,select{font:inherit;color:inherit;width:100%;min-height:46px;padding:10px 13px;background:var(--kartu);border:1.5px solid var(--garis);border-radius:12px}[aria-invalid=true]{border-color:var(--merah)}:focus-visible{outline:3px solid #f2b61c;outline-offset:1px}
button,.tombol{display:inline-block;font:inherit;font-weight:700;min-height:50px;padding:12px 24px;border:0;border-radius:12px;background:var(--hijau);color:var(--di);cursor:pointer;margin-top:20px;text-decoration:none}.salah{color:var(--merah);font-size:14px;font-weight:500}.galat{background:var(--merahB);color:var(--merah);padding:12px 15px;border-radius:12px;margin:16px 0 0}ul{list-style:none;padding:0;margin:12px 0 0}li{padding:6px 0 6px 28px;position:relative}li::before{position:absolute;left:2px;font-weight:800}.ya::before{content:"✓";color:var(--hijau)}.tidak::before{content:"✕";color:var(--merah)}code{background:var(--halus);padding:2px 7px;border-radius:6px;font-size:14px}a{color:var(--hijau)}footer{margin-top:28px;font-size:14px;color:var(--redup)}
</style>
</head>
<body><main>@yield('isi')
<footer>RAPORA {{ config('rapor.versi') }}, Smart Academic Reporting System. Perangkat lunak bebas berlisensi AGPL-3.0. <a href="{{ config('rapor.sumber') }}">Kode sumber</a></footer></main></body>
</html>
