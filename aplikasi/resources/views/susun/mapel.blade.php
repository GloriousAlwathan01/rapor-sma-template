@extends('aplikasi')
@section('judul', "Mapel kelas $kelas->nama")
@section('isi')
<div><a class="balik" href="/susun?tahun={{ urlencode($kelas->tahun_ajaran) }}">‹ Kelas dan mapel</a><h1>Kelas {{ $kelas->nama }}</h1><p class="sub">{{ $kelas->tahun_ajaran }}, {{ \App\Rapor\SusunKelas::KURIKULUM[$kelas->kurikulum] }}{{ $kelas->jurusan ? ", $kelas->jurusan" : '' }}, wali kelas {{ $kelas->wali->nama ?? 'belum dipilih' }}</p></div>
<div class="deret"><a class="tombol" href="/kelas/{{ $kelas->id }}/ubah">Ubah kelas</a><a class="tombol" href="/murid?tahun={{ urlencode($kelas->tahun_ajaran) }}&amp;kelas={{ $kelas->id }}">Lihat murid</a>@if($kelas->kurikulum === 'merdeka' && $kelas->tingkat > 10)<a class="tombol" href="/kelas/{{ $kelas->id }}/pilihan">Mapel pilihan</a>@endif
<form method="post" action="/kelas/{{ $kelas->id }}/salin-pengajar">@csrf<button>Salin pengajar ke kelas setingkat</button></form></div>
<form class="kartu" method="post" action="/kelas/{{ $kelas->id }}/susun">@csrf<h2>Mapel dan pengajar</h2>
<div class="gulir"><table><thead><tr><th>Mata pelajaran</th><th>Kelompok</th><th>Pengajar</th><th></th></tr></thead><tbody>
@foreach($mapel as $m)<tr><td><input name="mapel[{{ $m->id }}][nama]" value="{{ old("mapel.$m->id.nama", $m->nama) }}" aria-label="Nama mapel" required @readonly($m->agama)></td>
<td><select name="mapel[{{ $m->id }}][kelompok]" aria-label="Kelompok {{ $m->nama }}">@foreach($kelompok as $v => $l)<option value="{{ $v }}" @selected($m->kelompok === $v)>{{ $l }}</option>@endforeach</select></td>
<td><select name="mapel[{{ $m->id }}][guru_id]" aria-label="Pengajar {{ $m->nama }}"><option value="">Belum ditentukan</option>@if($m->guru_id && ! isset($guru[$m->guru_id]))<option value="{{ $m->guru_id }}" selected>{{ $m->guru->nama }} (nonaktif)</option>@endif @foreach($guru as $v => $l)<option value="{{ $v }}" @selected($m->guru_id === $v)>{{ $l }}</option>@endforeach</select></td>
<td>@if($kelas->kurikulum !== 'k13')<a href="/kelas/{{ $kelas->id }}/mapel/{{ $m->id }}/tp">Atur TP</a>@endif @unless($terisi[$m->id] ?? 0)<button class="tautan merah" formaction="/kelas/{{ $kelas->id }}/hapus-mapel/{{ $m->id }}" formnovalidate data-tanya="Hapus {{ $m->nama }} dari kelas {{ $kelas->nama }}?">Hapus</button>@endunless</td></tr>@endforeach
</tbody></table></div><div><button class="utama">Simpan mapel dan pengajar</button></div></form>
<form class="kartu" method="post" action="/kelas/{{ $kelas->id }}/tambah-mapel">@csrf<h2>Tambah mapel</h2><div class="dua"><x-pilih nama="nama" label="Pilih mapel" :opsi="array_combine($tambah, $tambah)" kosong="Pilih" /><x-isian nama="lain" label="Atau tulis mapel lain" /></div><div><button>Tambah</button></div></form>
@endsection
