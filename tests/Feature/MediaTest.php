<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MediaTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/public/zz-media-test');
        File::ensureDirectoryExists($this->dir);
        // 1x1 transparent PNG
        file_put_contents($this->dir.'/pic.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        file_put_contents($this->dir.'/evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        file_put_contents($this->dir.'/note.php', '<?php echo 1;');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_uploaded_image_is_served_without_a_storage_symlink(): void
    {
        $res = $this->get('/media/zz-media-test/pic.png')->assertOk();
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('max-age', (string) $res->headers->get('Cache-Control'));
        $this->assertNull($res->headers->get('Set-Cookie'));
    }

    public function test_only_images_and_only_inside_the_public_folder_are_served(): void
    {
        $this->get('/media/zz-media-test/evil.svg')->assertNotFound();
        $this->get('/media/zz-media-test/note.php')->assertNotFound();
        $this->get('/media/zz-media-test/missing.png')->assertNotFound();
        $this->get('/media/..%2F..%2F..%2Fpublic%2Fimages%2Femblem.png')->assertNotFound();
        $this->get('/media/../../../public/images/emblem.png')->assertNotFound();
        $this->get('/media/..%2F..%2F..%2F.env')->assertNotFound();
    }

    public function test_media_url_has_no_public_or_storage_prefix_and_models_use_it(): void
    {
        $this->assertSame(url('media/branding/a%20b.png'), media_url('branding/a b.png'));
        $this->assertStringNotContainsString('/storage/', media_url('branding/x.png'));
        $d = new Destination(['banner_image' => 'destinations/x.png']);
        $this->assertSame(url('media/destinations/x.png'), $d->banner_url);
    }
}
