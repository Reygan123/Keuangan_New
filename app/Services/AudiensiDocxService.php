<?php

namespace App\Services;

use App\Models\SuratAudiensi;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class AudiensiDocxService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function generateDocxFile(SuratAudiensi $audiensi): string
    {
        $templatePath = storage_path('app/templates/surat_audiensi_jatidiri.docx');
        if (!file_exists($templatePath)) {
            $templatePath = storage_path('app/templates/surat_penawaran_hexa.docx');
        }
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template Word Surat Audiensi tidak ditemukan.');
        }

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0777, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'audiensi_' . $audiensi->id . '_' . uniqid() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template Word.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip .docx.');
        }

        // Ensure high-res Jatidiri media from public/penawaran are present
        $this->ensureJatidiriMedia($zip);

        $docXml = $zip->getFromName('word/document.xml');
        if ($docXml === false) {
            $zip->close();
            throw new RuntimeException('Isi word/document.xml tidak valid.');
        }

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($docXml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        $this->buildAudiensiDocumentXml($dom, $xpath, $audiensi);

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();

        return $outPath;
    }

    private function ensureJatidiriMedia(ZipArchive $zip): void
    {
        $headerPath = public_path('penawaran/header-jatidiri.png');
        $footerPath = public_path('penawaran/footer-jatidiri.png');
        $ttdPath = public_path('penawaran/ttd-jatidiri.png');

        // Header in template might be image2 (hexa) or image3 (al-ghifari audiensi template); inspect rels
        $hdrRels = $zip->getFromName('word/_rels/header1.xml.rels') ?: '';
        if (str_contains($hdrRels, 'image3.png') && file_exists($headerPath)) {
            $zip->addFile($headerPath, 'word/media/image3.png');
            if (file_exists($footerPath)) {
                $zip->addFile($footerPath, 'word/media/image2.png');
            }
        } elseif (str_contains($hdrRels, 'image2.png') && file_exists($headerPath)) {
            $zip->addFile($headerPath, 'word/media/image2.png');
            if (file_exists($footerPath)) {
                $zip->addFile($footerPath, 'word/media/image3.png');
            }
        }
        if (file_exists($ttdPath)) {
            $zip->addFile($ttdPath, 'word/media/image1.png');
        }
    }

    private function buildAudiensiDocumentXml(DOMDocument $dom, DOMXPath $xpath, SuratAudiensi $audiensi): void
    {
        $body = $xpath->query('/w:document/w:body')->item(0);
        $sectPr = $xpath->query('/w:document/w:body/w:sectPr')->item(0);
        if (!$body || !$sectPr) {
            return;
        }

        $ttdGraphicSource = $xpath->query('//w:drawing[.//a:blip[@r:embed="rId7"]]//a:graphic')->item(0);
        $ttdGraphicClone = $ttdGraphicSource ? $ttdGraphicSource->cloneNode(true) : null;

        $toRemove = [];
        foreach ($body->childNodes as $child) {
            if ($child !== $sectPr) {
                $toRemove[] = $child;
            }
        }
        foreach ($toRemove as $node) {
            $body->removeChild($node);
        }

        // Normalize to A4 portrait with clean header/footer clearance (content width 10306 dxa)
        $pgSz = $xpath->query('./w:pgSz', $sectPr)->item(0);
        if ($pgSz instanceof DOMElement) {
            $pgSz->setAttributeNS(self::W_NS, 'w:w', '11906');
            $pgSz->setAttributeNS(self::W_NS, 'w:h', '16838');
        }
        $pgMar = $xpath->query('./w:pgMar', $sectPr)->item(0);
        if ($pgMar instanceof DOMElement) {
            $pgMar->setAttributeNS(self::W_NS, 'w:top', '1500');
            $pgMar->setAttributeNS(self::W_NS, 'w:bottom', '1260');
            $pgMar->setAttributeNS(self::W_NS, 'w:left', '800');
            $pgMar->setAttributeNS(self::W_NS, 'w:right', '800');
        }

        $totalW = 10306;
        $tempatTanggal = $audiensi->tempat_tanggal_surat;

        // Top pill + Date bar (Jatidiri Design System v2.0: #E6EFF7 / #4F4FF0 / #0E0E82)
        [$topTbl] = $this->createStyledTable($dom, [4200, 206, 5900], $totalW);
        $topTr = $this->wEl($dom, 'tr');
        $c1 = $this->makeCell($dom, 4200, 'E6EFF7', [], [90, 160, 90, 160], 'center');
        $c1->appendChild($this->buildPara($dom, '• SURAT PERMOHONAN AUDIENSI', 14, '4F4FF0', 0, true, false));
        $cg = $this->makeCell($dom, 206, '', [], [0, 0, 0, 0]);
        $cg->appendChild($this->buildPara($dom, '', 10, '0F172A', 0, false, false));
        $c2 = $this->makeCell($dom, 5900, '', [], [90, 0, 90, 0], 'center');
        $pDate = $this->buildPara($dom, $tempatTanggal, 16, '4B5563', 0, true, false);
        $pDate->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
        $c2->appendChild($pDate);
        $topTr->appendChild($c1);
        $topTr->appendChild($cg);
        $topTr->appendChild($c2);
        $topTbl->appendChild($topTr);
        $body->insertBefore($topTbl, $sectPr);
        $body->insertBefore($this->buildSpacer($dom, 120), $sectPr);

        // Metadata + Recipient Card (#FFFFFF border #E2E8F0)
        $bdrNeutral = ['val' => 'single', 'sz' => 6, 'color' => 'CBD5E1'];
        $bdrAccent = ['val' => 'single', 'sz' => 18, 'color' => '4F4FF0'];
        [$metaTbl] = $this->createStyledTable($dom, [6200, 4106], $totalW);
        $metaTr = $this->wEl($dom, 'tr');

        $mLeft = $this->makeCell($dom, 6200, 'FFFFFF', ['top' => $bdrNeutral, 'left' => $bdrAccent, 'bottom' => $bdrNeutral, 'right' => $bdrNeutral], [150, 180, 150, 180]);
        $mLeft->appendChild($this->buildPara($dom, 'Nomor: ' . $audiensi->nomor_surat, 17, '4F4FF0', 50, true, false));
        $mLeft->appendChild($this->buildPara($dom, 'Lampiran: ' . ($audiensi->lampiran ?: '1 (satu) berkas'), 16, '374151', 50, false, false));
        $mLeft->appendChild($this->buildPara($dom, 'Perihal: ' . $audiensi->perihal, 17, '0F172A', 0, true, false));

        $mRight = $this->makeCell($dom, 4106, 'F0F7FD', ['top' => $bdrNeutral, 'left' => $bdrNeutral, 'bottom' => $bdrNeutral, 'right' => $bdrNeutral], [150, 180, 150, 180]);
        $mRight->appendChild($this->buildPara($dom, 'KEPADA YTH.', 13, '4F4FF0', 40, true, false));
        $mRight->appendChild($this->buildPara($dom, $audiensi->kepada_jabatan, 17, '0F172A', 40, true, false));
        $mRight->appendChild($this->buildPara($dom, $audiensi->kepada_tempat ?: 'Di Tempat', 15, '4B5563', 0, false, false));

        $metaTr->appendChild($mLeft);
        $metaTr->appendChild($mRight);
        $metaTbl->appendChild($metaTr);
        $body->insertBefore($metaTbl, $sectPr);
        $body->insertBefore($this->buildSpacer($dom, 140), $sectPr);

        $isFlexible = $audiensi->layout_mode === SuratAudiensi::MODE_FLEXIBLE
            && is_array($audiensi->custom_sections)
            && count($audiensi->custom_sections) > 0;

        if ($isFlexible) {
            foreach ($audiensi->custom_sections as $sIdx => $sec) {
                if (!empty($sec['title'])) {
                    $body->insertBefore($this->buildSectionHeading($dom, (string) ($sIdx + 1), (string) $sec['title']), $sectPr);
                }
                foreach ((array) ($sec['blocks'] ?? []) as $blk) {
                    $this->appendFlexibleBlock($dom, $body, $sectPr, $blk, $totalW);
                }
            }
        } else {
            // Main Letter Card
            [$cardTbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $cardTr = $this->wEl($dom, 'tr');
            $cardTc = $this->makeCell($dom, $totalW, 'FFFFFF', ['top' => $bdrNeutral, 'left' => $bdrNeutral, 'bottom' => $bdrNeutral, 'right' => $bdrNeutral], [180, 220, 180, 220]);

            $cardTc->appendChild($this->buildPara($dom, $audiensi->salam_pembuka ?: 'Dengan hormat,', 17, '0E0E82', 110, true, false));
            if (trim((string) $audiensi->paragraf_pembuka) !== '') {
                $cardTc->appendChild($this->buildPara($dom, (string) $audiensi->paragraf_pembuka, 17, '374151', 110, false, true));
            }
            if (trim((string) $audiensi->paragraf_program) !== '') {
                $cardTc->appendChild($this->buildPara($dom, (string) $audiensi->paragraf_program, 17, '374151', 120, false, true));
            }
            $cardTr->appendChild($cardTc);
            $cardTbl->appendChild($cardTr);
            $body->insertBefore($cardTbl, $sectPr);
            $body->insertBefore($this->buildSpacer($dom, 120), $sectPr);

            // Agenda Audiensi Sub-Surface Box (#F0F7FD + left border #4F4FF0)
            $agendas = array_values(array_filter(array_map('trim', (array) $audiensi->agenda_items)));
            if (count($agendas) > 0) {
                [$agTbl] = $this->createStyledTable($dom, [$totalW], $totalW);
                $agTr = $this->wEl($dom, 'tr');
                $agTc = $this->makeCell($dom, $totalW, 'F0F7FD', ['top' => $bdrNeutral, 'left' => $bdrAccent, 'bottom' => $bdrNeutral, 'right' => $bdrNeutral], [160, 200, 150, 200]);
                $agTc->appendChild($this->buildPara($dom, $audiensi->judul_agenda ?: 'Agenda Audiensi yang Diusulkan:', 17, '0E0E82', 100, true, false));
                foreach ($agendas as $idx => $item) {
                    $p = $this->wEl($dom, 'p');
                    $pPr = $this->wEl($dom, 'pPr');
                    $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '260', 'hanging' => '260']));
                    $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '75', 'line' => '260', 'lineRule' => 'exact']));
                    $pPr->appendChild($this->wEl($dom, 'jc', ['val' => 'both']));
                    $p->appendChild($pPr);
                    $p->appendChild($this->buildTextRun($dom, ($idx + 1) . '.  ', 16, true, '4F4FF0'));
                    $p->appendChild($this->buildTextRun($dom, $item, 16, false, '374151'));
                    $agTc->appendChild($p);
                }
                $agTr->appendChild($agTc);
                $agTbl->appendChild($agTr);
                $body->insertBefore($agTbl, $sectPr);
                $body->insertBefore($this->buildSpacer($dom, 120), $sectPr);
            }

            // Closing + PIC Info Card
            [$closeTbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $closeTr = $this->wEl($dom, 'tr');
            $closeTc = $this->makeCell($dom, $totalW, 'FFFFFF', ['top' => $bdrNeutral, 'left' => $bdrNeutral, 'bottom' => $bdrNeutral, 'right' => $bdrNeutral], [170, 220, 170, 220]);

            if (trim((string) $audiensi->kalimat_kesediaan) !== '') {
                $closeTc->appendChild($this->buildPara($dom, (string) $audiensi->kalimat_kesediaan, 17, '374151', 90, false, true));
            }
            if (trim((string) $audiensi->kontak_pic) !== '') {
                $closeTc->appendChild($this->buildPara($dom, (string) $audiensi->kontak_pic, 16, '0E0E82', 100, true, false));
            }
            if (trim((string) $audiensi->kalimat_lampiran) !== '') {
                $closeTc->appendChild($this->buildPara($dom, (string) $audiensi->kalimat_lampiran, 17, '374151', 90, false, true));
            }
            if (trim((string) $audiensi->paragraf_penutup) !== '') {
                $closeTc->appendChild($this->buildPara($dom, (string) $audiensi->paragraf_penutup, 17, '374151', 0, false, true));
            }
            if ($closeTc->getElementsByTagNameNS(self::W_NS, 'p')->length === 0) {
                $closeTc->appendChild($this->buildPara($dom, '', 16, '374151', 0, false, false));
            }
            $closeTr->appendChild($closeTc);
            $closeTbl->appendChild($closeTr);
            $body->insertBefore($closeTbl, $sectPr);
            $body->insertBefore($this->buildSpacer($dom, 140), $sectPr);
        }

        // Pengesahan + CTA Footer (Design System v2.0)
        $body->insertBefore($this->buildPengesahanFooter($dom, $audiensi, $tempatTanggal, $ttdGraphicClone, $totalW), $sectPr);
    }

    private function buildSectionHeading(DOMDocument $dom, string $num, string $title): DOMElement
    {
        $clean = preg_replace('/^\d+[\.\)]\s*/', '', $title) ?: $title;
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'keepNext'));
        $pBdr = $this->wEl($dom, 'pBdr');
        $pBdr->appendChild($this->wEl($dom, 'bottom', ['val' => 'single', 'sz' => '6', 'space' => '4', 'color' => 'CBD5E1']));
        $pPr->appendChild($pBdr);
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '180', 'after' => '140', 'line' => '280', 'lineRule' => 'exact']));
        $p->appendChild($pPr);
        $p->appendChild($this->buildTextRun($dom, '[' . $num . ']  ', 19, true, '4F4FF0'));
        $p->appendChild($this->buildTextRun($dom, $clean, 21, true, '0F172A'));
        return $p;
    }

    private function appendFlexibleBlock(DOMDocument $dom, DOMElement $body, DOMElement $sectPr, array $blk, int $totalW): void
    {
        $type = $blk['type'] ?? 'paragraph';
        $bdr = ['val' => 'single', 'sz' => 6, 'color' => 'CBD5E1'];

        if ($type === 'paragraph' && trim((string) ($blk['text'] ?? '')) !== '') {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $tc = $this->makeCell($dom, $totalW, 'FFFFFF', ['top' => $bdr, 'left' => $bdr, 'bottom' => $bdr, 'right' => $bdr], [160, 200, 160, 200]);
            $tc->appendChild($this->buildPara($dom, (string) $blk['text'], 17, '374151', 0, false, true));
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacer($dom, 100), $sectPr);
        } elseif ($type === 'bullets' && !empty($blk['items'])) {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $bdrAcc = ['val' => 'single', 'sz' => 18, 'color' => '4F4FF0'];
            $tc = $this->makeCell($dom, $totalW, 'F0F7FD', ['top' => $bdr, 'left' => $bdrAcc, 'bottom' => $bdr, 'right' => $bdr], [150, 200, 140, 200]);
            if (!empty($blk['heading'])) {
                $tc->appendChild($this->buildPara($dom, (string) $blk['heading'], 17, '0E0E82', 90, true, false));
            }
            foreach ((array) $blk['items'] as $idx => $li) {
                $p = $this->wEl($dom, 'p');
                $pPr = $this->wEl($dom, 'pPr');
                $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '240', 'hanging' => '240']));
                $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '65', 'line' => '250', 'lineRule' => 'exact']));
                $p->appendChild($pPr);
                $p->appendChild($this->buildTextRun($dom, ($idx + 1) . '. ', 16, true, '4F4FF0'));
                $p->appendChild($this->buildTextRun($dom, (string) $li, 16, false, '374151'));
                $tc->appendChild($p);
            }
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacer($dom, 100), $sectPr);
        } elseif ($type === 'highlight_box') {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $tc = $this->makeCell($dom, $totalW, '4F4FF0', [], [160, 200, 160, 200]);
            if (!empty($blk['label'])) {
                $tc->appendChild($this->buildPara($dom, (string) $blk['label'], 14, 'E6EFF7', 40, true, false));
            }
            if (!empty($blk['terbilang'])) {
                $tc->appendChild($this->buildPara($dom, (string) $blk['terbilang'], 16, 'FFFFFF', 30, true, false));
            }
            if (!empty($blk['note'])) {
                $tc->appendChild($this->buildPara($dom, (string) $blk['note'], 14, 'E6EFF7', 0, false, false));
            }
            if ($tc->getElementsByTagNameNS(self::W_NS, 'p')->length === 0) {
                $tc->appendChild($this->buildPara($dom, '', 14, 'FFFFFF', 0, false, false));
            }
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacer($dom, 100), $sectPr);
        } elseif ($type === 'table') {
            $headers = array_values((array) ($blk['headers'] ?? []));
            $rows = array_values((array) ($blk['rows'] ?? []));
            $cols = max(count($headers), count($rows[0] ?? []));
            if ($cols > 0) {
                $wEach = (int) floor($totalW / $cols);
                $widths = array_fill(0, $cols, $wEach);
                $widths[$cols - 1] += $totalW - ($wEach * $cols);
                [$tbl] = $this->createStyledTable($dom, $widths, $totalW);
                if (count($headers) > 0) {
                    $tr = $this->wEl($dom, 'tr');
                    for ($c = 0; $c < $cols; $c++) {
                        $tc = $this->makeCell($dom, $widths[$c], '0E0E82', [], [110, 130, 110, 130], 'center');
                        $tc->appendChild($this->buildPara($dom, (string) ($headers[$c] ?? ''), 15, 'FFFFFF', 0, true, false));
                        $tr->appendChild($tc);
                    }
                    $tbl->appendChild($tr);
                }
                foreach ($rows as $row) {
                    $tr = $this->wEl($dom, 'tr');
                    for ($c = 0; $c < $cols; $c++) {
                        $tc = $this->makeCell($dom, $widths[$c], 'FFFFFF', ['bottom' => $bdr], [100, 130, 100, 130], 'top');
                        $tc->appendChild($this->buildPara($dom, (string) ($row[$c] ?? ''), 15, '374151', 0, $c === 0, false));
                        $tr->appendChild($tc);
                    }
                    $tbl->appendChild($tr);
                }
                $body->insertBefore($tbl, $sectPr);
                $body->insertBefore($this->buildSpacer($dom, 100), $sectPr);
            }
        }
    }

    private function buildPengesahanFooter(DOMDocument $dom, SuratAudiensi $audiensi, string $tempatTanggal, ?DOMNode $ttdGraphicClone, int $totalW): DOMElement
    {
        $leftW = 6000;
        $gapW = 240;
        $rightW = $totalW - $leftW - $gapW;
        $bdr = ['val' => 'single', 'sz' => 6, 'color' => 'CBD5E1'];

        [$tbl] = $this->createStyledTable($dom, [$leftW, $gapW, $rightW], $totalW);
        $tr = $this->wEl($dom, 'tr');
        $trPr = $this->wEl($dom, 'trPr');
        $trPr->appendChild($this->wEl($dom, 'cantSplit'));
        $tr->appendChild($trPr);

        $tcLeft = $this->makeCell($dom, $leftW, 'FFFFFF', ['top' => $bdr, 'left' => $bdr, 'bottom' => $bdr, 'right' => $bdr], [170, 200, 170, 200]);
        $tcLeft->appendChild($this->buildPara($dom, $audiensi->salam_penutup ?: 'Hormat kami,', 16, '4B5563', 30, false, false));
        $tcLeft->appendChild($this->buildPara($dom, $audiensi->nama_perusahaan_ttd ?: 'PT Hexagon Karyatama Indonesia / Jatidiri.app', 15, '0E0E82', 60, true, false));

        if ($audiensi->use_ttd_image && $ttdGraphicClone) {
            $cx = '1882400';
            $cy = '557536';
            $extNodes = $ttdGraphicClone->getElementsByTagNameNS('http://schemas.openxmlformats.org/drawingml/2006/main', 'ext');
            if ($extNodes->length > 0 && $extNodes->item(0) instanceof DOMElement) {
                $extNodes->item(0)->setAttribute('cx', $cx);
                $extNodes->item(0)->setAttribute('cy', $cy);
            }
            $wpNs = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
            $aNs = 'http://schemas.openxmlformats.org/drawingml/2006/main';
            $inline = $dom->createElementNS($wpNs, 'wp:inline');
            $inline->setAttribute('distT', '0');
            $inline->setAttribute('distB', '0');
            $inline->setAttribute('distL', '0');
            $inline->setAttribute('distR', '0');
            $ext = $dom->createElementNS($wpNs, 'wp:extent');
            $ext->setAttribute('cx', $cx);
            $ext->setAttribute('cy', $cy);
            $inline->appendChild($ext);
            $eff = $dom->createElementNS($wpNs, 'wp:effectExtent');
            foreach (['l', 't', 'r', 'b'] as $side) {
                $eff->setAttribute($side, '0');
            }
            $inline->appendChild($eff);
            $docPr = $dom->createElementNS($wpNs, 'wp:docPr');
            $docPr->setAttribute('id', '3');
            $docPr->setAttribute('name', 'TTD Jatidiri');
            $inline->appendChild($docPr);
            $cNv = $dom->createElementNS($wpNs, 'wp:cNvGraphicFramePr');
            $locks = $dom->createElementNS($aNs, 'a:graphicFrameLocks');
            $locks->setAttribute('noChangeAspect', '1');
            $cNv->appendChild($locks);
            $inline->appendChild($cNv);
            $inline->appendChild($ttdGraphicClone);

            $drawing = $this->wEl($dom, 'drawing');
            $drawing->appendChild($inline);
            $pImg = $this->wEl($dom, 'p');
            $pPr = $this->wEl($dom, 'pPr');
            $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '40', 'after' => '70']));
            $pImg->appendChild($pPr);
            $rImg = $this->wEl($dom, 'r');
            $rImg->appendChild($drawing);
            $pImg->appendChild($rImg);
            $tcLeft->appendChild($pImg);
        } else {
            $tcLeft->appendChild($this->buildSpacer($dom, 560));
        }

        $tcLeft->appendChild($this->buildPara($dom, $audiensi->nama_penandatangan ?: 'Maulis Taufik Kosasih, S.Pd.', 17, '0F172A', 25, true, false));
        $tcLeft->appendChild($this->buildPara($dom, $audiensi->jabatan_penandatangan ?: 'Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app', 14, '4B5563', 0, false, false));

        $tcGap = $this->makeCell($dom, $gapW, '', [], [0, 0, 0, 0]);
        $tcGap->appendChild($this->buildPara($dom, '', 8, '0F172A', 0, false, false));

        $tcRight = $this->makeCell($dom, $rightW, '0E0E82', [], [190, 200, 190, 200], 'center');
        $tcRight->appendChild($this->buildPara($dom, "Kenali Dirimu,\nRaih Masa Depan Gemilang", 19, 'FFFFFF', 90, true, false));
        $tcRight->appendChild($this->buildPara($dom, $tempatTanggal, 14, 'E6EFF7', 90, false, false));
        $tcRight->appendChild($this->buildPara($dom, 'www.jatidiri.app', 15, '6464FA', 0, true, false));

        $tr->appendChild($tcLeft);
        $tr->appendChild($tcGap);
        $tr->appendChild($tcRight);
        $tbl->appendChild($tr);

        return $tbl;
    }

    private function wEl(DOMDocument $dom, string $name, array $attrs = []): DOMElement
    {
        $el = $dom->createElementNS(self::W_NS, 'w:' . $name);
        foreach ($attrs as $k => $v) {
            $el->setAttributeNS(self::W_NS, 'w:' . $k, (string) $v);
        }
        return $el;
    }

    private function buildSpacer(DOMDocument $dom, int $afterTwips = 100): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => (string) $afterTwips, 'line' => '60', 'lineRule' => 'exact']));
        $p->appendChild($pPr);
        return $p;
    }

    private function buildPara(DOMDocument $dom, string $text, int $szHalfPt = 17, string $color = '374151', int $afterTwips = 100, bool $bold = false, bool $justify = false): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => (string) $afterTwips, 'line' => '260', 'lineRule' => 'exact']));
        if ($justify) {
            $pPr->appendChild($this->wEl($dom, 'jc', ['val' => 'both']));
        }
        $p->appendChild($pPr);
        $p->appendChild($this->buildTextRun($dom, $text, $szHalfPt, $bold, $color));
        return $p;
    }

    private function buildTextRun(DOMDocument $dom, string $text, int $szHalfPt = 17, bool $bold = false, string $color = '374151'): DOMElement
    {
        $r = $this->wEl($dom, 'r');
        $rPr = $this->wEl($dom, 'rPr');
        if ($bold) {
            $rPr->appendChild($this->wEl($dom, 'b'));
            $rPr->appendChild($this->wEl($dom, 'bCs'));
        }
        $rPr->appendChild($this->wEl($dom, 'color', ['val' => $color]));
        $rPr->appendChild($this->wEl($dom, 'sz', ['val' => (string) $szHalfPt]));
        $rPr->appendChild($this->wEl($dom, 'szCs', ['val' => (string) $szHalfPt]));
        $r->appendChild($rPr);

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [''];
        foreach ($lines as $i => $line) {
            if ($i > 0) {
                $r->appendChild($this->wEl($dom, 'br'));
            }
            $t = $this->wEl($dom, 't');
            $t->setAttribute('xml:space', 'preserve');
            if ($line !== '') {
                $t->appendChild($dom->createTextNode($line));
            }
            $r->appendChild($t);
        }
        return $r;
    }

    private function createStyledTable(DOMDocument $dom, array $colWidths, int $totalWidth): array
    {
        $tbl = $this->wEl($dom, 'tbl');
        $tblPr = $this->wEl($dom, 'tblPr');
        $tblPr->appendChild($this->wEl($dom, 'tblW', ['w' => (string) $totalWidth, 'type' => 'dxa']));
        $tblPr->appendChild($this->wEl($dom, 'tblLayout', ['type' => 'fixed']));
        $tbl->appendChild($tblPr);

        $tblGrid = $this->wEl($dom, 'tblGrid');
        foreach ($colWidths as $cw) {
            $tblGrid->appendChild($this->wEl($dom, 'gridCol', ['w' => (string) $cw]));
        }
        $tbl->appendChild($tblGrid);

        return [$tbl, $colWidths];
    }

    private function makeCell(DOMDocument $dom, int $widthDxa, string $fillHex = '', array $borders = [], array $margins = [100, 160, 100, 160], string $vAlign = 'top'): DOMElement
    {
        $tc = $this->wEl($dom, 'tc');
        $tcPr = $this->wEl($dom, 'tcPr');
        $tcPr->appendChild($this->wEl($dom, 'tcW', ['w' => (string) $widthDxa, 'type' => 'dxa']));

        $tcBorders = $this->wEl($dom, 'tcBorders');
        foreach (['top', 'left', 'bottom', 'right'] as $side) {
            $b = $borders[$side] ?? null;
            if (is_array($b)) {
                $tcBorders->appendChild($this->wEl($dom, $side, [
                    'val' => $b['val'] ?? 'single',
                    'sz' => (string) ($b['sz'] ?? 4),
                    'space' => '0',
                    'color' => $b['color'] ?? 'CBD5E1',
                ]));
            } else {
                $tcBorders->appendChild($this->wEl($dom, $side, ['val' => 'none', 'sz' => '0', 'space' => '0', 'color' => 'FFFFFF']));
            }
        }
        $tcPr->appendChild($tcBorders);

        if ($fillHex !== '') {
            $tcPr->appendChild($this->wEl($dom, 'shd', ['val' => 'clear', 'color' => 'auto', 'fill' => $fillHex]));
        }

        $tcMar = $this->wEl($dom, 'tcMar');
        $tcMar->appendChild($this->wEl($dom, 'top', ['w' => (string) $margins[0], 'type' => 'dxa']));
        $tcMar->appendChild($this->wEl($dom, 'right', ['w' => (string) $margins[1], 'type' => 'dxa']));
        $tcMar->appendChild($this->wEl($dom, 'bottom', ['w' => (string) $margins[2], 'type' => 'dxa']));
        $tcMar->appendChild($this->wEl($dom, 'left', ['w' => (string) $margins[3], 'type' => 'dxa']));
        $tcPr->appendChild($tcMar);
        $tcPr->appendChild($this->wEl($dom, 'vAlign', ['val' => $vAlign]));

        $tc->appendChild($tcPr);
        return $tc;
    }
}
