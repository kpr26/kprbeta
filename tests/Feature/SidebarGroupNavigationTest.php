<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarGroupNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dashboard_has_all_collapsible_groups_collapsed_by_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $res = $this->actingAs($admin)->get(route('dashboard'));
        $res->assertOk();

        foreach (['logsheet', 'public_area', 'billing', 'manual_admin', 'callback_report', 'daily_log', 'equipment'] as $groupKey) {
            $res->assertSee('data-group="' . $groupKey . '"', false);
        }

        $content = $res->getContent();
        $this->assertLessThan(
            strpos($content, 'data-group="daily_log"'),
            strpos($content, 'data-group="callback_report"'),
            'Call Back Report harus berada di atas Daily Log Book.'
        );

        // All groups start collapsed on Dashboard
        $res->assertDontSee('class="nav-group nav-group--active is-open"', false);
        $res->assertSee('Input Manual (Super Admin)');
        $res->assertSee('Billing System');
        $res->assertSee('Logsheet Public Area');
    }

    public function test_active_sidebar_group_auto_expands_matching_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. Billing System page auto-expands Billing group
        $resBilling = $this->actingAs($admin)->get(route('billing.utilities.hub'));
        $resBilling->assertOk();
        $resBilling->assertSee('class="nav-group nav-group--active is-open" data-group="billing"', false);
        $resBilling->assertSee('class="nav-group " data-group="manual_admin"', false);

        // 2. Super Admin Manual page auto-expands Manual Admin group ONLY (not Logsheet or Public Area)
        $resManual = $this->actingAs($admin)->get(route('logsheet.manual.listrik'));
        $resManual->assertOk();
        $resManual->assertSee('class="nav-group nav-group--active is-open" data-group="manual_admin"', false);
        $resManual->assertSee('class="nav-group " data-group="logsheet"', false);

        // 3. Public Area page auto-expands Public Area group
        $resPa = $this->actingAs($admin)->get(route('public-area.index'));
        $resPa->assertOk();
        $resPa->assertSee('class="nav-group nav-group--active is-open" data-group="public_area"', false);
    }

    public function test_non_super_admin_does_not_see_manual_admin_sidebar_group(): void
    {
        $teknisi = User::factory()->create(['role' => 'teknisi']);

        $res = $this->actingAs($teknisi)->get(route('logsheet.hub'));
        $res->assertOk();
        $res->assertSee('class="nav-group nav-group--active is-open" data-group="logsheet"', false);
        $res->assertDontSee('data-group="manual_admin"', false);
    }
}
