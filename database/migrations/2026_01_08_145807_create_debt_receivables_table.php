<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('debt_receivables', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['hutang', 'piutang']);
            $table->string('nama');
            $table->date('tanggal');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('bulan_tahun', 7);
            $table->foreignId('bank_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai_total', 15, 2);
            $table->decimal('sudah_bayar', 15, 2)->default(0);
            $table->decimal('sisa', 15, 2);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['lunas', 'belum'])->default('belum');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debt_receivables');
    }
};
