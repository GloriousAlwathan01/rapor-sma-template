@extends('aplikasi')
@section('judul', "Mapel pilihan $kelas->nama")
@section('isi')
<div class="kepala"><div><a class="balik" href="/kelas/{{ $kelas->id }}?semester={{ $semester }}">‹ Kelas {{ $kelas->nama }}</a><h1>Mapel pilihan</h1><p class="sub">Kelas {{ $kelas->nama }}, semester {{ $semester }}. Centang mapel yang diambil tiap murid.</p></div><x-semester :semester="$semester" /></div>
@error('pilih')<p class="galat" role="alert">{{ $message }}</p>@enderror
@if($mapel->isEmpty())<section class="kartu"><p>Kelas ini tidak punya mapel pilihan.</p></section>
@else<form class="kartu" method="post" action="/kelas/{{ $kelas->id }}/pilihan">@csrf<input type="hidden" name="semester" value="{{ $semester }}">
@unless($boleh)<p class="info">Hanya bisa dilihat. Yang bisa mengubah adalah wali kelas atau admin, selama rapor belum diajukan.</p>@endunless
<div class="gulir" style="margin-top:-12px"><table class="petak"><thead><tr><th>Nama</th>@foreach($mapel as $m)<th>{{ $m->nama }}</th>@endforeach<th class="angka">Jumlah</th></tr></thead><tbody>
@foreach($anggota as $a)@php($p = $pilih[$a->id] ?? collect())<tr><th scope="row">{{ $a->murid->nama }}</th>@foreach($mapel as $m)<td><input type="checkbox" name="pilih[{{ $a->id }}][]" value="{{ $m->id }}" aria-label="{{ $a->murid->nama }}, {{ $m->nama }}" @checked($p->contains($m->id)) @disabled(! $boleh)></td>@endforeach<td class="angka" data-jumlah>{{ $p->intersect($mapel->pluck('id'))->count() }}</td></tr>@endforeach
</tbody></table></div>@if($boleh)<div><button class="utama">Simpan pilihan</button></div>@endif</form>@endif
@endsection
