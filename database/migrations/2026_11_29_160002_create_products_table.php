<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('CDF');
            $table->unsignedInteger('stock')->default(0);
            $table->text('image_url')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();

            $table->unique(['store_id', 'sku']);
            $table->index(['category_id', 'status']);
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
