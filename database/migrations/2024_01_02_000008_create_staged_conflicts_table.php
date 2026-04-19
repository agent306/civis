<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staged_conflicts', function (Blueprint $table) {
            $table->id();
            $table->string('voter_id');
            $table->string('field');
            $table->text('current_value')->nullable();
            $table->text('imported_value')->nullable();
            $table->string('batch_id');
            $table->boolean('resolved')->default(false);
            $table->text('chosen_value')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'resolved']);
            $table->index('voter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staged_conflicts');
    }
};
