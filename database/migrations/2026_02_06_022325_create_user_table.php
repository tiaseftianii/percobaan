<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('nik', 16)->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->text('alamat');
            $table->string('tempat_lahir', 100)->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('status_pernikahan', 20)->nullable();
            $table->string('pekerjaan', 50)->nullable();
            $table->string('no_telepon', 15);
            $table->string('foto_profil')->nullable();
            $table->enum('status_verifikasi', ['belum', 'proses', 'terverifikasi'])->default('belum');
            $table->enum('role', ['warga', 'admin', 'staff'])->default('warga');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};