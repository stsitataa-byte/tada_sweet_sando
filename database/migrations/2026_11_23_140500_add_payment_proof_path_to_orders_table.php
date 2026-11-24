<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'payment_proof_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('payment_proof_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'payment_proof_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('payment_proof_path');
            });
        }
    }
};
