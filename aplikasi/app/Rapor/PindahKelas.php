<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\NilaiUjian;
use App\Models\Rapor;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Pindah mulai semester tertentu. Semester sebelumnya tetap tercatat di kelas lama. */
final class PindahKelas
{
    /** @return int jumlah nilai TP yang tidak ada padanannya di kelas baru */
    public static function jalankan(AnggotaKelas $a, Kelas $ke, int $mulai): int
    {
        $dari = $a->kelas;
        $semester = range($mulai, 2);
        if ($dari->is($ke) || $dari->tahun_ajaran !== $ke->tahun_ajaran || $dari->tingkat !== $ke->tingkat || $dari->kunciKurikulum() !== $ke->kunciKurikulum()) {
            throw new InvalidArgumentException('Pindah kelas hanya bisa ke kelas lain dengan tahun ajaran, tingkat, dan kurikulum yang sama.');
        }
        if ($a->sampai_semester < 2 || $a->dari_semester > $mulai) {
            throw new InvalidArgumentException('Murid ini tidak terdaftar di kelas itu pada semester yang dipilih.');
        }
        foreach ([$dari, $ke] as $k) {
            if (! $k->draf(...$semester)) {
                throw new InvalidArgumentException("Rapor kelas $k->nama sudah diajukan atau dikunci untuk semester yang dipilih.");
            }
        }

        return DB::transaction(function () use ($a, $dari, $ke, $mulai, $semester) {
            $baru = $ke->mapel()->pluck('id', 'nama');
            $terpakai = Nilai::where('anggota_id', $a->id)->whereIn('semester', $semester)->pluck('mapel_id')
                ->merge(NilaiUjian::where('anggota_id', $a->id)->whereIn('semester', $semester)->where('mapel_id', '>', 0)->pluck('mapel_id'))
                ->merge(MapelPilihan::where('anggota_id', $a->id)->whereIn('semester', $semester)->pluck('mapel_id'))->unique();
            $lama = Mapel::whereIn('id', $terpakai)->get();
            $hilang = $lama->reject(fn ($m) => isset($baru[$m->nama]) && $m->kurikulum === $dari->kunciKurikulum())->where('kurikulum', $dari->kunciKurikulum());
            if ($hilang->isNotEmpty()) {
                throw new InvalidArgumentException("Kelas $ke->nama belum punya mapel ".$hilang->pluck('nama')->implode(', ').', padahal murid ini sudah punya datanya. Tambahkan mapelnya dulu.');
            }
            $kirim = KirimanNilai::whereIn('mapel_id', $lama->pluck('id')->merge($baru->values()))->whereIn('semester', $semester)->whereHas('mapel', fn ($q) => $q->whereIn('nama', $lama->pluck('nama')))->exists();
            if ($kirim) {
                throw new InvalidArgumentException('Nilai mapelnya sudah dikirim di salah satu kelas. Kembalikan dulu ke guru, lalu ulangi.');
            }
            $peta = $lama->where('kurikulum', $dari->kunciKurikulum())->mapWithKeys(fn ($m) => [$m->id => $baru[$m->nama]]);
            $b = AnggotaKelas::firstOrNew(['kelas_id' => $ke->id, 'murid_id' => $a->murid_id], ['dari_semester' => $mulai]);
            $b->fill(['dari_semester' => min($b->dari_semester, $mulai), 'sampai_semester' => 2])->save();
            $lepas = 0;
            foreach (Nilai::with('tp')->where('anggota_id', $a->id)->whereIn('semester', $semester)->whereIn('mapel_id', $peta->keys())->get() as $n) {
                $tpLama = TujuanPembelajaran::where('mapel_id', $n->mapel_id)->where('semester', $n->semester)->get()->keyBy('id');
                $tpBaru = TujuanPembelajaran::where('mapel_id', $peta[$n->mapel_id])->where('semester', $n->semester)->get()->keyBy(fn ($t) => $t->agama.'|'.$t->isi);
                foreach ($n->tp as $x) {
                    $t = $tpLama->get($x->tujuan_pembelajaran_id);
                    $y = $t ? $tpBaru->get($t->agama.'|'.$t->isi) : null;
                    $y ? $x->update(['tujuan_pembelajaran_id' => $y->id]) : $lepas += (int) $x->delete();
                }
                Nilai::where(['anggota_id' => $b->id, 'mapel_id' => $peta[$n->mapel_id], 'semester' => $n->semester])->delete();
                $n->update(['anggota_id' => $b->id, 'mapel_id' => $peta[$n->mapel_id]]);
            }
            foreach ([NilaiUjian::class, MapelPilihan::class] as $model) {
                $model::where('anggota_id', $b->id)->whereIn('semester', $semester)->delete();
                foreach ($model::where('anggota_id', $a->id)->whereIn('semester', $semester)->get() as $x) {
                    if ($x->mapel_id == 0 || isset($peta[$x->mapel_id])) {
                        $x->update(['anggota_id' => $b->id, 'mapel_id' => $x->mapel_id == 0 ? 0 : $peta[$x->mapel_id]]);
                    }
                }
            }
            Rapor::where('anggota_id', $b->id)->whereIn('semester', $semester)->delete();
            Rapor::where('anggota_id', $a->id)->whereIn('semester', $semester)->update(['anggota_id' => $b->id]);
            $a->sampai_semester = $mulai - 1;
            /* nilai dari kurikulum lain yang diarsipkan tetap butuh baris ini */
            $a->sampai_semester < $a->dari_semester && ! Nilai::where('anggota_id', $a->id)->exists() ? $a->delete() : $a->save();
            Catat::tulis("Memindahkan {$a->murid->nama} dari $dari->nama ke $ke->nama mulai semester $mulai", $a->murid);

            return $lepas;
        });
    }

    /** Pindah sekolah atau berhenti. Datanya tetap tersimpan. */
    public static function keluarkan(AnggotaKelas $a, int $mulai): void
    {
        if (! $a->kelas->draf(...range($mulai, 2))) {
            throw new InvalidArgumentException('Rapor kelas ini sudah diajukan atau dikunci untuk semester yang dipilih.');
        }
        $a->update(['sampai_semester' => min($a->sampai_semester, $mulai - 1)]);
        Catat::tulis("Mengeluarkan {$a->murid->nama} dari {$a->kelas->nama} mulai semester $mulai", $a->murid);
    }
}
