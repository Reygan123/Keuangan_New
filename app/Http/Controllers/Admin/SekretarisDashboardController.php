<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeritaAcara;
use App\Models\Faktur;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\Nota;
use App\Models\Receipt;
use App\Models\Surat;
use App\Models\SuratAudiensi;
use App\Models\SuratPemberitahuan;
use App\Models\SuratPenawaran;
use App\Models\SuratPenyerahan;
use App\Models\SuratPernyataan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SekretarisDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $usahas = $user->usahas()->orderBy('nama')->get();

        $selectedUsahaId = $request->get('usaha_id');
        $currentUsaha = $selectedUsahaId
            ? $usahas->firstWhere('id', (int) $selectedUsahaId)
            : $usahas->first();

        $usahaId = $currentUsaha?->id;

        if (!$usahaId) {
            $statsDokumen = [
                'invoices' => 0,
                'fakturs' => 0,
                'kuitansis' => 0,
                'penawarans' => 0,
                'receipts' => 0,
                'notas' => 0,
            ];
            $statsSurat = [
                'audiensi' => 0,
                'penyerahan' => 0,
                'pemberitahuan' => 0,
                'pernyataan' => 0,
                'berita_acara' => 0,
                'arsip_surat' => 0,
            ];
            $recentDokumens = collect();
            $recentSurats = collect();
        } else {
            $statsDokumen = [
                'invoices' => Invoice::where('usaha_id', $usahaId)->count(),
                'fakturs' => Faktur::where('usaha_id', $usahaId)->count(),
                'kuitansis' => Kuitansi::where('usaha_id', $usahaId)->count(),
                'penawarans' => SuratPenawaran::where('usaha_id', $usahaId)->count(),
                'receipts' => Receipt::where('usaha_id', $usahaId)->count(),
                'notas' => Nota::where('usaha_id', $usahaId)->count(),
            ];

            $statsSurat = [
                'audiensi' => SuratAudiensi::where('usaha_id', $usahaId)->count(),
                'penyerahan' => SuratPenyerahan::where('usaha_id', $usahaId)->count(),
                'pemberitahuan' => SuratPemberitahuan::where('usaha_id', $usahaId)->count(),
                'pernyataan' => SuratPernyataan::where('usaha_id', $usahaId)->count(),
                'berita_acara' => BeritaAcara::where('usaha_id', $usahaId)->count(),
                'arsip_surat' => Surat::where('usaha_id', $usahaId)->count(),
            ];

            $recentDokumens = collect()
                ->merge(
                    SuratPenawaran::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Penawaran',
                        'badge' => 'bg-indigo-50 text-indigo-700',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => $m->kepada_nama . ' — ' . $m->perihal,
                        'created_at' => $m->created_at,
                        'url' => route('admin.penawaran.show', $m->id),
                    ])
                )
                ->merge(
                    Invoice::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Invoice',
                        'badge' => 'bg-blue-50 text-blue-700',
                        'nomor' => $m->nomor_invoice,
                        'keterangan' => $m->to_client_name ?: '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.invoices.show', $m->id),
                    ])
                )
                ->merge(
                    Faktur::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Faktur',
                        'badge' => 'bg-emerald-50 text-emerald-700',
                        'nomor' => $m->nomor_faktur,
                        'keterangan' => $m->kepada_nama ?: '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.faktur.show', $m->id),
                    ])
                )
                ->merge(
                    Kuitansi::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Kuitansi',
                        'badge' => 'bg-amber-50 text-amber-700',
                        'nomor' => $m->nomor_kuitansi,
                        'keterangan' => $m->telah_terima_dari ?: '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.kuitansi.show', $m->id),
                    ])
                )
                ->sortByDesc('created_at')
                ->take(6)
                ->values();

            $recentSurats = collect()
                ->merge(
                    SuratAudiensi::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Audiensi',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => trim($m->kepada_jabatan . ' — ' . $m->perihal),
                        'status' => $m->layout_mode ?? 'standard',
                        'created_at' => $m->created_at,
                        'url' => route('admin.surat-audiensi.show', $m->id),
                    ])
                )
                ->merge(
                    SuratPenyerahan::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Penyerahan',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => $m->perihal ?: '-',
                        'status' => $m->status ?? '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.surat-penyerahan.show', $m->id),
                    ])
                )
                ->merge(
                    SuratPemberitahuan::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Pemberitahuan',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => $m->judul_indonesia ?: $m->kepada ?: '-',
                        'status' => $m->status ?? '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.surat-pemberitahuan.show', $m->id),
                    ])
                )
                ->merge(
                    SuratPernyataan::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Pernyataan',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => $m->nama_lengkap ?: '-',
                        'status' => $m->status ?? '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.surat-pernyataan.show', $m->id),
                    ])
                )
                ->merge(
                    BeritaAcara::where('usaha_id', $usahaId)->latest()->take(4)->get()->map(fn ($m) => [
                        'jenis' => 'Berita Acara',
                        'nomor' => $m->nomor_surat,
                        'keterangan' => $m->judul ?: '-',
                        'status' => $m->status ?? '-',
                        'created_at' => $m->created_at,
                        'url' => route('admin.berita-acara.show', $m->id),
                    ])
                )
                ->sortByDesc('created_at')
                ->take(6)
                ->values();
        }

        return view('admin.sekretaris.dashboard', compact(
            'user',
            'usahas',
            'currentUsaha',
            'statsDokumen',
            'statsSurat',
            'recentDokumens',
            'recentSurats'
        ));
    }
}
