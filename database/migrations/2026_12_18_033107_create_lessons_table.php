<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('type');
            $table->unsignedInteger('position');
            $table->boolean('is_preview')->default(false);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->longText('content')->nullable();
            $table->string('youtube_video_id')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['section_id', 'position']);
            $table->unique(['section_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
