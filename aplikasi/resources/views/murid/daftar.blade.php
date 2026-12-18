@extends('aplikasi')
@section('judul', 'Murid')
@section('isi')
@php($k = $kelas->firstWhere('id', (int) $pilih))
<div class="kepala"><div><h1>Murid</h1><p class="sub">{{ $murid->total() }} murid{{ $cari !== '' ? " cocok dengan \"$cari\"" : ($k ? " di kelas $k->nama" : ($pilih === 'tanpa' ? " tanpa kelas di $tahun" : " di $tahun")) }}</p></div>
<form class="saring" method="get"><label>Tahun ajaran<select name="tahun">@foreach($daftarTahun as $t)<option @selected($t === $tahun)>{{ $t }}</option>@endforeach</select></label><label>Kelas<select name="kelas"><option value="">Semua kelas</option>@foreach($kelas as $x)<option value="{{ $x->id }}" @selected($k?->id === $x->id)>{{ $x->nama }}</option>@endforeach<option value="tanpa" @selected($pilih === 'tanpa')>Tanpa kelas</option></select></label></form></div>
<form class="saring" method="get" role="search"><input type="hidden" name="tahun" value="{{ $tahun }}"><label>Cari nama, NIS, atau NISN<input name="cari" value="{{ $cari }}"></label><button>Cari</button></form>
<div class="deret"><a class="tombol utama" href="/impor/murid?tahun={{ urlencode($tahun) }}{{ $k ? "&kelas=$k->id" : '' }}">Impor dari Excel</a><a class="tombol" href="/murid/baru?tahun={{ urlencode($tahun) }}{{ $k ? "&kelas=$k->id" : '' }}">Tambah murid</a>@if($k)<a class="tombol" href="/format/murid/{{ $k->id }}">Unduh data kelas ini</a>
<label class="tombol unggah">Unggah foto sekaligus<input type="file" accept="image/*" multiple data-foto-massal="/kelas/{{ $k->id }}/foto"></label>@endif</div>
@if($k)<p class="sub">Beri nama file foto dengan NISN, NIS, atau nama lengkap muridnya.</p><div id="hasilFoto" role="status"></div>@endif
@if($murid->isEmpty())<section class="kartu"><p>Tidak ada murid yang cocok.</p></section>@else
<section class="kartu"><div class="gulir" style="margin-top:-12px"><table><thead><tr><th>Nama</th><th>Kelas</th><th>NIS</th><th>NISN</th><th>Data</th></tr></thead><tbody>
@foreach($murid as $m)@php($kr = array_filter([! $m->nisn ? 'NISN' : '', ! $m->tanggal_lahir ? 'tanggal lahir' : '', ! $m->agama ? 'agama' : '', ! $m->ayah && ! $m->ibu && ! $m->wali ? 'orang tua' : '']))<tr><td><span class="orang"><x-wajah :p="$m" /><a href="/murid/{{ $m->id }}?tahun={{ urlencode($tahun) }}">{{ $m->nama }}</a></span></td><td>{{ $m->anggota->pluck('kelas.nama')->implode(', ') ?: '-' }}</td><td>{{ $m->nis ?: '-' }}</td><td>{{ $m->nisn ?? '-' }}</td><td><span class="lencana {{ $kr ? 'emas' : 'hijau' }}">{{ $kr ? 'Kurang '.implode(', ', $kr) : 'Lengkap' }}</span></td></tr>@endforeach
</tbody></table></div></section><x-halaman :d="$murid" />@endif
@endsection
