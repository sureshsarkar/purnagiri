<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeveloperCreditTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_shows_in_footer_install_page_and_has_its_own_page(): void
    {
        $this->get('/')->assertOk()->assertSee('Developed by')->assertSee('Suresh Sarkar')->assertSee('wa.me/919511060074', false);
        $this->get('/install-app')->assertOk()->assertSee('ऐसी वेबसाइट या ऐप अपने लिए बनवाना चाहते हैं?');
        $this->get('/developer')->assertOk()->assertSee('Suresh Sarkar')->assertSee('tel:+919511060074', false)->assertSee('मैं क्या बनाता हूँ');
    }

    public function test_it_can_be_switched_off_from_settings_and_the_page_disappears(): void
    {
        Setting::set('dev_credit_enabled', '0');
        $this->get('/')->assertOk()->assertDontSee('Developed by');
        $this->get('/install-app')->assertOk()->assertDontSee('बनवाना चाहते हैं');
        $this->get('/developer')->assertNotFound();
    }

    public function test_developer_text_is_escaped_and_only_digits_are_used_in_the_whatsapp_link(): void
    {
        Setting::set('dev_name', '<b>X</b>');
        Setting::set('dev_whatsapp', '95110x60074');
        $this->get('/')->assertDontSee('<b>X</b>', false)->assertDontSee('wa.me/95110x60074', false);
        $this->get('/developer')->assertOk()->assertDontSee('<b>X</b>', false);
    }
}
