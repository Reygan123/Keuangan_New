<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\AturanAutomationController;
use App\Http\Controllers\Admin\AturanPajakController;
use App\Http\Controllers\Admin\BeritaAcaraController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DokumenController;
use App\Http\Controllers\Admin\FakturController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\JenisSuratController;
use App\Http\Controllers\Admin\JurnalUmumController;
use App\Http\Controllers\Admin\KaryawanController;
use App\Http\Controllers\Admin\KategoriHppController;
use App\Http\Controllers\Admin\KategoriHppTambahanController;
use App\Http\Controllers\Admin\KuitansiController;
use App\Http\Controllers\Admin\LabelTransaksiController;
use App\Http\Controllers\Admin\MutasiRekeningController;
use App\Http\Controllers\Admin\NotaController;
use App\Http\Controllers\Admin\PDFController;
use App\Http\Controllers\Admin\PajakController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PembayaranDimukaController;
use App\Http\Controllers\Admin\PenawaranController;
use App\Http\Controllers\Admin\SuratAudiensiController;
use App\Http\Controllers\Admin\PenyusutanController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\QuickExpenseController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\Admin\SekretarisDashboardController;
use App\Http\Controllers\Admin\SlipGajiController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\Admin\SuratPemberitahuanController;
use App\Http\Controllers\Admin\SuratPenyerahanController;
use App\Http\Controllers\Admin\SuratPernyataanController;
use App\Http\Controllers\Admin\TransaksiKasBankController;
use App\Http\Controllers\Admin\TransaksiPembelianController;
use App\Http\Controllers\Admin\TransaksiPenjualanController;
use App\Http\Controllers\Admin\TransaksiProduksiController;
use App\Http\Controllers\Admin\UsahaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Mobile QR Upload Endpoints (Diakses langsung via Smartphone saat scan QR)
Route::get('quick-expense/mobile/{token}', [QuickExpenseController::class, 'mobileForm'])->name('quick-expense.mobile');
Route::post('quick-expense/mobile/{token}', [QuickExpenseController::class, 'mobileUpload'])->name('quick-expense.mobile.upload');

