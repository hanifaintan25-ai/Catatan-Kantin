<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);    // bulanan | harian
            $table->string('period', 10);  // 2026-09 atau 2026-09-20
            $table->unsignedBigInteger('amount');
            $table->timestamps();

            // Target tiap periode berdiri sendiri: satu baris per (jenis, periode).
            $table->unique(['type', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
