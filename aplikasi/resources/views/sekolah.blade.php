@extends('aplikasi')
@section('judul', 'Data sekolah')
@section('isi')
<div><h1>Data sekolah</h1><p class="sub">Tampil di rapor, sampul, dan leger</p></div>
<form class="kartu" method="post" action="/sekolah" enctype="multipart/form-data">@csrf
<h2>Identitas</h2>
<div class="orang"><img src="{{ \App\Rapor\Foto::aman($s->logo) ?? '/logo.svg' }}" alt="Logo sekolah" width="84" height="84" style="object-fit:contain"><div class="rapat" style="gap:4px"><label>Logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" data-kecil="512"></label>@error('foto')<span class="salah" role="alert">{{ $message }}</span>@enderror @if($s->logo)<label class="centang"><input type="checkbox" name="hapus_logo" value="1"><span>Pakai logo bawaan aplikasi</span></label>@endif</div></div>
<div class="dua">@foreach(\App\Http\Controllers\SekolahController::IDENTITAS as $k => $l)<x-isian :nama="$k" :label="$l" :isi="$s->$k" :wajib="$k === 'nama'" />@endforeach
<x-pilih nama="kurikulum" label="Kurikulum untuk kelas baru" :opsi="\App\Rapor\SusunKelas::KURIKULUM" :isi="$s->kurikulum" /></div>
<div><button class="utama">Simpan identitas</button></div></form>

<form class="kartu" id="kepala" method="post" action="/sekolah/kepala">@csrf
<div><h2>Kepala sekolah</h2><p class="sub">Rapor memakai nama yang menjabat pada tanggal rapor itu. Kosongkan tanggal untuk kepala sekolah paling awal, dan kosongkan nama untuk menghapus baris.</p></div>
@error('kepala')<p class="galat" role="alert">{{ $message }}</p>@enderror
@foreach($kepala->concat([null]) as $i => $k)<div class="tiga"><x-isian nama="kepala[{{ $i }}][nama]" label="{{ $k ? 'Nama dan gelar' : 'Kepala sekolah baru' }}" :isi="$k?->nama" /><x-isian nama="kepala[{{ $i }}][nip]" label="NIP" :isi="$k?->nip" /><x-isian nama="kepala[{{ $i }}][mulai]" label="Mulai menjabat" tipe="date" :isi="$k?->mulai ? substr($k->mulai, 0, 10) : ''" /></div>@endforeach
<div><button class="utama">Simpan kepala sekolah</button></div></form>

