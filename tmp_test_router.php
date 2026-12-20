<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Router;

try {
    Router::create([
        'name' => 'asdfa',
        'host' => 'asdf',
        'dns_name' => '',
        'protocol' => 'api',
        'port' => 8729,
        'winbox_port' => 8291,
        'web_port' => '',
        'username' => 'asdf',
        'connection_timeout' => 10,
        'is_enabled' => true,
        'password_encrypted' => 'x',
    ]);
    echo "OK - created\n";
} catch (\Throwable $e) {
    echo get_class($e) . ": " . $e->getMessage() . "\n";
}
