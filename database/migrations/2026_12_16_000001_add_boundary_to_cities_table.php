<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            if (! Schema::hasColumn('cities', 'coordinates')) {
                $table->json('coordinates')->nullable()->after('city_code');
            }
            if (! Schema::hasColumn('cities', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('coordinates');
            }
            if (! Schema::hasColumn('cities', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            foreach (['longitude', 'latitude', 'coordinates'] as $column) {
                if (Schema::hasColumn('cities', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
