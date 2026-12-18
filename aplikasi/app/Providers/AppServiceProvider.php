<?php

namespace App\Providers;

use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Rapor\KunciRapor::class);
    }

    public function boot(): void
    {
        Gate::define('admin', fn (Pengguna $p) => $p->admin);
        View::composer(['gerbang', 'aplikasi'], function ($v) {
            $s = Sekolah::first();
            $t = \App\Rapor\Tema::rapikan($s?->tampilan);
            $p = $v->getName() === 'gerbang' ? 'masuk' : (($u = auth()->user())?->admin ? 'admin' : ($u && \App\Models\Kelas::where('wali_id', $u->id)->exists() ? 'wali' : 'mapel'));
            $v->with(['sekolah' => $s, 'tampilan' => $t, 'tema' => \App\Rapor\Tema::gaya($t['warna'][$p])]);
        });
    }
}
