<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->string('status', 30)->default('pending')->change();
        });

        Schema::create('vendor_application_review_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('vendors')->whereNotIn('status', ['pending', 'active', 'suspended'])->exists()) {
            throw new \RuntimeException('Vendor review statuses must be resolved before rolling back this migration.');
        }

        Schema::table('vendors', function (Blueprint $table): void {
            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending')->change();
        });

        Schema::dropIfExists('vendor_application_review_events');
    }
};
