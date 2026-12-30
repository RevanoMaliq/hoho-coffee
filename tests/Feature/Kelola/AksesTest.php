<?php

namespace Tests\Feature\Kelola;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AksesTest extends TestCase
{
    private const SHARED = ['papan', 'kasir', 'pesanan', 'habis', 'profil'];

    private const MANAGERS = ['', 'menu', 'menu/tambah', 'menu/aren-latte', 'kategori', 'pilihan', 'voucher', 'voucher/tambah', 'gerai', 'gerai/tambah', 'gerai/tunjungan', 'meja', 'pengumuman', 'laporan', 'pelanggan', 'pendapat'];

    private const OWNERS = ['pengguna', 'pengguna/tambah', 'riwayat', 'aturan'];

    /** @param list<string> $open @param list<string> $closed */
    #[DataProvider('roles')]
    public function test_setiap_peran_hanya_membuka_bagiannya(string $role, array $open, array $closed): void
    {
        $this->actingAs(match ($role) {
            'pemilik' => $this->owner(), 'admin' => $this->admin(), 'barista' => $this->barista()
        });
        foreach ($open as $path) {
            $this->assertSame(200, $this->get("/kelola/{$path}")->status(), "{$role} seharusnya bisa membuka /kelola/{$path}");
        }
        foreach ($closed as $path) {
            $this->assertSame(403, $this->get("/kelola/{$path}")->status(), "{$role} seharusnya tidak bisa membuka /kelola/{$path}");
        }
    }

    public static function roles(): array
    {
        return [
            'pemilik' => ['pemilik', [...self::SHARED, ...self::MANAGERS, ...self::OWNERS], []],
            'admin' => ['admin', [...self::SHARED, ...self::MANAGERS], self::OWNERS],
            'barista' => ['barista', self::SHARED, [...array_slice(self::MANAGERS, 1), ...self::OWNERS]],
        ];
    }

    public function test_barista_langsung_ke_papan(): void
    {
        $this->actingAs($this->barista())->get('/kelola')->assertRedirect('/kelola/papan');
    }

    public function test_tamu_diminta_masuk(): void
    {
        $this->get('/kelola')->assertRedirect('/kelola/masuk');
        $this->getJson('/kelola/papan/isi')->assertUnauthorized();
        $this->post('/kelola/kasir')->assertRedirect('/kelola/masuk');
    }

    public function test_barista_hanya_menyentuh_pesanan_gerainya(): void
    {
        $here = Order::factory()->create(['store_id' => $this->store()->id, 'customer_name' => 'Pembeli Tunjungan']);
        $there = Order::factory()->create(['store_id' => $this->store('g-walk')->id, 'customer_name' => 'Pembeli Jauh']);
        $this->actingAs($this->barista());

        $this->get('/kelola/pesanan?tampil=semua')->assertSee('Pembeli Tunjungan')->assertDontSee('Pembeli Jauh');
        $this->get("/kelola/pesanan/{$here->token}")->assertOk();
        $this->get("/kelola/pesanan/{$there->token}")->assertForbidden();
        $this->get("/kelola/pesanan/{$there->token}/cetak")->assertForbidden();
        $this->postJson("/kelola/papan/pesanan/{$there->token}", ['action' => 'mundur'])->assertForbidden();
        $this->postJson('/kelola/habis/aren-latte', ['gerai' => $this->store('g-walk')->id, 'keadaan' => 'lama'])->assertForbidden();
        $this->post('/kelola/gerai-aktif', ['gerai' => $this->store('g-walk')->id])->assertForbidden();
    }

    public function test_masuk_keluar_dan_percobaan_berulang(): void
    {
        $user = User::factory()->create(['email' => 'pemilik@contoh.test']);
        $login = fn (string $password) => $this->post('/kelola/masuk', ['email' => 'PEMILIK@contoh.test', 'password' => $password]);
        $login('salah')->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $login('rahasia-toko')->assertRedirect('/kelola');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(ActivityLog::where('action', 'akun.masuk')->exists());
        $this->post('/kelola/keluar')->assertRedirect('/kelola/masuk');
        $this->assertGuest();

        foreach (range(1, 5) as $try) {
            $login('salah');
        }
        $login('rahasia-toko')->assertRedirect();
        $this->get('/kelola/masuk')->assertSee('Terlalu banyak percobaan');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_langsung_dikeluarkan(): void
    {
        $user = $this->barista();
        $this->actingAs($user)->get('/kelola/papan')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/kelola/papan')->assertRedirect('/kelola/masuk');
        $this->assertGuest();
        $this->post('/kelola/masuk', ['email' => $user->email, 'password' => 'rahasia-toko'])->assertSessionHasErrors('email');
    }

    public function test_kata_sandi_sementara_harus_diganti_dulu(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)->get('/kelola')->assertRedirect('/kelola/profil');
        $this->put('/kelola/profil', ['nama' => 'Dewi'])->assertSessionHasErrors('sandi_baru');
        $this->put('/kelola/profil', ['nama' => 'Dewi', 'sandi_lama' => 'salah', 'sandi_baru' => 'kopi12345', 'sandi_baru_confirmation' => 'kopi12345'])->assertSessionHasErrors('sandi_lama');
        $this->put('/kelola/profil', ['nama' => 'Dewi', 'sandi_lama' => 'rahasia-toko', 'sandi_baru' => 'kopi12345', 'sandi_baru_confirmation' => 'kopi12345'])->assertRedirect('/kelola');
        $this->get('/kelola')->assertOk();
    }

    public function test_pemilik_terakhir_tidak_bisa_diturunkan(): void
    {
        $owner = $this->owner();
        $change = fn (User $user, array $data) => $this->put("/kelola/pengguna/{$user->id}", ['nama' => $user->name, 'email' => $user->email, 'peran' => $user->role->value, ...$data]);
        $this->actingAs($owner);
        $change($owner, ['peran' => 'admin', 'aktif' => 1])->assertSessionHasErrors(['peran' => 'Harus ada paling sedikit satu pemilik yang aktif.']);
        $change($owner, [])->assertSessionHasErrors('peran');

        $second = $this->owner();
        $change($second, ['peran' => 'admin', 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertSame(Role::Admin, $second->fresh()->role);
    }

    public function test_sandi_akun_baru_tampil_sekali_dan_barista_wajib_punya_gerai(): void
    {
        $this->actingAs($this->owner());
        $new = ['nama' => 'Raka', 'email' => 'raka@contoh.test', 'peran' => 'petugas'];
        $this->post('/kelola/pengguna', $new)->assertSessionHasErrors('gerai');
        $password = $this->post('/kelola/pengguna', [...$new, 'gerai' => $this->store()->id])->assertSessionHasNoErrors()->getSession()->get('sandi')['sandi'];
        $this->get('/kelola/pengguna')->assertSee($password);
        $this->get('/kelola/pengguna')->assertDontSee($password);
        $this->assertTrue(User::firstWhere('email', 'raka@contoh.test')->must_change_password);
        $this->assertStringNotContainsString($password, ActivityLog::all()->toJson());
    }
}
