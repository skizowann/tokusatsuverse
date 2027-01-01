<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            // This migration runs before the series table migration.
            // Keep the indexed key here and enforce the relationship in application logic.
            $table->unsignedBigInteger('series_id')->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('video_url');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
