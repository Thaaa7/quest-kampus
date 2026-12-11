<?php

/* Dimuat oleh public/index.php dan skrip CLI (database/setup.php). */

$autoload = __DIR__.'/../vendor/autoload.php';
if (! is_file($autoload)) {
    exit("Folder vendor belum ada. Jalankan: composer install\n");
}
require $autoload;

date_default_timezone_set(config('timezone'));
mb_internal_encoding('UTF-8');
