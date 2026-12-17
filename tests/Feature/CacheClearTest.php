<?php

namespace Tests\Feature;

use Tests\TestCase;

class CacheClearTest extends TestCase
{
    private const KEY = 'test-cache-key-123456';

    protected function tearDown(): void
    {
        unset($_SERVER['CACHE_CLEAR_KEY'], $_ENV['CACHE_CLEAR_KEY']);
        putenv('CACHE_CLEAR_KEY');
        parent::tearDown();
    }

    private function noKey(): void
    {
        unset($_SERVER['CACHE_CLEAR_KEY'], $_ENV['CACHE_CLEAR_KEY']);
        putenv('CACHE_CLEAR_KEY');
        $env = base_path('.env');
        $this->assertTrue(! is_file($env) || ! preg_match('/^\s*CACHE_CLEAR_KEY\s*=\s*\S/m', (string) file_get_contents($env)), 'remove CACHE_CLEAR_KEY from .env to run this test');
        @unlink(storage_path('framework/cache-clear.last'));
    }

    public function test_works_without_any_key_and_clears_caches_without_a_session(): void
    {
        $this->noKey();
        $view = storage_path('framework/views/zz-cache-test.php');
        file_put_contents($view, '<?php // test');
        $fileCache = storage_path('framework/cache/data/zz');
        @mkdir($fileCache, 0777, true);
        file_put_contents($fileCache.'/entry', 'x');

        $res = $this->get('/cache/clear-cache')->assertOk()->assertSee('कैश');

        $this->assertFileDoesNotExist($view);
        $this->assertDirectoryDoesNotExist($fileCache);
        $this->assertNull($res->headers->get('Set-Cookie'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', $res->headers->get('X-Robots-Tag'));
        @unlink(storage_path('framework/cache-clear.last'));
    }

    public function test_it_is_rate_limited(): void
    {
        $this->noKey();
        $this->get('/cache/clear-cache')->assertOk();
        $this->get('/cache/clear-cache')->assertStatus(429);
        @unlink(storage_path('framework/cache-clear.last'));
    }

    public function test_when_an_optional_key_is_set_it_is_enforced(): void
    {
        @unlink(storage_path('framework/cache-clear.last'));
        $_SERVER['CACHE_CLEAR_KEY'] = self::KEY;
        $planted = storage_path('framework/views/zz-cache-test.php');
        file_put_contents($planted, '<?php // test');

        $this->get('/cache/clear-cache')->assertNotFound();
        $this->get('/cache/clear-cache?key=nope')->assertNotFound();
        $this->assertFileExists($planted);
        $this->get('/cache/clear-cache?key='.self::KEY)->assertOk();
        $this->assertFileDoesNotExist($planted);
        @unlink(storage_path('framework/cache-clear.last'));
    }

    public function test_robots_txt_hides_the_url(): void
    {
        $this->assertStringContainsString('Disallow: /cache/', file_get_contents(public_path('robots.txt')));
    }
}
