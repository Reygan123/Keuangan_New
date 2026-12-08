<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faktur;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\SuratAudiensi;
use App\Models\SuratPenawaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PDFController extends Controller
{
    // public function exportInvoice(Invoice $invoice)
    // {
    //     $currentUser = Auth::user();

    //     if (!$currentUser->usahas()->where('usahas.id', $invoice->usaha_id)->exists()) {
    //         abort(403, 'Unauthorized');
    //     }
    
    //     $invoice->load([
    //         'transaksi.pelanggan',
    //         'transaksi.supplier',
    //         'transaksi.detailProduks',
    //         'transaksi.label',
    //         'transaksi.akunPayment',
    //         'transaksi.akunLawan',
    //         'invoiceItems',
    //         'usaha'
    //     ]);

    //     $user = Auth::user();

    //     $templateName = 'pdf';
    //     if ($invoice->usaha && strtolower($invoice->usaha->nama) === 'jatidiri') {
    //         $templateName = 'jatidiri';
    //     }

    //     $pdf = Pdf::loadView('admin.invoices.' . $templateName, compact('invoice', 'user'));
      
    //     return $pdf->download('invoice' . $invoice->nama_bank . '.pdf');
    // }
    public function exportInvoice(Invoice $invoice)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $invoice->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $invoice->load([
            'transaksi.pelanggan',
            'transaksi.supplier',
            'transaksi.detailProduks.product',
            'transaksi.label',
            'transaksi.akunPayment',
            'transaksi.akunLawan',
            'invoiceItems',
            'usaha',
        ]);

        $user = Auth::user();

        $templateName = match ($invoice->resolved_tipe) {
            Invoice::TIPE_JATIDIRI_1 => 'jatidiri',
            Invoice::TIPE_JATIDIRI_2 => 'jatidiri2',
            default => 'pdf',
        };

        $pdf = Pdf::loadView('admin.invoices.' . $templateName, [
            'invoice' => $invoice,
            'user' => $user,
            'isWebPreview' => false,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('dpi', 72);
        $pdf->setOption('enable_html5_parser', true);
        $pdf->setOption('enable_remote', true);

        $filename = 'invoice_' . str_replace(['/', '\\'], '_', $invoice->nomor_invoice) . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportKuitansi(Kuitansi $kuitansi)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $kuitansi->load([
            'transaksi.pelanggan',
            'transaksi.supplier',
            'transaksi.detailProduks.product',
            'transaksi.label',
            'transaksi.akunPayment',
            'transaksi.akunLawan',
            'usaha',
        ]);

        $user = Auth::user();
        $templateName = $kuitansi->resolved_tipe === Kuitansi::TIPE_JATIDIRI ? 'print' : 'printhexagon';
        $terbilang = $kuitansi->terbilang_text;

        $pdf = Pdf::loadView('admin.kuitansi.' . $templateName, [
            'kuitansi' => $kuitansi,
            'user' => $user,
            'terbilang' => $terbilang,
            'isWebPreview' => false,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('dpi', 72);
        $pdf->setOption('enable_html5_parser', true);
        $pdf->setOption('enable_remote', true);

        $filename = 'kuitansi_' . str_replace(['/', '\\'], '_', $kuitansi->nomor_kuitansi) . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportFaktur(Faktur $faktur)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $faktur->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $faktur->load([
            'transaksi.pelanggan',
            'transaksi.supplier',
            'items',
            'usaha',
        ]);

        $pdf = Pdf::loadView('admin.faktur.pdf', [
            'faktur' => $faktur,
            'isWebPreview' => false,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('dpi', 72);
        $pdf->setOption('enable_html5_parser', true);
        $pdf->setOption('enable_remote', true);

        $filename = 'faktur_' . str_replace(['/', '\\'], '_', $faktur->nomor_faktur) . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportPenawaran(SuratPenawaran $penawaran)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $penawaran->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $penawaran->load(['items', 'usaha']);

        $pdf = Pdf::loadView('admin.penawaran.pdf', [
            'penawaran' => $penawaran,
            'isWebPreview' => false,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('dpi', 72);
        $pdf->setOption('enable_html5_parser', true);
        $pdf->setOption('enable_remote', true);

        $filename = 'surat_penawaran_' . str_replace(['/', '\\'], '_', $penawaran->nomor_surat) . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportAudiensi(SuratAudiensi $suratAudiensi)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $suratAudiensi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $suratAudiensi->load('usaha');

        $pdf = Pdf::loadView('admin.surat-audiensi.pdf', [
            'audiensi' => $suratAudiensi,
            'isWebPreview' => false,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('dpi', 72);
        $pdf->setOption('enable_html5_parser', true);
        $pdf->setOption('enable_remote', true);

        $filename = 'surat_audiensi_' . str_replace(['/', '\\'], '_', $suratAudiensi->nomor_surat) . '.pdf';

        return $pdf->stream($filename);
    }

 // =========================
    // 🔥 FUNCTION TERBILANG
    // =========================
    private function terbilang($angka)
    {
        $angka = abs($angka);
        $baca = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];

        if ($angka < 12) {
            return $baca[$angka];
        } elseif ($angka < 20) {
            return $this->terbilang($angka - 10) . " Belas";
        } elseif ($angka < 100) {
            return $this->terbilang($angka / 10) . " Puluh " . $this->terbilang($angka % 10);
        } elseif ($angka < 200) {
            return "Seratus " . $this->terbilang($angka - 100);
        } elseif ($angka < 1000) {
            return $this->terbilang($angka / 100) . " Ratus " . $this->terbilang($angka % 100);
        } elseif ($angka < 2000) {
            return "Seribu " . $this->terbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            return $this->terbilang($angka / 1000) . " Ribu " . $this->terbilang($angka % 1000);
        } elseif ($angka < 1000000000) {
            return $this->terbilang($angka / 1000000) . " Juta " . $this->terbilang($angka % 1000000);
        } else {
            return "Angka terlalu besar";
        }
    }
}