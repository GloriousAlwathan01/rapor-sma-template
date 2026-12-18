@php($saya = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('judul') | RAPORA</title><link rel="icon" href="/favicon.ico" sizes="any"><link rel="apple-touch-icon" href="/rapora-180.png"><link rel="stylesheet" href="/gaya.css?v={{ config('rapor.versi') }}">@if($tema)<style>{!! $tema !!}</style>@endif</head>
<body data-sesi="{{ config('session.lifetime') }}" data-pengguna="{{ $saya->id }}"><div class="app">
<aside class="sisi {{ $saya->admin ? 'admin' : '' }}"><div class="merek"><img src="{{ \App\Rapor\Foto::aman($sekolah->logo ?? null) ?? '/logo.svg' }}" alt="">{{ $sekolah->nama ?? '' }}</div>
<nav aria-label="Menu">@foreach(array_merge([['/', 'Dashboard', $saya->admin && request()->is('kelas/*/susun', 'kelas/*/ubah') ? [] : ['/', 'kelas/*']]], $saya->admin ? [['/sekolah', 'Data sekolah', ['sekolah']], ['/tampilan', 'Tampilan', ['tampilan']], ['/akun', 'Guru dan akun', ['akun*', 'impor/guru*']], ['/susun', 'Kelas dan mapel', ['susun*', 'impor/lama*', 'kelas/*/susun', 'kelas/*/ubah']], ['/murid', 'Murid', ['murid*', 'impor/murid*']], ['/kenaikan', 'Kenaikan kelas', ['kenaikan*']], ['/catatan', 'Catatan perubahan', ['catatan']], ['/cadangan', 'Cadangan', ['cadangan*']]] : [], [['/profil', 'Profil saya', ['profil']]]) as [$u, $l, $pola])<a href="{{ $u }}" @if(request()->is(...$pola)) aria-current="page" @endif>{{ $l }}</a>@endforeach</nav>
<div class="saya"><div class="orang"><x-wajah :p="$saya" /><span><b>{{ $saya->nama }}</b><small>{{ $saya->peran() }}</small></span></div><form method="post" action="/keluar" data-tunggu="keluar">@csrf<button>Keluar</button></form></div></aside>
<main class="isi">@if(session('pesan'))<p class="pesan" role="status">{{ session('pesan') }}</p>@endif
@if($errors->any())<p class="galat" role="alert">{{ $errors->count() === 1 ? $errors->first() : 'Ada isian yang perlu diperbaiki.' }}</p>@endif
@yield('isi')</main></div><script src="/app.js?v={{ config('rapor.versi') }}" defer></script><script src="/isian.js?v={{ config('rapor.versi') }}" defer></script>@stack('skrip')</body>
</html>
