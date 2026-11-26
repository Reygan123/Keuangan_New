<?php

namespace App\Services;

use App\Models\SuratPenawaran;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiPenawaranService
{
    /**
     * Generate or revise a structured Surat Penawaran draft via Gemini API.
     */
    public function generateDraft(string $prompt, ?array $currentDraft = null, string $tipeSurat = SuratPenawaran::TIPE_HEXA): array
    {
        $defaults = SuratPenawaran::defaultsFor($tipeSurat);
        $systemInstruction = $this->buildSystemPrompt($defaults, $tipeSurat);
        $userMessage = $this->buildUserMessage($prompt, $currentDraft);

        $decoded = $this->callGemini([
            ['text' => $systemInstruction . "\n\n" . $userMessage],
        ], 0.35);

        $normalized = $this->normalizeDraft($decoded, $defaults, $currentDraft, $tipeSurat);
        $normalized['tipe_surat'] = $tipeSurat;
        $normalized['layout_mode'] = 'standard';
        $normalized['custom_sections'] = null;

        return $normalized;
    }

    /**
     * Restyle an external document (.docx / .pdf / raw text) into Hexagon's or Jatidiri's
     * flexible layout blocks while preserving 100% of original wording and numbers.
     *
     * @param array{kind: 'text'|'pdf', text?: string, mime_type?: string, base64?: string} $extracted
     */
    public function restyleDocument(array $extracted, string $tipeSurat = SuratPenawaran::TIPE_HEXA): array
    {
        $defaults = SuratPenawaran::defaultsFor($tipeSurat);
        $instruction = $this->buildRestylePrompt($defaults, $tipeSurat);

        $parts = [['text' => $instruction]];
        if (($extracted['kind'] ?? 'text') === 'pdf') {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $extracted['mime_type'] ?? 'application/pdf',
                    'data' => $extracted['base64'],
                ],
            ];
            if (!empty($extracted['text'])) {
                $parts[] = ['text' => "Catatan tambahan pengguna:\n" . $extracted['text']];
            }
        } else {
            $parts[] = ['text' => "DOKUMEN SUMBER YANG HARUS DIRAPIKAN STYLING-NYA (PERTAHANKAN 100% KONTENNYA):\n\n" . ($extracted['text'] ?? '')];
        }

        $decoded = $this->callGemini($parts, 0.1);

        $normalized = $this->normalizeDraft($decoded, $defaults, null, $tipeSurat);
        $normalized['tipe_surat'] = $tipeSurat;
        $normalized['layout_mode'] = 'flexible';
        $normalized['nomor_surat'] = trim((string) ($decoded['nomor_surat'] ?? ''));
        $normalized['custom_sections'] = $this->normalizeSections($decoded['custom_sections'] ?? []);

        return $normalized;
    }

    private function callGemini(array $parts, float $temperature = 0.25): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-latest');

        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi di file .env.');
        }

        $modelsToTry = array_values(array_unique(array_filter([
            $model,
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-flash-lite-latest',
        ])));

        $payload = null;
        $lastError = 'Gagal menghubungi Gemini API.';

        foreach ($modelsToTry as $tryModel) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent";

            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    $response = Http::timeout(25)
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'X-goog-api-key' => $apiKey,
                        ])
                        ->post($url, [
                            'contents' => [
                                [
                                    'role' => 'user',
                                    'parts' => $parts,
                                ],
                            ],
                            'generationConfig' => [
                                'temperature' => $temperature,
                                'responseMimeType' => 'application/json',
                            ],
                        ]);

                    if ($response->successful()) {
                        $payload = $response->json();
                        break 2;
                    }

                    $body = $response->json();
                    $lastError = $body['error']['message'] ?? ('HTTP ' . $response->status());

                    if (in_array($response->status(), [429, 503], true)) {
                        usleep(500000);
                        continue;
                    }

                    break;
                } catch (\Throwable $e) {
                    $lastError = $e->getMessage();
                    usleep(400000);
                }
            }
        }

        if ($payload === null) {
            throw new RuntimeException('Gagal menghubungi Gemini API: ' . $lastError);
        }

        $rawText = $payload['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ($rawText === '') {
            throw new RuntimeException('Gemini API mengembalikan respons kosong.');
        }

        $decoded = $this->decodeJsonSafely($rawText);
        if (!is_array($decoded)) {
            throw new RuntimeException('Format output AI tidak valid JSON.');
        }

        return $decoded;
    }

    private function buildSystemPrompt(array $defaults, string $tipeSurat = SuratPenawaran::TIPE_HEXA): string
    {
        if ($tipeSurat === SuratPenawaran::TIPE_JATIDIRI) {
            $schemaExample = json_encode([
                'judul_penawaran' => 'Penawaran Kerja Sama Layanan Psikologi Sekolah',
                'perihal' => 'Penawaran Kerja Sama dan Penyampaian Proposal Jatidiri Sekolah',
                'kepada_nama' => 'Kepala SMK Negeri 1 Bandung / Dra. Lilis Yuyun, M.M.Pd.',
                'lampiran' => '1 (Satu) Berkas',
                'highlight_jumlah' => '7 Modul Layanan',
                'highlight_produk' => 'Jatidiri Sekolah & Karier',
                'highlight_harga_satuan' => 'Sesuai RAB Final',
                'caption_produk' => 'Pemetaan Potensi, Kesehatan Psikologis, Talent Mapping, Leadership & BK Digital',
                'salam_pembuka' => "Assalamu'alaikum warahmatullahi wabarakatuh.\nDengan hormat,",
                'paragraf_pembuka' => 'Melalui surat ini, PT Hexagon Karyatama Indonesia, pemilik dan pengembang platform psikologi digital Jatidiri.app, menyampaikan Proposal Kerja Sama Jatidiri Sekolah sekaligus menawarkan implementasi Layanan Psikologi Sekolah...',
                'items' => [
                    [
                        'nama_item' => 'Paket Asesmen Psikologi Siswa & Executive Dashboard Jatidiri',
                        'harga_satuan' => 0,
                        'qty' => 1,
                        'satuan' => 'Paket',
                    ],
                ],
                'label_nilai_penawaran' => 'ESTIMASI NILAI INVESTASI PROGRAM',
                'ppn_note' => '*Catatan: Pembiayaan final dituangkan pada RAB sesuai jumlah peserta dan skenario yang disepakati.',
                'pengantar_ketentuan' => 'Berikut ruang lingkup layanan dan mekanisme pelaksanaan Program Jatidiri:',
                'ketentuan_harga_layanan' => $defaults['ketentuan_harga_layanan'],
                'ketentuan_administrasi' => $defaults['ketentuan_administrasi'],
                'ringkasan_kartu' => $defaults['ringkasan_kartu'],
                'paragraf_penutup' => 'Demikian surat penawaran ini kami sampaikan. Besar harapan kami dapat bermitra... Wassalamu\'alaikum warahmatullahi wabarakatuh.',
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            return <<<PROMPT
Anda adalah asisten penulis dokumen resmi **Jatidiri.app** (dikembangkan oleh PT Hexagon Karyatama Indonesia), platform psikologi digital untuk sekolah, kampus, dan korporasi.
Tugas Anda: menyusun (atau merevisi) konten Surat Penawaran Kerja Sama / Proposal Jatidiri dalam Bahasa Indonesia yang formal, hangat, edukatif, dan terstruktur.

KONTEKS PRODUK JATIDIRI:
- Asesmen Psikologi: Tes Kecerdasan, Tes Bakat Akademik, Tes Kepribadian, Tes Gaya Belajar, Tes Minat Karier, Tes Kepribadian Kerja, Tes Kesehatan Mental, serta Jatidiri Kesiapan Kerja Luar Negeri (jika konteks SMK/kerja).
- Layanan Pendukung: Laporan individual & Executive Dashboard, BK Digital & konsultasi kasus Guru BK, layanan konseling HalloPsy, Leadership Program, dan Certified Peer Counselor Training.
- Narahubung resmi: Jatidiri.app | WhatsApp: 0812-2218-1823 | Email: jatidiriapps@gmail.com.

ATURAN KETAT:
1. Kembalikan HANYA JSON murni yang valid tanpa markdown fence (tanpa ```json).
2. Jika pengguna menyebutkan harga/biaya per siswa/paket, masukkan ke `items` dengan `harga_satuan` dan `qty` angka murni (tanpa titik/`Rp`) dan tampilkan nominal pada `highlight_harga_satuan`. Jika pengguna TIDAK menyebut harga (hanya penawaran kerja sama / proposal program), isi `harga_satuan: 0` dan `highlight_harga_satuan: "Sesuai RAB Final"`.
3. `ketentuan_harga_layanan` berisi 4 poin **Ruang Lingkup Layanan** (`title` + `text`), dan `ketentuan_administrasi` berisi 4 poin **Mekanisme Pelaksanaan & Narahubung**.
4. `ringkasan_kartu` berisi tepat 4 kartu ringkas.
5. Gunakan salam pembuka `"Assalamu'alaikum warahmatullahi wabarakatuh.\nDengan hormat,"` bila cocok untuk instansi pendidikan/umum di Indonesia, atau `"Dengan hormat,"` bila pengguna meminta formal netral.

Contoh struktur JSON yang WAJIB diikuti:
{$schemaExample}
PROMPT;
        }

        $schemaExample = json_encode([
            'judul_penawaran' => 'Penawaran Lisensi Windows 11 Pro',
            'perihal' => 'Surat Penawaran Harga (SPH) Lisensi Windows 11 Pro',
            'kepada_nama' => 'PT. Fashion Stitch / Bpk. Joshua',
            'lampiran' => '1 (Satu) Berkas',
            'highlight_jumlah' => '135 Unit',
            'highlight_produk' => 'Windows 11 Pro',
            'highlight_harga_satuan' => 'Rp 3.740.000',
            'caption_produk' => 'Windows GGWA – Windows 11 Pro – Legalization Get Genuine',
            'salam_pembuka' => 'Dengan hormat,',
            'paragraf_pembuka' => 'Sehubungan dengan kebutuhan ..., bersama surat ini kami dari Hexagon Inc. bermaksud untuk menyampaikan Surat Penawaran Harga (SPH) untuk ... dengan rincian spesifikasi dan harga sebagai berikut:',
            'items' => [
                [
                    'nama_item' => 'Windows GGWA – Windows 11 Pro – Legalization Get Genuine',
                    'harga_satuan' => 3740000,
                    'qty' => 135,
                    'satuan' => 'Unit',
                ],
            ],
            'label_nilai_penawaran' => 'NILAI PENAWARAN (SEBELUM PPN)',
            'ppn_note' => '*Catatan: Harga belum termasuk Pajak',
            'pengantar_ketentuan' => 'Berikut syarat dan ketentuan yang berlaku untuk Surat Penawaran Harga ini.',
            'ketentuan_harga_layanan' => $defaults['ketentuan_harga_layanan'],
            'ketentuan_administrasi' => $defaults['ketentuan_administrasi'],
            'ringkasan_kartu' => $defaults['ringkasan_kartu'],
            'paragraf_penutup' => 'Demikian Surat Penawaran Harga ini kami sampaikan. Besar harapan kami untuk dapat bekerja sama dengan PT. Fashion Stitch. Apabila ada pertanyaan atau hal yang memerlukan klarifikasi lebih lanjut, Bapak/Ibu dapat menghubungi kami. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Anda adalah asisten penulis dokumen bisnis resmi PT Hexagon Karyatama Indonesia (Hexagon Inc.) dalam Bahasa Indonesia yang rapi, formal, persuasif, dan presisi.
Tugas Anda: menyusun (atau merevisi) konten Surat Penawaran Harga (SPH) berdasarkan tujuan, kebutuhan klien, dan informasi harga dari pengguna.

ATURAN KETAT:
1. Kembalikan HANYA JSON murni yang valid tanpa markdown fence (tanpa ```json).
2. `harga_satuan` dan `qty` pada `items` HARUS berupa angka numerik murni (integer/float, tanpa titik ribuan maupun "Rp").
3. Jangan mengarang atau mengubah angka harga yang sudah ditentukan pengguna. Jika pengguna hanya menyebut total/estimasi tanpa rincian harga satuan, buat rincian masuk akal yang jumlahnya sesuai. Jika pengguna tidak menyebut harga sama sekali, isi 0 agar pengguna bisa melengkapi manual.
4. `highlight_jumlah`, `highlight_produk`, `highlight_harga_satuan` adalah ringkasan singkat untuk 3 kartu cover (misal "1 Paket", "Sistem Informasi Akademik", "Rp 50.000.000"). Jika item lebih dari 1, ringkas dengan jelas (misal "3 Paket", "Pengembangan Sistem Web", "Mulai Rp ...").
5. Sesuaikan `ketentuan_harga_layanan`, `ketentuan_administrasi`, dan 4 item `ringkasan_kartu` (tepat 4 kartu) agar relevan dengan konteks proyek/produk (jika pengguna tidak mengubah aturan standar, pertahankan standar Hexagon: PPN 11%, Scope of Work, SLA 99,8%, Tanggung jawab, Softcopy email, Hardcopy Jakarta Rp10.000/luar Jakarta Rp15.000, Non-refundable, Dokumen wajib PO/KTP/NPWP).
6. Pastikan `paragraf_penutup` menyebut nama perusahaan/klien dari `kepada_nama` secara natural.

Contoh struktur JSON yang WAJIB diikuti:
{$schemaExample}
PROMPT;
    }

    private function buildRestylePrompt(array $defaults, string $tipeSurat = SuratPenawaran::TIPE_HEXA): string
    {
        $brandName = $tipeSurat === SuratPenawaran::TIPE_JATIDIRI
            ? 'Jatidiri.app (PT Hexagon Karyatama Indonesia)'
            : 'PT Hexagon Karyatama Indonesia';
        $brandHint = $tipeSurat === SuratPenawaran::TIPE_JATIDIRI
            ? 'Dokumen akan dicetak menggunakan template resmi Proposal/Surat Jatidiri.app (banner hero indigo, kartu putih berbingkai lembut, tabel header indigo, callout box, kartu ringkasan).'
            : 'Dokumen akan dicetak menggunakan template resmi Hexagon.';

        $example = json_encode([
            'nomor_surat' => '012/SPH/EXT/XI/2026',
            'judul_penawaran' => 'Penawaran Pengembangan Aplikasi',
            'perihal' => 'Surat Penawaran Harga Pengembangan Sistem Informasi',
            'kepada_nama' => 'PT Maju Bersama / Ibu Ani',
            'lampiran' => '1 (Satu) Berkas',
            'highlight_jumlah' => '2 Paket',
            'highlight_produk' => 'Sistem Informasi',
            'highlight_harga_satuan' => 'Rp 45.000.000',
            'caption_produk' => '',
            'paragraf_pembuka' => 'Salinan utuh paragraf pembuka dari dokumen...',
            'paragraf_penutup' => 'Salinan utuh paragraf penutup dari dokumen...',
            'items' => [
                ['nama_item' => 'Item dari tabel harga dokumen sumber', 'harga_satuan' => 45000000, 'qty' => 1, 'satuan' => 'Paket'],
            ],
            'custom_sections' => [
                [
                    'title' => '1. PENDAHULUAN',
                    'blocks' => [
                        ['type' => 'paragraph', 'text' => 'Dengan hormat,'],
                        ['type' => 'paragraph', 'text' => 'Teks pembuka persis seperti di dokumen sumber tanpa diubah...'],
                    ],
                ],
                [
                    'title' => '2. RUANG LINGKUP PEKERJAAN',
                    'blocks' => [
                        ['type' => 'bullets', 'heading' => 'Fitur Utama', 'items' => ['Poin persis 1', 'Poin persis 2']],
                    ],
                ],
                [
                    'title' => '3. TIMELINE IMPLEMENTASI',
                    'blocks' => [
                        [
                            'type' => 'table',
                            'headers' => ['Tahap', 'Aktivitas', 'Durasi'],
                            'rows' => [['Tahap 1', 'Analisis & Desain', '2 Minggu']],
                            'footer_label' => '',
                            'footer_value' => '',
                        ],
                    ],
                ],
                [
                    'title' => '4. RINCIAN PENAWARAN HARGA',
                    'blocks' => [
                        [
                            'type' => 'table',
                            'headers' => ['No', 'Produk / Layanan', 'Qty', 'Satuan', 'Jumlah (Rp)'],
                            'rows' => [['1', 'Item A', '1', 'Paket', '45.000.000']],
                            'footer_label' => 'Total',
                            'footer_value' => '45.000.000',
                        ],
                        [
                            'type' => 'highlight_box',
                            'label' => 'TOTAL NILAI PENAWARAN',
                            'amount' => 'Rp 45.000.000,-',
                            'terbilang' => 'EMPAT PULUH LIMA JUTA RUPIAH.',
                            'note' => '*Catatan asli jika ada',
                        ],
                    ],
                ],
                [
                    'title' => '5. SYARAT DAN KETENTUAN',
                    'blocks' => [
                        [
                            'type' => 'two_col_cards',
                            'left_title' => 'KETENTUAN HARGA',
                            'left_items' => ['Poin persis A'],
                            'right_title' => 'KETENTUAN PEMBAYARAN',
                            'right_items' => ['Poin persis B'],
                        ],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Anda adalah mesin penata ulang layout dokumen (*Document Layout Mapper*) untuk sistem surat resmi {$brandName}.
{$brandHint}
Tugas Anda: memetakan seluruh isi dokumen sumber ke struktur JSON blok fleksibel `custom_sections` agar sistem dapat mencetaknya dengan styling resmi.

ATURAN SANGAT KETAT — WAJIB DIPATUHI:
1. **100% PERTAHANKAN KONTEN ASLI**: DILARANG meringkas, menghapus kalimat, mengubah angka, mengubah nama klien, atau mengarang informasi baru. Setiap paragraf, poin, sel tabel, dan catatan dari dokumen sumber harus tetap UTUH apa adanya.
2. **STRUKTUR FLEKSIBEL**: Jangan memaksa dokumen masuk ke 4 bab standar jika dokumen sumber punya struktur bab sendiri (misal ada Latar Belakang, Scope of Work, Timeline, Metodologi, Rincian Biaya, Termin Pembayaran, Syarat & Ketentuan, Penutup, dll.). Ikuti urutan dan judul bab asli dari dokumen sumber ke dalam array `custom_sections`!
3. **TIPE BLOK YANG TERSEDIA** di dalam `custom_sections[].blocks`:
   - `paragraph`: `{"type":"paragraph","text":"..."}`
   - `bullets`: `{"type":"bullets","heading":"opsional","items":["..."]}`
   - `two_col_cards`: `{"type":"two_col_cards","left_title":"...","left_items":["..."],"right_title":"...","right_items":["..."]}` (pakai hanya jika memang ada 2 kelompok poin berdampingan seperti Ketentuan Harga vs Ketentuan Administrasi)
   - `table`: `{"type":"table","headers":[...],"rows":[[...],...],"footer_label":"opsional Total","footer_value":"opsional nilai total"}` (cocok untuk tabel apa pun: Identitas, Timeline, Rincian Harga, Termin, Spesifikasi)
   - `highlight_box`: `{"type":"highlight_box","label":"...","amount":"Rp ...","terbilang":"...","note":"..."}` (untuk menonjolkan total nilai penawaran jika ada di dokumen)
   - `summary_cards`: `{"type":"summary_cards","caption":"RINGKASAN PENAWARAN","cards":[{"label":"...","value":"..."}]}`
4. Jangan masukkan blok Tanda Tangan / "Hormat kami" ke dalam `custom_sections` karena blok Pengesahan & TTD resmi Hexagon otomatis dicetak di bagian akhir dokumen. Namun paragraf penutup ("Demikian surat penawaran ini...") tetap masukkan ke section Penutup (dan salin juga ke `paragraf_penutup`).
5. Untuk field `items`, ekstrak baris-baris item biaya/harga dari dokumen (qty & harga_satuan numerik) agar sistem dapat menghitung total di daftar surat. Jika tidak ada tabel harga terpisah, buat 1 item ringkas sesuai nilai proyek (atau harga_satuan = 0 jika belum disebutkan).
6. Jika `nomor_surat` tidak ada di dokumen sumber, isi string kosong `""`.
7. Kembalikan HANYA JSON murni valid tanpa markdown fence.

Contoh struktur output JSON:
{$example}
PROMPT;
    }

    private function buildUserMessage(string $prompt, ?array $currentDraft): string
    {
        if (!empty($currentDraft)) {
            $draftJson = json_encode($currentDraft, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            return "INSTRUKSI REVISI / PEMBARUAN DARI PENGGUNA:\n{$prompt}\n\nDRAFT SAAT INI (jadikan dasar, hanya ubah bagian yang relevan dengan instruksi):\n{$draftJson}";
        }

        return "TUJUAN & KEBUTUHAN SURAT PENAWARAN DARI PENGGUNA:\n{$prompt}";
    }

    private function decodeJsonSafely(string $rawText): ?array
    {
        $clean = trim($rawText);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
            $clean = preg_replace('/\s*```$/', '', $clean);
        }

        $decoded = json_decode($clean, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $clean, $match)) {
            $decoded = json_decode($match[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function normalizeSections($sectionsRaw): array
    {
        $sections = [];
        foreach ((array) $sectionsRaw as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $title = trim((string) ($sec['title'] ?? ''));
            $blocks = [];
            foreach ((array) ($sec['blocks'] ?? []) as $blk) {
                if (!is_array($blk)) {
                    continue;
                }
                $type = trim((string) ($blk['type'] ?? 'paragraph'));
                if ($type === 'paragraph') {
                    $txt = trim((string) ($blk['text'] ?? ''));
                    if ($txt !== '') {
                        $blocks[] = ['type' => 'paragraph', 'text' => $txt];
                    }
                } elseif ($type === 'bullets') {
                    $items = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($blk['items'] ?? []))));
                    if (count($items) > 0) {
                        $blocks[] = [
                            'type' => 'bullets',
                            'heading' => trim((string) ($blk['heading'] ?? '')),
                            'items' => $items,
                        ];
                    }
                } elseif ($type === 'two_col_cards') {
                    $leftItems = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($blk['left_items'] ?? []))));
                    $rightItems = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($blk['right_items'] ?? []))));
                    if (count($leftItems) > 0 || count($rightItems) > 0) {
                        $blocks[] = [
                            'type' => 'two_col_cards',
                            'left_title' => trim((string) ($blk['left_title'] ?? '')),
                            'left_items' => $leftItems,
                            'right_title' => trim((string) ($blk['right_title'] ?? '')),
                            'right_items' => $rightItems,
                        ];
                    }
                } elseif ($type === 'table') {
                    $headers = array_values(array_map(fn ($h) => trim((string) $h), (array) ($blk['headers'] ?? [])));
                    $rows = [];
                    foreach ((array) ($blk['rows'] ?? []) as $row) {
                        if (is_array($row)) {
                            $rows[] = array_values(array_map(fn ($c) => trim((string) $c), $row));
                        }
                    }
                    if (count($headers) > 0 || count($rows) > 0) {
                        $blocks[] = [
                            'type' => 'table',
                            'headers' => $headers,
                            'rows' => $rows,
                            'footer_label' => trim((string) ($blk['footer_label'] ?? '')),
                            'footer_value' => trim((string) ($blk['footer_value'] ?? '')),
                        ];
                    }
                } elseif ($type === 'highlight_box') {
                    $blocks[] = [
                        'type' => 'highlight_box',
                        'label' => trim((string) ($blk['label'] ?? 'NILAI PENAWARAN')),
                        'amount' => trim((string) ($blk['amount'] ?? '')),
                        'terbilang' => trim((string) ($blk['terbilang'] ?? '')),
                        'note' => trim((string) ($blk['note'] ?? '')),
                    ];
                } elseif ($type === 'summary_cards') {
                    $cards = [];
                    foreach ((array) ($blk['cards'] ?? []) as $c) {
                        if (is_array($c)) {
                            $cards[] = [
                                'label' => trim((string) ($c['label'] ?? '-')),
                                'value' => trim((string) ($c['value'] ?? '-')),
                            ];
                        }
                    }
                    if (count($cards) > 0) {
                        $blocks[] = [
                            'type' => 'summary_cards',
                            'caption' => trim((string) ($blk['caption'] ?? 'RINGKASAN PENAWARAN')),
                            'cards' => array_slice($cards, 0, 4),
                        ];
                    }
                }
            }
            if ($title !== '' || count($blocks) > 0) {
                $sections[] = [
                    'title' => $title,
                    'blocks' => $blocks,
                ];
            }
        }

        return $sections;
    }

    private function normalizeDraft(array $data, array $defaults, ?array $fallback = null, string $tipeSurat = SuratPenawaran::TIPE_HEXA): array
    {
        $itemsRaw = $data['items'] ?? ($fallback['items'] ?? []);
        $items = [];
        foreach ((array) $itemsRaw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $nama = trim((string) ($item['nama_item'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $qty = max(0.01, (float) ($item['qty'] ?? 1));
            $harga = max(0, (float) ($item['harga_satuan'] ?? 0));
            $items[] = [
                'nama_item' => $nama,
                'harga_satuan' => $harga,
                'qty' => $qty,
                'satuan' => trim((string) ($item['satuan'] ?? 'Paket')) ?: 'Paket',
            ];
        }

        if (count($items) === 0) {
            $items[] = [
                'nama_item' => trim((string) ($data['caption_produk'] ?: ($data['perihal'] ?? 'Item Penawaran'))),
                'harga_satuan' => 0,
                'qty' => 1,
                'satuan' => 'Paket',
            ];
        }

        $first = $items[0];
        $qtyFormatted = $first['qty'] == (int) $first['qty'] ? (int) $first['qty'] : $first['qty'];

        $hargaLayanan = [];
        foreach ((array) ($data['ketentuan_harga_layanan'] ?? $defaults['ketentuan_harga_layanan']) as $row) {
            if (is_array($row) && trim((string) ($row['text'] ?? '')) !== '') {
                $hargaLayanan[] = [
                    'title' => trim((string) ($row['title'] ?? '')),
                    'text' => trim((string) ($row['text'])),
                ];
            }
        }
        if (count($hargaLayanan) === 0) {
            $hargaLayanan = $defaults['ketentuan_harga_layanan'];
        }

        $administrasi = [];
        foreach ((array) ($data['ketentuan_administrasi'] ?? $defaults['ketentuan_administrasi']) as $row) {
            if (is_array($row) && trim((string) ($row['text'] ?? '')) !== '') {
                $administrasi[] = ['text' => trim((string) ($row['text']))];
            } elseif (is_string($row) && trim($row) !== '') {
                $administrasi[] = ['text' => trim($row)];
            }
        }
        if (count($administrasi) === 0) {
            $administrasi = $defaults['ketentuan_administrasi'];
        }

        $ringkasan = [];
        foreach ((array) ($data['ringkasan_kartu'] ?? $defaults['ringkasan_kartu']) as $row) {
            if (is_array($row) && (trim((string) ($row['label'] ?? '')) !== '' || trim((string) ($row['value'] ?? '')) !== '')) {
                $ringkasan[] = [
                    'label' => trim((string) ($row['label'] ?? '-')),
                    'value' => trim((string) ($row['value'] ?? '-')),
                ];
            }
        }
        while (count($ringkasan) < 4) {
            $ringkasan[] = $defaults['ringkasan_kartu'][count($ringkasan)] ?? ['label' => 'Info', 'value' => '-'];
        }
        $ringkasan = array_slice($ringkasan, 0, 4);

        $defaultHargaHighlight = (float) $first['harga_satuan'] > 0
            ? ('Rp ' . number_format((float) $first['harga_satuan'], 0, ',', '.'))
            : ($tipeSurat === SuratPenawaran::TIPE_JATIDIRI ? 'Sesuai RAB Final' : 'Rp 0');

        $rawHighlightHarga = trim((string) ($data['highlight_harga_satuan'] ?? ''));
        if ($tipeSurat === SuratPenawaran::TIPE_JATIDIRI && ($rawHighlightHarga === '' || preg_match('/^(?:rp\s*)?0+(?:[.,]0+)?$/i', $rawHighlightHarga))) {
            $rawHighlightHarga = $defaultHargaHighlight;
        }

        return [
            'judul_penawaran' => trim((string) ($data['judul_penawaran'] ?? ($tipeSurat === SuratPenawaran::TIPE_JATIDIRI ? 'Proposal Kerja Sama Jatidiri' : 'Penawaran Harga'))),
            'perihal' => trim((string) ($data['perihal'] ?? ($tipeSurat === SuratPenawaran::TIPE_JATIDIRI ? 'Penawaran Kerja Sama Jatidiri' : 'Surat Penawaran Harga (SPH)'))),
            'kepada_nama' => trim((string) ($data['kepada_nama'] ?? 'Calon Klien')),
            'lampiran' => trim((string) ($data['lampiran'] ?? $defaults['lampiran'])),
            'highlight_jumlah' => trim((string) ($data['highlight_jumlah'] ?? "{$qtyFormatted} {$first['satuan']}")),
            'highlight_produk' => trim((string) ($data['highlight_produk'] ?? $first['nama_item'])),
            'highlight_harga_satuan' => $rawHighlightHarga !== '' ? $rawHighlightHarga : $defaultHargaHighlight,
            'caption_produk' => trim((string) ($data['caption_produk'] ?? '')),
            'salam_pembuka' => trim((string) ($data['salam_pembuka'] ?? $defaults['salam_pembuka'])),
            'paragraf_pembuka' => trim((string) ($data['paragraf_pembuka'] ?? 'Terlampir kami sampaikan rincian surat penawaran harga.')),
            'items' => $items,
            'label_nilai_penawaran' => trim((string) ($data['label_nilai_penawaran'] ?? $defaults['label_nilai_penawaran'])),
            'ppn_note' => trim((string) ($data['ppn_note'] ?? $defaults['ppn_note'])),
            'pengantar_ketentuan' => trim((string) ($data['pengantar_ketentuan'] ?? $defaults['pengantar_ketentuan'])),
            'ketentuan_harga_layanan' => $hargaLayanan,
            'ketentuan_administrasi' => $administrasi,
            'ringkasan_kartu' => $ringkasan,
            'paragraf_penutup' => trim((string) ($data['paragraf_penutup'] ?? 'Demikian surat penawaran ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.')),
        ];
    }
}
