<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Router;
use App\Services\MikroTik\RouterManager;

$router = Router::first();
if (!$router) {
    echo "No router found in DB.\n";
    exit;
}

echo "Testing router: {$router->name} ({$router->host}:{$router->port})\n";
try {
    $res = RouterManager::test($router);
    var_dump($res);
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
