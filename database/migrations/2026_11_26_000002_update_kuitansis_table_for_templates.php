<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kuitansis', function (Blueprint $table) {
            $table->unsignedBigInteger('transaksi_id')->nullable()->change();
            $table->date('tanggal_pembayaran')->nullable()->change();
            $table->string('metode_pembayaran')->nullable()->change();

            $table->string('tipe_kuitansi', 30)->default('hexa')->after('usaha_id');
            $table->string('dari_nama')->nullable()->after('tipe_kuitansi');
            $table->string('no_rekening')->nullable()->after('dari_nama');
            $table->text('dari_alamat')->nullable()->after('no_rekening');
            $table->string('telah_terima_dari')->nullable()->after('tanggal_pembayaran');
            $table->text('untuk_pembayaran')->nullable()->after('jumlah_dibayar');
            $table->string('label_penandatangan')->nullable()->after('tanda_tangan_penerima');
            $table->string('jabatan_penandatangan')->nullable()->after('label_penandatangan');
        });
    }

    public function down(): void
    {
        Schema::table('kuitansis', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_kuitansi',
                'dari_nama',
                'no_rekening',
                'dari_alamat',
                'telah_terima_dari',
                'untuk_pembayaran',
                'label_penandatangan',
                'jabatan_penandatangan',
            ]);
        });
    }
};
