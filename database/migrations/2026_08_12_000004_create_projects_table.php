<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('description')->nullable();

            // Fallback cover: an absolute URL or a path on the "public" disk, used when
            // no media-library "cover" file has been uploaded (seeds, imports, externals).
            $table->string('cover_image')->nullable();

            // [{ "url": "https://youtu.be/...", "title": "Demo" }, ...]
            $table->json('embeds')->nullable();

            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();

            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['published_at', 'order']);
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
