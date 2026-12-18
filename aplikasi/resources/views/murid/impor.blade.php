@extends('aplikasi')
@section('judul', 'Impor murid')
@section('isi')
<div><a class="balik" href="/murid">‹ Murid</a><h1>Impor murid dari Excel</h1><p class="sub">{{ $kelas ? "Untuk kelas $kelas->nama, $kelas->tahun_ajaran" : 'Satu sekolah sekaligus, kelasnya dibuat otomatis' }}</p></div>
<form class="kartu" method="post" action="/impor/murid" enctype="multipart/form-data">@csrf
@if($kelas)<input type="hidden" name="kelas" value="{{ $kelas->id }}"><input type="hidden" name="tahun" value="{{ $kelas->tahun_ajaran }}">@else<div class="dua"><label>Tahun ajaran<select name="tahun">@foreach($daftarTahun as $t)<option @selected($t === $tahun)>{{ $t }}</option>@endforeach</select></label></div>@endif
<label>File Excel (.xlsx)<input type="file" name="file" accept=".xlsx" required></label>@error('file')<span class="salah" role="alert">{{ $message }}</span>@enderror
<p class="sub">File milik sekolah bisa langsung dipakai. Kolomnya dikenali dari judulnya, misalnya Nama, NISN, dan Kelas. Daftar murid dari Dapodik juga bisa.</p>
<div class="deret"><button class="utama">Periksa file</button><a class="tombol" href="/format/murid{{ $kelas ? "/$kelas->id" : '' }}">{{ $kelas ? 'Unduh data kelas ini' : 'Unduh format kosong' }}</a></div><p class="sub">Belum ada yang disimpan sebelum Anda menyetujui hasil pemeriksaannya.</p></form>
@endsection
