@extends('aplikasi')
@section('judul', $m->exists ? $m->nama : 'Tambah murid')
@section('isi')
@php($bagian = ['Identitas' => ['nama', 'nis', 'nisn', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'status_keluarga', 'anak_ke', 'alamat', 'telepon', 'sekolah_asal', 'diterima_kelas', 'diterima_tanggal'], 'Orang tua' => ['ayah', 'ibu', 'pekerjaan_ayah', 'pekerjaan_ibu', 'alamat_ortu', 'telepon_ortu'], 'Wali, bila ada' => ['wali', 'pekerjaan_wali', 'alamat_wali', 'telepon_wali']])
<div><a class="balik" href="/murid">‹ Murid</a><h1>{{ $m->exists ? $m->nama : 'Tambah murid' }}</h1></div>
<form class="kartu" method="post" action="/murid{{ $m->exists ? "/$m->id" : '' }}" enctype="multipart/form-data">@csrf
<div class="orang"><x-wajah :p="$m" besar /><div class="rapat" style="gap:4px"><label>Foto<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-kecil="900"></label>@error('foto')<span class="salah" role="alert">{{ $message }}</span>@enderror @if($m->foto)<label class="centang"><input type="checkbox" name="hapus_foto" value="1"><span>Hapus foto</span></label>@endif</div></div>
@unless($m->exists)<div class="dua"><x-pilih nama="kelas_id" label="Kelas" :opsi="$kelas->pluck('nama', 'id')" :isi="$kelasAwal" kosong="Pilih" /></div>@endunless
@foreach($bagian as $judul => $kolom)<h2>{{ $judul }}</h2><div class="dua">@foreach($kolom as $c)@php($l = \App\Models\Murid::IDENTITAS[$c])
@if($c === 'jenis_kelamin')<x-pilih :nama="$c" label="Jenis kelamin" :opsi="['L' => 'Laki-laki', 'P' => 'Perempuan']" :isi="$m->$c" kosong="Belum diisi" />
@elseif($c === 'agama')<x-pilih :nama="$c" :label="$l" :opsi="array_combine($agama, $agama)" :isi="$m->$c" kosong="Belum diisi" />
@elseif(in_array($c, \App\Models\Murid::TANGGAL, true))<x-isian :nama="$c" :label="$l" tipe="date" :isi="$m->$c ? substr($m->$c, 0, 10) : ''" />
@else<x-isian :nama="$c" :label="$l" :isi="$m->$c" :wajib="$c === 'nama'" :ket="$c === 'nisn' ? '10 angka' : ''" />@endif
@endforeach</div>@endforeach
<div><button class="utama">Simpan</button></div></form>
@if($m->exists)<section class="kartu" id="kelas"><h2>Riwayat kelas</h2><div class="gulir"><table><thead><tr><th>Tahun ajaran</th><th>Kelas</th><th>Semester</th><th>Pindah atau keluar</th></tr></thead><tbody>
@forelse($riwayat as $a)<tr><td>{{ $a->kelas->tahun_ajaran }}</td><td><a href="/kelas/{{ $a->kelas_id }}/murid/{{ $a->id }}">{{ $a->kelas->nama }}</a></td><td>{{ $a->sampai_semester < $a->dari_semester ? 'Keluar' : ($a->dari_semester === $a->sampai_semester ? $a->dari_semester : '1 dan 2') }}</td>
<td>@if($a->sampai_semester === 2)<form class="deret" method="post" action="/murid/{{ $m->id }}/pindah/{{ $a->id }}">@csrf<select name="ke" aria-label="Tujuan" required><option value="">Pilih tujuan</option>@foreach(\App\Models\Kelas::where('tahun_ajaran', $a->kelas->tahun_ajaran)->where('tingkat', $a->kelas->tingkat)->where('kurikulum', $a->kelas->kurikulum)->where('jurusan', $a->kelas->jurusan)->whereKeyNot($a->kelas_id)->orderBy('nama')->get() as $x)<option value="{{ $x->id }}">Kelas {{ $x->nama }}</option>@endforeach<option value="keluar">Keluar dari sekolah</option></select><select name="mulai" aria-label="Mulai">@if($a->dari_semester === 1)<option value="1">mulai semester 1</option>@endif<option value="2" selected>mulai semester 2</option></select><button data-tanya="Lanjutkan perpindahan {{ $m->nama }}?">Proses</button></form>@else - @endif</td></tr>
@empty<tr><td colspan="4">Belum terdaftar di kelas mana pun. Daftarkan lewat impor Excel dengan NISN yang sama.</td></tr>@endforelse
</tbody></table></div></section>
<section class="kartu rapat"><h2>Hapus murid</h2><p class="sub">Hanya untuk data yang salah masuk dan belum punya nilai. Untuk murid yang pindah sekolah, pilih Keluar dari sekolah di atas.</p><form method="post" action="/murid/{{ $m->id }}/hapus">@csrf<button class="merah" data-tanya="Hapus {{ $m->nama }} permanen?">Hapus murid</button></form></section>@endif
@endsection
