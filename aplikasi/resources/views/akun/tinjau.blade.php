@extends('aplikasi')
@section('judul', 'Tinjau impor guru')
@section('isi')
<div><h1>Periksa {{ count($isi) }} guru</h1><p class="sub">Akun dan kata sandi awal dibuat untuk setiap guru.{{ $sudah ? " $sudah guru sudah terdaftar dan dilewati." : '' }}</p></div>
@if($galat)<section class="kartu"><h2>Perlu dilengkapi nanti</h2><ul class="daftarGalat">@foreach($galat as $x)<li>{{ $x }}</li>@endforeach</ul></section>@endif
<form class="kartu" method="post" action="/impor/guru/simpan">@csrf<div class="gulir" style="margin-top:-12px"><table><thead><tr><th>Nama</th><th>NIP</th><th>Wali kelas</th></tr></thead><tbody>
@foreach($isi as $g)@php($k = $g['wali'] !== '' ? ($kelas[\App\Rapor\NamaKelas::kunci($g['wali'])] ?? null) : null)<tr><td>{{ $g['nama'] }}</td><td>{{ $g['nip'] ?: '-' }}</td><td>@if($g['wali'] === '')-@elseif(! $k)<span class="lencana emas">{{ $g['wali'] }} belum ada</span>@elseif($k->wali_id)<span class="lencana emas">{{ $k->nama }} sudah punya wali</span>@else{{ $k->nama }}@endif</td></tr>@endforeach
</tbody></table></div><div class="deret"><button class="utama">Buat {{ count($isi) }} akun</button><button formaction="/impor/batal">Batal</button></div></form>
@endsection
