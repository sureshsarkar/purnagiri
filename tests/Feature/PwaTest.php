<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_makes_the_site_installable(): void
    {
        $res = $this->get('/manifest.webmanifest')->assertOk();
        $this->assertStringContainsString('manifest+json', $res->headers->get('Content-Type'));
        $m = $res->json();

        $this->assertSame('standalone', $m['display']);
        $this->assertSame('#8a1c1c', $m['theme_color']);
        $this->assertNotEmpty($m['name']);
        $this->assertStringStartsWith('/', $m['start_url']);
        $sizes = collect($m['icons'])->pluck('sizes')->all();
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertContains('maskable', collect($m['icons'])->pluck('purpose')->all());
        // every icon file really exists on disk
        foreach (['icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png'] as $f) {
            $this->assertFileExists(public_path('pwa/'.$f));
        }
    }

    public function test_service_worker_is_served_with_scope_and_never_caches_private_pages(): void
    {
        $res = $this->get('/sw.js')->assertOk();
        $this->assertStringContainsString('javascript', $res->headers->get('Content-Type'));
        $this->assertNotNull($res->headers->get('Service-Worker-Allowed'));
        $js = $res->getContent();
        $this->assertStringNotContainsString('__VERSION__', $js);
        $this->assertStringNotContainsString('__BASE__', $js);
        foreach (['/admin', '/ticket/', '/receipt/', '/my-booking/', '/booking-status'] as $private) {
            $this->assertStringContainsString(str_replace('/', '\/', $private), $js);
        }
    }

    public function test_offline_page_renders(): void
    {
        $this->get('/offline')->assertOk()->assertSee('जय माता दी')->assertSee('दोबारा प्रयास करें');
    }

    public function test_public_pages_have_pwa_tags_and_bottom_navigation(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('app-bottom-nav', false)
            ->assertSee(route('booking.create'), false)
            ->assertSee(route('booking.status'), false);
    }

    public function test_admin_pages_get_a_bottom_nav_limited_to_the_users_permissions(): void
    {
        PermissionCatalog::sync();
        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertSee('Admin quick menu', false)
            ->assertSee(route('admin.bookings.create'), false)
            ->assertSee(route('admin.payments.index'), false);

        // staff who may only view the dashboard must not see booking / payment shortcuts
        $u = new User;
        $u->forceFill(['name' => 'Viewer', 'full_name' => 'Viewer', 'email' => 'viewer@test.local', 'password' => 'Secret12345', 'role' => 'staff',
            'account_status' => 'active', 'data_access_scope' => 'all', 'must_change_password' => false])->save();
        $role = Role::create(['name' => 'Dash only', 'guard_name' => 'web']);
        $role->syncPermissions(['dashboard.view']);
        $u->assignRole($role);

        $nav = $this->actingAs($u)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Admin quick menu', $nav);
        $quick = substr($nav, strpos($nav, 'Admin quick menu'));
        $this->assertStringNotContainsString(route('admin.bookings.create'), $quick);
        $this->assertStringNotContainsString(route('admin.payments.index'), $quick);
    }

    public function test_permission_matrix_has_a_phone_layout_that_shares_the_same_state(): void
    {
        PermissionCatalog::sync();
        $html = $this->actingAs($this->admin())->get('/admin/roles/create')->assertOk()->getContent();
        $this->assertStringContainsString('md:hidden', $html);             // phone cards
        $this->assertStringContainsString('data-no-cards', $html);          // wide table opted out of card conversion
        $this->assertStringContainsString('bookings.confirm', $html);
    }
}
