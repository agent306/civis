<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staged_conflicts', function (Blueprint $table) {
            $table->json('meta')->nullable()->after('chosen_value');
        });
    }

    public function down(): void
    {
        Schema::table('staged_conflicts', function (Blueprint $table) {
            $table->dropColumn('meta');
        });
    }
};
