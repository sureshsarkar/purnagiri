<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTextTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_are_shown_until_the_admin_changes_a_text(): void
    {
        $this->get('/')->assertOk()->assertSee('अभी यात्रा टिकट बुक करें')->assertSee('तीन पावन तीर्थ दर्शन');
    }

    public function test_admin_changes_apply_on_the_public_site_and_blank_goes_back_to_default(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/texts')->assertOk()->assertSee('home.btn_book');

        $this->actingAs($admin)->put('/admin/texts', [
            'hi' => ['home.btn_book' => 'टिकट अभी लें', 'home.dest_title' => 'हमारे तीर्थ', 'nav.contact' => 'हमसे मिलें', 'bogus.key' => 'x'],
            'en' => ['home.btn_book' => 'Get ticket'],
        ])->assertRedirect();

        $this->get('/')->assertOk()->assertSee('टिकट अभी लें')->assertSee('हमारे तीर्थ')->assertSee('हमसे मिलें')
            ->assertDontSee('तीन पावन तीर्थ दर्शन');
        $this->assertStringNotContainsString('bogus.key', (string) setting('site_texts'));

        // English uses its own text.
        $this->withSession(['locale' => 'en'])->get('/lang/en');
        $this->get('/lang/en');
        $this->get('/')->assertSee('Get ticket');

        // Blank / unchanged boxes fall back to the built-in text.
        $this->actingAs($admin)->put('/admin/texts', ['hi' => ['home.btn_book' => '', 'home.dest_title' => 'तीन पावन तीर्थ दर्शन'], 'en' => []])->assertRedirect();
        $this->get('/lang/hi');
        $this->get('/')->assertSee('तीन पावन तीर्थ दर्शन')->assertDontSee('हमारे तीर्थ');
        $this->assertSame('{"hi":[],"en":[]}', setting('site_texts'));
    }

    public function test_texts_are_escaped_and_guests_cannot_edit(): void
    {
        $this->put('/admin/texts', ['hi' => ['home.btn_book' => 'x']])->assertRedirect('/admin/login');

        Setting::set('site_texts', json_encode(['hi' => ['home.btn_book' => '<script>alert(1)</script>']]));
        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
