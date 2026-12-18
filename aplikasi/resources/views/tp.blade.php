@extends('aplikasi')
@section('judul', "Tujuan pembelajaran $mapel->nama")
@section('isi')
<div class="kepala"><div><a class="balik" href="/kelas/{{ $kelas->id }}/mapel/{{ $mapel->id }}?semester={{ $semester }}">‹ {{ $mapel->nama }}, {{ $kelas->nama }}</a><h1>Tujuan pembelajaran</h1><p class="sub">{{ $mapel->nama }}, kelas {{ $kelas->nama }}, semester {{ $semester }}</p></div>
<form class="saring" method="get">@if($mapel->agama)<label>Untuk agama<select name="agama"><option value="">Semua</option>@foreach($daftarAgama as $x)<option @selected($agama === $x)>{{ $x }}</option>@endforeach</select></label>@endif<label>Semester<select name="semester"><option value="1" @selected($semester === 1)>1 (Ganjil)</option><option value="2" @selected($semester === 2)>2 (Genap)</option></select></label></form></div>
<form class="kartu" method="post" action="/kelas/{{ $kelas->id }}/mapel/{{ $mapel->id }}/tp">@csrf<input type="hidden" name="semester" value="{{ $semester }}"><input type="hidden" name="agama" value="{{ $agama }}">
<p class="sub">Kalimat ini masuk ke deskripsi rapor setelah kata "dalam hal", jadi awali dengan kata kerja huruf kecil. Contoh: menyelesaikan masalah barisan dan deret.{{ $agama ? " Bila kosong, murid beragama $agama memakai daftar untuk Semua." : '' }}</p>
@error('tp')<p class="galat" role="alert">{{ $message }}</p>@enderror
@foreach($tp as $i => $t)<label>TP {{ $i + 1 }}<textarea name="tp[{{ $t->id }}]" rows="2" maxlength="500" @readonly(! $boleh)>{{ old("tp.$t->id", $t->isi) }}</textarea></label>@endforeach
@if($boleh)@for($i = 1; $i <= max(2, 4 - $tp->count()); $i++)<label>TP baru<textarea name="tp[b{{ $i }}]" rows="2" maxlength="500">{{ old("tp.b$i") }}</textarea></label>@endfor
@if($setingkat->isNotEmpty())<fieldset><legend>Salin juga ke kelas lain</legend><div class="kolomCentang">@foreach($setingkat as $m)<label class="centang"><input type="checkbox" name="salin[]" value="{{ $m->id }}"><span>{{ $m->kelas->nama }}</span></label>@endforeach</div></fieldset>@endif
<div><button class="utama">Simpan</button></div><p class="sub">Kosongkan kotak untuk menghapus TP.</p>
@else<p class="info">TP ini hanya bisa dilihat. Yang bisa mengubah adalah pengajarnya atau admin, selama nilai belum dikirim dan rapor belum diajukan.</p>@endif</form>
@endsection
