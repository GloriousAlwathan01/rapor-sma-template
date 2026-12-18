<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('judul') | RAPORA</title><link rel="icon" href="/favicon.ico" sizes="any"><link rel="apple-touch-icon" href="/rapora-180.png"><link rel="stylesheet" href="/gaya.css?v={{ config('rapor.versi') }}">@if($tema)<style>{!! $tema !!}</style>@endif</head>
<body><div class="gerbang">
<div class="muka{{ $tampilan['foto'] ? ' berfoto' : '' }}" @if($tampilan['foto']) style="--foto:url('{{ $tampilan['foto'] }}');--posisi:{{ $tampilan['posisi'] }}" @endif><div class="merek"><img src="{{ \App\Rapor\Foto::aman($sekolah->logo ?? null) ?? '/logo.svg' }}" alt="">{{ $sekolah->nama ?? 'RAPORA' }}</div><h1>{{ $tampilan['judul'] ?: 'Rapor selesai tepat waktu' }}</h1><p>{{ $tampilan['kalimat'] ?: 'Nilai, catatan, dan rapor semester dalam satu tempat.' }}</p></div>
<div class="isian"><div class="produk"><img src="/rapora-180.png" alt=""><span><b>RAPORA</b><small>Smart Academic Reporting System</small></span></div>@yield('isi')<p class="kaki">RAPORA {{ config('rapor.versi') }}. Perangkat lunak bebas, AGPL-3.0. <a href="{{ config('rapor.sumber') }}">Kode sumber</a></p></div>
</div><script src="/app.js?v={{ config('rapor.versi') }}" defer></script></body>
</html>
