<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cash')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNotIn('payment_method', ['COD', 'QRIS'])->exists()) {
            throw new \RuntimeException('Payment methods beyond COD and QRIS exist; the column cannot safely be reverted.');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_method', ['COD', 'QRIS'])->default('COD')->change();
        });
    }
};
