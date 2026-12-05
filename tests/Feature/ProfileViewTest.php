<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_profile_edit()
    {
        $user = User::factory()->create([
            'role' => 'teknisi',
            'username' => 'teknisi_test',
            'name' => 'Teknisi Test',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSee('Informasi Akun');
        $response->assertSee('Foto Profil');
        $response->assertSee('Tanda Tangan Digital');
        $response->assertSee('Ubah Password');
        $response->assertSee('profile-mobile-swipe-indicator');
        $response->assertSee('id="mobileSidebarToggle"', false);
        $response->assertSee('id="mobileUserBtn"', false);
        $response->assertSee('window.openMobileSidebar', false);
        $response->assertSee('window.toggleMobileUserMenu', false);
    }

    public function test_superadmin_can_access_profile_edit_with_admin_tabs()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'admin_test',
            'name' => 'Admin Test',
        ]);

        $response = $this->actingAs($admin)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSee('Reset Tanda Tangan');
        $response->assertSee('Kelola Akun');
    }

    public function test_profile_dropdown_only_shows_profile_settings_and_logout_for_all_roles()
    {
        $roles = ['admin', 'superadmin', 'eng_admin', 'eng_spv', 'teknisi', 'user', 'gm'];

        foreach ($roles as $index => $role) {
            $account = User::factory()->create([
                'role'     => $role,
                'username' => 'user_' . $role . '_' . $index,
                'name'     => 'User ' . strtoupper($role),
            ]);

            $urlsToCheck = [route('profile.edit')];
            if ($role !== 'teknisi') {
                $urlsToCheck[] = route('dashboard');
            }

            foreach ($urlsToCheck as $url) {
                $response = $this->actingAs($account)->get($url);
                $response->assertStatus(200);

                $html = $response->getContent();
                $this->assertStringNotContainsString("setupUserDropdown('mobileUserBtn'", $html);

                $dom = new \DOMDocument();
                @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
                $xpath = new \DOMXPath($dom);

                foreach (['mobileUserMenu', 'desktopUserMenu'] as $menuId) {
                    $menus = $xpath->query(sprintf('//*[@id="%s"]', $menuId));
                    $this->assertSame(1, $menus->length, "Dropdown #{$menuId} must exist for role {$role}");

                    $menu = $menus->item(0);
                    $menuText = preg_replace('/\s+/', ' ', trim($menu->textContent));
                    $this->assertStringContainsString($account->name, $menuText);
                    $this->assertStringContainsString('@' . $account->username, $menuText);

                    $links = $xpath->query('.//a[@role="menuitem"]', $menu);
                    $this->assertSame(1, $links->length, "Dropdown #{$menuId} must only contain 1 link for role {$role}");
                    $this->assertSame(route('profile.edit'), $links->item(0)->getAttribute('href'));
                    $this->assertStringContainsString('Pengaturan Profil', $links->item(0)->textContent);

                    $forms = $xpath->query('.//form', $menu);
                    $this->assertSame(1, $forms->length, "Dropdown #{$menuId} must only contain 1 logout form for role {$role}");
                    $this->assertSame(route('logout'), $forms->item(0)->getAttribute('action'));

                    $buttons = $xpath->query('.//button[@role="menuitem"]', $menu);
                    $this->assertSame(1, $buttons->length, "Dropdown #{$menuId} must only contain 1 logout button for role {$role}");
                    $this->assertStringContainsString('Keluar / Logout', $buttons->item(0)->textContent);

                    foreach (['Billing System', 'Input Manual', 'Pengaturan WhatsApp', 'Utilities Hub', 'Executive Summary', 'Kelola Tenant'] as $removedLabel) {
                        $this->assertStringNotContainsString($removedLabel, $menuText);
                    }
                }
            }
        }
    }
}
