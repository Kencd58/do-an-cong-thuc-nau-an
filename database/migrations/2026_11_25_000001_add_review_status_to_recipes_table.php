<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('recipes') && ! Schema::hasColumn('recipes', 'reviewStatus')) {
            Schema::table('recipes', function (Blueprint $table) {
                $table->string('reviewStatus', 12)->default('approved')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recipes') && Schema::hasColumn('recipes', 'reviewStatus')) {
            Schema::table('recipes', function (Blueprint $table) {
                $table->dropIndex(['reviewStatus']);
                $table->dropColumn('reviewStatus');
            });
        }
    }
};
