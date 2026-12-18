<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_banner_uses_default_picture_until_a_group_photo_is_set(): void
    {
        $this->get('/')->assertOk()->assertSee('images/hero-bg.svg', false)->assertDontSee('max-width: 639px', false);
    }

    public function test_admin_chosen_group_photo_and_mobile_photo_and_overlay_are_used(): void
    {
        Setting::set('hero_image', 'branding/group.jpg');
        Setting::set('hero_image_mobile', 'branding/group-m.jpg');
        Setting::set('hero_overlay', '60');

        $this->get('/')->assertOk()
            ->assertSee('media/branding/group.jpg', false)
            ->assertSee('<source media="(max-width: 639px)"', false)
            ->assertSee('media/branding/group-m.jpg', false)
            ->assertSee('rgba(0,0,0,0.6)', false);
    }

    public function test_only_users_with_settings_permission_can_open_the_settings_page(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }
}
