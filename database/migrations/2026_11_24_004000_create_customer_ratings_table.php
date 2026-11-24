<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 100);
            $table->unsignedTinyInteger('rating');
            $table->timestamps();
            $table->unique(['user_id', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_ratings');
    }
};
