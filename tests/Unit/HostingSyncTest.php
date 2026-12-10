<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('updates code without touching hosting credentials database uploads or cached state', function () {
    $root = sys_get_temp_dir().'/kampuskit-sync-'.bin2hex(random_bytes(8));
    $source = $root.'/source';
    $target = $root.'/target';
    $fs = new Filesystem;
    try {
        foreach ([$source, $target] as $directory) {
            foreach (['app', 'config', 'routes', 'resources', 'bootstrap/cache', 'public/build', 'database/migrations', 'storage/app/public'] as $path) {
                $fs->makeDirectory($directory.'/'.$path, 0755, true);
            }
            foreach (['composer.json', 'composer.lock', 'artisan'] as $file) {
                file_put_contents($directory.'/'.$file, 'code');
            }
        }
        file_put_contents($target.'/.env', 'private credentials');
        file_put_contents($target.'/database/database.sqlite', 'saved user data');
        file_put_contents($target.'/bootstrap/cache/config.php', 'cached configuration');
        file_put_contents($target.'/storage/app/public/upload.jpg', 'user upload');
        symlink($target.'/storage/app/public', $target.'/public/storage');
        file_put_contents($target.'/app/obsolete.php', 'obsolete');
        file_put_contents($source.'/app/current.php', 'updated code');
        file_put_contents($source.'/public/build/manifest.json', 'new manifest');
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/scripts/sync-hosting.php', $source, $target]);
        $process->mustRun();
        expect(file_get_contents($target.'/app/current.php'))->toBe('updated code');
        expect(file_exists($target.'/app/obsolete.php'))->toBeFalse();
        expect(file_get_contents($target.'/public/build/manifest.json'))->toBe('new manifest');
        expect(file_get_contents($target.'/.env'))->toBe('private credentials');
        expect(file_get_contents($target.'/database/database.sqlite'))->toBe('saved user data');
        expect(file_get_contents($target.'/bootstrap/cache/config.php'))->toBe('cached configuration');
        expect(is_link($target.'/public/storage'))->toBeTrue();
        expect(file_get_contents($target.'/public/storage/upload.jpg'))->toBe('user upload');
    } finally {
        $fs->deleteDirectory($root);
    }
});
