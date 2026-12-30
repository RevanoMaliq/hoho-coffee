<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Services\Payments\DemoGateway;
use App\Services\Payments\PaymentGateway;
use App\Support\Device;
use App\Support\Panel;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
        $this->app->scoped(Panel::class);
        $this->app->scoped(Device::class);
        $this->app->bind(PaymentGateway::class, fn () => match (config('hoho.payment')) {
            'contoh' => new DemoGateway,
            default => throw new RuntimeException('Penyedia pembayaran di TOKO_PEMBAYARAN belum dibuat. Lihat App\Services\Payments\PaymentGateway.'),
        });
    }

    public function boot(): void
    {
        CarbonImmutable::setLocale('id');
        Paginator::defaultView('kelola.bagian.halaman');

        // Siapa boleh apa di panel. Pembatasan per gerai ada di OrderPolicy dan App\Support\Panel.
        Gate::define('kelola-menu', fn (User $user) => $user->role !== Role::Petugas);
        Gate::define('kelola-gerai', fn (User $user) => $user->role !== Role::Petugas);
        Gate::define('lihat-laporan', fn (User $user) => $user->role !== Role::Petugas);
        Gate::define('kelola-pengguna', fn (User $user) => $user->role === Role::Pemilik);
        Gate::define('kelola-pengaturan', fn (User $user) => $user->role === Role::Pemilik);

        // Satu Wi-Fi gerai bisa dipakai puluhan pembeli sekaligus, jadi batas per alamat IP dibuat longgar.
        RateLimiter::for('baca', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));
        RateLimiter::for('tulis', fn (Request $request) => Limit::perMinute(240)->by($request->ip()));
        RateLimiter::for('pesan', fn (Request $request) => [
            Limit::perMinute(40)->by($request->ip()),
            Limit::perMinute(6)->by('perangkat:'.($request->header('X-Perangkat') ?: $request->ip())),
        ]);

        View::composer(['kelola.*', 'rangka.kelola', 'components.kelola.pilih-gerai'], fn ($view) => $view->with('panel', app(Panel::class)));
        View::composer('rangka.kelola', fn ($view) => $view->with('denyut', app(Panel::class)->pulse()));
    }
}
