<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false)->index();
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false)->index();
        });

        $demoVendorIds = DB::table('vendors')
            ->where('email', 'vendor@example.com')
            ->orWhere('email', 'like', '%@somba-market.test')
            ->pluck('id');

        DB::table('vendors')->whereIn('id', $demoVendorIds)->update(['is_demo' => true]);
        DB::table('stores')
            ->whereIn('vendor_id', $demoVendorIds)
            ->orWhere('slug', 'somba-test-store')
            ->update(['is_demo' => true]);
        DB::table('products')
            ->whereIn('store_id', DB::table('stores')->where('is_demo', true)->select('id'))
            ->orWhere('slug', 'like', 'somba-test-%')
            ->orWhere('slug', 'like', 'somba-demo-%')
            ->orWhere('slug', 'like', 'demo-%')
            ->update(['is_demo' => true]);
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }
};
