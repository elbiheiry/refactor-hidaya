<?php

use Modules\Admin\Entities\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Testing Auth::attempt with admin guard...\n\n";

$credentials = [
    'email' => 'superadmin@hidaya.com',
    'password' => 'password'
];

echo "Credentials:\n";
echo "Email: {$credentials['email']}\n";
echo "Password: {$credentials['password']}\n\n";

// Test direct Auth::attempt
echo "Attempting authentication...\n";
$result = Auth::guard('admin')->attempt($credentials);

if ($result) {
    echo "✓ Authentication successful!\n";
    $admin = Auth::guard('admin')->user();
    echo "Logged in as: {$admin->name} ({$admin->email})\n";
} else {
    echo "✗ Authentication failed!\n\n";

    // Debug why it failed
    echo "Checking config...\n";
    $config = config('auth.guards.admin');
    echo "Admin guard config: " . json_encode($config, JSON_PRETTY_PRINT) . "\n\n";

    $providerConfig = config('auth.providers.admins');
    echo "Admin provider config: " . json_encode($providerConfig, JSON_PRETTY_PRINT) . "\n\n";

    // Check if user exists
    $admin = Admin::where('email', $credentials['email'])->first();
    if ($admin) {
        echo "Admin found in database\n";
        echo "Password hash in DB: " . substr($admin->password, 0, 20) . "...\n";
        echo "Password check: " . (Hash::check($credentials['password'], $admin->password) ? 'PASS' : 'FAIL') . "\n";
    } else {
        echo "Admin NOT found in database!\n";
    }
}
