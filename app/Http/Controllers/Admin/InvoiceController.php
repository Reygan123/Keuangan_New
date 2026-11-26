<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Transaksi;
use App\Models\Usaha;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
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
            $invoices = collect();
        } else {
            $query = Invoice::with(['transaksi.pelanggan', 'transaksi.supplier', 'invoiceItems', 'usaha'])
                ->where('usaha_id', $currentUsaha->id);

            if ($request->filled('status')) {
                $query->where('status_invoice', $request->get('status'));
            }

            if ($request->filled('tipe')) {
                $query->where('tipe_invoice', $request->get('tipe'));
            }

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_invoice', 'like', "%{$search}%")
                      ->orWhere('to_client_name', 'like', "%{$search}%");
                });
            }

            $invoices = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        }

        return view('admin.invoices.index', compact('invoices', 'usahas', 'currentUsaha'));
    }

    public function create(Request $request)
    {
        $currentUser = Auth::user();
        $selectedUsahaId = $request->get('usaha_id');

        $currentUsaha = $selectedUsahaId
            ? $currentUser->usahas()->where('usahas.id', $selectedUsahaId)->first()
            : $currentUser->usahas()->first();

        $usahas = $currentUser->usahas()->get();

        $transaksis = collect();
        if ($currentUsaha) {
            $transaksis = Transaksi::with(['pelanggan', 'supplier', 'detailProduks.product'])
                ->where('usaha_id', $currentUsaha->id)
                ->whereDoesntHave('invoice')
                ->get();
        }

        $defaultTipe = Invoice::defaultTypeForUsaha($currentUsaha);
        $defaultsByType = [
            Invoice::TIPE_HEXA => Invoice::defaultsForType(Invoice::TIPE_HEXA, $currentUsaha),
            Invoice::TIPE_JATIDIRI_1 => Invoice::defaultsForType(Invoice::TIPE_JATIDIRI_1, $currentUsaha),
            Invoice::TIPE_JATIDIRI_2 => Invoice::defaultsForType(Invoice::TIPE_JATIDIRI_2, $currentUsaha),
        ];

        return view('admin.invoices.create', compact(
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaultTipe',
            'defaultsByType'
        ));
    }

    public function generateNomor(Request $request)
    {
        $tipe = $request->get('tipe_invoice', Invoice::TIPE_HEXA);
        $code = in_array($tipe, [Invoice::TIPE_JATIDIRI_1, Invoice::TIPE_JATIDIRI_2], true) ? 'JD' : 'HKI';

        $tanggal = $request->filled('tanggal_invoice')
            ? Carbon::parse($request->get('tanggal_invoice'))
            : Carbon::now();

        $bulanRomawi = self::ROMAN_MONTHS[(int) $tanggal->format('n')] ?? 'I';
        $tahun = $tanggal->format('Y');

        $existing = Invoice::where('nomor_invoice', 'like', "%/INV/{$code}/%/{$tahun}")
            ->pluck('nomor_invoice');

        $maxSeq = 0;
        foreach ($existing as $num) {
            if (preg_match('/^(\d+)\/INV\//', $num, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $nomor = sprintf('%03d/INV/%s/%s/%s', $nextSeq, $code, $bulanRomawi, $tahun);
            $exists = Invoice::where('nomor_invoice', $nomor)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return response()->json([
            'nomor_invoice' => $nomor,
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

        $transaksiRequired = $request->filled('transaksi_id');
        $validated = $this->validateInvoiceRequest($request, $currentUsaha->id, null, $transaksiRequired);
        $validated['usaha_id'] = $currentUsaha->id;

        try {
            DB::beginTransaction();

            $invoice = Invoice::create($validated);

            if (!$transaksiRequired) {
                $itemsData = $this->extractItemsData($request);
                if (!empty($itemsData)) {
                    $invoice->invoiceItems()->createMany($itemsData);
                }
            }

            DB::commit();

            return redirect()->route('admin.invoices.index', ['usaha_id' => $currentUsaha->id])
                ->with('success', 'Invoice berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat invoice: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit(Invoice $invoice)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $invoice->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $invoice->load('invoiceItems');
        $currentUsaha = Usaha::find($invoice->usaha_id);
        $usahas = $currentUser->usahas()->get();

        $transaksis = Transaksi::with(['pelanggan', 'supplier', 'detailProduks.product'])
            ->where('usaha_id', $invoice->usaha_id)
            ->where(function ($query) use ($invoice) {
                $query->whereDoesntHave('invoice')
                    ->orWhere('id', $invoice->transaksi_id);
            })
            ->get();

        $defaultsByType = [
            Invoice::TIPE_HEXA => Invoice::defaultsForType(Invoice::TIPE_HEXA, $currentUsaha),
            Invoice::TIPE_JATIDIRI_1 => Invoice::defaultsForType(Invoice::TIPE_JATIDIRI_1, $currentUsaha),
            Invoice::TIPE_JATIDIRI_2 => Invoice::defaultsForType(Invoice::TIPE_JATIDIRI_2, $currentUsaha),
        ];

        return view('admin.invoices.edit', compact(
            'invoice',
            'transaksis',
            'usahas',
            'currentUsaha',
            'defaultsByType'
        ));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $invoice->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        $transaksiRequired = $request->filled('transaksi_id');
        $validated = $this->validateInvoiceRequest($request, $invoice->usaha_id, $invoice->id, $transaksiRequired);

        try {
            DB::beginTransaction();

            if (!$transaksiRequired) {
                $validated['transaksi_id'] = null;
            }

            $invoice->update($validated);

            $invoice->invoiceItems()->delete();

            if (!$transaksiRequired) {
                $itemsData = $this->extractItemsData($request);
                if (!empty($itemsData)) {
                    $invoice->invoiceItems()->createMany($itemsData);
                }
            }

            DB::commit();

            return redirect()->route('admin.invoices.index', ['usaha_id' => $invoice->usaha_id])
                ->with('success', 'Invoice berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate invoice: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Invoice $invoice)
    {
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

        $user = $currentUser;
        $templateName = $this->resolveTemplateView($invoice->resolved_tipe);

        return view('admin.invoices.show', compact('invoice', 'user', 'templateName'));
    }

    public function destroy(Invoice $invoice)
    {
        $currentUser = Auth::user();

        if (!$currentUser->usahas()->where('usahas.id', $invoice->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }

        try {
            DB::beginTransaction();

            $invoice->invoiceItems()->delete();
            $invoice->delete();

            DB::commit();

            return redirect()->route('admin.invoices.index', ['usaha_id' => $invoice->usaha_id])
                ->with('success', 'Invoice berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus invoice: ' . $e->getMessage());
        }
    }

    private function validateInvoiceRequest(Request $request, int $usahaId, ?int $ignoreInvoiceId, bool $transaksiRequired): array
    {
        $rules = [
            'tipe_invoice' => ['required', Rule::in(array_keys(Invoice::TIPE_LABELS))],
            'nomor_invoice' => [
                'required',
                'string',
                'max:255',
                Rule::unique('invoices', 'nomor_invoice')->ignore($ignoreInvoiceId),
            ],
            'tanggal_invoice' => 'nullable|date',
            'tanggal_jatuh_tempo' => 'required|date',
            'dari_nama' => 'nullable|string|max:255',
            'dari_alamat' => 'nullable|string',
            'nama_bank' => 'nullable|string|max:255',
            'nomor_rekening' => 'nullable|string|max:255',
            'atas_nama_rekening' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:50',
            'jumlah_pajak' => 'nullable|numeric|min:0',
            'diskon_type' => 'nullable|in:percent,nominal',
            'diskon_value' => 'nullable|numeric|min:0',
            'catatan_pajak' => 'nullable|string|max:255',
            'nama_penandatangan' => 'nullable|string|max:255',
            'terms_pembayaran' => 'nullable|string|max:255',
            'status_invoice' => 'required|in:unpaid,pending,paid,cancelled,overdue',
        ];

        if ($transaksiRequired) {
            $rules['transaksi_id'] = [
                'required',
                Rule::exists('transaksis', 'id')->where('usaha_id', $usahaId),
            ];
            $rules['to_client_name'] = 'nullable|string|max:255';
        } else {
            $rules['to_client_name'] = 'required|string|max:255';
        }

        $validated = $request->validate($rules);

        $validated['jumlah_pajak'] = $validated['jumlah_pajak'] ?? 0;
        $validated['diskon_type'] = $validated['diskon_type'] ?? 'percent';
        $validated['diskon_value'] = $validated['diskon_value'] ?? 0;
        $validated['include_tax_note'] = $request->boolean('include_tax_note');

        return $validated;
    }

    private function extractItemsData(Request $request): array
    {
        $itemsData = [];
        if (!$request->has('items') || !is_array($request->items)) {
            return $itemsData;
        }

        foreach ($request->items as $item) {
            $description = trim((string) ($item['description'] ?? ''));
            $qty = isset($item['qty']) && $item['qty'] !== '' ? (float) $item['qty'] : 1.0;
            $harga = isset($item['harga']) && $item['harga'] !== '' ? (float) $item['harga'] : 0.0;

            if ($description !== '' && $qty > 0 && $harga >= 0) {
                $itemsData[] = [
                    'description' => $description,
                    'tanggal_item' => !empty($item['tanggal_item']) ? $item['tanggal_item'] : null,
                    'qty' => $qty,
                    'satuan' => !empty($item['satuan']) ? trim((string) $item['satuan']) : null,
                    'harga' => $harga,
                    'total' => $qty * $harga,
                ];
            }
        }

        return $itemsData;
    }

    private function resolveTemplateView(string $tipe): string
    {
        return match ($tipe) {
            Invoice::TIPE_JATIDIRI_1 => 'jatidiri',
            Invoice::TIPE_JATIDIRI_2 => 'jatidiri2',
            default => 'pdf',
        };
    }
}
