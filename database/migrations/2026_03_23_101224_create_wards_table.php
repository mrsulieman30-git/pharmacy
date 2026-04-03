<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamps();
        });

        // Migrate existing wards data from beds
        $existingWards = DB::table('beds')->select('ward')->distinct()->pluck('ward');
        foreach ($existingWards as $wardName) {
            if ($wardName) {
                DB::table('wards')->insert([
                    'name' => $wardName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('beds', function (Blueprint $table) {
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
        });

        // Set the ward_id for existing
        foreach ($existingWards as $wardName) {
            if ($wardName) {
                $wardId = DB::table('wards')->where('name', $wardName)->first()->id;
                DB::table('beds')->where('ward', $wardName)->update(['ward_id' => $wardId]);
            }
        }

        // Now we can drop the old 'ward' string column safely?
        // Let's drop it, we will migrate the code instead.
        Schema::table('beds', function (Blueprint $table) {
            $table->dropColumn('ward');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('beds', function (Blueprint $table) {
            $table->string('ward')->nullable();
        });

        DB::statement('UPDATE beds b JOIN wards w ON b.ward_id = w.id SET b.ward = w.name');

        Schema::table('beds', function (Blueprint $table) {
            $table->dropForeign(['ward_id']);
            $table->dropColumn('ward_id');
        });

        Schema::dropIfExists('wards');
    }
};
