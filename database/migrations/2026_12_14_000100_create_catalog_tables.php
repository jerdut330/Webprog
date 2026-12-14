<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->string('name')->unique();
            $table->decimal('density', 9, 3);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('material_id')->constrained();
            $table->foreignId('source_item_id')->nullable()->constrained('items');
            $table->foreignId('receiver_id')->nullable()->constrained('users');
            $table->string('title');
            $table->text('description');
            $table->string('project_of_origin')->nullable();
            $table->string('condition');
            $table->unsignedInteger('quantity');
            $table->decimal('width', 8, 2);
            $table->decimal('height', 8, 2);
            $table->decimal('thickness', 8, 2);
            $table->decimal('estimated_weight', 22, 9);
            $table->decimal('reported_weight', 10, 3)->nullable();
            $table->string('pickup_spot');
            $table->date('available_until')->nullable();
            $table->string('status')->default('available');
            $table->timestamp('given_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'hidden_at', 'available_until']);
        });

        Schema::create('item_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_photos');
        Schema::dropIfExists('items');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('categories');
    }
};
