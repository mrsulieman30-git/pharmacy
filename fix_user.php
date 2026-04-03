<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::find(7);
if ($user) {
    try {
        json_encode($user->name, JSON_THROW_ON_ERROR);
        echo "Name is valid UTF-8.\n";
    } catch (\JsonException $e) {
        echo "Name is INVALID: " . $e->getMessage() . "\n";
        $user->name = iconv('UTF-8', 'UTF-8//IGNORE', $user->name);
        $user->save();
        echo "Cleaned Name.\n";
    }
    
    try {
        json_encode($user->role, JSON_THROW_ON_ERROR);
        echo "Role is valid UTF-8.\n";
    } catch (\JsonException $e) {
        echo "Role is INVALID: " . $e->getMessage() . "\n";
        $user->role = iconv('UTF-8', 'UTF-8//IGNORE', $user->role);
        $user->save();
        echo "Cleaned Role.\n";
    }
}
