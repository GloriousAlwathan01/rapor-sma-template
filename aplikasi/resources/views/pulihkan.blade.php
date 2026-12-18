@extends('gerbang')
@section('judul', 'Pulihkan admin')
@section('isi')
<form method="post" action="/pulihkan">@csrf
<h1>Pulihkan akun admin</h1>
<p class="sub">Ketik kode yang Anda tulis di file <b>storage/app/pulihkan-admin.txt</b>. File itu dihapus setelah berhasil.</p>
<x-isian nama="kode" label="Kode" wajib />
<x-isian nama="nama_pengguna" label="Nama pengguna admin" wajib />
<x-isian nama="sandi" label="Kata sandi baru" ket="Minimal 8 karakter" tipe="password" lengkap="new-password" wajib />
<x-isian nama="sandi_confirmation" label="Ulangi kata sandi baru" tipe="password" lengkap="new-password" wajib />
<button class="utama">Simpan kata sandi baru</button>
</form>
@endsection
