<?php

use App\Services\DesktopDemo;
use Illuminate\Contracts\Console\Kernel;

// Console-only preflight. No se migra, limpia ni escribe en ninguna base.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
try {
    $status = app(DesktopDemo::class)->status();
    echo json_encode($status, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    fwrite(STDERR, "La comprobación de demostración falló. No se inició la aplicación.\n");
    exit(1);
}
