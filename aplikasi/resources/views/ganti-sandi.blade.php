@extends('gerbang')
@section('judul', 'Ganti kata sandi')
@section('isi')
<form method="post" action="/ganti-sandi">@csrf
<h1>{{ auth()->user()->wajib_ganti_sandi ? 'Buat kata sandi baru' : 'Ganti kata sandi' }}</h1>
@if(auth()->user()->wajib_ganti_sandi)<p class="sub">Ganti kata sandi awal dari admin sebelum mulai. Akun: <b>{{ auth()->user()->nama_pengguna }}</b></p>
@else<x-isian nama="lama" label="Kata sandi lama" tipe="password" lengkap="current-password" wajib />@endif
<input type="hidden" autocomplete="username" value="{{ auth()->user()->nama_pengguna }}">
<x-isian nama="sandi" label="Kata sandi baru" ket="Minimal 8 karakter" tipe="password" lengkap="new-password" wajib />
<x-isian nama="sandi_confirmation" label="Ulangi kata sandi baru" tipe="password" lengkap="new-password" wajib />
<button class="utama">Simpan</button>
</form>
@if(auth()->user()->wajib_ganti_sandi)<form method="post" action="/keluar" style="margin-top:12px">@csrf<button>Keluar</button></form>@else<p style="margin-top:16px"><a href="/profil">Kembali ke profil</a></p>@endif
@endsection
