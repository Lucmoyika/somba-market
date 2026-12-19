<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('assigned_delivery_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['assigned_delivery_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['assigned_delivery_user_id', 'status']);
            $table->dropConstrainedForeignId('assigned_delivery_user_id');
        });
    }
};