Route::get('/dashboard', function () {
    $user = Auth::user();
    if ($user && $user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    if ($user && $user->isSekretaris()) {
        return redirect()->route('admin.sekretaris.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ======================== ROUTE KHUSUS ADMIN PENUH ========================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', UserController::class)->except(['show']);

    Route::resource('usahas', UsahaController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('usahas/{usaha}/edit', [UsahaController::class, 'edit'])->name('admin.usahas.edit');

    Route::resource('pelanggans', PelangganController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('label_transaksis', LabelTransaksiController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('akuns', AkunController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('aturan_automations', AturanAutomationController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('aturan-automations-by-usaha', [AturanAutomationController::class, 'getDataByUsaha'])->name('admin.aturan-automations-by-usaha');

    Route::resource('kategori_hpps', KategoriHppController::class);
    Route::resource('kategori_hpp_tambahan', KategoriHppTambahanController::class);
    Route::get('kategori-hpp-by-usaha', [KategoriHppTambahanController::class, 'getKategoriHppByUsaha'])->name('admin.kategori-hpp-by-usaha');

    Route::resource('products', ProductController::class);
    Route::get('kategori-hpp-by-usaha-product', [ProductController::class, 'getKategoriHppByUsaha'])->name('admin.kategori-hpp-by-usaha-product');

    Route::resource('penjualans', TransaksiPenjualanController::class);
    Route::resource('pembelians', TransaksiPembelianController::class);
    Route::resource('produksi', TransaksiProduksiController::class)->only(['create', 'store']);

    // Pengeluaran Cepat (Quick Expense) with QR, Kode COA & Google Drive
    Route::get('quick-expense', [QuickExpenseController::class, 'index'])->name('quick-expense.index');
    Route::post('quick-expense', [QuickExpenseController::class, 'store'])->name('quick-expense.store');
    Route::get('quick-expense/generate-token', [QuickExpenseController::class, 'generateToken'])->name('quick-expense.generate-token');
    Route::get('quick-expense/check-token/{token}', [QuickExpenseController::class, 'checkToken'])->name('quick-expense.check-token');
    Route::post('quick-expense/gdrive-settings', [QuickExpenseController::class, 'saveGdriveSettings'])->name('quick-expense.gdrive-settings');
    Route::get('quick-expense/google/redirect', [QuickExpenseController::class, 'googleRedirect'])->name('quick-expense.google.redirect');
    Route::get('quick-expense/google/callback', [QuickExpenseController::class, 'googleCallback'])->name('quick-expense.google.callback');

    Route::prefix('kasbank/{tipe}')->name('kasbank.')->group(function () {
        Route::get('/', [TransaksiKasBankController::class, 'index'])->name('index');
        Route::get('/create', [TransaksiKasBankController::class, 'create'])->name('create');
        Route::post('/', [TransaksiKasBankController::class, 'store'])->name('store');
        Route::get('/{kasbank}/show', [TransaksiKasBankController::class, 'show'])->name('show');
        Route::get('/{kasbank}/edit', [TransaksiKasBankController::class, 'edit'])->name('edit');
        Route::put('/{kasbank}', [TransaksiKasBankController::class, 'update'])->name('update');
        Route::delete('/{kasbank}', [TransaksiKasBankController::class, 'destroy'])->name('destroy');
    });

    Route::resource('mutasi_rekening', MutasiRekeningController::class);

    Route::get('akuns/coa', [AkunController::class, 'coa'])->name('akuns.coa');
    Route::get('laporan/laba-rugi', [AkunController::class, 'labaRugi'])->name('laporan.laba_rugi');
    Route::get('laporan/neraca', [AkunController::class, 'neraca'])->name('laporan.neraca');
    Route::get('laporan/arus-kas', [AkunController::class, 'arusKas'])->name('laporan.arus_kas');
    Route::get('laporan/ekuitas', [AkunController::class, 'perubahanEkuitas'])->name('laporan.perubahan_ekuitas');
    Route::get('laporan/buku-kas', [AkunController::class, 'bukuKas'])->name('laporan.buku_kas');
    Route::get('laporan/buku-besar', [AkunController::class, 'bukuBesar'])->name('laporan.buku_besar');
    Route::get('laporan/grafik-transaksi', [AkunController::class, 'grafikTransaksi'])->name('laporan.grafik_transaksi');

    Route::get('laporan/jurnal-umum', [JurnalUmumController::class, 'index'])->name('laporan.jurnal_umum');
    Route::put('jurnal-umum/{id}/adjust', [JurnalUmumController::class, 'updateToAdjustment'])->name('jurnal-umum.adjust');
    Route::get('jurnal-umum/import', [JurnalUmumController::class, 'importForm'])->name('jurnal-umum.import.form');
    Route::post('jurnal-umum/import/preview', [JurnalUmumController::class, 'importPreview'])->name('jurnal-umum.import.preview');
    Route::post('jurnal-umum/import/execute', [JurnalUmumController::class, 'importExecute'])->name('jurnal-umum.import.execute');
    Route::get('jurnal-penyesuaian/create', [JurnalUmumController::class, 'createPenyesuaian'])->name('jurnal-penyesuaian.create');
    Route::post('jurnal-penyesuaian', [JurnalUmumController::class, 'storePenyesuaian'])->name('jurnal-penyesuaian.store');
    Route::delete('jurnal-penyesuaian/{id}', [JurnalUmumController::class, 'destroyPenyesuaian'])->name('jurnal-penyesuaian.destroy');

    Route::get('laporan/perubahan-ekuitas-v2', [AkunController::class, 'perubahanEkuitasV2'])->name('laporan.perubahan_ekuitas_v2');

    Route::get('jurnal-penyesuaian', [JurnalUmumController::class, 'indexPenyesuaian'])->name('jurnal-penyesuaian');
    Route::get('laporan/neraca-lajur', [AkunController::class, 'neracaLajur'])->name('laporan.neraca_lajur');

    Route::resource('aturan_pajaks', AturanPajakController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('laporan/pajak', [PajakController::class, 'rekap'])->name('laporan.pajak');
    Route::post('laporan/pajak/{id}/setor', [PajakController::class, 'setor'])->name('laporan.pajak.setor');
    Route::post('laporan/pajak/setor-massal', [PajakController::class, 'setorMassal'])->name('laporan.pajak.setor-massal');
    Route::get('laporan/pajak/export', [PajakController::class, 'export'])->name('laporan.pajak.export');

    Route::resource('penyusutan', PenyusutanController::class);
    Route::post('/penyusutan/proses', [PenyusutanController::class, 'prosesPenyusutan'])->name('penyusutan.proses');
    Route::get('/penyusutan/{id}/riwayat', [PenyusutanController::class, 'riwayat'])->name('penyusutan.riwayat');

    Route::resource('pembayaran-dimuka', PembayaranDimukaController::class);
    Route::post('/pembayaran-dimuka/proses', [PembayaranDimukaController::class, 'prosesAmortisasi'])->name('pembayaran-dimuka.proses');
    Route::get('/pembayaran-dimuka/{id}/riwayat', [PembayaranDimukaController::class, 'riwayat'])->name('pembayaran-dimuka.riwayat');

    Route::resource('karyawan', KaryawanController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('slip-gaji', SlipGajiController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::get('slip-gaji/{slipGaji}/preview-pdf', [SlipGajiController::class, 'previewPdf'])->name('slip-gaji.preview-pdf');
    Route::get('slip-gaji/{slipGaji}/download-pdf', [SlipGajiController::class, 'downloadPdf'])->name('slip-gaji.download-pdf');
});

// ======================== ROUTE DOKUMEN & SURAT (ADMIN + SEKRETARIS) ========================
Route::middleware(['auth', 'role:admin,sekretaris'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard-sekretaris', [SekretarisDashboardController::class, 'index'])->name('sekretaris.dashboard');

    Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen.index');

    Route::get('invoices/generate-nomor', [InvoiceController::class, 'generateNomor'])->name('invoices.generate-nomor');
    Route::resource('invoices', InvoiceController::class);
    Route::resource('nota', NotaController::class);
    Route::resource('receipts', ReceiptController::class);
    Route::get('kuitansi/generate-nomor', [KuitansiController::class, 'generateNomor'])->name('kuitansi.generate-nomor');
    Route::resource('kuitansi', KuitansiController::class);
    Route::get('faktur/generate-nomor', [FakturController::class, 'generateNomor'])->name('faktur.generate-nomor');
    Route::resource('faktur', FakturController::class);
    Route::get('penawaran/generate-nomor', [PenawaranController::class, 'generateNomor'])->name('penawaran.generate-nomor');
    Route::post('penawaran/ai-generate', [PenawaranController::class, 'aiGenerate'])->name('penawaran.ai-generate');
    Route::post('penawaran/ai-restyle', [PenawaranController::class, 'aiRestyle'])->name('penawaran.ai-restyle');
    Route::get('penawaran/{penawaran}/export-word', [PenawaranController::class, 'exportWord'])->name('penawaran.export-word');
    Route::resource('penawaran', PenawaranController::class);

    Route::get('invoices/{invoice}/export', [PDFController::class, 'exportInvoice'])->name('invoices.export');
    Route::get('kuitansi/{kuitansi}/export', [PDFController::class, 'exportKuitansi'])->name('kuitansi.export');
    Route::get('faktur/{faktur}/export', [PDFController::class, 'exportFaktur'])->name('faktur.export');
    Route::get('penawaran/{penawaran}/export', [PDFController::class, 'exportPenawaran'])->name('penawaran.export');

    Route::get('surat-audiensi/generate-nomor', [SuratAudiensiController::class, 'generateNomor'])->name('surat-audiensi.generate-nomor');
    Route::post('surat-audiensi/ai-generate', [SuratAudiensiController::class, 'aiGenerate'])->name('surat-audiensi.ai-generate');
    Route::post('surat-audiensi/ai-restyle', [SuratAudiensiController::class, 'aiRestyle'])->name('surat-audiensi.ai-restyle');
    Route::get('surat-audiensi/{suratAudiensi}/export', [PDFController::class, 'exportAudiensi'])->name('surat-audiensi.export');
    Route::get('surat-audiensi/{suratAudiensi}/export-word', [SuratAudiensiController::class, 'exportWord'])->name('surat-audiensi.export-word');
    Route::resource('surat-audiensi', SuratAudiensiController::class);

    Route::resource('surat-pernyataan', SuratPernyataanController::class);
    Route::get('surat-pernyataan/generate/nomor-surat', [SuratPernyataanController::class, 'generateNomorSurat'])
        ->name('surat-pernyataan.generate-nomor');
    Route::patch('surat-pernyataan/{suratPernyataan}/update-status', [SuratPernyataanController::class, 'updateStatus'])
        ->name('surat-pernyataan.update-status');
    Route::get('surat-pernyataan/{suratPernyataan}/download-pdf', [SuratPernyataanController::class, 'downloadPdf'])
        ->name('surat-pernyataan.download-pdf');
    Route::get('surat-pernyataan/{suratPernyataan}/preview-pdf', [SuratPernyataanController::class, 'previewPdf'])
        ->name('surat-pernyataan.preview-pdf');

    Route::resource('surat-pemberitahuan', SuratPemberitahuanController::class);
    Route::get('surat-pemberitahuan/generate/nomor-surat', [SuratPemberitahuanController::class, 'generateNomorSurat'])
        ->name('surat-pemberitahuan.generate-nomor');
    Route::patch('surat-pemberitahuan/{suratPemberitahuan}/update-status', [SuratPemberitahuanController::class, 'updateStatus'])
        ->name('surat-pemberitahuan.update-status');
    Route::get('surat-pemberitahuan/{suratPemberitahuan}/download-pdf', [SuratPemberitahuanController::class, 'downloadPdf'])
        ->name('surat-pemberitahuan.download-pdf');
    Route::get('surat-pemberitahuan/{suratPemberitahuan}/preview-pdf', [SuratPemberitahuanController::class, 'previewPdf'])
        ->name('surat-pemberitahuan.preview-pdf');
    Route::delete('surat-pemberitahuan/{suratPemberitahuan}/peserta/{pesertaMagang}', [SuratPemberitahuanController::class, 'destroyPeserta'])
        ->name('surat-pemberitahuan.peserta.destroy');

    Route::resource('surat-penyerahan', SuratPenyerahanController::class);
    Route::get('surat-penyerahan/generate/nomor-surat', [SuratPenyerahanController::class, 'generateNomorSurat'])
        ->name('surat-penyerahan.generate-nomor');
    Route::patch('surat-penyerahan/{suratPenyerahan}/update-status', [SuratPenyerahanController::class, 'updateStatus'])
        ->name('surat-penyerahan.update-status');
    Route::get('surat-penyerahan/{suratPenyerahan}/download-pdf', [SuratPenyerahanController::class, 'downloadPdf'])
        ->name('surat-penyerahan.download-pdf');
    Route::get('surat-penyerahan/{suratPenyerahan}/preview-pdf', [SuratPenyerahanController::class, 'previewPdf'])
        ->name('surat-penyerahan.preview-pdf');
    Route::delete('surat-penyerahan/{suratPenyerahan}/detail/{detailPenyerahan}', [SuratPenyerahanController::class, 'destroyDetail'])
        ->name('surat-penyerahan.detail.destroy');

    Route::resource('berita-acara', BeritaAcaraController::class);
    Route::get('berita-acara/generate/nomor-surat', [BeritaAcaraController::class, 'generateNomorSurat'])
        ->name('berita-acara.generate-nomor');
    Route::get('berita-acara/get-hari', [BeritaAcaraController::class, 'getHari'])
        ->name('berita-acara.get-hari');
    Route::patch('berita-acara/{beritaAcara}/update-status', [BeritaAcaraController::class, 'updateStatus'])
        ->name('berita-acara.update-status');
    Route::get('berita-acara/{beritaAcara}/download-pdf', [BeritaAcaraController::class, 'downloadPdf'])
        ->name('berita-acara.download-pdf');
    Route::get('berita-acara/{beritaAcara}/preview-pdf', [BeritaAcaraController::class, 'previewPdf'])
        ->name('berita-acara.preview-pdf');
    Route::delete('berita-acara/{beritaAcara}/akun/{beritaAcaraAkun}', [BeritaAcaraController::class, 'destroyAkun'])
        ->name('berita-acara.akun.destroy');

    Route::resource('jenis-surat', JenisSuratController::class);

    Route::resource('surat', SuratController::class);
    Route::get('surat/generate/nomor-surat', [SuratController::class, 'generateNomorSurat'])
        ->name('surat.generate-nomor');
    Route::post('surat/import', [SuratController::class, 'import'])
        ->name('surat.import');
    Route::get('surat/export', [SuratController::class, 'export'])
        ->name('surat.export');
    Route::get('surat/export-pdf', [SuratController::class, 'exportPdf'])
        ->name('surat.export-pdf');
});

require __DIR__.'/auth.php';
