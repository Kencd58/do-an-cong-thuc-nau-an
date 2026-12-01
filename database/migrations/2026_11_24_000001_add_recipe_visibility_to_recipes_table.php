<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('recipes') && ! Schema::hasColumn('recipes', 'isHidden')) {
            Schema::table('recipes', function (Blueprint $table) {
                $table->boolean('isHidden')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recipes') && Schema::hasColumn('recipes', 'isHidden')) {
            Schema::table('recipes', function (Blueprint $table) {
                $table->dropIndex(['isHidden']);
                $table->dropColumn('isHidden');
            });
        }
    }
};
