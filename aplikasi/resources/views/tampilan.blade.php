@extends('aplikasi')
@section('judul', 'Tampilan')
@section('isi')
<div><h1>Tampilan</h1><p class="sub">Warna tiap peran dan halaman masuk</p></div>
<form method="post" action="/tampilan" enctype="multipart/form-data" id="frTampilan">@csrf
<section class="kartu"><h2>Warna</h2><p class="sub">Pilih satu warna, dan tombol, menu, kartu, serta mode gelap menyesuaikan sendiri. Warna yang sulit dibaca digelapkan otomatis, dan tanda peringatan diganti bila mirip dengan warna pilihan.</p>
<div class="deret" id="dariLogo" data-logo="{{ \App\Rapor\Foto::aman($sekolah->logo ?? null) ?? '/logo.svg' }}" hidden><span>Dari logo:</span></div>
<div class="temaG">@foreach(\App\Rapor\Tema::PERAN as $p => $nama)<div class="temaK" data-peran="{{ $p }}"><h3>{{ $nama }}</h3>
@if($p === 'masuk')<div class="mini masuk"><div class="mMuka">{{ $t['judul'] ?: 'Rapor selesai tepat waktu' }}</div></div>@else<div class="mini {{ $p === 'admin' ? 'admin' : '' }}"><div class="mSisi"><i></i><i></i><i></i></div><div class="mIsi"><div class="mKartu">Teks dan <a>tautan</a></div><b>Simpan</b></div></div>@endif
<div class="swDeret">@foreach(\App\Rapor\Tema::SIAP as $h => $n)<button type="button" class="sw" style="--w:{{ $h }}" data-warna="{{ $h }}" aria-pressed="{{ $t['warna'][$p] === $h ? 'true' : 'false' }}" aria-label="{{ $n }}" title="{{ $n }}"></button>@endforeach</div>
<label class="pilihWarna"><input type="color" name="warna[{{ $p }}]" value="{{ $t['warna'][$p] }}">Warna lain</label></div>@endforeach</div>
<div><button type="button" class="tautan" id="warnaAwal">Kembalikan semua ke hijau bawaan</button></div></section>
<section class="kartu"><h2>Halaman masuk</h2><div class="dua">
<div class="isianFoto">@if($t['foto'])<p class="sub">Foto terpasang.</p><label class="pilihan"><input type="checkbox" name="hapus_foto" value="1">Hapus foto</label>@endif
<label>{{ $t['foto'] ? 'Ganti foto' : 'Pasang foto' }}<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-kecil="1800"></label>
<p class="sub">Misalnya foto gedung sekolah. Foto ini terlihat sebelum masuk, jadi hindari foto yang menampilkan wajah murid.</p>
<label>Bagian foto yang diutamakan<select name="posisi">@foreach(['center' => 'Tengah', 'top' => 'Atas', 'bottom' => 'Bawah', 'left' => 'Kiri', 'right' => 'Kanan'] as $v => $l)<option value="{{ $v }}" @selected($t['posisi'] === $v)>{{ $l }}</option>@endforeach</select></label></div>
<div><label>Judul<input name="judul" maxlength="60" value="{{ old('judul', $t['judul']) }}" placeholder="Rapor selesai tepat waktu"></label>
<label style="margin-top:14px">Kalimat<input name="kalimat" maxlength="120" value="{{ old('kalimat', $t['kalimat']) }}" placeholder="Nilai, catatan, dan rapor semester dalam satu tempat."></label></div></div></section>
<div><button class="utama">Simpan tampilan</button></div></form>
@endsection
@push('skrip')<script src="/tampilan.js?v={{ config('rapor.versi') }}" defer></script>@endpush
