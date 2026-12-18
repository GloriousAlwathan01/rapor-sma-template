@extends('aplikasi')
@section('judul', 'Dashboard')
@section('isi')
<div class="kepala"><div><h1>Dashboard</h1><p class="sub">{{ $tahun ? "Tahun ajaran $tahun" : 'Belum ada kelas' }}</p></div><x-semester :semester="$semester" :tahun="$tahun" :daftar="$daftarTahun" /></div>
@if(auth()->user()->admin && config('rapor.paket') === 'windows')@php($alamat = \App\Rapor\AlamatJaringan::daftar((int) request()->getPort()))
<section class="kartu"><h2>Alamat untuk guru lain</h2>@if($alamat)<p class="sub">Guru membuka alamat ini di browser laptop atau HP yang tersambung ke WiFi sekolah. Komputer ini harus tetap menyala.</p><div class="deret">@foreach($alamat as $a)<b class="alamat">{{ $a }}</b><button type="button" class="kecil" data-salin="{{ $a }}">Salin</button>@endforeach</div>@if(count($alamat) > 1)<p class="sub">Bila ada lebih dari satu, pakai yang depannya sama dengan alamat WiFi sekolah, biasanya 192.168.</p>@endif @else<p class="sub">Komputer ini belum tersambung ke jaringan. Sambungkan ke WiFi atau kabel jaringan sekolah, lalu muat ulang halaman ini.</p>@endif</section>@endif
@php($tunggu = auth()->user()->admin ? $kelas->filter(fn ($k) => $k->statusSemester($semester) === 'diajukan') : collect())
@if($tunggu->isNotEmpty())<section class="kartu"><h2>Rapor menunggu dikunci</h2><p class="sub">Sudah diajukan wali kelas. Periksa, lalu kunci atau kembalikan.</p><div class="deret">@foreach($tunggu as $k)<a class="tombol" href="/kelas/{{ $k->id }}?semester={{ $semester }}">Kelas {{ $k->nama }}</a>@endforeach</div></section>@endif
@if($ajar->isNotEmpty())
<section class="kartu"><h2>Mapel yang Anda ajar</h2><div class="gulir"><table><thead><tr><th>Mapel</th><th>Kelas</th><th>Terisi</th><th class="angka">Rata-rata</th><th>Status</th></tr></thead><tbody>
@foreach($ajar as $m)@php($i = $isi[$m->id])<tr><td><a href="/kelas/{{ $m->kelas_id }}/mapel/{{ $m->id }}?semester={{ $semester }}">{{ $m->nama }}</a></td><td>{{ $kelas->firstWhere('id', $m->kelas_id)->nama }}</td><td><progress max="{{ max(1, $i['target']) }}" value="{{ $i['terisi'] }}"></progress>{{ $i['terisi'] }}/{{ $i['target'] }}</td><td class="angka">{{ $i['rata'] === null ? '-' : number_format($i['rata'], 1, ',', '.') }}</td><td><span class="lencana {{ $i['dikirim'] ? 'hijau' : '' }}">{{ $i['dikirim'] ? 'Dikirim' : 'Belum dikirim' }}</span></td></tr>@endforeach
</tbody></table></div></section>
@endif
@php($penuh = $kelas->filter(fn ($k) => auth()->user()->can('lihatSemua', $k)))
@if($penuh->isNotEmpty())
<section class="kartu"><h2>{{ auth()->user()->melihatSemua() ? 'Semua kelas' : 'Kelas yang Anda walikan' }}</h2><div class="gulir"><table><thead><tr><th>Kelas</th><th>Wali kelas</th><th class="angka">Murid</th><th>Nilai terisi</th><th>Mapel dikirim</th><th>Status rapor</th></tr></thead><tbody>
@foreach($penuh as $k)@php($mk = $mapel->get($k->id, collect()))@php($t = $mk->sum(fn ($m) => $isi[$m->id]['target']))@php($n = $mk->sum(fn ($m) => $isi[$m->id]['terisi']))
<tr><td><a href="/kelas/{{ $k->id }}?semester={{ $semester }}">{{ $k->nama }}</a></td><td>{{ $k->wali->nama ?? 'Belum diatur' }}</td><td class="angka">{{ $k->anggota_count }}</td><td><progress max="{{ max(1, $t) }}" value="{{ $n }}"></progress>{{ $t ? floor($n / $t * 100) : 0 }}%</td><td>{{ $mk->filter(fn ($m) => $isi[$m->id]['dikirim'])->count() }}/{{ $mk->count() }}</td><td><x-status :s="$k->statusSemester($semester)" /></td></tr>@endforeach
</tbody></table></div></section>
@endif
@if($kelas->isEmpty())<section class="kartu"><h2>{{ auth()->user()->admin ? 'Belum ada kelas' : 'Belum ada kelas untuk Anda' }}</h2><p class="sub">{{ auth()->user()->admin ? 'Mulai dari impor daftar murid satu sekolah. Kelasnya dibuat otomatis.' : 'Admin sekolah belum menugaskan Anda sebagai wali kelas atau guru mapel.' }}</p>@if(auth()->user()->admin)<p style="margin-top:14px"><a class="tombol utama" href="/impor/murid">Impor murid dari Excel</a></p>@endif</section>@endif
@endsection
