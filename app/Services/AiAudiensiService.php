<?php

namespace App\Services;

use App\Models\SuratAudiensi;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiAudiensiService
{
    /**
     * Generate or revise a Jatidiri Audiensi letter draft via Gemini API.
     */
    public function generateDraft(string $prompt, ?array $currentDraft = null): array
    {
        $defaults = SuratAudiensi::defaultsJatidiri();
        $instruction = $this->buildComposerPrompt($defaults);
        $userMsg = $this->buildUserMessage($prompt, $currentDraft);

        $decoded = $this->callGemini([
            ['text' => $instruction . "\n\n" . $userMsg],
        ], 0.35);

        $normalized = $this->normalizeDraft($decoded, $defaults, $currentDraft);
        $normalized['layout_mode'] = SuratAudiensi::MODE_STANDARD;
        $normalized['custom_sections'] = null;

        return $normalized;
    }

    /**
     * Restyle an external audiensi letter or proposal into flexible Jatidiri v2.0 blocks
     * while preserving 100% of original wording and numbers.
     */
    public function restyleDocument(array $extracted): array
    {
        $defaults = SuratAudiensi::defaultsJatidiri();
        $instruction = $this->buildRestylePrompt($defaults);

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

        $normalized = $this->normalizeDraft($decoded, $defaults, null);
        $normalized['layout_mode'] = SuratAudiensi::MODE_FLEXIBLE;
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

    private function buildComposerPrompt(array $defaults): string
    {
        $example = json_encode([
            'lampiran' => '1 (satu) berkas',
            'perihal' => 'Permohonan Audiensi Program Jatidiri Sekolah',
            'kepada_jabatan' => 'Kepala Yayasan Al-Ghifari',
            'kepada_tempat' => 'Di Tempat',
            'salam_pembuka' => 'Dengan hormat,',
            'paragraf_pembuka' => 'Sejalan dengan peran Yayasan Al-Ghifari dalam membina dan mengembangkan penyelenggaraan pendidikan pada berbagai jenjang, Jatidiri.app bermaksud mengajukan permohonan audiensi untuk memperkenalkan Program Jatidiri Sekolah serta menjajaki peluang kerja sama guna menyelaraskan kebutuhan penguatan karakter, asesmen, dan kesejahteraan psikologis siswa.',
            'paragraf_program' => 'Program Jatidiri Sekolah merupakan program pengembangan karakter berbasis data yang mengintegrasikan asesmen psikologis, psikoedukasi, dan pendampingan pengembangan diri untuk membantu institusi mengenali kekuatan serta merancang tindak lanjut yang relevan bersama pendidik dan orang tua.',
            'judul_agenda' => 'Agenda Audiensi yang Diusulkan:',
            'agenda_items' => $defaults['agenda_items'],
            'kalimat_kesediaan' => 'Pelaksanaan Audiensi menyesuaikan dengan kesediaan dari perwakilan Yayasan Al-Ghifari.',
            'kontak_pic' => $defaults['kontak_pic'],
            'kalimat_lampiran' => 'Sebagai bahan awal, bersama surat ini kami lampirkan Company Profile Jatidiri.app.',
            'paragraf_penutup' => 'Demikian permohonan ini kami sampaikan. Besar harapan kami memperoleh kesempatan untuk mempresentasikan program ini dan merancang kolaborasi yang relevan, terukur, dan berkelanjutan. Atas perhatian dan kesediaan Bapak/Ibu, kami ucapkan terima kasih.',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Anda adalah asisten penulis surat resmi **Jatidiri.app** (PT Hexagon Karyatama Indonesia), platform psikologi digital untuk sekolah, yayasan pendidikan, kampus, instansi pemerintah, dan korporasi.
Tugas Anda: menyusun (atau merevisi) draft **Surat Permohonan Audiensi** resmi Jatidiri.app dalam Bahasa Indonesia yang santun, formal, persuasif, dan relevan dengan instansi tujuan.

ATURAN KETAT:
1. Kembalikan HANYA JSON murni yang valid tanpa markdown fence (tanpa ```json).
2. Sesuaikan konteks `perihal`, `kepada_jabatan`, `paragraf_pembuka`, `paragraf_program`, `agenda_items`, `kalimat_kesediaan`, dan `paragraf_penutup` dengan instansi/konteks yang diminta pengguna (misal Jatidiri Sekolah, Jatidiri Kampus, Jatidiri Korporasi, atau program penguatan karakter tertentu).
3. `agenda_items` berupa array berisi 3 hingga 6 poin teks padat dan jelas.
4. Pertahankan kontak PIC default bila pengguna tidak menyebutkan kontak lain: `{$defaults['kontak_pic']}`.
5. Pastikan nama instansi/tokoh penerima disebut natural pada paragraf pembuka, kalimat kesediaan, dan penutup.

Contoh struktur JSON yang WAJIB diikuti:
{$example}
PROMPT;
    }

    private function buildRestylePrompt(array $defaults): string
    {
        $example = json_encode([
            'nomor_surat' => '001/SPA/JD/HXGN/XII/2026',
            'lampiran' => '1 (satu) berkas',
            'perihal' => 'Permohonan Audiensi Program Jatidiri Sekolah',
            'kepada_jabatan' => 'Kepala Yayasan Al-Ghifari',
            'kepada_tempat' => 'Di Tempat',
            'paragraf_pembuka' => 'Salinan utuh paragraf pembuka dokumen...',
            'paragraf_penutup' => 'Salinan utuh paragraf penutup dokumen...',
            'agenda_items' => ['Poin agenda jika ada'],
            'custom_sections' => [
                [
                    'title' => '1. Maksud dan Tujuan Audiensi',
                    'blocks' => [
                        ['type' => 'paragraph', 'text' => 'Teks persis dari dokumen sumber...'],
                    ],
                ],
                [
                    'title' => '2. Agenda Audiensi yang Diusulkan',
                    'blocks' => [
                        ['type' => 'bullets', 'heading' => 'Agenda Pembahasan:', 'items' => ['Poin persis 1', 'Poin persis 2']],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Anda adalah mesin penata ulang layout (*Document Layout Mapper*) untuk sistem surat resmi **Jatidiri.app** (PT Hexagon Karyatama Indonesia).
Tugas Anda: memetakan seluruh isi surat/dokumen permohonan audiensi sumber ke struktur blok fleksibel `custom_sections` agar dicetak sesuai Design System Jatidiri.App v2.0.

ATURAN SANGAT KETAT:
1. **100% PERTAHANKAN KONTEN ASLI**: DILARANG meringkas, menghapus kalimat, mengubah angka, mengubah kontak PIC, atau mengarang teks baru.
2. Tipe blok tersedia di `custom_sections[].blocks`: `paragraph` (`text`), `bullets` (`heading`, `items`), `two_col_cards` (`left_title`, `left_items`, `right_title`, `right_items`), `table` (`headers`, `rows`, `footer_label`, `footer_value`), `highlight_box` (`label`, `amount`, `terbilang`, `note`).
3. Jangan masukkan blok Tanda Tangan / "Hormat kami" ke `custom_sections` karena kartu pengesahan resmi Jatidiri.app otomatis ditambahkan di bagian akhir.
4. Kembalikan HANYA JSON murni valid tanpa markdown fence.

Contoh struktur output JSON:
{$example}
PROMPT;
    }

    private function buildUserMessage(string $prompt, ?array $currentDraft): string
    {
        if (!empty($currentDraft)) {
            $json = json_encode($currentDraft, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            return "INSTRUKSI REVISI PENGGUNA:\n{$prompt}\n\nDRAFT SAAT INI:\n{$json}";
        }

        return "KEBUTUHAN SURAT PERMOHONAN AUDIENSI DARI PENGGUNA:\n{$prompt}";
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
                        'label' => trim((string) ($blk['label'] ?? 'INFORMASI PENTING')),
                        'amount' => trim((string) ($blk['amount'] ?? '')),
                        'terbilang' => trim((string) ($blk['terbilang'] ?? '')),
                        'note' => trim((string) ($blk['note'] ?? '')),
                    ];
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

    private function normalizeDraft(array $data, array $defaults, ?array $fallback): array
    {
        $agendas = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            (array) ($data['agenda_items'] ?? ($fallback['agenda_items'] ?? $defaults['agenda_items']))
        )));
        if (count($agendas) === 0) {
            $agendas = $defaults['agenda_items'];
        }

        return [
            'lampiran' => trim((string) ($data['lampiran'] ?? $defaults['lampiran'])),
            'perihal' => trim((string) ($data['perihal'] ?? $defaults['perihal'])),
            'kepada_jabatan' => trim((string) ($data['kepada_jabatan'] ?? 'Pimpinan Instansi Mitra')),
            'kepada_tempat' => trim((string) ($data['kepada_tempat'] ?? $defaults['kepada_tempat'])),
            'salam_pembuka' => trim((string) ($data['salam_pembuka'] ?? $defaults['salam_pembuka'])),
            'paragraf_pembuka' => trim((string) ($data['paragraf_pembuka'] ?? '')),
            'paragraf_program' => trim((string) ($data['paragraf_program'] ?? '')),
            'judul_agenda' => trim((string) ($data['judul_agenda'] ?? $defaults['judul_agenda'])),
            'agenda_items' => $agendas,
            'kalimat_kesediaan' => trim((string) ($data['kalimat_kesediaan'] ?? $defaults['kalimat_kesediaan'])),
            'kontak_pic' => trim((string) ($data['kontak_pic'] ?? $defaults['kontak_pic'])),
            'kalimat_lampiran' => trim((string) ($data['kalimat_lampiran'] ?? $defaults['kalimat_lampiran'])),
            'paragraf_penutup' => trim((string) ($data['paragraf_penutup'] ?? '')),
        ];
    }
}
