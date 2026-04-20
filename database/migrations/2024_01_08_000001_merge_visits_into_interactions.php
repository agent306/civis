<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voter_interactions', function (Blueprint $table) {
            $table->dropUnique(['voter_id', 'user_id']);
            $table->string('visit_type')->nullable()->after('other_details');
            $table->timestamp('visited_at')->nullable()->after('visit_type');
        });

        // Migrate existing voter_visits data into voter_interactions
        if (Schema::hasTable('voter_visits')) {
            \Illuminate\Support\Facades\DB::statement("
                INSERT INTO voter_interactions (voter_id, user_id, other_details, visit_type, visited_at, created_at, updated_at)
                SELECT voter_id, user_id, notes, visit_type, visited_at, created_at, updated_at
                FROM voter_visits
            ");

            Schema::dropIfExists('voter_visits');
        }
    }

    public function down(): void
    {
        Schema::create('voter_visits', function (Blueprint $table) {
            $table->id();
            $table->string('voter_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('visit_type')->default('door_to_door');
            $table->text('notes')->nullable();
            $table->timestamp('visited_at')->useCurrent();
            $table->timestamps();

            $table->foreign('voter_id')->references('voter_id')->on('voters')->cascadeOnDelete();
            $table->index(['voter_id', 'visited_at']);
        });

        Schema::table('voter_interactions', function (Blueprint $table) {
            $table->dropColumn(['visit_type', 'visited_at']);
            $table->unique(['voter_id', 'user_id']);
        });
    }
};
