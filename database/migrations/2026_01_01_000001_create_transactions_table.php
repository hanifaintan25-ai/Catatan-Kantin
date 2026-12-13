<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('type', 12)->index();          // pemasukan | pengeluaran
            $table->string('category', 30)->nullable();   // hanya untuk pengeluaran
            $table->string('description', 80);
            $table->unsignedBigInteger('amount');         // rupiah, tanpa desimal
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
