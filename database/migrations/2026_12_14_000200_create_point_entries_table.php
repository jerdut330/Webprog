<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('reason', 64);
            $table->bigInteger('points');
            $table->foreignId('item_id')->nullable()->constrained();
            // Keep the source ID even after a post is deleted.
            $table->unsignedBigInteger('remade_post_id')->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'reason']);
            $table->unique(['remade_post_id', 'reason']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_entries');
    }
};
