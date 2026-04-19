<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voter_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('voter_id');
            $table->foreignId('voter_box_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marked_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('voted_at');
            $table->timestamps();

            $table->foreign('voter_id')->references('voter_id')->on('voters')->cascadeOnDelete();
            $table->unique(['voter_id', 'voter_box_id']);
            $table->index(['voter_box_id', 'voted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voter_attendances');
    }
};
