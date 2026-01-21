<?php

use Modules\Admin\Entities\Admin;
use Illuminate\Support\Facades\Hash;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Checking admin accounts...\n\n";

$admins = Admin::all();
foreach ($admins as $admin) {
    echo "ID: {$admin->id}\n";
    echo "Name: {$admin->name}\n";
    echo "Email: {$admin->email}\n";
    echo "Username: {$admin->username}\n";
    echo "Active: " . ($admin->is_active ? 'Yes' : 'No') . "\n";
    echo "Super Admin: " . ($admin->is_super_admin ? 'Yes' : 'No') . "\n";

    // Test password
    $testPassword = 'password';
    $matches = Hash::check($testPassword, $admin->password);
    echo "Password 'password' matches: " . ($matches ? 'Yes' : 'No') . "\n";
    echo "---\n\n";
}

// Try authentication
echo "Testing authentication...\n";
$credentials = ['email' => 'superadmin@hidaya.com', 'password' => 'password'];
$admin = Admin::where('email', $credentials['email'])->first();

if ($admin) {
    echo "Admin found: {$admin->email}\n";
    echo "Password check: " . (Hash::check($credentials['password'], $admin->password) ? 'PASS' : 'FAIL') . "\n";
} else {
    echo "Admin not found!\n";
}
