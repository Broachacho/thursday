<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordinance_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordinance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['ordinance_id', 'user_id']);
        });

        DB::table('ordinances')->whereNotNull('published_by')->orderBy('id')->chunkById(100, function ($ordinances) {
            foreach ($ordinances as $ordinance) {
                $userId = DB::table('users')
                    ->where('role', 'sb_member')
                    ->where('name', $ordinance->published_by)
                    ->orderBy('id')
                    ->value('id');

                if ($userId !== null) {
                    DB::table('ordinance_authors')->insert([
                        'ordinance_id' => $ordinance->id,
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        Schema::table('ordinances', function (Blueprint $table) {
            $table->text('published_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('ordinances')->whereRaw('CHAR_LENGTH(published_by) > 255')->exists()) {
            throw new \RuntimeException('Cannot restore published_by to varchar(255): at least one author list exceeds 255 characters.');
        }

        Schema::table('ordinances', function (Blueprint $table) {
            $table->string('published_by')->nullable()->change();
        });

        Schema::dropIfExists('ordinance_authors');
    }
};
