@extends('tata')
@section('judul', 'Pasang aplikasi rapor')
@php($f = function (string $n, string $l, string $ket = '', string $tipe = 'text', string $isi = '', string $lain = '') use ($errors) {
    $s = $errors->first($n); $rahasia = $tipe === 'password' || $n === 'kode';
    return new \Illuminate\Support\HtmlString('<label>'.e($l).'<input name="'.$n.'" type="'.$tipe.'" value="'.e($rahasia ? '' : old($n, $isi)).'" '.$lain.($s ? ' aria-invalid="true"' : '').'>'.($ket ? '<small>'.e($ket).'</small>' : '').($s ? '<span class="salah" role="alert">'.e($s).'</span>' : '').'</label>');
})
@section('isi')
<h1>Pasang aplikasi rapor</h1>
<p class="sub">{{ $windows ? 'Isi nama sekolah dan akun admin. Database sudah disiapkan oleh pemasang.' : 'Siapkan satu database MySQL atau MariaDB yang masih kosong dari panel hosting. Pemasangan selesai dalam satu halaman ini.' }}</p>
@if($errors->any())<p class="galat" role="alert">Ada isian yang perlu diperbaiki. Kata sandi dan kode perlu diketik lagi.</p>@endif
<section class="kartu"><h2>Syarat server</h2><ul>@foreach($syarat as $s)<li class="{{ $s['lolos'] ? 'ya' : 'tidak' }}">{{ $s['nama'] }}@unless($s['lolos'])<small>{{ $s['saran'] }}</small>@endunless</li>@endforeach</ul></section>
<form method="post" action="/pasang" autocomplete="off">@csrf
@unless($tanpaKode)<section class="kartu"><h2>Kode pemasangan</h2><p class="sub">@if($windows)Buka halaman ini dari komputer tempat aplikasi dipasang supaya tidak perlu kode, atau salin isi file <code>data\storage\app\kode-pasang.txt</code> di folder pemasangan.@else Buka file <code>storage/app/kode-pasang.txt</code> lewat pengelola file hosting, lalu salin isinya. Ini memastikan hanya pemilik server yang bisa memasang.@endif</p>{{ $f('kode', 'Kode', lain: 'required') }}</section>@endunless
@unless($windows)<section class="kartu"><h2>Database</h2><p class="sub">Lihat di panel hosting, bagian MySQL Databases.</p><div class="dua">{{ $f('db_host', 'Server', 'Biasanya localhost atau 127.0.0.1', isi: 'localhost', lain: 'required') }}{{ $f('db_port', 'Port', isi: '3306', lain: 'required inputmode="numeric"') }}{{ $f('db_nama', 'Nama database', lain: 'required') }}{{ $f('db_pengguna', 'Pengguna database', lain: 'required') }}{{ $f('db_sandi', 'Kata sandi database', tipe: 'password') }}</div></section>@endunless
<section class="kartu"><h2>Sekolah</h2><div class="dua">{{ $f('sekolah', 'Nama sekolah', lain: 'required') }}<label>Kurikulum<select name="kurikulum"><option value="merdeka">Kurikulum Merdeka</option><option value="k13" @selected(old('kurikulum') === 'k13')>Kurikulum 2013 (Kurtilas)</option></select><small>Bisa diubah per kelas nanti</small></label></div></section>
<section class="kartu"><h2>Akun admin</h2><div class="dua">{{ $f('nama', 'Nama lengkap', lain: 'required') }}{{ $f('nama_pengguna', 'Nama pengguna', 'Huruf kecil, tanpa spasi', lain: 'required autocapitalize="none"') }}{{ $f('sandi', 'Kata sandi', 'Minimal 10 karakter', 'password', lain: 'required autocomplete="new-password"') }}{{ $f('sandi_confirmation', 'Ulangi kata sandi', tipe: 'password', lain: 'required autocomplete="new-password"') }}</div></section>
<button>Pasang sekarang</button>
</form>
@endsection
