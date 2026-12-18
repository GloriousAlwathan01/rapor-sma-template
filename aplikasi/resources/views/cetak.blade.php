@extends('aplikasi')
@section('judul', "Cetak rapor $kelas->nama")
@section('isi')
@php($s = $kelas->statusSemester($semester))
<div class="kepala"><div><a class="balik" href="/kelas/{{ $kelas->id }}?semester={{ $semester }}">‹ Kelas {{ $kelas->nama }}</a><h1>Cetak rapor</h1><p class="sub">Kelas {{ $kelas->nama }}, semester {{ $semester }}, {{ $kelas->tahun_ajaran }}</p></div><x-semester :semester="$semester" /></div>
<div class="cetakan" data-cetak="/kelas/{{ $kelas->id }}/cetak/data?semester={{ $semester }}" data-berkas="{{ $kelas->nama }} Semester {{ $semester }} {{ str_replace('/', '-', $kelas->tahun_ajaran) }}">
<form class="kartu" id="frCetak">
<fieldset><legend>Dokumen</legend>@foreach(['rapor' => 'Rapor semester', 'pelengkap' => 'Pelengkap rapor: sampul, identitas sekolah, dan identitas murid', 'leger' => 'Leger nilai kelas'] as $v => $t)<label class="pilihan"><input type="radio" name="dok" value="{{ $v }}" @checked($dok === $v)>{{ $t }}</label>@endforeach</fieldset>
<fieldset data-untuk><legend>Untuk</legend><label class="pilihan"><input type="radio" name="cakup" value="kelas" @checked(! $pilih)>Semua murid kelas {{ $kelas->nama }} ({{ $murid->count() }})</label>
<label class="pilihan"><input type="radio" name="cakup" value="satu" @checked($pilih)>Satu murid</label><select name="murid" aria-label="Murid">@foreach($murid as $a)<option value="{{ $a->id }}" @selected($a->id === $pilih)>{{ $a->murid->nama }}</option>@endforeach</select>
<label class="pilihan"><input type="radio" name="cakup" value="kosong">Template kosong, untuk ditulis tangan</label></fieldset>
<div class="dua"><label>Format<select name="format"><option value="pdf">PDF</option><option value="xlsx">Excel</option></select></label><label>Ukuran kertas<select name="kertas"><option value="a4" @selected($kertas === 'a4')>A4</option><option value="f4" @selected($kertas === 'f4')>F4 / Folio</option></select></label></div>
</form>
<aside class="kartu"><p>Status rapor <x-status :s="$s" /></p>
@if($s === 'dikunci')<p class="sub">Dicetak dari isi saat dikunci.</p>@else<p class="info awas" data-bila="rapor">Rapor belum dikunci, jadi ada tanda DRAF di setiap halaman.</p>@endif
@if($kurang->isNotEmpty())<p class="sub" data-bila="rapor">{{ $kurang->count() }} rapor belum lengkap: {{ $kurang->take(5)->implode(', ') }}{{ $kurang->count() > 5 ? ', dan lainnya' : '' }}.</p>@endif
@if($kurangData->isNotEmpty())<p class="sub" data-bila="pelengkap">{{ $kurangData->count() }} murid belum lengkap NISN, tanggal lahir, atau nama ayahnya: {{ $kurangData->take(5)->implode(', ') }}{{ $kurangData->count() > 5 ? ', dan lainnya' : '' }}.</p>@endif
<button type="button" class="utama" id="unduhCetak" @disabled($murid->isEmpty())>Unduh</button><p class="sub" id="hasilCetak" role="status"></p><noscript><p class="galat">Berkas rapor dibuat di browser, jadi JavaScript harus aktif.</p></noscript></aside>
</div>
@endsection
@push('skrip')<script src="/pustaka/jspdf.umd.min.js" defer></script><script src="/pustaka/jspdf.plugin.autotable.min.js" defer></script><script src="/pustaka/exceljs.min.js" defer></script><script src="/cetak.js?v={{ config('rapor.versi') }}" defer></script>@endpush
