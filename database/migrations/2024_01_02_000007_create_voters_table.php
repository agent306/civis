<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voters', function (Blueprint $table) {
            $table->string('voter_id')->primary();
            $table->string('name');
            $table->text('photo')->nullable();
            $table->enum('gender', ['M', 'F']);
            $table->string('mobile')->nullable();
            $table->integer('age')->nullable();
            $table->string('house')->nullable();
            $table->foreignId('party_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('island_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('voter_box_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX voters_voter_id_trgm ON voters USING gin (voter_id gin_trgm_ops)');
            DB::statement('CREATE INDEX voters_name_trgm ON voters USING gin (name gin_trgm_ops)');
            DB::statement('CREATE INDEX voters_mobile_trgm ON voters USING gin (mobile gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voters');
    }
};
