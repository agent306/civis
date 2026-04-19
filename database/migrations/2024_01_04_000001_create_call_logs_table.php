<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->string('voter_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('outcome');
            $table->text('notes')->nullable();
            $table->timestamp('callback_at')->nullable();
            $table->timestamps();

            $table->foreign('voter_id')->references('voter_id')->on('voters')->cascadeOnDelete();
            $table->index(['user_id', 'callback_at']);
            $table->index('callback_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_logs');
    }
};
