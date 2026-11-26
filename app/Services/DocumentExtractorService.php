<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

class DocumentExtractorService
{
    /**
     * Extract structured plain text from .docx or .txt/.md files,
     * or return base64 PDF payload for Gemini multimodal extraction.
     *
     * @return array{kind: 'text'|'pdf', text?: string, mime_type?: string, base64?: string}
     */
    public function extractInput(?UploadedFile $file, ?string $rawText): array
    {
        if ($file) {
            $ext = strtolower($file->getClientOriginalExtension());

            if ($ext === 'pdf') {
                $bytes = file_get_contents($file->getRealPath());
                if ($bytes === false || $bytes === '') {
                    throw new RuntimeException('File PDF kosong atau gagal dibaca.');
                }

                return [
                    'kind' => 'pdf',
                    'mime_type' => 'application/pdf',
                    'base64' => base64_encode($bytes),
                    'text' => trim((string) $rawText),
                ];
            }

            if ($ext === 'docx') {
                $extracted = $this->extractDocxText($file->getRealPath());
                if ($extracted === '') {
                    throw new RuntimeException('Teks di dalam file .docx kosong atau tidak terbaca.');
                }

                $combined = $extracted;
                if (trim((string) $rawText) !== '') {
                    $combined .= "\n\n[CATATAN TAMBAHAN PENGGUNA]:\n" . trim((string) $rawText);
                }

                return [
                    'kind' => 'text',
                    'text' => $combined,
                ];
            }

            if (in_array($ext, ['txt', 'md', 'csv'], true)) {
                $bytes = file_get_contents($file->getRealPath());
                $combined = trim((string) $bytes);
                if (trim((string) $rawText) !== '') {
                    $combined .= "\n\n" . trim((string) $rawText);
                }

                return [
                    'kind' => 'text',
                    'text' => $combined,
                ];
            }

            throw new RuntimeException('Format file tidak didukung. Gunakan .docx, .pdf, atau .txt.');
        }

        $clean = trim((string) $rawText);
        if ($clean === '') {
            throw new RuntimeException('Silakan upload file (.docx / .pdf / .txt) atau paste teks dokumen terlebih dahulu.');
        }

        return [
            'kind' => 'text',
            'text' => $clean,
        ];
    }

    public function extractDocxText(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .docx tidak dapat dibuka.');
        }

        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($docXml === false) {
            throw new RuntimeException('Struktur word/document.xml tidak ditemukan di file .docx.');
        }

        $dom = new DOMDocument();
        @$dom->loadXML($docXml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $lines = [];
        $body = $xpath->query('//w:body')->item(0);
        if (!$body) {
            return '';
        }

        foreach ($body->childNodes as $node) {
            if ($node->nodeName === 'w:p') {
                // Handle paragraphs outside & inside DrawingML textboxes
                $txt = $this->readParagraphText($xpath, $node);
                if ($txt !== '') {
                    $lines[] = $txt;
                }
            } elseif ($node->nodeName === 'w:tbl') {
                $lines[] = '[TABEL]';
                foreach ($xpath->query('./w:tr', $node) as $tr) {
                    $cells = [];
                    foreach ($xpath->query('./w:tc', $tr) as $tc) {
                        $cellParts = [];
                        foreach ($xpath->query('.//w:p', $tc) as $p) {
                            $pt = $this->readParagraphText($xpath, $p);
                            if ($pt !== '') {
                                $cellParts[] = $pt;
                            }
                        }
                        $cells[] = implode(' / ', $cellParts);
                    }
                    if (array_filter($cells, fn ($c) => trim($c) !== '')) {
                        $lines[] = implode(' | ', $cells);
                    }
                }
                $lines[] = '[/TABEL]';
            }
        }

        return trim(implode("\n", $lines));
    }

    private function readParagraphText(DOMXPath $xpath, $node): string
    {
        $out = '';
        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $node) as $el) {
            if ($el->nodeName === 'w:tab') {
                $out .= ' | ';
            } elseif ($el->nodeName === 'w:br') {
                $out .= "\n";
            } else {
                $out .= $el->nodeValue;
            }
        }

        return trim(preg_replace('/[ \t]+/', ' ', $out) ?? '');
    }
}
