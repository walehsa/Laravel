<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the blog posts table.
     */
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('cover')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->string('title_uk');
            $table->string('title_ru')->nullable();
            $table->text('excerpt_uk')->nullable();
            $table->text('excerpt_ru')->nullable();
            $table->longText('content_uk')->nullable();
            $table->longText('content_ru')->nullable();
            $table->string('meta_title_uk')->nullable();
            $table->string('meta_title_ru')->nullable();
            $table->text('meta_description_uk')->nullable();
            $table->text('meta_description_ru')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drop the blog posts table.
     */
    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
