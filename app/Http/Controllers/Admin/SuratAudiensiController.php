<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuratAudiensi;
use App\Services\AiAudiensiService;
use App\Services\AudiensiDocxService;
use App\Services\DocumentExtractorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class SuratAudiensiController extends Controller
{
    private const BULAN_ROMAWI = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $usahaIds = $currentUser->usahas()->pluck('usahas.id');

        $query = SuratAudiensi::with('usaha')
            ->whereIn('usaha_id', $usahaIds)
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('nomor_surat', 'like', "%{$term}%")
                    ->orWhere('perihal', 'like', "%{$term}%")
                    ->orWhere('kepada_jabatan', 'like', "%{$term}%");
            });
        }

        $audiensis = $query->paginate(12)->withQueryString();

        return view('admin.surat-audiensi.index', compact('audiensis'));
    }

    public function create()
    {
        $currentUser = Auth::user();
        $usahas = $currentUser->usahas()->orderBy('nama')->get();
        $defaultUsahaId = $usahas->first(fn ($u) => str_contains(strtolower((string) $u->nama), 'jatidiri'))?->id
            ?? $usahas->first()?->id;

        $defaults = SuratAudiensi::defaultsJatidiri();
        $defaultNomor = $this->buildNextNomor($defaultUsahaId, now());

        return view('admin.surat-audiensi.create', [
            'usahas' => $usahas,
            'defaultUsahaId' => $defaultUsahaId,
            'defaults' => $defaults,
            'defaultNomor' => $defaultNomor,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateAudiensi($request);

        $audiensi = DB::transaction(function () use ($validated) {
            return SuratAudiensi::create($validated);
        });

        return redirect()
            ->route('admin.surat-audiensi.show', $audiensi)
            ->with('success', 'Surat Permohonan Audiensi berhasil dibuat dan disimpan.');
    }

    public function show(SuratAudiensi $suratAudiensi)
    {
        $this->authorizeUsaha($suratAudiensi);
        $suratAudiensi->load('usaha');

        return view('admin.surat-audiensi.show', [
            'audiensi' => $suratAudiensi,
        ]);
    }

    public function edit(SuratAudiensi $suratAudiensi)
    {
        $this->authorizeUsaha($suratAudiensi);

        $currentUser = Auth::user();
        $usahas = $currentUser->usahas()->orderBy('nama')->get();

        return view('admin.surat-audiensi.edit', [
            'audiensi' => $suratAudiensi,
            'usahas' => $usahas,
            'defaults' => SuratAudiensi::defaultsJatidiri(),
        ]);
    }

    public function update(Request $request, SuratAudiensi $suratAudiensi)
    {
        $this->authorizeUsaha($suratAudiensi);

        $validated = $this->validateAudiensi($request, $suratAudiensi->id);

        DB::transaction(function () use ($suratAudiensi, $validated) {
            $suratAudiensi->update($validated);
        });

        return redirect()
            ->route('admin.surat-audiensi.show', $suratAudiensi)
            ->with('success', 'Surat Permohonan Audiensi berhasil diperbarui.');
    }

    public function destroy(SuratAudiensi $suratAudiensi)
    {
        $this->authorizeUsaha($suratAudiensi);
        $suratAudiensi->delete();

        return redirect()
            ->route('admin.surat-audiensi.index')
            ->with('success', 'Surat Permohonan Audiensi berhasil dihapus.');
    }

    public function generateNomor(Request $request)
    {
        $currentUser = Auth::user();
        $usahaId = $request->integer('usaha_id') ?: $currentUser->usahas()->value('usahas.id');

        if ($usahaId && !$currentUser->usahas()->where('usahas.id', $usahaId)->exists()) {
            return response()->json(['error' => 'Unauthorized usaha.'], 403);
        }

        $tanggal = $request->filled('tanggal_surat')
            ? Carbon::parse($request->input('tanggal_surat'))
            : now();

        return response()->json([
            'nomor_surat' => $this->buildNextNomor($usahaId, $tanggal),
        ]);
    }

    public function aiGenerate(Request $request, AiAudiensiService $aiService)
    {
        $request->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:5000'],
            'current_draft' => ['nullable', 'array'],
        ]);

        try {
            $draft = $aiService->generateDraft(
                $request->string('prompt')->toString(),
                $request->input('current_draft')
            );

            return response()->json([
                'success' => true,
                'data' => $draft,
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
        DocumentExtractorService $extractorService,
        AiAudiensiService $aiService
    ) {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:docx,pdf,txt', 'max:10240'],
            'raw_text' => ['nullable', 'string', 'max:30000'],
        ]);

        if (!$request->hasFile('file') && trim((string) $request->input('raw_text', '')) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Unggah file (.docx/.pdf/.txt) atau tempel teks surat sumber terlebih dahulu.',
            ], 422);
        }

        try {
            $extracted = $extractorService->extractInput(
                $request->file('file'),
                $request->input('raw_text')
            );

            $draft = $aiService->restyleDocument($extracted);

            return response()->json([
                'success' => true,
                'data' => $draft,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function exportWord(SuratAudiensi $suratAudiensi, AudiensiDocxService $docxService)
    {
        $this->authorizeUsaha($suratAudiensi);
        $suratAudiensi->load('usaha');

        $tempPath = $docxService->generateDocxFile($suratAudiensi);
        $filename = 'surat_audiensi_' . str_replace(['/', '\\', ' '], '_', $suratAudiensi->nomor_surat) . '.docx';

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function validateAudiensi(Request $request, ?int $ignoreId = null): array
    {
        $currentUser = Auth::user();
        $allowedUsahaIds = $currentUser->usahas()->pluck('usahas.id')->all();

        $layoutMode = $request->input('layout_mode', SuratAudiensi::MODE_STANDARD);

        $validated = $request->validate([
            'usaha_id' => ['required', Rule::in($allowedUsahaIds)],
            'layout_mode' => ['required', Rule::in([SuratAudiensi::MODE_STANDARD, SuratAudiensi::MODE_FLEXIBLE])],
            'nomor_surat' => [
                'required',
                'string',
                'max:120',
                Rule::unique('surat_audiensis', 'nomor_surat')->ignore($ignoreId),
            ],
            'tanggal_surat' => ['required', 'date'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['nullable', 'string', 'max:120'],
            'perihal' => ['required', 'string', 'max:255'],
            'kepada_jabatan' => ['required', 'string', 'max:255'],
            'kepada_tempat' => ['nullable', 'string', 'max:120'],
            'salam_pembuka' => ['nullable', 'string', 'max:120'],
            'paragraf_pembuka' => [$layoutMode === SuratAudiensi::MODE_FLEXIBLE ? 'nullable' : 'required', 'string'],
            'paragraf_program' => ['nullable', 'string'],
            'judul_agenda' => ['nullable', 'string', 'max:255'],
            'agenda_items' => ['nullable', 'array'],
            'agenda_items.*' => ['nullable', 'string', 'max:1000'],
            'kalimat_kesediaan' => ['nullable', 'string'],
            'kontak_pic' => ['nullable', 'string'],
            'kalimat_lampiran' => ['nullable', 'string'],
            'paragraf_penutup' => ['nullable', 'string'],
            'salam_penutup' => ['nullable', 'string', 'max:120'],
            'nama_perusahaan_ttd' => ['required', 'string', 'max:255'],
            'nama_penandatangan' => ['required', 'string', 'max:255'],
            'jabatan_penandatangan' => ['required', 'string', 'max:255'],
            'use_ttd_image' => ['nullable', 'boolean'],
            'prompt_ai' => ['nullable', 'string'],
            'custom_sections_json' => ['nullable', 'string'],
        ]);

        $defaults = SuratAudiensi::defaultsJatidiri();

        $validated['tempat_surat'] = trim((string) ($validated['tempat_surat'] ?? '')) ?: $defaults['tempat_surat'];
        $validated['kepada_tempat'] = trim((string) ($validated['kepada_tempat'] ?? '')) ?: $defaults['kepada_tempat'];
        $validated['salam_pembuka'] = trim((string) ($validated['salam_pembuka'] ?? '')) ?: $defaults['salam_pembuka'];
        $validated['judul_agenda'] = trim((string) ($validated['judul_agenda'] ?? '')) ?: $defaults['judul_agenda'];
        $validated['salam_penutup'] = trim((string) ($validated['salam_penutup'] ?? '')) ?: $defaults['salam_penutup'];
        $validated['use_ttd_image'] = $request->boolean('use_ttd_image');

        $agendaItems = collect($request->input('agenda_items', []))
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->values()
            ->all();
        $validated['agenda_items'] = $agendaItems;

        $customSections = null;
        if ($validated['layout_mode'] === SuratAudiensi::MODE_FLEXIBLE && $request->filled('custom_sections_json')) {
            $decoded = json_decode((string) $request->input('custom_sections_json'), true);
            if (is_array($decoded)) {
                $customSections = array_values(array_filter($decoded, function ($block) {
                    return is_array($block) && !empty($block['type']);
                }));
            }
        }
        $validated['custom_sections'] = $customSections;
        unset($validated['custom_sections_json']);

        return $validated;
    }

    private function authorizeUsaha(SuratAudiensi $suratAudiensi): void
    {
        $currentUser = Auth::user();
        if (!$currentUser || !$currentUser->usahas()->where('usahas.id', $suratAudiensi->usaha_id)->exists()) {
            abort(403, 'Unauthorized');
        }
    }

    private function buildNextNomor(?int $usahaId, Carbon $tanggal): string
    {
        $romawi = self::BULAN_ROMAWI[(int) $tanggal->format('n')] ?? 'XII';
        $tahun = $tanggal->format('Y');
        $suffix = "/SPA/JD/HXGN/{$romawi}/{$tahun}";

        $query = SuratAudiensi::query()->where('nomor_surat', 'like', "%{$suffix}");
        if ($usahaId) {
            $query->where('usaha_id', $usahaId);
        }

        $maxSeq = 0;
        foreach ($query->pluck('nomor_surat') as $existing) {
            if (preg_match('/^(\d+)\//', (string) $existing, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $nextSeq = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

        return "{$nextSeq}{$suffix}";
    }
}
