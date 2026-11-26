<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('concern_categories') && Schema::hasColumn('concern_categories', 'keywords_fil')) {
            Schema::table('concern_categories', function (Blueprint $table) {
                $table->dropColumn('keywords_fil');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('concern_categories') && ! Schema::hasColumn('concern_categories', 'keywords_fil')) {
            Schema::table('concern_categories', function (Blueprint $table) {
                $table->json('keywords_fil')->nullable()->after('keywords_en');
            });
        }
    }
};
