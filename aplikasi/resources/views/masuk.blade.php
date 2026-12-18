@extends('gerbang')
@section('judul', 'Masuk')
@section('isi')
<form method="post" action="/masuk">@csrf
<h1>Masuk</h1>
@if(session('pesan'))<p class="pesan" role="status">{{ session('pesan') }}</p>@endif
@if(session('baru'))<p class="pesan" role="status">Pemasangan berhasil. Masuk dengan akun admin yang baru dibuat.</p>@endif
@if($errors->any())<p class="galat" role="alert">{{ $errors->first() }}</p>@endif
<label>Nama pengguna atau NIP<input name="nama_pengguna" value="{{ old('nama_pengguna') }}" autocomplete="username" autocapitalize="none" required autofocus></label>
<label>Kata sandi<input name="sandi" type="password" autocomplete="current-password" required></label>
<button class="utama">Masuk</button>
<p class="sub">Lupa kata sandi? Minta admin sekolah mengatur ulang.</p>
</form>
@endsection
