<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('alumnis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->integer('tahun_lulus')->nullable();
            $table->string('universitas')->nullable(); // Ditambahkan untuk keterangan PTN
            $table->string('jurusan')->nullable();
            $table->string('dokumen_path')->nullable(); // file pendukung
            $table->longText('foto_base64')->nullable(); // Menampung hasil jepretan atau image base64 untuk mempermudah tanpa repot storage link, atau bisa pakai path
            $table->string('foto_path')->nullable(); // jika upload lewat file
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumnis');
    }
};
