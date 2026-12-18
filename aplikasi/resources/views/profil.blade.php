@extends('aplikasi')
@section('judul', 'Profil saya')
@section('isi')
@php($p = auth()->user())
<h1>Profil saya</h1>
<form class="kartu" method="post" action="/profil" enctype="multipart/form-data">@csrf
<div class="orang"><x-wajah :p="$p" besar /><div class="rapat" style="gap:4px"><label>Foto<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-kecil="900"></label>@error('foto')<span class="salah" role="alert">{{ $message }}</span>@enderror
@if($p->foto)<label class="centang"><input type="checkbox" name="hapus_foto" value="1"><span>Hapus foto</span></label>@endif</div></div>
<div class="dua"><x-isian nama="nama" label="Nama lengkap dan gelar" :isi="$p->nama" wajib /><x-isian nama="nip" label="NIP" :isi="$p->nip" /></div>
<p class="sub">Nama pengguna: <b>{{ $p->nama_pengguna }}</b>. Perubahan nama pengguna dilakukan admin.</p>
<div class="deret"><button class="utama">Simpan</button><a class="tombol" href="/ganti-sandi">Ganti kata sandi</a></div></form>
@endsection
