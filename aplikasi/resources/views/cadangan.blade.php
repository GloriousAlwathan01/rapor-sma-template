@extends('aplikasi')
@section('judul', 'Cadangan')
@section('isi')
<div><h1>Cadangan</h1><p class="sub">Salinan seluruh data: sekolah, akun, kelas, murid, nilai, dan rapor</p></div>
<section class="kartu"><h2>Cadangan tersimpan</h2>
<p class="sub">{{ config('rapor.paket') === 'windows' ? 'Dibuat otomatis setiap hari pukul 13.00 selama komputer ini menyala.' : 'Dibuat otomatis setiap hari bila hosting menjalankan "php artisan schedule:run" lewat cron.' }} Yang disimpan {{ config('rapor.simpan_cadangan') }} terakhir. Unduh secara berkala dan simpan di flashdisk atau tempat lain, supaya data tetap ada bila komputer rusak.</p>
<form method="post" action="/cadangan" data-tunggu="kirim">@csrf<button class="utama">Buat cadangan sekarang</button></form>
@if($daftar)<div class="gulir"><table><thead><tr><th>Berkas</th><th class="angka">Ukuran</th><th></th></tr></thead><tbody>@foreach($daftar as $c)<tr><td>{{ $c['nama'] }}</td><td class="angka">{{ number_format($c['ukuran'] / 1048576, 1, ',', '.') }} MB</td><td><a href="/cadangan/{{ rawurlencode($c['nama']) }}">Unduh</a></td></tr>@endforeach</tbody></table></div>@else<p class="sub">Belum ada cadangan.</p>@endif
</section>
<form class="kartu" method="post" action="/cadangan/pulihkan" enctype="multipart/form-data">@csrf<h2>Pulihkan dari cadangan</h2>
<p class="sub">Dipakai saat pindah dari komputer sekolah ke hosting atau sebaliknya, atau saat data rusak. <b>Seluruh data sekarang diganti</b> dengan isi cadangan, termasuk akun. Isi sekarang dicadangkan dulu secara otomatis.</p>
<label>Berkas cadangan (.jsonl.gz)<input type="file" name="file" accept=".gz" required></label>@error('file')<span class="salah" role="alert">{{ $message }}</span>@enderror
<label>Ketik GANTI SEMUA DATA<input name="yakin" autocomplete="off" required></label>@error('yakin')<span class="salah" role="alert">{{ $message }}</span>@enderror
<div><button>Pulihkan</button></div></form>
@endsection
