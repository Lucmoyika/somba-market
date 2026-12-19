<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_fee_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('delivery_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->timestamp('validated_at');
            $table->timestamps();

            $table->index(['delivery_user_id', 'currency', 'validated_at']);
        });

        Schema::create('delivery_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->string('payment_method', 50);
            $table->string('reference', 120)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->date('settlement_date');
            $table->timestamp('processed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['delivery_user_id', 'currency', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_settlements');
        Schema::dropIfExists('delivery_fee_earnings');
    }
};
