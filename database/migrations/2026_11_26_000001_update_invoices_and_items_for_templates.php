<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Pastikan transaksi_id dan terms_pembayaran nullable agar konsisten dengan mode manual
            $table->unsignedBigInteger('transaksi_id')->nullable()->change();
            $table->string('terms_pembayaran')->nullable()->change();

            $table->string('tipe_invoice', 30)->default('hexa')->after('usaha_id');
            $table->string('dari_nama')->nullable()->after('tipe_invoice');
            $table->text('dari_alamat')->nullable()->after('dari_nama');
            $table->date('tanggal_invoice')->nullable()->after('nomor_invoice');
            $table->string('atas_nama_rekening')->nullable()->after('nomor_rekening');
            $table->string('npwp', 50)->nullable()->after('atas_nama_rekening');
            $table->string('diskon_type', 20)->default('percent')->after('jumlah_pajak');
            $table->decimal('diskon_value', 15, 2)->default(0)->after('diskon_type');
            $table->boolean('include_tax_note')->default(false)->after('diskon_value');
            $table->string('catatan_pajak')->nullable()->after('include_tax_note');
            $table->string('nama_penandatangan')->nullable()->after('catatan_pajak');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->date('tanggal_item')->nullable()->after('description');
            $table->decimal('qty', 10, 2)->default(1)->change();
            $table->string('satuan', 50)->nullable()->after('qty');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_invoice',
                'dari_nama',
                'dari_alamat',
                'tanggal_invoice',
                'atas_nama_rekening',
                'npwp',
                'diskon_type',
                'diskon_value',
                'include_tax_note',
                'catatan_pajak',
                'nama_penandatangan',
            ]);
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['tanggal_item', 'satuan']);
            $table->integer('qty')->change();
        });
    }
};
