<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat')->nullable()->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('jenis_surat');
            $table->text('keterangan');
            $table->enum('status', ['draft', 'proses', 'selesai', 'ditolak', 'dibatalkan'])->default('draft');
            $table->timestamp('tanggal_pengajuan')->useCurrent();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->string('file_surat')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->integer('lama_proses_hari')->nullable()->comment('Lama proses dalam hari');
            $table->boolean('is_urgent')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};