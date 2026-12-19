<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('is_store_category')->default(false)->index();
        });

        Schema::table('stores', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('commune', 120)->nullable();
            $table->string('neighborhood', 120)->nullable();
            $table->string('avenue', 160)->nullable();
            $table->string('parcel_number', 80)->nullable();
            $table->string('landmark', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['commune', 'neighborhood', 'avenue', 'parcel_number', 'landmark']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex(['is_store_category']);
            $table->dropColumn('is_store_category');
        });
    }
};
