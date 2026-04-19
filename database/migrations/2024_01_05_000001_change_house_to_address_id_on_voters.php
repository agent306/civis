<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->dropColumn('house');
            $table->uuid('address_id')->nullable()->after('age');
            $table->foreign('address_id')->references('id')->on('addresses')->nullOnDelete();
            $table->index('address_id');
        });
    }

    public function down(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->dropForeign(['address_id']);
            $table->dropIndex(['address_id']);
            $table->dropColumn('address_id');
            $table->string('house')->nullable()->after('age');
        });
    }
};
