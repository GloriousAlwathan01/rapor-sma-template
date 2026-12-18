@props(['kelas', 'semester', 'lembar' => null, 'mapel' => [], 'wali' => null, 'tuntas' => 0])
<noscript><p class="galat">Pengisian membutuhkan JavaScript. Nyalakan di pengaturan browser.</p></noscript>
<script type="application/json" id="dataIsian">{!! json_encode(['url' => "/kelas/$kelas->id/simpan", 'semester' => $semester, 'desimal' => $kelas->kurikulum === 'k13', 'tuntas' => $tuntas, 'mapel' => (object) $mapel, 'wali' => $wali], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
<p class="statusSimpan" id="statusSimpan" role="status"></p>
