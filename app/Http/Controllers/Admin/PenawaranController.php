<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuratPenawaran;
use App\Models\SuratPenawaranItem;
use App\Models\Usaha;
use App\Services\AiPenawaranService;
use App\Services\DocumentExtractorService;
use App\Services\PenawaranDocxService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class PenawaranController extends Controller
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
            $penawarans = collect();
        } else {
            $query = SuratPenawaran::with(['items', 'usaha'])
                ->where('usaha_id', $currentUsaha->id);

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_surat', 'like', "%{$search}%")
                      ->orWhere('perihal', 'like', "%{$search}%")
                      ->orWhere('kepada_nama', 'like', "%{$search}%")
                      ->orWhere('judul_penawaran', 'like', "%{$search}%");
                });
            }

            $penawarans = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        }

        return view('admin.penawaran.index', compact('penawarans', 'usahas', 'currentUsaha'));
    }

    public function create(Request $request)
    {
        $currentUser = Auth::user();
        $selectedUsahaId = $request->get('usaha_id');

        $currentUsaha = $selectedUsahaId
            ? $currentUser->usahas()->where('usahas.id', $selectedUsahaId)->first()
            : $currentUser->usahas()->first();

        $usahas = $currentUser->usahas()->get();
        $selectedTipe = $request->get('tipe_surat') === SuratPenawaran::TIPE_JATIDIRI
            ? SuratPenawaran::TIPE_JATIDIRI
            : SuratPenawaran::TIPE_HEXA;
        $defaults = SuratPenawaran::defaultsFor($selectedTipe);

        return view('admin.penawaran.create', compact('usahas', 'currentUsaha', 'defaults'));
    }

    public function generateNomor(Request $request)
    {
        $tanggal = $request->filled('tanggal_surat')
            ? Carbon::parse($request->get('tanggal_surat'))
            : Carbon::now();
        $tipeSurat = $request->get('tipe_surat') === SuratPenawaran::TIPE_JATIDIRI
            ? SuratPenawaran::TIPE_JATIDIRI
            : SuratPenawaran::TIPE_HEXA;

        $bulanRomawi = self::ROMAN_MONTHS[(int) $tanggal->format('n')] ?? 'I';
        $tahun = $tanggal->format('Y');
        $kodeSegment = $tipeSurat === SuratPenawaran::TIPE_JATIDIRI ? 'HKS-JTD' : 'SPH/HXGN';
        $patternRegex = $tipeSurat === SuratPenawaran::TIPE_JATIDIRI
            ? '/^(\d+)\/HKS-JTD\//i'
            : '/^(\d+)\/SPH\/HXGN\//i';

        $existing = SuratPenawaran::where('nomor_surat', 'like', "%/{$kodeSegment}/%/{$tahun}")
            ->pluck('nomor_surat');

        $maxSeq = 0;
        foreach ($existing as $num) {
            if (preg_match($patternRegex, $num, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $nomor = sprintf('%03d/%s/%s/%s', $nextSeq, $kodeSegment, $bulanRomawi, $tahun);
            $exists = SuratPenawaran::where('nomor_surat', $nomor)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return response()->json(['nomor_surat' => $nomor]);
    }

    public function aiGenerate(Request $request, AiPenawaranService $aiService)
    {
        $validated = $request->validate([
            'prompt' => 'required|string|min:5|max:6000',
            'current_draft' => 'nullable|array',
            'tipe_surat' => ['nullable', Rule::in([SuratPenawaran::TIPE_HEXA, SuratPenawaran::TIPE_JATIDIRI])],
        ]);

        try {
            $tipeSurat = $validated['tipe_surat'] ?? SuratPenawaran::TIPE_HEXA;
            $draft = $aiService->generateDraft(
                $validated['prompt'],
                $validated['current_draft'] ?? null,
                $tipeSurat
            );

            return response()->json([
                'success' => true,
                'draft' => $draft,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function aiRestyle(
        Request $request,
        DocumentExtractorService $extractor,
        AiPenawaranService $aiService
    ) {
        $request->validate([
            'file' => 'nullable|file|mimes:docx,pdf,txt,md|max:10240',
            'raw_text' => 'nullable|string|max:60000',
            'tipe_surat' => ['nullable', Rule::in([SuratPenawaran::TIPE_HEXA, SuratPenawaran::TIPE_JATIDIRI])],
        ]);

        try {
            $extracted = $extractor->extractInput(
                $request->file('file'),
                $request->input('raw_text')
            );

            $tipeSurat = $request->input('tipe_surat', SuratPenawaran::TIPE_HEXA);
            $draft = $aiService->restyleDocument($extracted, $tipeSurat);

            return response()->json([
                'success' => true,
                'draft' => $draft,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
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

        $validated = $this->validateRequest($request, null);

        $penawaran = DB::transaction(function () use ($validated, $request, $currentUsaha) {
            $items = $validated['items'];
            unset($validated['items']);

            $validated['usaha_id'] = $currentUsaha->id;
            $validated['use_ttd_image'] = $request->boolean('use_ttd_image');
            $validated = $this->normalizeJsonArrays($validated, $request);

            $penawaran = SuratPenawaran::create($validated);
            $this->syncItems($penawaran, $items);

            return $penawaran;
        });

        return redirect()
            ->route('admin.penawaran.show', $penawaran->id)
            ->with('success', 'Surat Penawaran berhasil disimpan.');
    }

    public function show($id)
    {
        $penawaran = SuratPenawaran::with(['items', 'usaha'])->findOrFail($id);
        $this->authorizeUsaha($penawaran);

        return view('admin.penawaran.show', compact('penawaran'));
    }

    public function edit($id)
    {
        $penawaran = SuratPenawaran::with(['items', 'usaha'])->findOrFail($id);
        $this->authorizeUsaha($penawaran);

        $currentUser = Auth::user();
        $currentUsaha = Usaha::find($penawaran->usaha_id);
        $usahas = $currentUser->usahas()->get();
        $defaults = SuratPenawaran::defaultsFor($penawaran->tipe_surat);

        return view('admin.penawaran.edit', compact('penawaran', 'usahas', 'currentUsaha', 'defaults'));
    }

    public function update(Request $request, $id)
    {
        $penawaran = SuratPenawaran::findOrFail($id);
        $this->authorizeUsaha($penawaran);

        $validated = $this->validateRequest($request, $penawaran->id);

        DB::transaction(function () use ($penawaran, $validated, $request) {
            $items = $validated['items'];
            unset($validated['items']);

            $validated['use_ttd_image'] = $request->boolean('use_ttd_image');
            $validated = $this->normalizeJsonArrays($validated, $request);

            $penawaran->update($validated);
            $this->syncItems($penawaran, $items);
        });

        return redirect()
            ->route('admin.penawaran.show', $penawaran->id)
            ->with('success', 'Surat Penawaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $penawaran = SuratPenawaran::findOrFail($id);
        $this->authorizeUsaha($penawaran);

        $usahaId = $penawaran->usaha_id;
        $penawaran->delete();

        return redirect()
            ->route('admin.penawaran.index', ['usaha_id' => $usahaId])
            ->with('success', 'Surat Penawaran berhasil dihapus.');
    }

    public function exportWord($id, PenawaranDocxService $docxService)
    {
        $penawaran = SuratPenawaran::with(['items', 'usaha'])->findOrFail($id);
        $this->authorizeUsaha($penawaran);

        $path = $docxService->generateDocxFile($penawaran);
        $filename = 'Surat_Penawaran_' . str_replace(['/', '\\', ' '], '_', $penawaran->nomor_surat) . '.docx';

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function authorizeUsaha(SuratPenawaran $penawaran): void
    {
        $currentUser = Auth::user();
        if (!$currentUser->usahas()->where('usahas.id', $penawaran->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }
    }

    private function validateRequest(Request $request, ?int $ignoreId): array
    {
        $isFlexible = $request->input('layout_mode') === SuratPenawaran::MODE_FLEXIBLE;

        return $request->validate([
            'tipe_surat' => ['nullable', Rule::in([SuratPenawaran::TIPE_HEXA, SuratPenawaran::TIPE_JATIDIRI])],
            'layout_mode' => ['nullable', Rule::in([SuratPenawaran::MODE_STANDARD, SuratPenawaran::MODE_FLEXIBLE])],
            'custom_sections' => 'nullable',
            'nomor_surat' => [
                'required',
                'string',
                'max:255',
                Rule::unique('surat_penawarans', 'nomor_surat')->ignore($ignoreId),
            ],
            'tanggal_surat' => 'nullable|date',
            'tempat_surat' => 'nullable|string|max:100',
            'lampiran' => 'nullable|string|max:255',
            'judul_penawaran' => 'nullable|string|max:255',
            'perihal' => 'required|string|max:255',
            'kepada_nama' => 'required|string|max:255',
            'disusun_oleh' => 'nullable|string|max:255',
            'highlight_jumlah' => 'nullable|string|max:255',
            'highlight_produk' => 'nullable|string|max:255',
            'highlight_harga_satuan' => 'nullable|string|max:255',
            'caption_produk' => 'nullable|string|max:255',
            'salam_pembuka' => 'nullable|string|max:255',
            'paragraf_pembuka' => $isFlexible ? 'nullable|string' : 'required|string',
            'penyedia_nama' => 'nullable|string|max:255',
            'penyedia_alamat' => 'nullable|string',
            'penyedia_npwp' => 'nullable|string|max:100',
            'penyedia_nib' => 'nullable|string|max:100',
            'penyedia_jabatan_pimpinan' => 'nullable|string|max:150',
            'penyedia_nama_pimpinan' => 'nullable|string|max:150',
            'label_nilai_penawaran' => 'nullable|string|max:255',
            'ppn_note' => 'nullable|string|max:255',
            'pengantar_ketentuan' => 'nullable|string',
            'ketentuan_harga_layanan' => 'nullable|array',
            'ketentuan_harga_layanan.*.title' => 'nullable|string|max:150',
            'ketentuan_harga_layanan.*.text' => 'nullable|string',
            'ketentuan_administrasi' => 'nullable|array',
            'ketentuan_administrasi.*.text' => 'nullable|string',
            'ringkasan_kartu' => 'nullable|array',
            'ringkasan_kartu.*.label' => 'nullable|string|max:100',
            'ringkasan_kartu.*.value' => 'nullable|string|max:255',
            'paragraf_penutup' => $isFlexible ? 'nullable|string' : 'required|string',
            'use_ttd_image' => 'nullable|boolean',
            'prompt_ai' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.nama_item' => 'required|string|max:255',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.satuan' => 'nullable|string|max:50',
        ]);
    }

    private function normalizeJsonArrays(array $validated, Request $request): array
    {
        $tipeSurat = ($validated['tipe_surat'] ?? SuratPenawaran::TIPE_HEXA) === SuratPenawaran::TIPE_JATIDIRI
            ? SuratPenawaran::TIPE_JATIDIRI
            : SuratPenawaran::TIPE_HEXA;
        $defaults = SuratPenawaran::defaultsFor($tipeSurat);
        $validated['tipe_surat'] = $tipeSurat;
        $validated['layout_mode'] = ($request->input('layout_mode') === SuratPenawaran::MODE_FLEXIBLE)
            ? SuratPenawaran::MODE_FLEXIBLE
            : SuratPenawaran::MODE_STANDARD;
        $validated['paragraf_pembuka'] = (string) ($validated['paragraf_pembuka'] ?? '');
        $validated['paragraf_penutup'] = (string) ($validated['paragraf_penutup'] ?? '');

        $customSectionsRaw = $request->input('custom_sections');
        if (is_string($customSectionsRaw)) {
            $decoded = json_decode($customSectionsRaw, true);
            $customSectionsRaw = is_array($decoded) ? $decoded : [];
        }
        $validated['custom_sections'] = ($validated['layout_mode'] === SuratPenawaran::MODE_FLEXIBLE && is_array($customSectionsRaw))
            ? array_values($customSectionsRaw)
            : null;

        $hargaLayanan = [];
        foreach ((array) ($request->input('ketentuan_harga_layanan', [])) as $row) {
            $text = trim((string) ($row['text'] ?? ''));
            if ($text !== '') {
                $hargaLayanan[] = [
                    'title' => trim((string) ($row['title'] ?? '')),
                    'text' => $text,
                ];
            }
        }
        $validated['ketentuan_harga_layanan'] = count($hargaLayanan) > 0 ? $hargaLayanan : $defaults['ketentuan_harga_layanan'];

        $administrasi = [];
        foreach ((array) ($request->input('ketentuan_administrasi', [])) as $row) {
            $text = is_array($row) ? trim((string) ($row['text'] ?? '')) : trim((string) $row);
            if ($text !== '') {
                $administrasi[] = ['text' => $text];
            }
        }
        $validated['ketentuan_administrasi'] = count($administrasi) > 0 ? $administrasi : $defaults['ketentuan_administrasi'];

        $ringkasan = [];
        foreach ((array) ($request->input('ringkasan_kartu', [])) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));
            if ($label !== '' || $value !== '') {
                $ringkasan[] = ['label' => $label ?: '-', 'value' => $value ?: '-'];
            }
        }
        $validated['ringkasan_kartu'] = count($ringkasan) > 0 ? array_slice($ringkasan, 0, 4) : $defaults['ringkasan_kartu'];

        return $validated;
    }

    private function syncItems(SuratPenawaran $penawaran, array $items): void
    {
        $penawaran->items()->delete();

        foreach ($items as $item) {
            $qty = (float) $item['qty'];
            $harga = (float) $item['harga_satuan'];

            SuratPenawaranItem::create([
                'surat_penawaran_id' => $penawaran->id,
                'nama_item' => $item['nama_item'],
                'harga_satuan' => $harga,
                'qty' => $qty,
                'satuan' => $item['satuan'] ?? 'Unit',
                'jumlah_harga' => round($qty * $harga, 2),
            ]);
        }
    }
}
