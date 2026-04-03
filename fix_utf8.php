<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$users = App\Models\User::all();
foreach ($users as $user) {
    if (!mb_check_encoding($user->name, 'UTF-8')) {
        echo "Fixing user {$user->id} name...\n";
        $user->name = mb_convert_encoding($user->name, 'UTF-8', 'auto');
        $user->save();
    }
}
echo "Done fixing users.\n";
