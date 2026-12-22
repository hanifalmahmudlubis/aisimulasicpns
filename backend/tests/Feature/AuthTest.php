<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    public function test_peserta_bisa_daftar_lalu_langsung_masuk(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Rani Lestari', 'email' => 'rani@contoh.test', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.roles', ['peserta'])->assertJsonPath('data.permissions', []);

        $this->getJson('/api/v1/me')->assertSuccessful()->assertJsonPath('data.email', 'rani@contoh.test');
    }

    public function test_masuk_keluar_dan_pesan_kesalahan_berbahasa_indonesia(): void
    {
        $user = $this->userAs();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'salah'])->assertStatus(422)->assertJsonValidationErrors(['email' => 'Email atau kata sandi salah.']);
        $this->postJson('/api/v1/auth/login', ['email' => strtoupper($user->email), 'password' => 'Rahasia123'])->assertOk();
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
        $this->postJson('/api/v1/auth/register', [])->assertJsonValidationErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_percobaan_masuk_dibatasi(): void
    {
        $user = $this->userAs();
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'salah'])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Rahasia123'])->assertStatus(429)->assertJsonPath('code', 'too_many_attempts');
    }

    public function test_akun_ditangguhkan_ditolak_saat_masuk_dan_di_sesi_aktif(): void
    {
        $user = $this->userAs(attributes: ['status' => 'suspended']);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Rahasia123'])->assertForbidden()->assertJsonPath('code', 'account_suspended');
        $this->actingAs($user->fresh())->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_profil_tidak_bisa_menaikkan_peran_atau_status(): void
    {
        $user = $this->userAs();

        $this->actingAs($user)->patchJson('/api/v1/me', ['name' => 'Nama Baru', 'role' => 'admin', 'roles' => ['admin'], 'status' => 'suspended'])
            ->assertOk()->assertJsonPath('data.name', 'Nama Baru')->assertJsonPath('data.roles', ['peserta']);
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_atur_ulang_sandi_tidak_membocorkan_email_terdaftar(): void
    {
        Notification::fake();
        $user = $this->userAs();

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk()->json();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tidakada@contoh.test'])->assertOk()->json();
        $this->assertSame($known, $unknown);

        Notification::assertSentTo($user, QueuedResetPassword::class, function ($notification) use ($user) {
            $this->postJson('/api/v1/auth/reset-password', [
                'token' => $notification->token, 'email' => $user->email, 'password' => 'Barubaru1', 'password_confirmation' => 'Barubaru1',
            ])->assertOk();

            return str_starts_with($notification->toMail($user)->actionUrl, config('cpns.frontend_url').'/atur-ulang-sandi?');
        });
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Barubaru1'])->assertOk();
    }

    public function test_email_atur_ulang_masuk_antrean_terenkripsi(): void
    {
        config(['queue.default' => 'database']);
        $user = $this->userAs();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();

        $payload = DB::table('jobs')->sole()->payload;
        $this->assertStringContainsString('QueuedResetPassword', $payload);
        $this->assertStringNotContainsString($user->email, $payload);
        $this->assertStringNotContainsString('token', $payload);
    }

    public function test_ganti_email_perlu_sandi(): void
    {
        $user = $this->userAs(attributes: ['password' => 'Rahasia123']);
        $this->actingAs($user);

        $this->patchJson('/api/v1/me', ['email' => 'baru@contoh.test'])->assertJsonValidationErrors('current_password');
        $this->patchJson('/api/v1/me', ['email' => 'baru@contoh.test', 'current_password' => 'keliru'])->assertJsonValidationErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);

        $this->patchJson('/api/v1/me', ['name' => 'Tetap', 'email' => $user->email])->assertOk();
        $this->patchJson('/api/v1/me', ['email' => 'baru@contoh.test', 'current_password' => 'Rahasia123'])->assertOk()->assertJsonPath('data.email', 'baru@contoh.test');
    }

    public function test_tanpa_masuk_ditolak(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->assertSame(0, User::count());
    }

    public function test_galat_http_berbahasa_indonesia_tanpa_nama_kelas(): void
    {
        $this->actingAs($this->userAs());

        $this->getJson('/api/v1/exam-packages/tidak-ada')->assertNotFound()->assertExactJson(['message' => 'Data tidak ditemukan.']);
        $this->getJson('/api/v1/admin/questions')->assertForbidden()->assertExactJson(['message' => 'Anda tidak berhak melakukan ini.']);
    }

    public function test_ip_dari_proxy_hanya_dipercaya_bila_diatur(): void
    {
        Route::get('/uji-ip', fn (Request $request) => $request->ip());
        $forwarded = ['X-Forwarded-For' => '203.0.113.7'];

        $this->get('/uji-ip', $forwarded)->assertSeeText('127.0.0.1');

        config(['app.trusted_proxies' => '127.0.0.1']);
        (new AppServiceProvider($this->app))->boot();
        $this->get('/uji-ip', $forwarded)->assertSeeText('203.0.113.7');
    }
}
