<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'favorite_rider')) {
                $table->string('favorite_rider')->nullable();
            }

            if (!Schema::hasColumn('users', 'watched_count')) {
                $table->unsignedInteger('watched_count')->default(0);
            }
        });
    }

    public function down(): void
    {
        $columns = [];

        if (Schema::hasColumn('users', 'favorite_rider')) {
            $columns[] = 'favorite_rider';
        }

        if (Schema::hasColumn('users', 'watched_count')) {
            $columns[] = 'watched_count';
        }

        if ($columns) {
            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
