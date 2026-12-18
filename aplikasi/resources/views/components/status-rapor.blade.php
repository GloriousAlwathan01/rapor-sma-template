@props(['kelas', 'semester', 'lembar'])
@php($st = $kelas->status->firstWhere('semester', $semester))@php($s = $st->status ?? 'draf')@php($p = auth()->user())
@php($kurang = $lembar->filter(fn ($l) => $l->kurang())->count())
<section class="kartu statusRapor"><div class="kepala"><div><h2>Status rapor semester {{ $semester }} <x-status :s="$s" /></h2>
<p class="sub">@switch($s)
@case('diajukan')Diajukan {{ $st->diajukanOleh->nama ?? 'wali kelas' }}{{ $st->diajukan_pada ? ', '.$st->diajukan_pada->translatedFormat('j F Y, H.i') : '' }}. Isian tidak bisa diubah. Admin memeriksa, lalu mengunci atau mengembalikannya.@break
@case('dikunci')Dikunci {{ $st->dikunciOleh->nama ?? 'admin' }}{{ $st->dikunci_pada ? ', '.$st->dikunci_pada->translatedFormat('j F Y, H.i') : '' }}. Rapor dicetak dari isi saat dikunci, jadi perubahan data sesudahnya tidak ikut tercetak.@break
@default Wali kelas melengkapi dan memeriksa, lalu mengajukan ke admin untuk dikunci. Selama belum dikunci, hasil cetak bertanda DRAF.
@endswitch</p></div>
<div class="deret">
@can('ajukan', [$kelas, $semester])<form method="post" action="/kelas/{{ $kelas->id }}/ajukan" data-tunggu="kirim">@csrf<input type="hidden" name="semester" value="{{ $semester }}"><button class="utama" data-tanya="{{ $kurang ? "$kurang dari {$lembar->count()} rapor belum lengkap. " : 'Semua rapor lengkap. ' }}Setelah diajukan, isian tidak bisa diubah sampai dikembalikan admin. Ajukan sekarang?">Ajukan ke admin</button></form>@endcan
@can('batalAjukan', [$kelas, $semester])<form method="post" action="/kelas/{{ $kelas->id }}/batal-ajukan">@csrf<input type="hidden" name="semester" value="{{ $semester }}"><button>Batalkan pengajuan</button></form>@endcan
@can('periksa', [$kelas, $semester])<form method="post" action="/kelas/{{ $kelas->id }}/kunci">@csrf<input type="hidden" name="semester" value="{{ $semester }}"><button class="utama" data-tanya="Kunci rapor kelas {{ $kelas->nama }} semester {{ $semester }}? Nilai dan catatan tidak bisa diubah lagi, dan rapor dicetak tanpa tanda draf.">Kunci rapor</button></form>@endcan
<a class="tombol" href="/kelas/{{ $kelas->id }}/cetak?semester={{ $semester }}">Cetak rapor</a><a class="tombol" href="/kelas/{{ $kelas->id }}/leger?semester={{ $semester }}">Leger nilai</a></div></div>
@if($s === 'draf' && ($st->alasan_kembali ?? '') !== '')<p class="info awas"><b>Dikembalikan admin:</b> {{ $st->alasan_kembali }}</p>@endif
@foreach(['periksa' => ['kembalikan', 'Kembalikan ke wali kelas', 'Contoh: nilai Fisika belum lengkap'], 'bukaKunci' => ['buka-kunci', 'Buka kunci', 'Contoh: ada nilai Matematika yang salah ketik']] as $hak => [$alamat, $judul, $contoh])
@can($hak, [$kelas, $semester])<details @if($errors->has('alasan')) open @endif><summary>{{ $judul }}</summary><form method="post" action="/kelas/{{ $kelas->id }}/{{ $alamat }}" class="rapat">@csrf<input type="hidden" name="semester" value="{{ $semester }}">
<label>Alasan<textarea name="alasan" rows="2" maxlength="500" required placeholder="{{ $contoh }}">{{ old('alasan') }}</textarea></label>@error('alasan')<span class="salah" role="alert">{{ $message }}</span>@enderror
<p class="sub">Alasannya dicatat dan ditampilkan ke wali kelas.</p><div><button>{{ $judul }}</button></div></form></details>@endcan
@endforeach
</section>
