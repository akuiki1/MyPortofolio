<?php

use App\Providers\AppServiceProvider;
use Spatie\Backup\BackupServiceProvider;

$providers = [
    AppServiceProvider::class,
];

/*
 * spatie/laravel-backup is excluded from package discovery (see composer.json
 * "dont-discover") and registered here only when ext-zip is available.
 *
 * Its config file evaluates ZipArchive::CM_DEFAULT at load time, and Laravel loads
 * every config file on every request — so on a PHP build without ext-zip (Laragon
 * ships it commented out) merely having the package installed 500s the whole site.
 * Enable `extension=zip` in php.ini to turn the backup commands back on.
 */
if (extension_loaded('zip')) {
    $providers[] = BackupServiceProvider::class;
}

return $providers;
