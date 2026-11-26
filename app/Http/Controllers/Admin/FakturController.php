<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faktur;
use App\Models\FakturItem;
use App\Models\Transaksi;
use App\Models\Usaha;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FakturController extends Controller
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
            $fakturs = collect();
        } else {
            $query = Faktur::with(['transaksi.pelanggan', 'transaksi.supplier', 'items', 'usaha'])
                ->where('usaha_id', $currentUsaha->id);

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_faktur', 'like', "%{$search}%")
                      ->orWhere('kepada_nama', 'like', "%{$search}%")
                      ->orWhere('kepada_lokasi', 'like', "%{$search}%");
                });
            }

            $fakturs = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        }

        return view('admin.faktur.index', compact('fakturs', 'usahas', 'currentUsaha'));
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
            ? Transaksi::with(['pelanggan', 'supplier', 'detailProduks.product'])
                ->where('usaha_id', $currentUsaha->id)
                ->orderBy('tanggal', 'desc')
                ->get()
            : collect();

        $defaults = Faktur::defaults();

        return view('admin.faktur.create', compact(
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaults'
        ));
    }

    public function generateNomor(Request $request)
    {
        $tanggal = $request->filled('tanggal_faktur')
            ? Carbon::parse($request->get('tanggal_faktur'))
            : Carbon::now();

        $bulanRomawi = self::ROMAN_MONTHS[(int) $tanggal->format('n')] ?? 'I';
        $tahun = $tanggal->format('Y');

        $existing = Faktur::where('nomor_faktur', 'like', "%/Faktur/HXGN/%/{$tahun}")
            ->pluck('nomor_faktur');

        $maxSeq = 0;
        foreach ($existing as $num) {
            if (preg_match('/^(\d+)\/Faktur\/HXGN\//i', $num, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $nomor = sprintf('%03d/Faktur/HXGN/%s/%s', $nextSeq, $bulanRomawi, $tahun);
            $exists = Faktur::where('nomor_faktur', $nomor)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return response()->json([
            'nomor_faktur' => $nomor,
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

        $validated = $this->validateFakturRequest($request, $currentUsaha->id, null);

        DB::transaction(function () use ($validated, $request, $currentUsaha) {
            $items = $validated['items'];
            unset($validated['items']);

            $validated['usaha_id'] = $currentUsaha->id;
            $validated['use_ttd_image'] = $request->boolean('use_ttd_image');

            $faktur = Faktur::create($validated);
            $this->syncItems($faktur, $items);
        });

        return redirect()
            ->route('admin.faktur.index', ['usaha_id' => $currentUsaha->id])
            ->with('success', 'Faktur berhasil dibuat.');
    }

    public function edit($id)
    {
        $faktur = Faktur::with('items')->findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $faktur->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $currentUsaha = Usaha::find($faktur->usaha_id);
        $usahas = $currentUser->usahas()->get();
        $transaksis = Transaksi::with(['pelanggan', 'supplier', 'detailProduks.product'])
            ->where('usaha_id', $faktur->usaha_id)
            ->orderBy('tanggal', 'desc')
            ->get();

        $defaults = Faktur::defaults();

        return view('admin.faktur.edit', compact(
            'faktur',
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaults'
        ));
    }

    public function update(Request $request, $id)
    {
        $faktur = Faktur::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $faktur->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $validated = $this->validateFakturRequest($request, $faktur->usaha_id, $faktur->id);

        DB::transaction(function () use ($faktur, $validated, $request) {
            $items = $validated['items'];
            unset($validated['items']);

            if (!$request->filled('transaksi_id')) {
                $validated['transaksi_id'] = null;
            }
            $validated['use_ttd_image'] = $request->boolean('use_ttd_image');

            $faktur->update($validated);
            $this->syncItems($faktur, $items);
        });

        return redirect()
            ->route('admin.faktur.index', ['usaha_id' => $faktur->usaha_id])
            ->with('success', 'Faktur berhasil diupdate.');
    }

    public function show($id)
    {
        $faktur = Faktur::findOrFail($id);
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

        return view('admin.faktur.show', compact('faktur'));
    }

    public function destroy($id)
    {
        $faktur = Faktur::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $faktur->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $usahaId = $faktur->usaha_id;
        $faktur->delete();

        return redirect()
            ->route('admin.faktur.index', ['usaha_id' => $usahaId])
            ->with('success', 'Faktur berhasil dihapus.');
    }

    private function validateFakturRequest(Request $request, int $usahaId, ?int $ignoreId): array
    {
        return $request->validate([
            'transaksi_id' => [
                'nullable',
                Rule::exists('transaksis', 'id')->where('usaha_id', $usahaId),
            ],
            'nomor_faktur' => [
                'required',
                'string',
                'max:255',
                Rule::unique('fakturs', 'nomor_faktur')->ignore($ignoreId),
            ],
            'tanggal_faktur' => 'nullable|date',
            'kepada_nama' => 'required|string|max:255',
            'kepada_lokasi' => 'nullable|string|max:255',
            'ppn_type' => ['required', Rule::in(['percent', 'nominal'])],
            'ppn_value' => 'nullable|numeric|min:0',
            'tempat_ttd' => 'nullable|string|max:255',
            'tanggal_ttd' => 'nullable|date',
            'nama_perusahaan_ttd' => 'nullable|string|max:255',
            'nama_penandatangan' => 'nullable|string|max:255',
            'jabatan_penandatangan' => 'nullable|string|max:255',
            'use_ttd_image' => 'nullable|boolean',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.nama_barang' => 'required|string|max:255',
            'items.*.rincian' => 'nullable|string',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.harga_satuan' => 'required|numeric|min:0',
        ]);
    }

    private function syncItems(Faktur $faktur, array $items): void
    {
        $faktur->items()->delete();

        foreach ($items as $item) {
            $qty = (float) $item['qty'];
            $harga = (float) $item['harga_satuan'];

            FakturItem::create([
                'faktur_id' => $faktur->id,
                'nama_barang' => $item['nama_barang'],
                'rincian' => $item['rincian'] ?? null,
                'qty' => $qty,
                'satuan' => $item['satuan'] ?? 'Paket',
                'harga_satuan' => $harga,
                'jumlah_harga' => round($qty * $harga, 2),
            ]);
        }
    }
}
