@props(['d'])
@if($d->hasPages())<nav class="halaman" aria-label="Halaman">@if($d->previousPageUrl())<a class="tombol" href="{{ $d->previousPageUrl() }}">Sebelumnya</a>@endif<span>Halaman {{ $d->currentPage() }} dari {{ $d->lastPage() }}</span>@if($d->nextPageUrl())<a class="tombol" href="{{ $d->nextPageUrl() }}">Berikutnya</a>@endif</nav>@endif
