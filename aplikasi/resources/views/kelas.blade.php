@extends('aplikasi')
@section('judul', "Kelas $kelas->nama")
@section('isi')
<div class="kepala"><div><a class="balik" href="/?semester={{ $semester }}&amp;tahun={{ urlencode($kelas->tahun_ajaran) }}">‹ Dashboard</a><h1>Kelas {{ $kelas->nama }} <x-status :s="$kelas->statusSemester($semester)" /></h1><p class="sub">{{ $kelas->tahun_ajaran }}, wali kelas {{ $kelas->wali->nama ?? 'belum diatur' }}, {{ $kelas->anggota_count }} murid</p></div><x-semester :semester="$semester" /></div>
@if($penuh)<x-status-rapor :kelas="$kelas" :semester="$semester" :lembar="$lembar" />@endif
<section class="kartu"><h2>{{ $penuh ? 'Mapel' : 'Mapel yang Anda ajar' }}</h2><div class="gulir"><table><thead><tr><th>Mapel</th><th>Pengajar</th><th>Terisi</th><th class="angka">Rata-rata</th><th>Status</th></tr></thead><tbody>
@foreach($mapel as $m)@php($i = $isi[$m->id])<tr><td><a href="/kelas/{{ $kelas->id }}/mapel/{{ $m->id }}?semester={{ $semester }}">{{ $m->nama }}</a></td><td>{{ $m->guru->nama ?? 'Belum diatur' }}</td><td><progress max="{{ max(1, $i['target']) }}" value="{{ $i['terisi'] }}"></progress>{{ $i['terisi'] }}/{{ $i['target'] }}</td><td class="angka">{{ $i['rata'] === null ? '-' : number_format($i['rata'], 1, ',', '.') }}</td><td><span class="lencana {{ $i['dikirim'] ? 'hijau' : '' }}">{{ $i['dikirim'] ? 'Dikirim' : 'Belum dikirim' }}</span></td></tr>@endforeach
</tbody></table></div></section>
@if($penuh)@php($bolehWali = auth()->user()->can('isiRapor', [$kelas, $semester]))
<div class="deret"><a class="tombol" href="/kelas/{{ $kelas->id }}/kehadiran?semester={{ $semester }}">Kehadiran dan ujian sekolah</a>@if($kelas->tingkat > 10 && $kelas->kurikulum === 'merdeka')<a class="tombol" href="/kelas/{{ $kelas->id }}/pilihan?semester={{ $semester }}">Mapel pilihan murid</a>@endif</div>
@if($kelas->kurikulum === 'merdeka' && $bolehWali)<form class="kartu" method="post" action="/kelas/{{ $kelas->id }}/tema">@csrf<input type="hidden" name="semester" value="{{ $semester }}"><h2>Tema kokurikuler kelas</h2><div class="deret"><input name="tema" maxlength="200" style="max-width:420px" value="{{ $kelas->status->firstWhere('semester', $semester)?->tema_kokurikuler }}" aria-label="Tema kokurikuler" placeholder="Contoh: kearifan lokal"><button>Simpan tema</button></div></form>@endif
@php($siap = $lembar->filter(fn ($l) => ! $l->kurang())->count())
<section class="kartu"><h2>Murid</h2><p class="sub">{{ $siap }} dari {{ $lembar->count() }} rapor lengkap</p><div class="gulir"><table><thead><tr><th>Nama</th><th>Nilai</th><th>Yang masih kurang</th></tr></thead><tbody>
@foreach($lembar as $l)@php($k = $l->kurang())<tr><td><span class="orang"><x-wajah :p="$l->anggota->murid" /><a href="/kelas/{{ $kelas->id }}/murid/{{ $l->anggota->id }}?semester={{ $semester }}">{{ $l->anggota->murid->nama }}</a></span></td><td><progress max="{{ max(1, $l->mapel->count()) }}" value="{{ $l->terisi() }}"></progress>{{ $l->terisi() }}/{{ $l->mapel->count() }}</td><td><span class="lencana {{ $k ? 'emas' : 'hijau' }}" style="white-space:normal">{{ $k ? ucfirst(implode(', ', $k)) : 'Lengkap' }}</span></td></tr>@endforeach
</tbody></table></div></section>@endif
@endsection
