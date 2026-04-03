<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

function test_json($name, $data) {
    echo "Testing $name...\n";
    try {
        json_encode($data, JSON_THROW_ON_ERROR);
        echo "OK\n";
    } catch (\Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        
        // Let's find exactly which item in the array/collection breaks it
        if (is_iterable($data) || $data instanceof \Illuminate\Support\Collection || $data instanceof \Illuminate\Pagination\LengthAwarePaginator) {
            $items = $data instanceof \Illuminate\Pagination\LengthAwarePaginator ? $data->items() : $data;
            foreach ($items as $k => $v) {
                try {
                    json_encode($v, JSON_THROW_ON_ERROR);
                } catch (\Exception $e2) {
                    echo "  -> Failed at index/key: $k. Model ID: " . ($v->id ?? 'unknown') . "\n";
                }
            }
        }
    }
}

test_json('Clinics', App\Models\Clinic::with('users')->latest()->paginate(10));
test_json('Users', App\Models\User::all(['id', 'name', 'role']));
test_json('Hospital Logo', App\Models\Setting::where('key', 'hospital_logo')->first()->value ?? null);
test_json('Language', file_exists(resource_path('lang/'. app()->getLocale() .'.json')) ? json_decode(file_get_contents(resource_path('lang/'. app()->getLocale() .'.json')), true) : []);

echo "Done.\n";
