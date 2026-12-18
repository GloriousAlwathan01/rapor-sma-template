@props(['semester', 'tahun' => null, 'daftar' => []])
<form class="saring" method="get">@if(count($daftar) > 1)<label>Tahun ajaran<select name="tahun">@foreach($daftar as $t)<option @selected($t === $tahun)>{{ $t }}</option>@endforeach</select></label>@endif
<label>Semester<select name="semester"><option value="1" @selected($semester === 1)>1 (Ganjil)</option><option value="2" @selected($semester === 2)>2 (Genap)</option></select></label><noscript><button>Tampilkan</button></noscript></form>
