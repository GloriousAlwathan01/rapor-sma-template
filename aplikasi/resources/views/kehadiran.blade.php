@extends('aplikasi')
@section('judul', "Kehadiran dan ujian $kelas->nama")
@section('isi')
@php($url = fn ($x = null) => "/kelas/$kelas->id/kehadiran?semester=$semester".($x ? "&ujian=$x" : ''))
@php($umum = $ujian->where('cakupan', 'umum'))
<div class="kepala"><div><a class="balik" href="/kelas/{{ $kelas->id }}?semester={{ $semester }}">‹ Kelas {{ $kelas->nama }}</a><h1>Kehadiran dan ujian sekolah</h1><p class="sub">Kelas {{ $kelas->nama }}, semester {{ $semester }}. Ujian sekolah tidak dicetak di rapor.</p></div><x-semester :semester="$semester" /></div>
@unless($boleh)<p class="info">{{ $kelas->statusSemester($semester) === 'draf' ? 'Halaman ini hanya bisa diisi wali kelas.' : 'Rapor kelas ini sudah diajukan atau dikunci, jadi isiannya tidak bisa diubah.' }}</p>@endunless
@if($ujian->where('cakupan', 'mapel')->isNotEmpty())<nav class="deret" aria-label="Pilih isian"><a class="tombol" href="{{ $url() }}" @if(! $pilih) aria-current="page" @endif>Kehadiran{{ $umum->isNotEmpty() ? ' dan ujian umum' : '' }}</a>@foreach($ujian->where('cakupan', 'mapel') as $x)<a class="tombol" href="{{ $url($x->id) }}" @if($pilih?->id === $x->id) aria-current="page" @endif>{{ $x->nama }}</a>@endforeach</nav>@endif
<x-data-isian :kelas="$kelas" :semester="$semester" :tuntas="$lembar->first()?->tuntas() ?? 0" />
<section class="kartu"><h2>{{ $pilih ? "$pilih->nama per mapel" : 'Kehadiran'.($umum->isNotEmpty() ? ' dan ujian' : '') }}</h2>@if($pilih)<p class="sub">{{ $pilih->dihitung ? 'Nilai ini ikut dihitung di nilai rapor mapelnya.' : 'Nilai ini hanya dicatat dan tidak memengaruhi nilai rapor.' }}</p>@endif
<div class="gulir"><table class="kisi"><thead><tr><th>Nama murid</th>
@if($pilih)@foreach($mapel as $m)<th>{{ $m->nama }}</th>@endforeach @else<th>Sakit</th><th>Izin</th><th>Tanpa keterangan</th>@foreach($umum as $x)<th>{{ $x->nama }}<small>{{ $x->dihitung ? 'dihitung' : 'tidak dihitung' }}</small></th>@endforeach @endif</tr></thead><tbody>
@foreach($lembar->values() as $r => $l)@php($a = $l->anggota->id)@php($nm = $l->anggota->murid->nama)<tr><th scope="row">{{ $nm }}</th>
@if($pilih)@foreach($mapel->values() as $c => $m)<td>@if($l->mapel->contains('id', $m->id))<input class="n" inputmode="decimal" maxlength="5" autocomplete="off" data-g="0" data-r="{{ $r }}" data-c="{{ $c }}" data-a="{{ $a }}" data-m="{{ $m->id }}" data-k="ujian:{{ $pilih->id }}" value="{{ \App\Rapor\KolomNilai::tulis($l->angkaUjian($pilih->id, $m->id)) }}" aria-label="{{ $nm }}, {{ $pilih->nama }} {{ $m->nama }}" @readonly(! $boleh)>@else - @endif</td>@endforeach
@else @foreach(['sakit', 'izin', 'alpa'] as $c => $k)<td><input class="n" data-hari="1" inputmode="numeric" maxlength="3" autocomplete="off" data-g="0" data-r="{{ $r }}" data-c="{{ $c }}" data-a="{{ $a }}" data-m="0" data-k="{{ $k }}" value="{{ $l->rapor?->$k }}" aria-label="{{ $nm }}, {{ $k }}" @readonly(! $boleh)></td>@endforeach
@foreach($umum->values() as $c => $x)<td><input class="n" inputmode="decimal" maxlength="5" autocomplete="off" data-g="0" data-r="{{ $r }}" data-c="{{ $c + 3 }}" data-a="{{ $a }}" data-m="0" data-k="ujian:{{ $x->id }}" value="{{ \App\Rapor\KolomNilai::tulis($l->angkaUjian($x->id, 0)) }}" aria-label="{{ $nm }}, {{ $x->nama }}" @readonly(! $boleh)></td>@endforeach @endif</tr>@endforeach
</tbody></table></div></section>
@if($boleh)<p class="sub" id="hasilTempel" role="status">Tekan Enter atau panah untuk pindah baris. Kolom dari Excel bisa langsung ditempel. Isi 0 bila tidak pernah absen, supaya tidak dianggap belum diisi.</p>@endif
@endsection
