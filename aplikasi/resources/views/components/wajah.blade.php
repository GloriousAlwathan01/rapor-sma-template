@props(['p', 'besar' => false, 'src' => null])
@php($src ??= $p instanceof \App\Models\Pengguna && \App\Rapor\Foto::aman($p->foto) ? "/foto/$p->id?v=".$p->updated_at?->timestamp : \App\Rapor\Foto::aman($p->foto))
@if($src)<img class="wajah {{ $besar ? 'besar' : '' }}" src="{{ $src }}" alt="" loading="lazy">@else<span class="wajah {{ $besar ? 'besar' : '' }}" aria-hidden="true">{{ collect(explode(' ', \Illuminate\Support\Str::before($p->nama, ',')))->filter()->take(2)->map(fn ($x) => mb_strtoupper(mb_substr($x, 0, 1)))->implode('') }}</span>@endif
