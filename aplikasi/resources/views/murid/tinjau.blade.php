@extends('aplikasi')
@section('judul', 'Tinjau impor')
@section('isi')
@php($tolak = $r['tolak'])
@php($label = \App\Models\Murid::IDENTITAS + ['kelas' => 'Kelas', 'ttl' => 'Tempat, tanggal lahir', 'nisnis' => 'NIS/NISN'])
<div><h1>Periksa sebelum disimpan</h1><p class="sub">{{ $file }}, tahun ajaran {{ $tahun }}</p></div>
@if($tolak)<section class="kartu"><h2>{{ count($tolak) }} baris tidak ikut diimpor</h2><p class="sub">Perbaiki di Excel lalu unggah lagi, atau lanjutkan tanpa baris ini.</p><ul class="daftarGalat">@foreach($tolak as $x)<li>{{ $x }}</li>@endforeach</ul></section>@endif
@if($r['periksa'])<section class="kartu"><h2>{{ count($r['periksa']) }} isian perlu dilengkapi nanti</h2><p class="sub">Muridnya tetap diimpor.</p><ul class="daftarGalat">@foreach($r['periksa'] as $x)<li>{{ $x }}</li>@endforeach</ul></section>@endif
@if($r['baru'] + $r['ubah'])<form class="kartu" method="post" action="/impor/murid/simpan">@csrf<h2>{{ $r['baru'] }} murid baru, {{ $r['ubah'] }} diperbarui</h2>
@if($r['kelas'])<div class="gulir"><table class="sempit"><thead><tr><th>Kelas</th><th class="angka">Murid</th><th></th></tr></thead><tbody>@foreach($r['kelas'] as $k)<tr><td><b>{{ $k['nama'] }}</b></td><td class="angka">{{ count($k['isi']) }}</td><td><span class="lencana {{ $k['id'] ? '' : 'hijau' }}">{{ $k['id'] ? 'Sudah ada' : 'Kelas baru' }}</span></td></tr>@endforeach</tbody></table></div>@endif
<div class="dua">@if(collect($r['kelas'])->contains(fn ($k) => ! $k['id']))<x-pilih nama="kurikulum" label="Kurikulum untuk kelas baru" :opsi="\App\Rapor\SusunKelas::KURIKULUM" :isi="$kurikulum" />@endif
@if($r['tanpa'])<x-pilih nama="tanpa" :label="count($r['tanpa']).' murid tanpa keterangan kelas, masukkan ke'" :opsi="$kelas->pluck('nama', 'id')" kosong="Lewati" />@endif</div>
<p class="sub">Kolom terbaca: {{ collect($r['kolom'])->map(fn ($k) => $label[$k])->implode(', ') }}. Sel yang kosong tidak menghapus data yang sudah ada.</p>
<div class="deret"><button class="utama">Simpan {{ $r['baru'] + $r['ubah'] }} murid</button><button formaction="/impor/batal" formnovalidate>Batal</button></div></form>
@else<form class="kartu rapat" method="post" action="/impor/batal">@csrf<h2>Tidak ada murid yang bisa diimpor</h2><div><a class="tombol utama" href="/impor/murid">Unggah file lain</a></div></form>@endif
@endsection
