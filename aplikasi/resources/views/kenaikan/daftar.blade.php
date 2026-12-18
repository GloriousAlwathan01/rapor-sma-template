@extends('aplikasi')
@section('judul', 'Kenaikan kelas')
@section('isi')
<div class="kepala"><div><h1>Kenaikan kelas</h1><p class="sub">Dari {{ $tahun }} ke {{ $berikut }}. Kelas, nilai, dan rapor {{ $tahun }} tidak berubah.</p></div><x-tahun :tahun="$tahun" :daftar="$daftarTahun" /></div>
<section class="kartu"><div class="gulir" style="margin-top:-12px"><table><thead><tr><th>Kelas</th><th>Wali kelas</th><th class="angka">Murid</th><th>Terdaftar di {{ $berikut }}</th><th>Rapor semester 2</th><th></th></tr></thead><tbody>
@forelse($kelas as $k)@php($n = $k->anggota->whereIn('murid_id', $sudah->keys())->count())<tr><td><b>{{ $k->nama }}</b></td><td>{{ $k->wali->nama ?? '-' }}</td><td class="angka">{{ $k->anggota->count() }}</td><td>@if($k->tingkat === 12 && ! $n)Lulus, tidak didaftarkan lagi @else<progress max="{{ max(1, $k->anggota->count()) }}" value="{{ $n }}"></progress>{{ $n }}/{{ $k->anggota->count() }}@endif</td><td><x-status :s="$k->statusSemester(2)" /></td><td><a href="/kenaikan/{{ $k->id }}">{{ $k->tingkat === 12 ? 'Atur yang tinggal' : 'Proses' }}</a></td></tr>@empty<tr><td colspan="6">Belum ada kelas di tahun ajaran ini.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
