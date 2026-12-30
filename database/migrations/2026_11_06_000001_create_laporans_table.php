<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan')->nullable();
            $table->unsignedTinyInteger('triwulan')->nullable();
            $table->date('mulai');
            $table->date('akhir');
            $table->string('judul');
            $table->json('data');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tahun', 'jenis']);
        });
    }
    public function down(): void { Schema::dropIfExists('laporans'); }
};
