@extends('aplikasi')
@section('judul', "Leger nilai $kelas->nama")
@section('isi')
<div class="kepala"><div><a class="balik" href="/kelas/{{ $kelas->id }}?semester={{ $semester }}">‹ Kelas {{ $kelas->nama }}</a><h1>Leger nilai <x-status :s="$kelas->statusSemester($semester)" /></h1><p class="sub">Kelas {{ $kelas->nama }}, semester {{ $semester }}, {{ $kelas->tahun_ajaran }}. Nilai di bawah {{ $leger['namaKkm'] }} {{ $leger['kktp'] }} berwarna merah.{{ $beku ? ' Isi saat rapor dikunci.' : '' }}</p></div><x-semester :semester="$semester" /></div>
<div class="deret"><a class="tombol" href="/kelas/{{ $kelas->id }}/cetak?semester={{ $semester }}&amp;dok=leger">Unduh PDF atau Excel</a></div>
@php($tulis = fn ($v) => $v === '-' ? '-' : \App\Rapor\KolomNilai::tulis($v))
@foreach($leger['aspek'] as [$asp, $judul])
<section class="kartu"><h2>{{ $judul ?: 'Nilai akhir' }}</h2><div class="gulir"><table class="kisi leger"><thead><tr><th>Nama murid</th>@foreach($leger['mapel'] as $m)<th title="{{ $m }}">{{ \App\Rapor\Singkat::mapel($m) }}</th>@endforeach<th>Rata-rata</th><th>S</th><th>I</th><th>A</th></tr></thead><tbody>
@foreach($leger['murid'] as $x)@php($ada = array_filter($x['nilai'][$asp], fn ($v) => is_numeric($v)))<tr><th scope="row">{{ $x['nama'] }}</th>@foreach($x['nilai'][$asp] as $v)<td class="{{ is_numeric($v) && $v < $leger['kktp'] ? 'merah' : '' }}">{{ $tulis($v) }}</td>@endforeach<td><b>{{ $ada ? number_format(array_sum($ada) / count($ada), 1, ',', '.') : '' }}</b></td>@foreach($x['absen'] as $a)<td>{{ $a }}</td>@endforeach</tr>@endforeach
</tbody></table></div></section>
@endforeach
@if(! $leger['murid'])<section class="kartu"><h2>Belum ada murid</h2></section>@endif
@endsection
