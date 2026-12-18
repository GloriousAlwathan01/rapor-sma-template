@extends('aplikasi')
@section('judul', 'Catatan perubahan')
@section('isi')
<div><h1>Catatan perubahan</h1><p class="sub">Siapa mengubah apa dan kapan. Catatan ini tidak bisa diubah lewat aplikasi.</p></div>
@php($baca = fn ($k, $v) => in_array($k, ['admin', 'pemantau', 'aktif', 'wajib_ganti_sandi'], true) ? ($v ? 'ya' : 'tidak') : ($v ?? 'kosong'))
<section class="kartu"><div class="gulir" style="margin-top:-12px"><table><thead><tr><th>Waktu</th><th>Oleh</th><th>Tindakan</th></tr></thead><tbody>
@forelse($catatan as $c)<tr><td style="white-space:nowrap">{{ $c->waktu->translatedFormat('j M Y, H.i') }}</td><td>{{ $c->nama_pengguna }}</td><td>{{ $c->tindakan }}@php($s = $c->sesudah ?? [])@if(count($s) > 6)<details><summary>{{ count($s) }} isian</summary>@endif @foreach($s as $k => $v)<small>{{ str_replace('_', ' ', $k) }}: @if(array_key_exists($k, $c->sebelum ?? [])){{ $baca($k, $c->sebelum[$k]) }} → @endif{{ $baca($k, $v) }}</small>@endforeach @if(count($s) > 6)</details>@endif</td></tr>@empty<tr><td colspan="3">Belum ada catatan.</td></tr>@endforelse
</tbody></table></div></section>
<x-halaman :d="$catatan" />
@endsection
