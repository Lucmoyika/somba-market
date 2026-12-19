<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_application_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 40);
            $table->string('visibility', 12);
            $table->string('disk', 40);
            $table->string('path', 512)->unique();
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('replaced_by')->nullable()->constrained('vendor_application_attachments')->restrictOnDelete();
            $table->timestamps();

            $table->index(['vendor_id', 'type', 'created_at']);
            $table->index(['store_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_application_attachments');
    }
};
