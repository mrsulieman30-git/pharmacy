<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$patients = App\Models\Patient::whereNotNull('photo_capture_path')->get(['id', 'photo_capture_path'])->toArray();
print_r($patients);
