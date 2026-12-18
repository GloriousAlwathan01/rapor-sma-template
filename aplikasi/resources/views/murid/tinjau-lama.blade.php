@extends('aplikasi')
@section('judul', 'Tinjau Excel rapor lama')
@section('isi')
<div><h1>Periksa sebelum disimpan</h1><p class="sub">{{ $file }}</p></div>
@if($p['galat'])<p class="galat" role="alert">{{ $p['galat'] }}</p>@endif
<form class="kartu" method="post" action="/impor/lama/simpan">@csrf<h2>Kelas {{ $r['kelas'] }}, semester {{ $r['semester'] }}, {{ $r['tahun'] }}</h2>
<p>{{ count($r['murid']) }} murid dan {{ count($r['mapel']) }} mapel terbaca. {{ $p['kelas'] ? 'Kelas ini sudah ada. Isi yang sama akan diganti dengan isi file.' : 'Kelasnya akan dibuat dengan format Kurikulum 2013.' }}</p>
@if($r['wali'] && ! $p['wali'])<p class="info">Wali kelas di file, {{ $r['wali'] }}, belum terdaftar sebagai guru. Pilih wali kelasnya setelah impor.</p>@endif
@if($p['kosong'])<p class="info">Belum ada nilai untuk {{ implode(', ', $p['kosong']) }}.</p>@endif
<div class="deret">@unless($p['galat'])<button class="utama">Simpan {{ count($r['murid']) }} rapor</button>@endunless<button formaction="/impor/batal">Batal</button></div></form>
@endsection