<form class="kartu" id="aturan" method="post" action="/sekolah/aturan">@csrf
<div><h2>Aturan nilai</h2><p class="sub">Nilai rapor yang belum dikunci langsung dihitung ulang saat disimpan.</p></div>
<h3>Batas Kurikulum Merdeka</h3>
<div class="empat">@foreach(['sb' => 'Sangat baik mulai', 'baik' => 'Baik mulai', 'kktp' => 'Tuntas (KKTP) mulai', 'intensif' => 'Bimbingan intensif di bawah'] as $k => $l)<x-isian nama="batas[{{ $k }}]" :label="$l" tipe="number" :isi="$a->batas[$k]" min="0" max="100" wajib />@endforeach</div>
<h3>Batas Kurtilas</h3>
<div class="empat">@foreach(['a' => 'Predikat A mulai', 'bp' => 'Predikat B+ mulai', 'b' => 'Predikat B mulai', 'kkm' => 'KKM, predikat C mulai'] as $k => $l)<x-isian nama="kurtilas[{{ $k }}]" :label="$l" tipe="number" :isi="$a->kurtilas[$k]" min="0" max="100" wajib />@endforeach
<x-pilih nama="kurtilas[cara]" label="Cara mengisi nilai" :opsi="['rinci' => 'Rincian: harian, PTS, PAS', 'akhir' => 'Nilai akhir saja']" :isi="$a->kurtilas['cara']" /></div>
<h3>Yang memengaruhi nilai akhir</h3>
<p class="sub">Bobot berupa perbandingan, tidak harus berjumlah 100.</p>
@foreach(['merdeka' => 'Kurikulum Merdeka', 'pengetahuan' => 'Kurtilas, nilai pengetahuan'] as $g => $judul)
@error("bobot.$g")<p class="galat" role="alert">{{ $message }}</p>@enderror
<table class="sempit"><thead><tr><th>{{ $judul }}</th><th>Dihitung</th><th>Bobot</th></tr></thead><tbody>
@foreach(\App\Http\Controllers\SekolahController::JENIS[$g] as $j => $l)@php($x = $a->$g[$j])<tr><td>{{ $l }}</td><td><input type="checkbox" name="pakai[{{ $g }}][{{ $j }}]" value="1" aria-label="{{ $l }} dihitung" @checked(session()->hasOldInput() ? old("pakai.$g.$j") : $x['p'])></td><td><input class="angkaKecil" type="number" min="0" max="100" name="bobot[{{ $g }}][{{ $j }}]" value="{{ old("bobot.$g.$j", $x['b']) }}" aria-label="Bobot {{ $l }}" required></td></tr>@endforeach</tbody></table>@endforeach
<table class="sempit"><thead><tr><th>Kehadiran, kedua kurikulum</th><th>Dihitung</th><th>Bobot</th></tr></thead><tbody><tr><td>100 dikurangi potongan per hari</td><td><input type="checkbox" name="pakai[hadir]" value="1" aria-label="Kehadiran dihitung" @checked(session()->hasOldInput() ? old('pakai.hadir') : $a->hadir['p'])></td><td><input class="angkaKecil" type="number" min="0" max="100" name="bobot[hadir][b]" value="{{ old('bobot.hadir.b', $a->hadir['b']) }}" aria-label="Bobot kehadiran" required></td></tr></tbody></table>
<div class="empat">@foreach(['s' => 'Potongan per hari sakit', 'i' => 'Potongan per hari izin', 'a' => 'Potongan per hari alpa'] as $k => $l)<x-isian nama="potong[{{ $k }}]" :label="$l" tipe="number" :isi="$a->hadir[$k]" min="0" max="100" step="0.5" wajib />@endforeach</div>
<h3>Lain-lain</h3>
<label class="centang"><input type="checkbox" name="wali_isi" value="1" @checked(session()->hasOldInput() ? old('wali_isi') : $a->lain['wali_isi'])><span>Wali kelas boleh mengisi nilai mapel di kelasnya<small>Bila dimatikan, nilai hanya bisa diisi guru mapel.</small></span></label>
<label>Ekstrakurikuler, satu kegiatan per baris<textarea name="ekstrakurikuler" rows="5">{{ old('ekstrakurikuler', implode("\n", $a->lain['ekstrakurikuler'])) }}</textarea></label>
<div><button class="utama">Simpan aturan</button></div></form>

<form class="kartu" id="ujian" method="post" action="/sekolah/ujian">@csrf
<div><h2>Ujian sekolah</h2><p class="sub">Ujian di luar PTS dan PAS, misalnya hafalan atau praktik ibadah. Tidak dicetak di rapor. Kalau dicentang Dihitung, nilainya ikut memengaruhi nilai akhir.</p></div>
@error('ujian')<p class="galat" role="alert">{{ $message }}</p>@enderror
<div class="gulir"><table><thead><tr><th>Nama ujian</th><th>Cakupan</th><th>Diisi</th><th>Dihitung</th><th>Bobot</th><th>Hapus</th></tr></thead><tbody>
@foreach($ujian->concat([null]) as $u)@php($i = $u->id ?? 'baru')<tr><td><input name="ujian[{{ $i }}][nama]" value="{{ old("ujian.$i.nama", $u?->nama) }}" placeholder="{{ $u ? '' : 'Ujian baru' }}" aria-label="Nama ujian" maxlength="100"></td>
<td><select name="ujian[{{ $i }}][cakupan]" aria-label="Cakupan">@foreach(['mapel' => 'Per mapel', 'umum' => 'Satu nilai untuk semua mapel'] as $v => $l)<option value="{{ $v }}" @selected(old("ujian.$i.cakupan", $u?->cakupan) === $v)>{{ $l }}</option>@endforeach</select></td>
<td><select name="ujian[{{ $i }}][pengisi]" aria-label="Pengisi">@foreach(['wali' => 'Wali kelas', 'guru' => 'Guru mapel'] as $v => $l)<option value="{{ $v }}" @selected(old("ujian.$i.pengisi", $u?->pengisi) === $v)>{{ $l }}</option>@endforeach</select></td>
<td><input type="checkbox" name="ujian[{{ $i }}][dihitung]" value="1" aria-label="Dihitung" @checked($u?->dihitung)></td><td><input class="angkaKecil" type="number" min="0" max="100" name="ujian[{{ $i }}][bobot]" value="{{ old("ujian.$i.bobot", $u->bobot ?? 10) }}" aria-label="Bobot"></td><td>@if($u)<input type="checkbox" name="ujian[{{ $i }}][hapus]" value="1" aria-label="Hapus {{ $u->nama }}">@endif</td></tr>@endforeach
</tbody></table></div><div><button class="utama">Simpan ujian</button></div></form>
@endsection
