<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voter_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('consit')->unique();
            $table->string('box_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voter_boxes');
    }
};
