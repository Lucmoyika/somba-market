<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->decimal('amount', 14, 2);
            $table->decimal('item_amount', 14, 2);
            $table->decimal('delivery_amount', 14, 2)->default(0);
            $table->decimal('commission_reversal', 14, 2);
            $table->decimal('seller_reversal', 14, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_method', 50)->nullable();
            $table->string('reference', 120)->nullable()->unique();
            $table->text('reason');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['payment_id', 'status']);
        });

        Schema::create('financial_audit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id');
            $table->string('action', 80);
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_audit_entries');
        Schema::dropIfExists('order_refunds');
    }
};
