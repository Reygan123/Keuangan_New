<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kuitansi;
use App\Models\Transaksi;
use App\Models\Usaha;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KuitansiController extends Controller
{
    private const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $selectedUsahaId = $request->get('usaha_id');

        $currentUsaha = $selectedUsahaId
            ? $currentUser->usahas()->where('usahas.id', $selectedUsahaId)->first()
            : $currentUser->usahas()->first();

        $usahas = $currentUser->usahas()->get();

        if (!$currentUsaha) {
            $kuitansis = collect();
        } else {
            $query = Kuitansi::with(['transaksi.pelanggan', 'transaksi.supplier', 'usaha'])
                ->where('usaha_id', $currentUsaha->id);

            if ($request->filled('tipe')) {
                $query->where('tipe_kuitansi', $request->get('tipe'));
            }

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_kuitansi', 'like', "%{$search}%")
                      ->orWhere('telah_terima_dari', 'like', "%{$search}%")
                      ->orWhere('untuk_pembayaran', 'like', "%{$search}%");
                });
            }

            $kuitansis = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        }

        return view('admin.kuitansi.index', compact('kuitansis', 'usahas', 'currentUsaha'));
    }

    public function create(Request $request)
    {
        $currentUser = Auth::user();
        $selectedUsahaId = $request->get('usaha_id');

        $currentUsaha = $selectedUsahaId
            ? $currentUser->usahas()->where('usahas.id', $selectedUsahaId)->first()
            : $currentUser->usahas()->first();

        $usahas = $currentUser->usahas()->get();

        $transaksis = $currentUsaha
            ? Transaksi::with(['pelanggan', 'supplier'])->where('usaha_id', $currentUsaha->id)->orderBy('tanggal', 'desc')->get()
            : collect();

        $defaultTipe = Kuitansi::defaultTypeForUsaha($currentUsaha);
        $defaultsByType = [
            Kuitansi::TIPE_HEXA => Kuitansi::defaultsForType(Kuitansi::TIPE_HEXA),
            Kuitansi::TIPE_JATIDIRI => Kuitansi::defaultsForType(Kuitansi::TIPE_JATIDIRI),
        ];

        return view('admin.kuitansi.create', compact(
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaultTipe',
            'defaultsByType'
        ));
    }

    public function generateNomor(Request $request)
    {
        $tanggal = $request->filled('tanggal_pembayaran')
            ? Carbon::parse($request->get('tanggal_pembayaran'))
            : Carbon::now();

        $bulanRomawi = self::ROMAN_MONTHS[(int) $tanggal->format('n')] ?? 'I';
        $tahun = $tanggal->format('Y');

        $existing = Kuitansi::where('nomor_kuitansi', 'like', "KW-%/{$tahun}")
            ->pluck('nomor_kuitansi');

        $maxSeq = 0;
        foreach ($existing as $num) {
            if (preg_match('/^KW-(\d+)\//i', $num, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $nomor = sprintf('KW-%03d/%s/%s', $nextSeq, $bulanRomawi, $tahun);
            $exists = Kuitansi::where('nomor_kuitansi', $nomor)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return response()->json([
            'nomor_kuitansi' => $nomor,
        ]);
    }

    public function store(Request $request)
    {
        $currentUser = Auth::user();
        $selectedUsahaId = $request->get('usaha_id');

        $currentUsaha = $selectedUsahaId
            ? $currentUser->usahas()->where('usahas.id', $selectedUsahaId)->first()
            : $currentUser->usahas()->first();

        if (!$currentUsaha) {
            return back()->with('error', 'Pilih usaha terlebih dahulu')->withInput();
        }

        $validated = $this->validateKuitansiRequest($request, $currentUsaha->id, null);
        $validated['usaha_id'] = $currentUsaha->id;

        Kuitansi::create($validated);

        return redirect()
            ->route('admin.kuitansi.index', ['usaha_id' => $currentUsaha->id])
            ->with('success', 'Kuitansi berhasil dibuat.');
    }

    public function edit($id)
    {
        $kuitansi = Kuitansi::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $currentUsaha = Usaha::find($kuitansi->usaha_id);
        $usahas = $currentUser->usahas()->get();
        $transaksis = Transaksi::with(['pelanggan', 'supplier'])
            ->where('usaha_id', $kuitansi->usaha_id)
            ->orderBy('tanggal', 'desc')
            ->get();

        $defaultsByType = [
            Kuitansi::TIPE_HEXA => Kuitansi::defaultsForType(Kuitansi::TIPE_HEXA),
            Kuitansi::TIPE_JATIDIRI => Kuitansi::defaultsForType(Kuitansi::TIPE_JATIDIRI),
        ];

        return view('admin.kuitansi.edit', compact(
            'kuitansi',
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaultsByType'
        ));
    }

    public function update(Request $request, $id)
    {
        $kuitansi = Kuitansi::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $validated = $this->validateKuitansiRequest($request, $kuitansi->usaha_id, $kuitansi->id);

        if (!$request->filled('transaksi_id')) {
            $validated['transaksi_id'] = null;
        }

        $kuitansi->update($validated);

        return redirect()
            ->route('admin.kuitansi.index', ['usaha_id' => $kuitansi->usaha_id])
            ->with('success', 'Kuitansi berhasil diupdate.');
    }

    public function show($id)
    {
        $kuitansi = Kuitansi::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $kuitansi->load([
            'transaksi.pelanggan',
            'transaksi.supplier',
            'transaksi.akunPayment',
            'transaksi.akunLawan',
            'transaksi.detailProduks.product',
            'usaha',
        ]);

        return view('admin.kuitansi.show', compact('kuitansi'));
    }

    public function print($id)
    {
        $kuitansi = Kuitansi::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $kuitansi->load(['transaksi.pelanggan', 'transaksi.supplier', 'usaha']);
        $viewName = $kuitansi->resolved_tipe === Kuitansi::TIPE_JATIDIRI
            ? 'admin.kuitansi.print'
            : 'admin.kuitansi.printhexagon';

        return view($viewName, [
            'kuitansi' => $kuitansi,
            'terbilang' => $kuitansi->terbilang_text,
            'isWebPreview' => true,
        ]);
    }

    public function destroy($id)
    {
        $kuitansi = Kuitansi::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $kuitansi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $kuitansi->delete();

        return redirect()
            ->route('admin.kuitansi.index', ['usaha_id' => $kuitansi->usaha_id])
            ->with('success', 'Kuitansi berhasil dihapus.');
    }

    private function validateKuitansiRequest(Request $request, int $usahaId, ?int $ignoreId): array
    {
        $rules = [
            'tipe_kuitansi' => ['required', Rule::in(array_keys(Kuitansi::TIPE_LABELS))],
            'transaksi_id' => [
                'nullable',
                Rule::exists('transaksis', 'id')->where('usaha_id', $usahaId),
            ],
            'nomor_kuitansi' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kuitansis', 'nomor_kuitansi')->ignore($ignoreId),
            ],
            'dari_nama' => 'nullable|string|max:255',
            'no_rekening' => 'nullable|string|max:255',
            'dari_alamat' => 'nullable|string',
            'tanggal_pembayaran' => 'nullable|date',
            'telah_terima_dari' => $request->filled('transaksi_id') ? 'nullable|string|max:255' : 'required|string|max:255',
            'metode_pembayaran' => 'nullable|string|max:100',
            'jumlah_dibayar' => 'required|numeric|min:0',
            'untuk_pembayaran' => $request->filled('transaksi_id') ? 'nullable|string' : 'required|string',
            'tanda_tangan_penerima' => 'nullable|string|max:255',
            'label_penandatangan' => 'nullable|string|max:255',
            'jabatan_penandatangan' => 'nullable|string|max:255',
        ];

        return $request->validate($rules);
    }
}
