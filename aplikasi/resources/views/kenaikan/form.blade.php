@extends('aplikasi')
@section('judul', "Kenaikan kelas $kelas->nama")
@section('isi')
@php($akhir = $kelas->tingkat === 12)
<div><a class="balik" href="/kenaikan?tahun={{ urlencode($kelas->tahun_ajaran) }}">‹ Kenaikan kelas</a><h1>Kelas {{ $kelas->nama }} ke {{ $berikut }}</h1></div>
@if($kelas->statusSemester(2) !== 'dikunci')<p class="info">Rapor semester 2 kelas ini belum dikunci. Kenaikan tetap bisa diproses, tapi pastikan dulu hasil rapat kenaikan sudah final.</p>@endif
<form class="kartu" method="post" action="/kenaikan/{{ $kelas->id }}">@csrf
<div class="dua">@unless($akhir)<x-isian nama="kelas_naik" label="Yang naik masuk kelas" :isi="$naik" ket="Dibuat otomatis bila belum ada, dengan mapel dan pengajar kelas setingkat tahun ini" />@endunless<x-isian nama="kelas_tinggal" label="Yang tinggal masuk kelas" :isi="$kelas->nama" ket="Hanya dipakai bila ada yang tinggal" /></div>
<div class="gulir"><table><thead><tr><th>Nama</th><th>Keputusan</th></tr></thead><tbody>
@foreach($anggota as $a)<tr><td>{{ $a->murid->nama }}</td><td>@if($x = $sudah[$a->murid_id] ?? null)<span class="lencana hijau">Sudah di {{ $x }}</span>@else<select name="putusan[{{ $a->id }}]" aria-label="Keputusan {{ $a->murid->nama }}">@foreach($akhir ? ['naik' => 'Lulus', 'tinggal' => 'Tinggal di kelas XII'] : ['naik' => 'Naik', 'tinggal' => 'Tinggal', 'lewat' => 'Pindah atau keluar'] as $v => $l)<option value="{{ $v }}" @selected(old("putusan.$a->id", $awal($a)) === $v)>{{ $l }}</option>@endforeach</select>@endif</td></tr>@endforeach
</tbody></table></div><div><button class="utama" data-tanya="Daftarkan murid {{ $kelas->nama }} ke tahun ajaran {{ $berikut }}?">Proses kenaikan</button></div></form>
@endsection
