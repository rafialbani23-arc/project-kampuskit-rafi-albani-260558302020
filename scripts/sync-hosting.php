<?php

// CLI-only deployment helper. Only these code directories may be mirrored.
if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit(1);
}
set_error_handler(static function (int $severity, string $message): never {
    throw new RuntimeException($message);
});
$source = realpath($argv[1]);
$target = realpath($argv[2]);
if (! $source || ! $target || $source === $target || ! is_file($source.'/composer.lock') || ! is_file($target.'/.env') || ! is_file($target.'/artisan')) {
    throw new RuntimeException('Invalid deployment directories.');
}

function removeDeploymentEntry(string $path): void
{
    if (is_dir($path) && ! is_link($path)) {
        foreach (new FilesystemIterator($path) as $entry) {
            removeDeploymentEntry($entry->getPathname());
        }
        rmdir($path);
    } else {
        unlink($path);
    }
}

function syncDeploymentDirectory(string $from, string $to, bool $delete = false, array $exclude = []): void
{
    if (! is_dir($from) || is_link($from) || is_link($to)) {
        throw new RuntimeException('Deployment refuses linked code directories.');
    }
    if (! is_dir($to)) {
        mkdir($to, 0755, true);
    }
    foreach (new FilesystemIterator($from) as $entry) {
        $name = $entry->getFilename();
        if (in_array($name, $exclude, true)) {
            continue;
        }
        $destination = $to.'/'.$name;
        if ($entry->isLink() || is_link($destination)) {
            throw new RuntimeException('Deployment refuses linked code files.');
        }
        if ($entry->isDir()) {
            syncDeploymentDirectory($entry->getPathname(), $destination, $delete);
        } else {
            copy($entry->getPathname(), $destination);
            chmod($destination, 0644);
        }
    }
    if ($delete) {
        foreach (new FilesystemIterator($to) as $entry) {
            if (! file_exists($from.'/'.$entry->getFilename()) && ! in_array($entry->getFilename(), $exclude, true)) {
                removeDeploymentEntry($entry->getPathname());
            }
        }
    }
}

foreach (['app', 'config', 'routes', 'resources'] as $directory) {
    syncDeploymentDirectory($source.'/'.$directory, $target.'/'.$directory, true);
}
syncDeploymentDirectory($source.'/bootstrap', $target.'/bootstrap', false, ['cache']);
syncDeploymentDirectory($source.'/public', $target.'/public', false, ['storage', 'hot']);
syncDeploymentDirectory($source.'/database/migrations', $target.'/database/migrations');
foreach (['composer.json', 'composer.lock', 'artisan'] as $file) {
    copy($source.'/'.$file, $target.'/'.$file);
    chmod($target.'/'.$file, 0644);
}
