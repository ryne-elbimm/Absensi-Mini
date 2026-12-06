<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UiPolishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_admin_and_member_have_theme_toggle_and_no_flash_script(): void
    {
        $loginHtml = $this->get(route('login'))->assertOk()->getContent();
        $this->assertStringContainsString('absensi-theme', $loginHtml);
        $this->assertStringContainsString('data-theme-toggle', $loginHtml);

        $admin = User::factory()->admin()->create();
        $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('absensi-theme', $adminHtml);
        $this->assertStringContainsString('data-theme-toggle', $adminHtml);
        $this->assertStringContainsString('hamburger-box', $adminHtml);
        $this->assertStringContainsString('aria-expanded="false"', $adminHtml);

        $member = User::factory()->create();
        foreach (['member.beranda', 'member.absensi', 'member.tugas', 'member.riwayat', 'member.profil'] as $route) {
            $html = $this->actingAs($member)->get(route($route))->assertOk()->getContent();
            $this->assertStringContainsString('absensi-theme', $html);
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('member-bottom-nav', $html);
            $this->assertStringContainsString('member-nav-pill', $html);
            $this->assertStringContainsString('aria-current="page"', $html);
        }
    }

    public function test_filterable_admin_views_include_skeleton_loading_state(): void
    {
        $admin = User::factory()->admin()->create();

        $usersHtml = $this->actingAs($admin)->get(route('admin.karyawan-akun'))->assertOk()->getContent();
        $this->assertStringContainsString('users-skeleton', $usersHtml);
        $this->assertStringContainsString('data-skeleton-form', $usersHtml);

        $reportsHtml = $this->actingAs($admin)->get(route('admin.laporan'))->assertOk()->getContent();
        $this->assertStringContainsString('report-skeleton', $reportsHtml);
        $this->assertStringContainsString('data-skeleton-form', $reportsHtml);
    }
}
