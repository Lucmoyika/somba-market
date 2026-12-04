<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_bookings', function (Blueprint $table) {
            $table->string('request_mode', 10)->default('quote')->index();
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->decimal('provider_amount', 12, 2)->nullable();
            $table->char('provider_currency', 3)->nullable();
            $table->text('provider_message')->nullable();
            $table->timestamp('provider_responded_at')->nullable();
            $table->timestamp('quote_valid_until')->nullable();
            $table->timestamp('accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'request_mode',
                'unit_price',
                'currency',
                'provider_amount',
                'provider_currency',
                'provider_message',
                'provider_responded_at',
                'quote_valid_until',
                'accepted_at',
            ]);
        });
    }
};
