@props(['nama', 'label', 'opsi', 'isi' => '', 'kosong' => null, 'ket' => ''])
@php($kunci = rtrim(str_replace(['[', ']'], ['.', ''], $nama), '.'))
<label>{{ $label }}<select name="{{ $nama }}" @error($kunci) aria-invalid="true" @enderror {{ $attributes }}>@if($kosong !== null)<option value="">{{ $kosong }}</option>@endif @foreach($opsi as $v => $l)<option value="{{ $v }}" @selected((string) old($kunci, $isi) === (string) $v)>{{ $l }}</option>@endforeach</select>@if($ket)<small>{{ $ket }}</small>@endif
@error($kunci)<span class="salah" role="alert">{{ $message }}</span>@enderror</label>
