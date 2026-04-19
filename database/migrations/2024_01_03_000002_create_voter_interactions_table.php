<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voter_interactions', function (Blueprint $table) {
            $table->id();
            $table->string('voter_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('voting_preference')->nullable();
            $table->text('needs')->nullable();
            $table->text('other_details')->nullable();
            $table->timestamps();

            $table->foreign('voter_id')->references('voter_id')->on('voters')->cascadeOnDelete();
            $table->unique(['voter_id', 'user_id']);
            $table->index('voter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voter_interactions');
    }
};
