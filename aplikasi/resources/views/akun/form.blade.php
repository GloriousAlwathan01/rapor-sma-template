@extends('aplikasi')
@section('judul', $p->exists ? $p->nama : 'Tambah akun')
@section('isi')
@php($sendiri = $p->is(auth()->user()))
@php($cek = fn ($n) => session()->hasOldInput() ? (bool) old($n) : (bool) $p->$n)
<div><a class="balik" href="/akun">‹ Guru dan akun</a><h1>{{ $p->exists ? $p->nama : 'Tambah akun' }}</h1></div>
<form class="kartu" method="post" action="/akun{{ $p->exists ? "/$p->id" : '' }}">@csrf
<div class="dua"><x-isian nama="nama" label="Nama lengkap dan gelar" :isi="$p->nama" wajib /><x-isian nama="nip" label="NIP" :isi="$p->nip" /><x-isian nama="nama_pengguna" label="Nama pengguna" ket="Huruf kecil, tanpa spasi" :isi="$p->nama_pengguna" wajib /></div>
<div><label class="centang"><input type="checkbox" name="admin" value="1" @checked($cek('admin'))><span>Admin<small>Mengelola akun dan melihat semua kelas</small></span></label>
<label class="centang"><input type="checkbox" name="pemantau" value="1" @checked($cek('pemantau'))><span>Kepala sekolah<small>Melihat semua kelas tanpa mengubah</small></span></label>
<p class="sub">Hak wali kelas dan guru mapel mengikuti penugasan di kelas.</p></div>
<div class="deret"><button class="utama">{{ $p->exists ? 'Simpan' : 'Buat akun' }}</button></div></form>
@if($p->exists && ! $sendiri)<section class="kartu rapat"><h2>{{ $p->aktif ? 'Nonaktifkan akun' : 'Akun ini nonaktif' }}</h2><p class="sub">{{ $p->aktif ? 'Orangnya langsung keluar dan tidak bisa masuk lagi. Datanya tetap tersimpan.' : 'Aktifkan supaya orangnya bisa masuk lagi dengan kata sandi yang sama.' }}</p><form method="post" action="/akun/{{ $p->id }}/aktif">@csrf<input type="hidden" name="aktif" value="{{ $p->aktif ? 0 : 1 }}"><button class="{{ $p->aktif ? 'merah' : 'utama' }}" @if($p->aktif) data-tanya="Nonaktifkan akun {{ $p->nama }}?" @endif>{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan lagi' }}</button></form></section>@endif
@endsection
