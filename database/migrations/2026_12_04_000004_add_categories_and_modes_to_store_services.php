<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['parent_id', 'is_active', 'sort_order']);
        });

        Schema::table('store_services', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('booking_mode', 20)->default('quote')->index();
            $table->string('pricing_type', 20)->default('quote');
            $table->boolean('is_featured')->default(false)->index();

            $table->index(['category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('store_services', function (Blueprint $table) {
            $table->dropIndex(['category_id', 'status']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['booking_mode', 'pricing_type', 'is_featured']);
        });

        Schema::dropIfExists('service_categories');
    }
};
