<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id()->comment('Primary key internal transaksi');
            $table->string('transaction_code', 32)
                ->unique()
                ->comment('ID unik transaksi bisnis dan referensi on-chain (mis. TXN-YYYYMMDD-XXXXXX)');
            $table->foreignId('reference_transaction_id')
                ->nullable()
                ->constrained('transactions')
                ->restrictOnDelete()
                ->comment('Referensi ke transaksi asli jika transaksi ini merupakan catatan koreksi');
            $table->string('name', 150)->comment('Nama atau judul transaksi keuangan');
            $table->enum('type', ['income', 'expense'])->comment('Jenis transaksi: income (Pemasukan) atau expense (Pengeluaran)');
            $table->decimal('amount', 15, 2)->comment('Nominal transaksi dalam Rupiah (Rp)');
            $table->string('category', 80)->comment('Kategori transaksi (Operasional, Penjualan, Utilitas, dll)');
            $table->date('transaction_date')->comment('Tanggal terjadinya transaksi (YYYY-MM-DD)');
            $table->text('description')->nullable()->comment('Keterangan tambahan atau alasan koreksi transaksi');
            $table->char('data_hash', 64)->comment('Hash SHA-256 heksadesimal 64 karakter dari payload JSON kanonis');
            $table->string('blockchain_tx_hash', 66)->nullable()->index()->comment('Hash transaksi Ethereum pada jaringan lokal Hardhat');
            $table->unsignedBigInteger('block_number')->nullable()->comment('Nomor blok tempat hash transaksi dicatat di blockchain');
            $table->timestamp('registered_at')->nullable()->comment('Waktu pencatatan transaksi pada blockchain');
            $table->enum('registration_status', ['pending', 'registered', 'failed'])
                ->default('pending')
                ->index()
                ->comment('Status sinkronisasi ke smart contract: pending, registered, atau failed');
            $table->text('registration_error')->nullable()->comment('Pesan error apabila registrasi ke blockchain gagal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
