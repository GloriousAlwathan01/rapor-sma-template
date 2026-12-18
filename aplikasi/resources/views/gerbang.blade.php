<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('judul'), aplikasi rapor</title><link rel="stylesheet" href="/gaya.css?v={{ config('rapor.versi') }}">@if($tema)<style>{!! $tema !!}</style>@endif</head>
<body><div class="gerbang">
<div class="muka{{ $tampilan['foto'] ? ' berfoto' : '' }}" @if($tampilan['foto']) style="--foto:url('{{ $tampilan['foto'] }}');--posisi:{{ $tampilan['posisi'] }}" @endif><div class="merek"><img src="{{ \App\Rapor\Foto::aman($sekolah->logo ?? null) ?? '/logo.svg' }}" alt="">{{ $sekolah->nama ?? 'Aplikasi rapor' }}</div><h1>{{ $tampilan['judul'] ?: 'Rapor selesai tepat waktu' }}</h1><p>{{ $tampilan['kalimat'] ?: 'Nilai, catatan, dan rapor semester dalam satu tempat.' }}</p></div>
<div class="isian">@yield('isi')<p class="kaki">Perangkat lunak bebas, AGPL-3.0. <a href="{{ config('rapor.sumber') }}">Kode sumber</a></p></div>
</div><script src="/app.js?v={{ config('rapor.versi') }}" defer></script></body>
</html>
