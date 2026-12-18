@props(['nama', 'label', 'isi' => '', 'ket' => '', 'tipe' => 'text', 'lengkap' => 'off', 'wajib' => false, 'kode' => null])
@php($kunci = rtrim(str_replace(['[', ']'], ['.', ''], $nama), '.'))
<label>{{ $label }}<input name="{{ $nama }}" type="{{ $tipe }}" @if($tipe !== 'password' && $nama !== 'kode') value="{{ old($kunci, $isi) }}" @endif autocomplete="{{ $lengkap }}" @if($nama === 'nama_pengguna') autocapitalize="none" @endif @required($wajib) @error($kunci) aria-invalid="true" @enderror {{ $attributes }}>@if($ket)<small>{{ $ket }}</small>@endif
@error($kunci)<span class="salah" role="alert">{{ $message }}</span>@enderror</label>
