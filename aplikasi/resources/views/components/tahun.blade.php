@props(['tahun', 'daftar'])
<form class="saring" method="get"><label>Tahun ajaran<select name="tahun">@foreach($daftar as $t)<option @selected($t === $tahun)>{{ $t }}</option>@endforeach</select></label><noscript><button>Tampilkan</button></noscript></form>
