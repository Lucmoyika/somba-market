<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_financial_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->char('currency', 3);
            $table->decimal('item_subtotal', 14, 2);
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('commission_amount', 14, 2)->nullable();
            $table->decimal('seller_net_amount', 14, 2)->nullable();
            $table->decimal('delivery_fee', 14, 2)->nullable();
            $table->decimal('customer_total', 14, 2);
            $table->timestamps();

            $table->unique(['order_id', 'version']);
            $table->index(['currency', 'created_at']);
        });

        DB::table('orders')->orderBy('id')->chunk(500, function ($orders): void {
            foreach ($orders as $order) {
                DB::table('order_financial_snapshots')->insert([
                    'order_id' => $order->id,
                    'version' => 1,
                    'currency' => $order->currency,
                    'item_subtotal' => $order->subtotal,
                    'commission_rate' => null,
                    'commission_amount' => null,
                    'seller_net_amount' => null,
                    'delivery_fee' => $order->delivery_fee ?? null,
                    'customer_total' => $order->total,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_financial_snapshots');
    }
};
