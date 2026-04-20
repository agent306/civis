<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
    }

    public function down(): void
    {
        Schema::dropIfExists('voter_visits');
    }
};
