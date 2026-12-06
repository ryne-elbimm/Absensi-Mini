<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('member.beranda'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }

    public function test_admin_can_login_and_access_all_nine_admin_routes(): void
    {
        $admin = User::factory()->admin()->create([
            'identity_number' => 'ADM999',
        ]);

        $response = $this->post(route('login.attempt'), [
            'identity_number' => $admin->identity_number,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $adminRoutes = [
            'admin.dashboard',
            'admin.karyawan-akun',
            'admin.bagian-kerja',
            'admin.shift-jadwal',
            'admin.absensi-izin',
            'admin.tugas',
            'admin.laporan',
            'admin.pengumuman',
            'admin.pengaturan',
        ];

        foreach ($adminRoutes as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    public function test_member_can_login_and_access_member_routes(): void
    {
        $member = User::factory()->create([
            'identity_number' => 'MBR999',
        ]);

        $response = $this->post(route('login.attempt'), [
            'identity_number' => 'MBR999',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('member.beranda'));
        $this->assertAuthenticatedAs($member);

        $memberRoutes = [
            'member.beranda',
            'member.absensi',
            'member.tugas',
            'member.riwayat',
            'member.profil',
            'member.izin',
            'member.pengumuman',
        ];

        foreach ($memberRoutes as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    public function test_inactive_account_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'identity_number' => 'MBR000',
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'identity_number' => 'MBR000',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('identity_number');
        $this->assertGuest();
    }

    public function test_invalid_credentials_fail_validation(): void
    {
        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'identity_number' => 'ADM001',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('identity_number');
        $this->assertGuest();
    }

    public function test_role_isolation_blocks_cross_role_access(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('member.beranda'))
            ->assertForbidden();
    }

    public function test_logout_invalidates_session_and_redirects_to_login(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
