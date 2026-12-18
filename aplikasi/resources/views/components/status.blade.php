@props(['s'])
<span class="lencana {{ ['diajukan' => 'emas', 'dikunci' => 'hijau'][$s] ?? '' }}">{{ ['diajukan' => 'Menunggu dikunci', 'dikunci' => 'Dikunci'][$s] ?? 'Sedang diisi' }}</span>
