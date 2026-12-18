@extends('aplikasi')
@section('judul', 'Kelas dan mapel')
@section('isi')
<div class="kepala"><div><h1>Kelas dan mapel</h1><p class="sub">Tahun ajaran {{ $tahun }}</p></div><x-tahun :tahun="$tahun" :daftar="$daftarTahun" /></div>
<div class="deret"><a class="tombol utama" href="/impor/murid?tahun={{ urlencode($tahun) }}">Impor murid dari Excel</a><a class="tombol" href="/susun/baru?tahun={{ urlencode($tahun) }}">Tambah kelas</a><a class="tombol" href="/impor/lama">Impor Excel rapor lama</a></div>
@if($kelas->isEmpty())<section class="kartu rapat"><h2>Belum ada kelas di {{ $tahun }}</h2><p class="sub">Cara tercepat: impor daftar murid satu sekolah dari Excel. Kelasnya dibuat otomatis, lengkap dengan mapelnya.</p></section>
@else<section class="kartu"><div class="gulir" style="margin-top:-12px"><table><thead><tr><th>Kelas</th><th>Kurikulum</th><th>Wali kelas</th><th class="angka">Murid</th><th>Pengajar</th><th></th></tr></thead><tbody>
@foreach($kelas as $k)<tr><td><a href="/kelas/{{ $k->id }}/susun">{{ $k->nama }}</a></td><td>{{ $k->kurikulum === 'k13' ? "Kurtilas $k->jurusan" : 'Merdeka' }}</td><td>{{ $k->wali->nama ?? '' }}@unless($k->wali)<span class="lencana emas">Belum dipilih</span>@endunless</td><td class="angka">{{ $k->anggota_count }}</td><td>@if($n = $kosong[$k->id] ?? 0)<span class="lencana emas">{{ $n }} mapel belum ada</span>@else<span class="lencana hijau">Lengkap</span>@endif</td><td><a href="/kelas/{{ $k->id }}/ubah">Ubah</a></td></tr>@endforeach
</tbody></table></div></section>@endif
@endsection
