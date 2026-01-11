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
        Schema::create('expense_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('bulan_tahun', 7);
            $table->enum('transaksi', ['cash', 'transfer']);
            $table->text('uraian');
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai', 15, 2);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['bulan_tahun', 'category_id']);
            $table->index(['bulan_tahun', 'bank_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense_transactions');
    }
};
