<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remade_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users');
            $table->string('title', 150);
            $table->text('caption');
            $table->uuid('submission_key')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['author_id', 'submission_key']);
        });

        Schema::create('item_remade_post', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained();
            $table->foreignId('remade_post_id')->constrained()->cascadeOnDelete();
            $table->primary(['item_id', 'remade_post_id']);
        });

        Schema::create('remade_post_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remade_post_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remade_post_photos');
        Schema::dropIfExists('item_remade_post');
        Schema::dropIfExists('remade_posts');
    }
};
