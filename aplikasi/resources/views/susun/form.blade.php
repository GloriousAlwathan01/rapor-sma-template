@extends('aplikasi')
@section('judul', $k->exists ? "Ubah kelas $k->nama" : 'Tambah kelas')
@section('isi')
<div><a class="balik" href="{{ $k->exists ? "/kelas/$k->id/susun" : '/susun' }}">‹ {{ $k->exists ? "Kelas $k->nama" : 'Kelas dan mapel' }}</a><h1>{{ $k->exists ? "Ubah kelas $k->nama" : 'Tambah kelas' }}</h1></div>
<form class="kartu" method="post" action="{{ $k->exists ? "/kelas/$k->id/ubah" : '/susun' }}">@csrf
<div class="dua">@unless($k->exists)<x-isian nama="tahun_ajaran" label="Tahun ajaran" :isi="$k->tahun_ajaran" ket="Contoh: 2026/2027" wajib />@endunless
<x-isian nama="nama" label="Nama kelas" :isi="$k->nama" ket="Awali dengan X, XI, atau XII. Contoh: X-1" wajib />
<x-pilih nama="wali_id" label="Wali kelas" :opsi="$guru" :isi="$k->wali_id" kosong="Belum dipilih" />
<x-pilih nama="kurikulum" label="Kurikulum" :opsi="\App\Rapor\SusunKelas::KURIKULUM" :isi="$k->kurikulum" :ket="$k->exists ? 'Nilai mapel yang sama ikut terbawa. Nilai lain tetap tersimpan.' : ''" />
<x-pilih nama="jurusan" label="Jurusan, hanya untuk Kurtilas" :opsi="['IPA' => 'IPA', 'IPS' => 'IPS']" :isi="$k->jurusan" kosong="Ikuti nama kelas" />
@foreach([1, 2] as $s)@php($st = $k->exists ? $k->status->firstWhere('semester', $s) : null)<x-isian nama="tanggal[{{ $s }}]" label="Tanggal rapor semester {{ $s }}" tipe="date" :isi="$st?->tanggal_rapor ? substr($st->tanggal_rapor, 0, 10) : ''" />@endforeach</div>
<div><button class="utama">{{ $k->exists ? 'Simpan' : 'Buat kelas' }}</button></div></form>
@if($k->exists)<section class="kartu rapat"><h2>Hapus kelas</h2><p class="sub">Hanya bisa selama kelas ini belum punya nilai. Data muridnya tetap tersimpan.</p><form method="post" action="/kelas/{{ $k->id }}/hapus">@csrf<button class="merah" data-tanya="Hapus kelas {{ $k->nama }}? Mapel dan tujuan pembelajarannya ikut terhapus.">Hapus kelas {{ $k->nama }}</button></form></section>@endif
@endsection
