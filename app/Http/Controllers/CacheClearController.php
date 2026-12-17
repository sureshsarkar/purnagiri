<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * One-click cache clearing for hosting without a terminal:
 *   https://your-site/cache/clear-cache
 *
 * - Works with no key by default. OPTIONAL hardening: set CACHE_CLEAR_KEY in .env and the URL then
 *   needs ?key=<that value> (wrong/missing key gives 404).
 * - Rate-limited: one run per 20 seconds (file based) so nobody can hammer it to slow the site.
 * - Runs WITHOUT the web middleware group (no session / database), so it still works when a stale
 *   config cache has broken the database connection — the usual reason you need it.
 * - Only deletes regenerable caches. Never touches the database data, uploads, sessions or logs.
 */
class CacheClearController extends Controller
{
    /** Read the key straight from the environment / .env so a stale config cache cannot hide it. */
    private function configuredKey(): string
    {
        foreach ([$_SERVER['CACHE_CLEAR_KEY'] ?? null, $_ENV['CACHE_CLEAR_KEY'] ?? null, getenv('CACHE_CLEAR_KEY') ?: null] as $v) {
            if (is_string($v) && $v !== '') {
                return $v;
            }
        }
        $file = base_path('.env');
        if (is_file($file) && preg_match('/^\s*CACHE_CLEAR_KEY\s*=\s*["\']?([^"\'\r\n#]+?)["\']?\s*(?:#.*)?$/m', (string) file_get_contents($file), $m)) {
            return trim($m[1]);
        }

        return '';
    }

    public function __invoke(Request $request): Response
    {
        $key = $this->configuredKey();
        if ($key !== '' && ! hash_equals($key, (string) $request->query('key', ''))) {
            usleep(800000);   // slow down guessing
            abort(404);
        }

        // Simple file-based throttle (no session / DB / cache needed)
        $stamp = storage_path('framework/cache-clear.last');
        if (is_file($stamp) && time() - (int) @filemtime($stamp) < 20) {
            return response('Cache was cleared a moment ago. Please wait 20 seconds and try again.', 429, ['Retry-After' => '20', 'Content-Type' => 'text/plain; charset=utf-8']);
        }
        @file_put_contents($stamp, (string) time());

        $steps = [];
        $do = function (string $label, callable $fn) use (&$steps): void {
            try {
                $detail = $fn();
                $steps[] = [$label, true, is_string($detail) ? $detail : ''];
            } catch (\Throwable $e) {
                $steps[] = [$label, false, class_basename($e)];   // never print messages (they can contain paths / credentials)
            }
        };

        // 1) Cached config / routes / events / package manifests (the usual cause of "my .env change does nothing")
        $do('Config, route, event & package caches (bootstrap/cache)', function () {
            $n = 0;
            foreach (['config.php', 'events.php', 'packages.php', 'services.php'] as $f) {
                if (is_file($p = base_path('bootstrap/cache/'.$f)) && @unlink($p)) {
                    $n++;
                }
            }
            foreach (glob(base_path('bootstrap/cache/routes*.php')) ?: [] as $p) {
                if (@unlink($p)) {
                    $n++;
                }
            }

            return $n.' file(s) removed';
        });

        // 2) Compiled Blade views
        $do('Compiled views (storage/framework/views)', function () {
            $n = 0;
            foreach (glob(storage_path('framework/views/*.php')) ?: [] as $p) {
                if (@unlink($p)) {
                    $n++;
                }
            }

            return $n.' file(s) removed';
        });

        // 3) File cache store
        $do('File cache (storage/framework/cache/data)', function () {
            $dir = storage_path('framework/cache/data');
            if (! is_dir($dir)) {
                return 'nothing to clear';
            }
            foreach (File::directories($dir) as $d) {
                File::deleteDirectory($d);
            }
            foreach (File::files($dir) as $f) {
                if ($f->getFilename() !== '.gitignore') {
                    @unlink($f->getPathname());
                }
            }

            return 'cleared';
        });

        // 4) Artisan clears (each guarded: some need the database, which may be the very thing that is broken)
        foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $cmd) {
            $do("artisan {$cmd}", function () use ($cmd) {
                Artisan::call($cmd);

                return 'ok';
            });
        }
        $do('Application cache (Cache::flush)', function () {
            Cache::flush();

            return 'ok';
        });
        $do('Permission (roles / access) cache', function () {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

            return 'ok';
        });
        $do('PHP OPcache', function () {
            if (function_exists('opcache_reset')) {
                return opcache_reset() ? 'reset' : 'not available';
            }

            return 'not enabled on this server';
        });

        $failed = collect($steps)->where(1, false)->count();
        $html = view('cache-cleared', ['steps' => $steps, 'failed' => $failed])->render();

        return response($html, 200, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
