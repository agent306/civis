<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('name_dv');
            $table->integer('postalcode')->nullable();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->string('road')->nullable();
            $table->string('road_dv')->nullable();
            $table->foreignId('island_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX addresses_name_trgm ON addresses USING gin (name gin_trgm_ops)');
            DB::statement('CREATE INDEX addresses_name_dv_trgm ON addresses USING gin (name_dv gin_trgm_ops)');
            DB::statement('CREATE INDEX addresses_road_trgm ON addresses USING gin (road gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
