<?php

namespace App\Services;

use App\Models\SuratPenawaran;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class PenawaranDocxService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const W14_NS = 'http://schemas.microsoft.com/office/word/2010/wordml';

    public function generateDocxFile(SuratPenawaran $penawaran): string
    {
        $templatePath = storage_path('app/templates/surat_penawaran_hexa.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template Word Surat Penawaran tidak ditemukan.');
        }

        $penawaran->loadMissing('items');

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0777, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'sph_' . $penawaran->id . '_' . uniqid() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template Word.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip .docx.');
        }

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
        $xpath->registerNamespace('w14', self::W14_NS);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        $tempatTanggal = $penawaran->tempat_tanggal_surat;
        $totalPenawaran = $penawaran->total_penawaran;
        $totalFormatted = number_format($totalPenawaran, 0, ',', '.');

        if ($penawaran->tipe_surat === SuratPenawaran::TIPE_JATIDIRI) {
            $this->swapJatidiriMediaAndChrome($zip);
            $this->generateJatidiriBody($dom, $xpath, $penawaran);

            $zip->addFromString('word/document.xml', $dom->saveXML());
            $zip->close();

            return $outPath;
        }

        // Header & cover fields
        $this->setParagraphText($xpath, '3F079204', (string) ($penawaran->judul_penawaran ?: $penawaran->perihal));
        $this->setParagraphRunsText($xpath, '399EBDDB', [
            (string) $penawaran->nomor_surat,
            $tempatTanggal,
        ]);
        $this->setParagraphRunsText($xpath, '336EC82B', [
            (string) ($penawaran->lampiran ?: '1 (Satu) Berkas'),
            (string) $penawaran->perihal,
        ]);
        $this->setParagraphText($xpath, '30EBB2CB', (string) $penawaran->kepada_nama);
        $this->setParagraphText($xpath, '1BBDEB44', (string) ($penawaran->disusun_oleh ?: 'PT Hexagon Karyatama Indonesia'));

        // Cover highlight cards
        $this->setParagraphText($xpath, '4E146155', (string) ($penawaran->highlight_jumlah ?: '-'));
        $this->setParagraphText($xpath, '487FC7EF', (string) ($penawaran->highlight_produk ?: '-'));
        $this->setParagraphText($xpath, '6F87CC27', (string) ($penawaran->highlight_harga_satuan ?: '-'));
        $this->setParagraphText($xpath, '1FB3B0BF', (string) ($penawaran->caption_produk ?: ''));

        if (
            $penawaran->layout_mode === SuratPenawaran::MODE_FLEXIBLE
            && is_array($penawaran->custom_sections)
            && count($penawaran->custom_sections) > 0
        ) {
            $this->setParagraphText($xpath, '239A5DC4', $tempatTanggal);
            $this->setParagraphText($xpath, '21D90D50', $tempatTanggal);

            if (!$penawaran->use_ttd_image) {
                foreach ($xpath->query('//a:blip[@r:embed="rId7"]/ancestor::w:r[1]') as $ttdRun) {
                    $ttdRun->parentNode?->removeChild($ttdRun);
                }
            }

            $this->populateFlexibleBody($dom, $xpath, $penawaran->custom_sections);

            $zip->addFromString('word/document.xml', $dom->saveXML());
            $zip->close();

            return $outPath;
        }

        // Section 1: Pendahuluan & Identitas
        $this->setParagraphText($xpath, '21B71710', (string) ($penawaran->salam_pembuka ?: 'Dengan hormat,'));
        $this->setParagraphText($xpath, '07FC91AA', (string) ($penawaran->paragraf_pembuka ?: ''));
        $this->setParagraphText($xpath, '46A2D2BA', (string) ($penawaran->penyedia_nama ?: 'PT Hexagon Karyatama Indonesia'));
        $this->setParagraphText($xpath, '5E94E4A8', (string) ($penawaran->penyedia_alamat ?: '-'));
        $this->setParagraphText($xpath, '0E6ACD87', (string) ($penawaran->penyedia_npwp ?: '-'));
        $this->setParagraphText($xpath, '105D6700', (string) ($penawaran->penyedia_nib ?: '-'));
        $this->setParagraphText($xpath, '76E8D46C', (string) ($penawaran->penyedia_jabatan_pimpinan ?: 'Chief Executive Officer'));
        $this->setParagraphText($xpath, '5D2A31F0', (string) ($penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik K. Purwadinata'));

        // Section 2: Rincian Penawaran items table (dynamic rows)
        $this->populateItemsTable($dom, $xpath, $penawaran);

        $this->setParagraphText($xpath, '339AAA3A', $totalFormatted);
        $this->setParagraphText($xpath, '445B70F7', (string) ($penawaran->label_nilai_penawaran ?: 'NILAI PENAWARAN (SEBELUM PPN)'));
        $this->setParagraphText($xpath, '0309913F', 'Rp ' . $totalFormatted . ',-');
        $this->setParagraphText($xpath, '2115C560', 'TERBILANG: ' . $penawaran->terbilang_text);
        $this->setParagraphText($xpath, '5B41C326', (string) ($penawaran->ppn_note ?: '*Catatan: Harga belum termasuk Pajak'));

        // Section 3: Syarat & Ketentuan
        $this->setParagraphText($xpath, '50C50AD1', (string) ($penawaran->pengantar_ketentuan ?: 'Berikut syarat dan ketentuan yang berlaku untuk Surat Penawaran Harga ini.'));

        $hargaLayananIds = ['166B0805', '231F7153', '084B37E6', '48AC359E'];
        $hargaLayananItems = array_values((array) $penawaran->ketentuan_harga_layanan);
        foreach ($hargaLayananIds as $idx => $pid) {
            $item = $hargaLayananItems[$idx] ?? null;
            if (!$item) {
                $this->setParagraphRunsText($xpath, $pid, ['', '', '']);
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $text = trim((string) ($item['text'] ?? ''));
            $this->setParagraphRunsText($xpath, $pid, [
                '•',
                $title !== '' ? ($title . ': ') : '',
                $text,
            ]);
        }

        $adminIds = ['25D963EF', '1FDB8FFC', '452F66F3', '468D5F27'];
        $adminItems = array_values((array) $penawaran->ketentuan_administrasi);
        foreach ($adminIds as $idx => $pid) {
            $item = $adminItems[$idx] ?? null;
            if (!$item) {
                $this->setParagraphRunsText($xpath, $pid, ['', '']);
                continue;
            }
            $text = is_array($item) ? trim((string) ($item['text'] ?? '')) : trim((string) $item);
            $this->setParagraphRunsText($xpath, $pid, ['•', $text]);
        }

        // 4 Ringkasan Penawaran cards
        $ringkasanIds = [
            ['5EA82567', '73AFC977'],
            ['0FCD1E61', '4B133A51'],
            ['20344856', '10C7CFF5'],
            ['11E0B0DF', '73EE086A'],
        ];
        $ringkasan = array_values((array) $penawaran->ringkasan_kartu);
        foreach ($ringkasanIds as $idx => [$labelId, $valId]) {
            $card = $ringkasan[$idx] ?? ['label' => '-', 'value' => '-'];
            $this->setParagraphText($xpath, $labelId, (string) ($card['label'] ?? '-'));
            $this->setParagraphText($xpath, $valId, (string) ($card['value'] ?? '-'));
        }

        // Section 4: Penutup & Pengesahan
        $this->setParagraphText($xpath, '645B74BD', (string) ($penawaran->paragraf_penutup ?: ''));
        $this->setParagraphText($xpath, '239A5DC4', $tempatTanggal);
        $this->setParagraphText($xpath, '21D90D50', $tempatTanggal);

        if (!$penawaran->use_ttd_image) {
            foreach ($xpath->query('//a:blip[@r:embed="rId7"]/ancestor::w:r[1]') as $ttdRun) {
                $ttdRun->parentNode?->removeChild($ttdRun);
            }
        }

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();

        return $outPath;
    }

    private function populateItemsTable(DOMDocument $dom, DOMXPath $xpath, SuratPenawaran $penawaran): void
    {
        $templateRow = $xpath->query('//w:tr[@w14:paraId="611DD03E"]')->item(0);
        if (!$templateRow || !$templateRow->parentNode) {
            return;
        }

        $items = $penawaran->items->values();
        if ($items->count() === 0) {
            return;
        }

        $parentTable = $templateRow->parentNode;
        $totalRow = $xpath->query('//w:tr[@w14:paraId="4F8144D1"]')->item(0);

        foreach ($items as $idx => $item) {
            $rowNode = $idx === 0 ? $templateRow : $templateRow->cloneNode(true);
            if ($idx > 0) {
                // Assign unique dummy paraIds on cloned elements so XPath finds uniquely on template only
                foreach ($xpath->query('.//*[@w14:paraId]', $rowNode) as $el) {
                    if ($el instanceof DOMElement) {
                        $el->setAttributeNS(self::W14_NS, 'w14:paraId', strtoupper(substr(md5(uniqid('', true)), 0, 8)));
                    }
                }
            }

            $cells = $xpath->query('./w:tc', $rowNode);
            if ($cells->length >= 5) {
                $this->setFirstTextInElement($xpath, $cells->item(0), (string) ($idx + 1));

                $cell1Ps = $xpath->query('./w:p', $cells->item(1));
                if ($cell1Ps->length >= 1) {
                    $this->setFirstTextInElement($xpath, $cell1Ps->item(0), (string) $item->nama_item);
                }
                if ($cell1Ps->length >= 2) {
                    $this->setFirstTextInElement(
                        $xpath,
                        $cell1Ps->item(1),
                        'Harga satuan: Rp ' . number_format((float) $item->harga_satuan, 0, ',', '.')
                    );
                }

                $this->setFirstTextInElement($xpath, $cells->item(2), $item->formatted_qty);
                $this->setFirstTextInElement($xpath, $cells->item(3), (string) $item->satuan);
                $this->setFirstTextInElement(
                    $xpath,
                    $cells->item(4),
                    number_format((float) $item->jumlah_harga, 0, ',', '.')
                );
            }

            if ($idx > 0) {
                if ($totalRow) {
                    $parentTable->insertBefore($rowNode, $totalRow);
                } else {
                    $parentTable->appendChild($rowNode);
                }
            }
        }
    }

    private function setParagraphText(DOMXPath $xpath, string $paraId, string $value): void
    {
        $p = $xpath->query("//w:p[@w14:paraId='{$paraId}']")->item(0);
        if (!$p) {
            return;
        }
        $this->setFirstTextInElement($xpath, $p, $value);
    }

    private function setParagraphRunsText(DOMXPath $xpath, string $paraId, array $values): void
    {
        $p = $xpath->query("//w:p[@w14:paraId='{$paraId}']")->item(0);
        if (!$p) {
            return;
        }
        $ts = $xpath->query('.//w:t', $p);
        foreach ($ts as $idx => $tNode) {
            $val = array_key_exists($idx, $values) ? (string) $values[$idx] : '';
            $this->replaceElementText($tNode, $val);
        }
    }

    private function setFirstTextInElement(DOMXPath $xpath, $element, string $value): void
    {
        $ts = $xpath->query('.//w:t', $element);
        if ($ts->length === 0) {
            return;
        }
        $this->replaceElementText($ts->item(0), $value);
        for ($i = 1; $i < $ts->length; $i++) {
            $this->replaceElementText($ts->item($i), '');
        }
    }

    private function replaceElementText($node, string $value): void
    {
        while ($node->firstChild) {
            $node->removeChild($node->firstChild);
        }
        if ($value !== '' && $node->ownerDocument) {
            $node->appendChild($node->ownerDocument->createTextNode($value));
        }
        if ($node instanceof DOMElement) {
            $node->setAttribute('xml:space', 'preserve');
        }
    }

    private function populateFlexibleBody(DOMDocument $dom, DOMXPath $xpath, array $sections): void
    {
        $page1Break = $xpath->query('/w:document/w:body/w:p[@w14:paraId="4B905A64"]')->item(0);
        $sectPr = $xpath->query('/w:document/w:body/w:sectPr')->item(0);
        if (!$page1Break || !$sectPr || !$page1Break->parentNode) {
            return;
        }

        $body = $page1Break->parentNode;
        $pengesahanNode = $xpath->query('/w:document/w:body/w:p[.//*[@w14:paraId="239A5DC4"] or @w14:paraId="239A5DC4"]')->item(0);
        $pengesahanClone = $pengesahanNode ? $pengesahanNode->cloneNode(true) : null;

        // Collect all nodes between Page 1 page-break and <w:sectPr>
        $toRemove = [];
        $cursor = $page1Break->nextSibling;
        while ($cursor && $cursor !== $sectPr) {
            $toRemove[] = $cursor;
            $cursor = $cursor->nextSibling;
        }
        foreach ($toRemove as $node) {
            $body->removeChild($node);
        }

        foreach ($sections as $sec) {
            if (!empty($sec['title'])) {
                $body->insertBefore($this->buildSectionHeading($dom, (string) $sec['title']), $sectPr);
            }

            foreach ((array) ($sec['blocks'] ?? []) as $blk) {
                $type = $blk['type'] ?? 'paragraph';
                if ($type === 'paragraph' && trim((string) ($blk['text'] ?? '')) !== '') {
                    $body->insertBefore($this->buildBodyParagraph($dom, (string) $blk['text']), $sectPr);
                } elseif ($type === 'bullets' && !empty($blk['items'])) {
                    $body->insertBefore(
                        $this->buildBulletsCard($dom, (string) ($blk['heading'] ?? ''), (array) $blk['items']),
                        $sectPr
                    );
                    $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
                } elseif ($type === 'two_col_cards') {
                    $body->insertBefore($this->buildTwoColCards($dom, $blk), $sectPr);
                    $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
                } elseif ($type === 'table') {
                    $tblNode = $this->buildDynamicTable($dom, $blk);
                    if ($tblNode) {
                        $body->insertBefore($tblNode, $sectPr);
                        $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
                    }
                } elseif ($type === 'highlight_box') {
                    $body->insertBefore($this->buildHighlightBox($dom, $blk), $sectPr);
                    $body->insertBefore($this->buildSpacerParagraph($dom, 120), $sectPr);
                } elseif ($type === 'summary_cards' && !empty($blk['cards'])) {
                    if (!empty($blk['caption'])) {
                        $body->insertBefore($this->buildCaptionParagraph($dom, (string) $blk['caption']), $sectPr);
                    }
                    $body->insertBefore($this->buildSummaryCards($dom, (array) $blk['cards']), $sectPr);
                    $body->insertBefore($this->buildSpacerParagraph($dom, 120), $sectPr);
                }
            }
        }

        if ($pengesahanClone) {
            $body->insertBefore($this->buildSpacerParagraph($dom, 80), $sectPr);
            $body->insertBefore($pengesahanClone, $sectPr);
        }
    }

    private function wEl(DOMDocument $dom, string $name, array $attrs = []): DOMElement
    {
        $el = $dom->createElementNS(self::W_NS, 'w:' . $name);
        foreach ($attrs as $k => $v) {
            $el->setAttributeNS(self::W_NS, 'w:' . $k, (string) $v);
        }
        return $el;
    }

    private function buildSpacerParagraph(DOMDocument $dom, int $afterTwips = 100): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => (string) $afterTwips, 'line' => '80', 'lineRule' => 'exact']));
        $p->appendChild($pPr);
        return $p;
    }

    private function buildCaptionParagraph(DOMDocument $dom, string $text): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'keepNext'));
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '120', 'after' => '80', 'line' => '220', 'lineRule' => 'exact']));
        $p->appendChild($pPr);
        $p->appendChild($this->buildTextRun($dom, $text, 14, true, '86868B'));
        return $p;
    }

    private function buildSectionHeading(DOMDocument $dom, string $title): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'keepNext'));
        $pBdr = $this->wEl($dom, 'pBdr');
        $pBdr->appendChild($this->wEl($dom, 'bottom', ['val' => 'single', 'sz' => '6', 'space' => '1', 'color' => 'D2D2D7']));
        $pPr->appendChild($pBdr);
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '180', 'after' => '180', 'line' => '280', 'lineRule' => 'exact']));
        $p->appendChild($pPr);

        $r = $this->buildTextRun($dom, $title, 19, true, '0052CC', 10);
        $p->appendChild($r);
        return $p;
    }

    private function buildBodyParagraph(DOMDocument $dom, string $text, int $szHalfPt = 18, string $color = '1D1D1F', int $afterTwips = 140, bool $bold = false, bool $justify = true): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => (string) $afterTwips, 'line' => '270', 'lineRule' => 'exact']));
        if ($justify) {
            $pPr->appendChild($this->wEl($dom, 'jc', ['val' => 'both']));
        }
        $p->appendChild($pPr);
        $p->appendChild($this->buildTextRun($dom, $text, $szHalfPt, $bold, $color));
        return $p;
    }

    private function buildTextRun(DOMDocument $dom, string $text, int $szHalfPt = 18, bool $bold = false, string $color = '1D1D1F', ?int $spacingVal = null): DOMElement
    {
        $r = $this->wEl($dom, 'r');
        $rPr = $this->wEl($dom, 'rPr');
        if ($bold) {
            $rPr->appendChild($this->wEl($dom, 'b'));
            $rPr->appendChild($this->wEl($dom, 'bCs'));
        }
        $rPr->appendChild($this->wEl($dom, 'color', ['val' => $color]));
        if ($spacingVal !== null) {
            $rPr->appendChild($this->wEl($dom, 'spacing', ['val' => (string) $spacingVal]));
        }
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

    private function createStyledTable(DOMDocument $dom, array $colWidths, int $totalWidth = 10160): array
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

    private function makeCell(DOMDocument $dom, int $widthDxa, string $fillHex = '', array $borders = [], array $margins = [100, 160, 100, 160], string $vAlign = 'top', ?int $gridSpan = null): DOMElement
    {
        $tc = $this->wEl($dom, 'tc');
        $tcPr = $this->wEl($dom, 'tcPr');
        $tcPr->appendChild($this->wEl($dom, 'tcW', ['w' => (string) $widthDxa, 'type' => 'dxa']));
        if ($gridSpan !== null && $gridSpan > 1) {
            $tcPr->appendChild($this->wEl($dom, 'gridSpan', ['val' => (string) $gridSpan]));
        }

        $tcBorders = $this->wEl($dom, 'tcBorders');
        foreach (['top', 'left', 'bottom', 'right'] as $side) {
            $b = $borders[$side] ?? null;
            if (is_array($b)) {
                $tcBorders->appendChild($this->wEl($dom, $side, [
                    'val' => $b['val'] ?? 'single',
                    'sz' => (string) ($b['sz'] ?? 4),
                    'space' => '0',
                    'color' => $b['color'] ?? 'D2D2D7',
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

    private function buildBulletsCard(DOMDocument $dom, string $heading, array $items): DOMElement
    {
        [$tbl] = $this->createStyledTable($dom, [10160], 10160);
        $tr = $this->wEl($dom, 'tr');
        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D2D7'];
        $tc = $this->makeCell($dom, 10160, 'FBFBFD', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [130, 180, 120, 180]);

        if ($heading !== '') {
            $tc->appendChild($this->buildBodyParagraph($dom, $heading, 15, '0052CC', 80, true, false));
        }

        foreach ($items as $li) {
            $p = $this->wEl($dom, 'p');
            $pPr = $this->wEl($dom, 'pPr');
            $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '180', 'hanging' => '180']));
            $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '50', 'line' => '240', 'lineRule' => 'exact']));
            $p->appendChild($pPr);
            $p->appendChild($this->buildTextRun($dom, '• ', 16, true, '515154'));
            $p->appendChild($this->buildTextRun($dom, (string) $li, 16, false, '515154'));
            $tc->appendChild($p);
        }

        $tr->appendChild($tc);
        $tbl->appendChild($tr);
        return $tbl;
    }

    private function buildTwoColCards(DOMDocument $dom, array $blk): DOMElement
    {
        [$tbl] = $this->createStyledTable($dom, [4980, 200, 4980], 10160);
        $tr = $this->wEl($dom, 'tr');
        $trPr = $this->wEl($dom, 'trPr');
        $trPr->appendChild($this->wEl($dom, 'cantSplit'));
        $tr->appendChild($trPr);

        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D2D7'];

        foreach ([
            ['w' => 4980, 'title' => (string) ($blk['left_title'] ?? ''), 'items' => (array) ($blk['left_items'] ?? [])],
            ['spacer' => true],
            ['w' => 4980, 'title' => (string) ($blk['right_title'] ?? ''), 'items' => (array) ($blk['right_items'] ?? [])],
        ] as $col) {
            if (!empty($col['spacer'])) {
                $spacer = $this->makeCell($dom, 200, '', [], [0, 0, 0, 0]);
                $spacer->appendChild($this->buildBodyParagraph($dom, '', 10, '1D1D1F', 0, false, false));
                $tr->appendChild($spacer);
                continue;
            }

            $tc = $this->makeCell($dom, $col['w'], 'FBFBFD', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [140, 160, 120, 160]);
            if ($col['title'] !== '') {
                $tc->appendChild($this->buildBodyParagraph($dom, $col['title'], 15, '0052CC', 90, true, false));
            }
            if (count($col['items']) === 0) {
                $tc->appendChild($this->buildBodyParagraph($dom, '', 15, '515154', 0, false, false));
            } else {
                foreach ($col['items'] as $li) {
                    $p = $this->wEl($dom, 'p');
                    $pPr = $this->wEl($dom, 'pPr');
                    $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '160', 'hanging' => '160']));
                    $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '55', 'line' => '230', 'lineRule' => 'exact']));
                    $p->appendChild($pPr);
                    $p->appendChild($this->buildTextRun($dom, '• ', 15, true, '515154'));
                    $p->appendChild($this->buildTextRun($dom, (string) $li, 15, false, '515154'));
                    $tc->appendChild($p);
                }
            }
            $tr->appendChild($tc);
        }

        $tbl->appendChild($tr);
        return $tbl;
    }

    private function buildDynamicTable(DOMDocument $dom, array $blk): ?DOMElement
    {
        $headers = array_values((array) ($blk['headers'] ?? []));
        $rows = array_values((array) ($blk['rows'] ?? []));
        $colCount = max(count($headers), count($rows[0] ?? []));
        if ($colCount === 0) {
            return null;
        }

        $totalWidth = 10160;
        $widths = [];
        $used = 0;
        for ($i = 0; $i < $colCount; $i++) {
            if ($i === $colCount - 1) {
                $widths[] = $totalWidth - $used;
            } elseif ($colCount === 2 && $i === 0) {
                $w = 3440;
                $widths[] = $w;
                $used += $w;
            } elseif ($colCount >= 4 && $i === 0) {
                $w = 820;
                $widths[] = $w;
                $used += $w;
            } else {
                $remCols = $colCount - $i;
                $w = (int) floor(($totalWidth - $used) / $remCols);
                $widths[] = $w;
                $used += $w;
            }
        }

        [$tbl] = $this->createStyledTable($dom, $widths, $totalWidth);

        if (count($headers) > 0) {
            $tr = $this->wEl($dom, 'tr');
            $trPr = $this->wEl($dom, 'trPr');
            $trPr->appendChild($this->wEl($dom, 'tblHeader'));
            $trPr->appendChild($this->wEl($dom, 'cantSplit'));
            $tr->appendChild($trPr);

            for ($c = 0; $c < $colCount; $c++) {
                $hText = (string) ($headers[$c] ?? '');
                $isRight = $c === $colCount - 1 && (stripos($hText, 'rp') !== false || stripos($hText, 'jumlah') !== false || stripos($hText, 'total') !== false || stripos($hText, 'harga') !== false);
                $tc = $this->makeCell($dom, $widths[$c], 'F5F5F7', [], [110, 140, 110, 140], 'center');
                $p = $this->buildBodyParagraph($dom, $hText, 15, '1D1D1F', 0, true, false);
                if ($isRight) {
                    $p->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                }
                $tc->appendChild($p);
                $tr->appendChild($tc);
            }
            $tbl->appendChild($tr);
        }

        $rowBorder = ['val' => 'single', 'sz' => 4, 'color' => 'E5E5EA'];
        foreach ($rows as $row) {
            $tr = $this->wEl($dom, 'tr');
            $trPr = $this->wEl($dom, 'trPr');
            $trPr->appendChild($this->wEl($dom, 'cantSplit'));
            $tr->appendChild($trPr);

            for ($c = 0; $c < $colCount; $c++) {
                $cellVal = (string) ($row[$c] ?? '');
                $hdrName = (string) ($headers[$c] ?? '');
                $isRight = $c === $colCount - 1 && (stripos($hdrName, 'rp') !== false || stripos($hdrName, 'jumlah') !== false || stripos($hdrName, 'total') !== false || stripos($hdrName, 'harga') !== false);
                $isBold = $colCount === 2 && $c === 0;
                $color = $c === 0 ? '1D1D1F' : '515154';

                $tc = $this->makeCell($dom, $widths[$c], '', ['bottom' => $rowBorder], [100, 140, 100, 140], 'top');
                $p = $this->buildBodyParagraph($dom, $cellVal, 16, $color, 0, $isBold, false);
                if ($isRight) {
                    $p->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                }
                $tc->appendChild($p);
                $tr->appendChild($tc);
            }
            $tbl->appendChild($tr);
        }

        if (!empty($blk['footer_label']) || !empty($blk['footer_value'])) {
            $tr = $this->wEl($dom, 'tr');
            $trPr = $this->wEl($dom, 'trPr');
            $trPr->appendChild($this->wEl($dom, 'cantSplit'));
            $tr->appendChild($trPr);

            if ($colCount > 1) {
                $spanWidth = array_sum(array_slice($widths, 0, $colCount - 1));
                $tcLbl = $this->makeCell($dom, $spanWidth, 'F5F5F7', [], [110, 140, 110, 140], 'center', $colCount - 1);
                $pLbl = $this->buildBodyParagraph($dom, (string) ($blk['footer_label'] ?: 'Total'), 17, '1D1D1F', 0, true, false);
                $pLbl->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                $tcLbl->appendChild($pLbl);
                $tr->appendChild($tcLbl);
            }

            $tcVal = $this->makeCell($dom, $widths[$colCount - 1], 'F5F5F7', [], [110, 140, 110, 140], 'center');
            $pVal = $this->buildBodyParagraph($dom, (string) ($blk['footer_value'] ?? ''), 17, '0052CC', 0, true, false);
            $pVal->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
            $tcVal->appendChild($pVal);
            $tr->appendChild($tcVal);

            $tbl->appendChild($tr);
        }

        return $tbl;
    }

    private function buildHighlightBox(DOMDocument $dom, array $blk): DOMElement
    {
        [$tbl] = $this->createStyledTable($dom, [10160], 10160);
        $tr = $this->wEl($dom, 'tr');
        $trPr = $this->wEl($dom, 'trPr');
        $trPr->appendChild($this->wEl($dom, 'cantSplit'));
        $tr->appendChild($trPr);

        $border = ['val' => 'single', 'sz' => 12, 'color' => '0052CC'];
        $tc = $this->makeCell($dom, 10160, 'F0F4FF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [140, 200, 140, 200]);

        if (!empty($blk['label'])) {
            $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['label'], 13, '0052CC', 40, true, false));
        }
        if (!empty($blk['amount'])) {
            $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['amount'], 26, '0052CC', 60, true, false));
        }
        if (!empty($blk['terbilang'])) {
            $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['terbilang'], 14, '1D1D1F', 30, true, false));
        }
        if (!empty($blk['note'])) {
            $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['note'], 13, '86868B', 0, false, false));
        }

        if ($tc->getElementsByTagNameNS(self::W_NS, 'p')->length === 0) {
            $tc->appendChild($this->buildBodyParagraph($dom, '', 14, '1D1D1F', 0, false, false));
        }

        $tr->appendChild($tc);
        $tbl->appendChild($tr);
        return $tbl;
    }

    private function buildSummaryCards(DOMDocument $dom, array $cards): DOMElement
    {
        $cards = array_values(array_slice($cards, 0, 4));
        $count = count($cards);
        $spacerW = 140;
        $cardW = (int) floor((10160 - max(0, $count - 1) * $spacerW) / max(1, $count));
        $colWidths = [];
        for ($i = 0; $i < $count; $i++) {
            if ($i > 0) {
                $colWidths[] = $spacerW;
            }
            $colWidths[] = $cardW;
        }

        [$tbl] = $this->createStyledTable($dom, $colWidths, array_sum($colWidths));
        $tr = $this->wEl($dom, 'tr');
        $trPr = $this->wEl($dom, 'trPr');
        $trPr->appendChild($this->wEl($dom, 'cantSplit'));
        $tr->appendChild($trPr);

        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D2D7'];
        foreach ($cards as $i => $card) {
            if ($i > 0) {
                $sp = $this->makeCell($dom, $spacerW, '', [], [0, 0, 0, 0]);
                $sp->appendChild($this->buildBodyParagraph($dom, '', 10, '1D1D1F', 0, false, false));
                $tr->appendChild($sp);
            }
            $tc = $this->makeCell($dom, $cardW, 'F5F5F7', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [120, 100, 120, 100]);

            $pNum = $this->buildBodyParagraph($dom, (string) ($i + 1), 15, '0052CC', 40, true, false);
            $pNum->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'center']));
            $tc->appendChild($pNum);

            $pLbl = $this->buildBodyParagraph($dom, (string) ($card['label'] ?? '-'), 16, '1D1D1F', 30, true, false);
            $pLbl->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'center']));
            $tc->appendChild($pLbl);

            $pVal = $this->buildBodyParagraph($dom, (string) ($card['value'] ?? '-'), 13, '86868B', 0, false, false);
            $pVal->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'center']));
            $tc->appendChild($pVal);

            $tr->appendChild($tc);
        }

        $tbl->appendChild($tr);
        return $tbl;
    }

    private function swapJatidiriMediaAndChrome(ZipArchive $zip): void
    {
        $mediaMap = [
            'word/media/image1.png' => public_path('penawaran/ttd-jatidiri.png'),
            'word/media/image2.png' => public_path('penawaran/header-jatidiri.png'),
            'word/media/image3.png' => public_path('penawaran/footer-jatidiri.png'),
        ];

        foreach ($mediaMap as $zipEntry => $localPath) {
            if (file_exists($localPath)) {
                $zip->addFile($localPath, $zipEntry);
            }
        }

        $headerXml = $zip->getFromName('word/header1.xml');
        if ($headerXml !== false) {
            $headerXml = str_replace('1009650', '1063526', $headerXml);
            $zip->addFromString('word/header1.xml', $headerXml);
        }

        $footerXml = $zip->getFromName('word/footer1.xml');
        if ($footerXml !== false) {
            $footerXml = str_replace('1038225', '812416', $footerXml);
            $footerXml = str_replace('9658350', '9884159', $footerXml);
            $zip->addFromString('word/footer1.xml', $footerXml);
        }
    }

    private function generateJatidiriBody(DOMDocument $dom, DOMXPath $xpath, SuratPenawaran $penawaran): void
    {
        $body = $xpath->query('/w:document/w:body')->item(0);
        $sectPr = $xpath->query('/w:document/w:body/w:sectPr')->item(0);
        if (!$body || !$sectPr) {
            return;
        }

        $ttdGraphicSource = $xpath->query('//w:drawing[.//a:blip[@r:embed="rId7"]]//a:graphic')->item(0);
        $ttdGraphicClone = $ttdGraphicSource ? $ttdGraphicSource->cloneNode(true) : null;

        // Clear all existing body nodes except sectPr
        $toRemove = [];
        foreach ($body->childNodes as $child) {
            if ($child !== $sectPr) {
                $toRemove[] = $child;
            }
        }
        foreach ($toRemove as $node) {
            $body->removeChild($node);
        }

        // Update page margins for Jatidiri header/footer clearance (content width 10306 dxa)
        $pgMar = $xpath->query('./w:pgMar', $sectPr)->item(0);
        if ($pgMar instanceof DOMElement) {
            $pgMar->setAttributeNS(self::W_NS, 'w:top', '1560');
            $pgMar->setAttributeNS(self::W_NS, 'w:bottom', '1200');
            $pgMar->setAttributeNS(self::W_NS, 'w:left', '800');
            $pgMar->setAttributeNS(self::W_NS, 'w:right', '800');
        }

        $contentWidth = 10306;
        $tempatTanggal = $penawaran->tempat_tanggal_surat;
        $tahunSurat = $penawaran->tanggal_surat
            ? \Carbon\Carbon::parse($penawaran->tanggal_surat)->format('Y')
            : now()->format('Y');

        // ---- HALAMAN 1: COVER JATIDIRI ----
        $this->appendJatidiriCover($dom, $body, $sectPr, $penawaran, $contentWidth, $tempatTanggal, $tahunSurat);

        // Page break after cover
        $breakP = $this->wEl($dom, 'p');
        $breakR = $this->wEl($dom, 'r');
        $breakR->appendChild($this->wEl($dom, 'br', ['type' => 'page']));
        $breakP->appendChild($breakR);
        $body->insertBefore($breakP, $sectPr);

        $isFlexible = $penawaran->layout_mode === SuratPenawaran::MODE_FLEXIBLE
            && is_array($penawaran->custom_sections)
            && count($penawaran->custom_sections) > 0;

        if ($isFlexible) {
            foreach ($penawaran->custom_sections as $sIdx => $sec) {
                if (!empty($sec['title'])) {
                    $cleanTitle = preg_replace('/^\d+[\.\)]\s*/', '', (string) $sec['title']);
                    $body->insertBefore($this->buildJatidiriSectionHeading($dom, (string) ($sIdx + 1), $cleanTitle), $sectPr);
                }
                foreach ((array) ($sec['blocks'] ?? []) as $blk) {
                    $this->appendJatidiriBlock($dom, $body, $sectPr, $blk, $contentWidth);
                }
            }
        } else {
            $defaults = SuratPenawaran::defaultsJatidiri();
            $totalPenawaran = $penawaran->total_penawaran;

            // Bagian 1: Pengantar
            $body->insertBefore($this->buildJatidiriSectionHeading($dom, '1', 'Surat Pengantar & Gambaran Program'), $sectPr);
            $salam = (string) ($penawaran->salam_pembuka ?: $defaults['salam_pembuka']);
            $pembuka = trim($salam . "\n\n" . ($penawaran->paragraf_pembuka ?: ''));
            $this->appendJatidiriBlock($dom, $body, $sectPr, ['type' => 'paragraph', 'text' => $pembuka], $contentWidth);
            $this->appendJatidiriBlock($dom, $body, $sectPr, [
                'type' => 'highlight_box',
                'label' => 'PRINSIP KERJA SAMA JATIDIRI.APP',
                'amount' => '',
                'terbilang' => 'Program dibangun sebagai sistem pendukung keputusan berbasis data — mengintegrasikan asesmen psikologi, Executive Dashboard, konsultasi tindak lanjut, serta kerahasiaan data peserta sesuai kode etik HIMPSI.',
                'note' => '',
            ], $contentWidth);

            // Bagian 2: Rincian Layanan / Biaya
            $sec2Title = $totalPenawaran > 0 ? 'Rincian Penawaran & Estimasi Investasi' : 'Komponen Program & Layanan yang Ditawarkan';
            $body->insertBefore($this->buildJatidiriSectionHeading($dom, '2', $sec2Title), $sectPr);

            $headers = $totalPenawaran > 0
                ? ['No', 'Layanan / Komponen', 'Qty', 'Satuan', 'Jumlah (Rp)']
                : ['No', 'Layanan / Komponen', 'Qty', 'Satuan'];
            $rows = [];
            foreach ($penawaran->items->values() as $idx => $item) {
                $row = [
                    (string) ($idx + 1),
                    (string) $item->nama_item . ((float) $item->harga_satuan > 0 ? ("\nHarga satuan: Rp " . number_format((float) $item->harga_satuan, 0, ',', '.')) : ''),
                    $item->formatted_qty,
                    (string) $item->satuan,
                ];
                if ($totalPenawaran > 0) {
                    $row[] = number_format((float) $item->jumlah_harga, 0, ',', '.');
                }
                $rows[] = $row;
            }
            $this->appendJatidiriBlock($dom, $body, $sectPr, [
                'type' => 'table',
                'headers' => $headers,
                'rows' => $rows,
                'footer_label' => $totalPenawaran > 0 ? 'Total' : '',
                'footer_value' => $totalPenawaran > 0 ? number_format($totalPenawaran, 0, ',', '.') : '',
            ], $contentWidth);

            if ($totalPenawaran > 0) {
                $this->appendJatidiriBlock($dom, $body, $sectPr, [
                    'type' => 'highlight_box',
                    'label' => (string) ($penawaran->label_nilai_penawaran ?: $defaults['label_nilai_penawaran']),
                    'amount' => 'Rp ' . number_format($totalPenawaran, 0, ',', '.') . ',-',
                    'terbilang' => 'TERBILANG: ' . $penawaran->terbilang_text,
                    'note' => (string) ($penawaran->ppn_note ?: $defaults['ppn_note']),
                ], $contentWidth);
            }

            // Bagian 3: Ruang Lingkup & Mekanisme
            $body->insertBefore($this->buildJatidiriSectionHeading($dom, '3', 'Ruang Lingkup Layanan & Mekanisme'), $sectPr);
            $leftItems = [];
            foreach ((array) ($penawaran->ketentuan_harga_layanan ?: $defaults['ketentuan_harga_layanan']) as $row) {
                $txt = trim((string) ($row['text'] ?? ''));
                if ($txt !== '') {
                    $t = trim((string) ($row['title'] ?? ''));
                    $leftItems[] = ($t !== '' ? ($t . ': ') : '') . $txt;
                }
            }
            $rightItems = [];
            foreach ((array) ($penawaran->ketentuan_administrasi ?: $defaults['ketentuan_administrasi']) as $row) {
                $txt = is_array($row) ? trim((string) ($row['text'] ?? '')) : trim((string) $row);
                if ($txt !== '') {
                    $rightItems[] = $txt;
                }
            }
            $this->appendJatidiriBlock($dom, $body, $sectPr, [
                'type' => 'two_col_cards',
                'left_title' => 'RUANG LINGKUP LAYANAN',
                'left_items' => $leftItems,
                'right_title' => 'MEKANISME & NARAHUBUNG',
                'right_items' => $rightItems,
            ], $contentWidth);
            $this->appendJatidiriBlock($dom, $body, $sectPr, [
                'type' => 'summary_cards',
                'caption' => 'RINGKASAN PROGRAM',
                'cards' => array_values((array) ($penawaran->ringkasan_kartu ?: $defaults['ringkasan_kartu'])),
            ], $contentWidth);

            // Bagian 4: Penutup
            $body->insertBefore($this->buildJatidiriSectionHeading($dom, '4', 'Penutup & Pengesahan'), $sectPr);
            if (trim((string) $penawaran->paragraf_penutup) !== '') {
                $this->appendJatidiriBlock($dom, $body, $sectPr, [
                    'type' => 'paragraph',
                    'text' => (string) $penawaran->paragraf_penutup,
                ], $contentWidth);
            }
        }

        // Footer Pengesahan + CTA Jatidiri (2-kolom ala Page 14)
        $body->insertBefore($this->buildJatidiriPengesahan($dom, $penawaran, $tempatTanggal, $ttdGraphicClone, $contentWidth), $sectPr);
    }

    private function appendJatidiriCover(DOMDocument $dom, DOMElement $body, DOMElement $sectPr, SuratPenawaran $penawaran, int $totalW, string $tempatTanggal, string $tahun): void
    {
        // Pill Bar
        $wLeft = 5100;
        $wGap = 106;
        $wRight = $totalW - $wLeft - $wGap;
        [$pillTbl] = $this->createStyledTable($dom, [$wLeft, $wGap, $wRight], $totalW);
        $pillTr = $this->wEl($dom, 'tr');
        $tcP1 = $this->makeCell($dom, $wLeft, 'E0E4FF', [], [90, 180, 90, 180], 'center');
        $tcP1->appendChild($this->buildBodyParagraph($dom, '• Dokumen Penawaran Kerja Sama', 15, '3D3BF3', 0, true, false));
        $tcGap = $this->makeCell($dom, $wGap, '', [], [0, 0, 0, 0]);
        $tcGap->appendChild($this->buildBodyParagraph($dom, '', 10, '111827', 0, false, false));
        $tcP2 = $this->makeCell($dom, $wRight, 'FCE8E8', [], [90, 180, 90, 180], 'center');
        $pR = $this->buildBodyParagraph($dom, '• RAHASIA / TERBATAS', 14, 'B91C1C', 0, true, false);
        $pR->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
        $tcP2->appendChild($pR);
        $pillTr->appendChild($tcP1);
        $pillTr->appendChild($tcGap);
        $pillTr->appendChild($tcP2);
        $pillTbl->appendChild($pillTr);
        $body->insertBefore($pillTbl, $sectPr);
        $body->insertBefore($this->buildSpacerParagraph($dom, 180), $sectPr);

        // Hero Indigo Banner
        [$heroTbl] = $this->createStyledTable($dom, [$totalW], $totalW);
        $heroTr = $this->wEl($dom, 'tr');
        $heroTc = $this->makeCell($dom, $totalW, '2522B5', [], [460, 400, 420, 400], 'top');
        $heroTc->appendChild($this->buildBodyParagraph($dom, 'PENAWARAN • ' . $tahun, 14, 'C7D2FE', 140, true, false));
        $heroTc->appendChild($this->buildBodyParagraph($dom, (string) ($penawaran->judul_penawaran ?: $penawaran->perihal), 34, 'FFFFFF', 140, true, false));
        $subtitle = (string) ($penawaran->caption_produk ?: 'Program Asesmen Psikologi Digital, Talent Mapping, Konseling & Executive Dashboard Berbasis Data — Jatidiri.app');
        $heroTc->appendChild($this->buildBodyParagraph($dom, $subtitle, 17, 'DCE1FF', 220, false, false));
        $heroTc->appendChild($this->buildBodyParagraph($dom, 'Jatidiri.app  ×  ' . (string) $penawaran->kepada_nama, 16, 'FFFFFF', 0, true, false));
        $heroTr->appendChild($heroTc);
        $heroTbl->appendChild($heroTr);
        $body->insertBefore($heroTbl, $sectPr);
        $body->insertBefore($this->buildSpacerParagraph($dom, 200), $sectPr);

        // 2x2 White Metadata Cards
        $colW = 5050;
        $spW = $totalW - ($colW * 2);
        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D6E8'];
        $cards = [
            [
                ['lbl' => 'DIAJUKAN KEPADA', 'main' => (string) $penawaran->kepada_nama, 'sub' => (string) $penawaran->perihal],
                ['lbl' => 'DISUSUN OLEH', 'main' => (string) ($penawaran->disusun_oleh ?: 'Jatidiri.app'), 'sub' => (string) ($penawaran->penyedia_nama ?: 'PT Hexagon Karyatama Indonesia')],
            ],
            [
                ['lbl' => 'NOMOR & TANGGAL', 'main' => (string) $penawaran->nomor_surat, 'sub' => $tempatTanggal],
                ['lbl' => 'LAMPIRAN & PENANGGUNG JAWAB', 'main' => (string) ($penawaran->lampiran ?: '1 (Satu) Berkas'), 'sub' => (string) ($penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik Purwadinata, S.Pd.')],
            ],
        ];
        [$metaTbl] = $this->createStyledTable($dom, [$colW, $spW, $colW], $totalW);
        foreach ($cards as $rIdx => $pair) {
            if ($rIdx > 0) {
                $spRow = $this->wEl($dom, 'tr');
                foreach ([$colW, $spW, $colW] as $w) {
                    $c = $this->makeCell($dom, $w, '', [], [40, 0, 40, 0]);
                    $c->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));
                    $spRow->appendChild($c);
                }
                $metaTbl->appendChild($spRow);
            }
            $tr = $this->wEl($dom, 'tr');
            foreach ($pair as $pIdx => $card) {
                if ($pIdx > 0) {
                    $sp = $this->makeCell($dom, $spW, '', [], [0, 0, 0, 0]);
                    $sp->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));
                    $tr->appendChild($sp);
                }
                $tc = $this->makeCell($dom, $colW, 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [180, 200, 180, 200]);
                $tc->appendChild($this->buildBodyParagraph($dom, $card['lbl'], 13, '4F46E5', 60, true, false));
                $tc->appendChild($this->buildBodyParagraph($dom, $card['main'], 17, '111827', 50, true, false));
                $tc->appendChild($this->buildBodyParagraph($dom, $card['sub'], 14, '6B7280', 0, false, false));
                $tr->appendChild($tc);
            }
            $metaTbl->appendChild($tr);
        }
        $body->insertBefore($metaTbl, $sectPr);

        $hasHighlights = trim((string) $penawaran->highlight_jumlah) !== ''
            || trim((string) $penawaran->highlight_produk) !== ''
            || trim((string) $penawaran->highlight_harga_satuan) !== '';
        if ($hasHighlights) {
            $body->insertBefore($this->buildSpacerParagraph($dom, 160), $sectPr);
            $hw = 3340;
            $hsp = 143;
            [$htbl] = $this->createStyledTable($dom, [$hw, $hsp, $hw, $hsp, $totalW - ($hw * 2) - ($hsp * 2)], $totalW);
            $htr = $this->wEl($dom, 'tr');
            $hItems = [
                ['lbl' => 'Cakupan / Jumlah', 'val' => (string) ($penawaran->highlight_jumlah ?: '-'), 'w' => $hw],
                ['lbl' => 'Program Utama', 'val' => (string) ($penawaran->highlight_produk ?: '-'), 'w' => $hw],
                ['lbl' => 'Estimasi / Skema', 'val' => (string) ($penawaran->highlight_harga_satuan ?: '-'), 'w' => $totalW - ($hw * 2) - ($hsp * 2)],
            ];
            foreach ($hItems as $hi => $item) {
                if ($hi > 0) {
                    $sp = $this->makeCell($dom, $hsp, '', [], [0, 0, 0, 0]);
                    $sp->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));
                    $htr->appendChild($sp);
                }
                $tc = $this->makeCell($dom, $item['w'], 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [140, 160, 140, 160]);
                $tc->appendChild($this->buildBodyParagraph($dom, $item['lbl'], 13, '6B7280', 40, false, false));
                $tc->appendChild($this->buildBodyParagraph($dom, $item['val'], 17, '3D3BF3', 0, true, false));
                $htr->appendChild($tc);
            }
            $htbl->appendChild($htr);
            $body->insertBefore($htbl, $sectPr);
        }
    }

    private function buildJatidiriSectionHeading(DOMDocument $dom, string $num, string $title): DOMElement
    {
        $p = $this->wEl($dom, 'p');
        $pPr = $this->wEl($dom, 'pPr');
        $pPr->appendChild($this->wEl($dom, 'keepNext'));
        $pBdr = $this->wEl($dom, 'pBdr');
        $pBdr->appendChild($this->wEl($dom, 'bottom', ['val' => 'single', 'sz' => '6', 'space' => '4', 'color' => 'DCE1F2']));
        $pPr->appendChild($pBdr);
        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '200', 'after' => '160', 'line' => '280', 'lineRule' => 'exact']));
        $p->appendChild($pPr);

        $p->appendChild($this->buildTextRun($dom, '[' . $num . ']  ', 20, true, '3D3BF3'));
        $p->appendChild($this->buildTextRun($dom, $title, 22, true, '111827'));
        return $p;
    }

    private function appendJatidiriBlock(DOMDocument $dom, DOMElement $body, DOMElement $sectPr, array $blk, int $totalW): void
    {
        $type = $blk['type'] ?? 'paragraph';
        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D6E8'];

        if ($type === 'paragraph' && trim((string) ($blk['text'] ?? '')) !== '') {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $tc = $this->makeCell($dom, $totalW, 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [170, 200, 170, 200]);
            $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['text'], 17, '1F2937', 0, false, true));
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
        } elseif ($type === 'bullets' && !empty($blk['items'])) {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $tc = $this->makeCell($dom, $totalW, 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [150, 200, 140, 200]);
            if (!empty($blk['heading'])) {
                $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['heading'], 16, '2623B8', 90, true, false));
            }
            foreach ((array) $blk['items'] as $li) {
                $p = $this->wEl($dom, 'p');
                $pPr = $this->wEl($dom, 'pPr');
                $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '200', 'hanging' => '200']));
                $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '60', 'line' => '250', 'lineRule' => 'exact']));
                $p->appendChild($pPr);
                $p->appendChild($this->buildTextRun($dom, '✓ ', 16, true, '4F46E5'));
                $p->appendChild($this->buildTextRun($dom, (string) $li, 16, false, '374151'));
                $tc->appendChild($p);
            }
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
        } elseif ($type === 'two_col_cards') {
            $cw = 5050;
            $g = $totalW - ($cw * 2);
            [$tbl] = $this->createStyledTable($dom, [$cw, $g, $cw], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $trPr = $this->wEl($dom, 'trPr');
            $trPr->appendChild($this->wEl($dom, 'cantSplit'));
            $tr->appendChild($trPr);
            foreach ([
                ['w' => $cw, 'title' => (string) ($blk['left_title'] ?? ''), 'items' => (array) ($blk['left_items'] ?? [])],
                ['spacer' => true],
                ['w' => $cw, 'title' => (string) ($blk['right_title'] ?? ''), 'items' => (array) ($blk['right_items'] ?? [])],
            ] as $col) {
                if (!empty($col['spacer'])) {
                    $sp = $this->makeCell($dom, $g, '', [], [0, 0, 0, 0]);
                    $sp->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));
                    $tr->appendChild($sp);
                    continue;
                }
                $tc = $this->makeCell($dom, $col['w'], 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [150, 170, 140, 170]);
                if ($col['title'] !== '') {
                    $tc->appendChild($this->buildBodyParagraph($dom, $col['title'], 16, '2623B8', 90, true, false));
                }
                if (count($col['items']) === 0) {
                    $tc->appendChild($this->buildBodyParagraph($dom, '', 15, '374151', 0, false, false));
                } else {
                    foreach ($col['items'] as $li) {
                        $p = $this->wEl($dom, 'p');
                        $pPr = $this->wEl($dom, 'pPr');
                        $pPr->appendChild($this->wEl($dom, 'ind', ['left' => '180', 'hanging' => '180']));
                        $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '0', 'after' => '55', 'line' => '235', 'lineRule' => 'exact']));
                        $p->appendChild($pPr);
                        $p->appendChild($this->buildTextRun($dom, '✓ ', 15, true, '4F46E5'));
                        $p->appendChild($this->buildTextRun($dom, (string) $li, 15, false, '374151'));
                        $tc->appendChild($p);
                    }
                }
                $tr->appendChild($tc);
            }
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
        } elseif ($type === 'table') {
            $headers = array_values((array) ($blk['headers'] ?? []));
            $rows = array_values((array) ($blk['rows'] ?? []));
            $colCount = max(count($headers), count($rows[0] ?? []));
            if ($colCount > 0) {
                $widths = [];
                $used = 0;
                for ($i = 0; $i < $colCount; $i++) {
                    if ($i === $colCount - 1) {
                        $widths[] = $totalW - $used;
                    } elseif ($colCount === 2 && $i === 0) {
                        $w = 3400;
                        $widths[] = $w;
                        $used += $w;
                    } elseif ($colCount >= 4 && $i === 0) {
                        $w = 780;
                        $widths[] = $w;
                        $used += $w;
                    } else {
                        $w = (int) floor(($totalW - $used) / ($colCount - $i));
                        $widths[] = $w;
                        $used += $w;
                    }
                }
                [$tbl] = $this->createStyledTable($dom, $widths, $totalW);
                if (count($headers) > 0) {
                    $tr = $this->wEl($dom, 'tr');
                    $trPr = $this->wEl($dom, 'trPr');
                    $trPr->appendChild($this->wEl($dom, 'tblHeader'));
                    $trPr->appendChild($this->wEl($dom, 'cantSplit'));
                    $tr->appendChild($trPr);
                    for ($c = 0; $c < $colCount; $c++) {
                        $hText = (string) ($headers[$c] ?? '');
                        $isR = $c === $colCount - 1 && (stripos($hText, 'rp') !== false || stripos($hText, 'jumlah') !== false || stripos($hText, 'total') !== false || stripos($hText, 'harga') !== false);
                        $tc = $this->makeCell($dom, $widths[$c], '2623B8', [], [120, 140, 120, 140], 'center');
                        $p = $this->buildBodyParagraph($dom, $hText, 15, 'FFFFFF', 0, true, false);
                        if ($isR) {
                            $p->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                        }
                        $tc->appendChild($p);
                        $tr->appendChild($tc);
                    }
                    $tbl->appendChild($tr);
                }
                $rowBdr = ['val' => 'single', 'sz' => 4, 'color' => 'E5E7EB'];
                foreach ($rows as $row) {
                    $tr = $this->wEl($dom, 'tr');
                    $trPr = $this->wEl($dom, 'trPr');
                    $trPr->appendChild($this->wEl($dom, 'cantSplit'));
                    $tr->appendChild($trPr);
                    for ($c = 0; $c < $colCount; $c++) {
                        $cellVal = (string) ($row[$c] ?? '');
                        $hdrName = (string) ($headers[$c] ?? '');
                        $isR = $c === $colCount - 1 && (stripos($hdrName, 'rp') !== false || stripos($hdrName, 'jumlah') !== false || stripos($hdrName, 'total') !== false || stripos($hdrName, 'harga') !== false);
                        $tc = $this->makeCell($dom, $widths[$c], 'FFFFFF', ['bottom' => $rowBdr], [110, 140, 110, 140], 'top');
                        $p = $this->buildBodyParagraph($dom, $cellVal, 16, $c === 0 ? '111827' : '4B5563', 0, $c === 0, false);
                        if ($isR) {
                            $p->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                        }
                        $tc->appendChild($p);
                        $tr->appendChild($tc);
                    }
                    $tbl->appendChild($tr);
                }
                if (!empty($blk['footer_label']) || !empty($blk['footer_value'])) {
                    $tr = $this->wEl($dom, 'tr');
                    if ($colCount > 1) {
                        $tcLbl = $this->makeCell($dom, array_sum(array_slice($widths, 0, $colCount - 1)), 'EEF2FF', [], [110, 140, 110, 140], 'center', $colCount - 1);
                        $pLbl = $this->buildBodyParagraph($dom, (string) ($blk['footer_label'] ?: 'Total'), 17, '1E1B8E', 0, true, false);
                        $pLbl->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                        $tcLbl->appendChild($pLbl);
                        $tr->appendChild($tcLbl);
                    }
                    $tcVal = $this->makeCell($dom, $widths[$colCount - 1], 'EEF2FF', [], [110, 140, 110, 140], 'center');
                    $pVal = $this->buildBodyParagraph($dom, (string) ($blk['footer_value'] ?? ''), 17, '3D3BF3', 0, true, false);
                    $pVal->firstChild?->appendChild($this->wEl($dom, 'jc', ['val' => 'right']));
                    $tcVal->appendChild($pVal);
                    $tr->appendChild($tcVal);
                    $tbl->appendChild($tr);
                }
                $body->insertBefore($tbl, $sectPr);
                $body->insertBefore($this->buildSpacerParagraph($dom, 100), $sectPr);
            }
        } elseif ($type === 'highlight_box') {
            [$tbl] = $this->createStyledTable($dom, [$totalW], $totalW);
            $tr = $this->wEl($dom, 'tr');
            $tc = $this->makeCell($dom, $totalW, '2522B5', [], [170, 220, 170, 220]);
            if (!empty($blk['label'])) {
                $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['label'], 14, 'C7D2FE', 50, true, false));
            }
            if (!empty($blk['amount'])) {
                $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['amount'], 26, 'FFFFFF', 60, true, false));
            }
            if (!empty($blk['terbilang'])) {
                $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['terbilang'], 15, 'E0E7FF', 40, true, false));
            }
            if (!empty($blk['note'])) {
                $tc->appendChild($this->buildBodyParagraph($dom, (string) $blk['note'], 13, 'C7D2FE', 0, false, false));
            }
            if ($tc->getElementsByTagNameNS(self::W_NS, 'p')->length === 0) {
                $tc->appendChild($this->buildBodyParagraph($dom, '', 14, 'FFFFFF', 0, false, false));
            }
            $tr->appendChild($tc);
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacerParagraph($dom, 110), $sectPr);
        } elseif ($type === 'summary_cards' && !empty($blk['cards'])) {
            if (!empty($blk['caption'])) {
                $body->insertBefore($this->buildCaptionParagraph($dom, (string) $blk['caption']), $sectPr);
            }
            $cards = array_values(array_slice((array) $blk['cards'], 0, 4));
            $cnt = count($cards);
            $sp = 140;
            $cw = (int) floor(($totalW - max(0, $cnt - 1) * $sp) / max(1, $cnt));
            $colWidths = [];
            for ($i = 0; $i < $cnt; $i++) {
                if ($i > 0) {
                    $colWidths[] = $sp;
                }
                $colWidths[] = $cw;
            }
            [$tbl] = $this->createStyledTable($dom, $colWidths, array_sum($colWidths));
            $tr = $this->wEl($dom, 'tr');
            foreach ($cards as $i => $c) {
                if ($i > 0) {
                    $sc = $this->makeCell($dom, $sp, '', [], [0, 0, 0, 0]);
                    $sc->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));
                    $tr->appendChild($sc);
                }
                $tc = $this->makeCell($dom, $cw, 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [140, 120, 140, 120]);
                $tc->appendChild($this->buildBodyParagraph($dom, (string) ($c['label'] ?? '-'), 17, '3D3BF3', 40, true, false));
                $tc->appendChild($this->buildBodyParagraph($dom, (string) ($c['value'] ?? '-'), 14, '6B7280', 0, false, false));
                $tr->appendChild($tc);
            }
            $tbl->appendChild($tr);
            $body->insertBefore($tbl, $sectPr);
            $body->insertBefore($this->buildSpacerParagraph($dom, 110), $sectPr);
        }
    }

    private function buildJatidiriPengesahan(DOMDocument $dom, SuratPenawaran $penawaran, string $tempatTanggal, ?\DOMNode $ttdGraphicClone, int $totalW): DOMElement
    {
        $leftW = 5800;
        $gapW = 260;
        $rightW = $totalW - $leftW - $gapW;
        $border = ['val' => 'single', 'sz' => 4, 'color' => 'D2D6E8'];

        [$tbl] = $this->createStyledTable($dom, [$leftW, $gapW, $rightW], $totalW);
        $tr = $this->wEl($dom, 'tr');
        $trPr = $this->wEl($dom, 'trPr');
        $trPr->appendChild($this->wEl($dom, 'cantSplit'));
        $tr->appendChild($trPr);

        // Left: TTD card
        $tcLeft = $this->makeCell($dom, $leftW, 'FFFFFF', ['top' => $border, 'left' => $border, 'bottom' => $border, 'right' => $border], [180, 200, 180, 200]);
        $tcLeft->appendChild($this->buildBodyParagraph($dom, $tempatTanggal, 16, '6B7280', 40, false, false));
        $tcLeft->appendChild($this->buildBodyParagraph($dom, 'JATIDIRI.APP • PT HEXAGON KARYATAMA INDONESIA', 15, '2623B8', 80, true, false));

        if ($penawaran->use_ttd_image && $ttdGraphicClone) {
            $cx = '1882400'; // ~148pt wide
            $cy = '557536';  // proportional 368x109 height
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
            $extent = $dom->createElementNS($wpNs, 'wp:extent');
            $extent->setAttribute('cx', $cx);
            $extent->setAttribute('cy', $cy);
            $inline->appendChild($extent);
            $eff = $dom->createElementNS($wpNs, 'wp:effectExtent');
            foreach (['l', 't', 'r', 'b'] as $side) {
                $eff->setAttribute($side, '0');
            }
            $inline->appendChild($eff);
            $docPr = $dom->createElementNS($wpNs, 'wp:docPr');
            $docPr->setAttribute('id', '2');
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
            $pPr->appendChild($this->wEl($dom, 'spacing', ['before' => '40', 'after' => '80']));
            $pImg->appendChild($pPr);
            $rImg = $this->wEl($dom, 'r');
            $rImg->appendChild($drawing);
            $pImg->appendChild($rImg);
            $tcLeft->appendChild($pImg);
        } else {
            $tcLeft->appendChild($this->buildSpacerParagraph($dom, 560));
        }

        $tcLeft->appendChild($this->buildBodyParagraph($dom, (string) ($penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik Purwadinata, S.Pd.'), 17, '111827', 30, true, false));
        $tcLeft->appendChild($this->buildBodyParagraph($dom, (string) ($penawaran->penyedia_jabatan_pimpinan ?: 'CEO Jatidiri'), 15, '6B7280', 0, false, false));

        // Spacer
        $tcGap = $this->makeCell($dom, $gapW, '', [], [0, 0, 0, 0]);
        $tcGap->appendChild($this->buildBodyParagraph($dom, '', 8, '111827', 0, false, false));

        // Right: Indigo CTA card
        $tcRight = $this->makeCell($dom, $rightW, '2522B5', [], [200, 200, 200, 200], 'center');
        $tcRight->appendChild($this->buildBodyParagraph($dom, "Kenali Dirimu,\nRaih Masa Depan Gemilang", 20, 'FFFFFF', 100, true, false));
        $tcRight->appendChild($this->buildBodyParagraph($dom, 'Langkah berikutnya: diskusi pemetaan kebutuhan untuk menetapkan sasaran peserta, layanan, dan jadwal pelaksanaan.', 15, 'DCE1FF', 120, false, false));
        $tcRight->appendChild($this->buildBodyParagraph($dom, 'www.jatidiri.app', 15, 'FFFFFF', 0, true, false));

        $tr->appendChild($tcLeft);
        $tr->appendChild($tcGap);
        $tr->appendChild($tcRight);
        $tbl->appendChild($tr);

        return $tbl;
    }
}
