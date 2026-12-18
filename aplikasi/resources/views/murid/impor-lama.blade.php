@extends('aplikasi')
@section('judul', 'Impor Excel rapor lama')
@section('isi')
<div><a class="balik" href="/susun">‹ Kelas dan mapel</a><h1>Impor Excel rapor lama</h1><p class="sub">Untuk Excel rapor Kurikulum 2013 yang berisi satu kelas dan satu semester</p></div>
<form class="kartu" method="post" action="/impor/lama" enctype="multipart/form-data">@csrf
<label>File Excel (.xlsx)<input type="file" name="file" accept=".xlsx" required></label>@error('file')<span class="salah" role="alert">{{ $message }}</span>@enderror
<p class="sub">Yang diambil: identitas murid, nilai pengetahuan dan keterampilan, sikap, ekstrakurikuler, kehadiran, dan catatan. Belum ada yang disimpan sebelum Anda menyetujui hasil pemeriksaannya.</p>
<div><button class="utama">Periksa file</button></div></form>
@endsection
