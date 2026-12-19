<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::updateOrCreate(
    ['email' => 'admin@example.com'],
    [
        'name' => 'Administrator',
        'password' => Hash::make('password123'),
    ]
);

if (method_exists($user, 'assignRole')) {
    $user->assignRole('admin');
}

echo "SUCCESS: admin@example.com / password123\n";
