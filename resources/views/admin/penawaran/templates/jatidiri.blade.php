@php
    $isWeb = $isWebPreview ?? false;
    $assetBase = $isWeb ? asset('penawaran') : public_path('penawaran');
    $totalPenawaran = $penawaran->total_penawaran;
    $tempatTanggal = $penawaran->tempat_tanggal_surat;
    $tahunSurat = $penawaran->tanggal_surat
        ? \Carbon\Carbon::parse($penawaran->tanggal_surat)->format('Y')
        : now()->format('Y');
    $isFlexible = ($penawaran->layout_mode ?? 'standard') === 'flexible' && is_array($penawaran->custom_sections) && count($penawaran->custom_sections) > 0;

    $defaultsJtd = \App\Models\SuratPenawaran::defaultsJatidiri();
    $hargaLayanan = is_array($penawaran->ketentuan_harga_layanan) && count($penawaran->ketentuan_harga_layanan) > 0
        ? $penawaran->ketentuan_harga_layanan
        : $defaultsJtd['ketentuan_harga_layanan'];

    $administrasi = is_array($penawaran->ketentuan_administrasi) && count($penawaran->ketentuan_administrasi) > 0
        ? $penawaran->ketentuan_administrasi
        : $defaultsJtd['ketentuan_administrasi'];

    $ringkasanKartu = is_array($penawaran->ringkasan_kartu) && count($penawaran->ringkasan_kartu) > 0
        ? array_slice($penawaran->ringkasan_kartu, 0, 4)
        : $defaultsJtd['ringkasan_kartu'];

    $showHighlightCards = trim((string) $penawaran->highlight_jumlah) !== ''
        || trim((string) $penawaran->highlight_produk) !== ''
        || trim((string) $penawaran->highlight_harga_satuan) !== '';

    $pengesahanHtml = '
        <table style="width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid;">
            <tr>
                <td style="width: 57%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 14px 16px; vertical-align: top;">
                    <div style="font-size: 8px; color: #4B5563;">' . e($tempatTanggal) . '</div>
                    <div style="font-size: 8.5px; font-weight: 700; color: #0E0E82; margin-top: 2px; margin-bottom: 6px;">JATIDIRI.APP &bull; PT HEXAGON KARYATAMA INDONESIA</div>';
    if ($penawaran->use_ttd_image) {
        $pengesahanHtml .= '<div style="margin: 4px 0;"><img src="' . e($assetBase . '/ttd-jatidiri.png') . '" alt="TTD Jatidiri" style="width: 148px; height: auto; display: block;"></div>';
    } else {
        $pengesahanHtml .= '<div style="height: 44px; border-bottom: 1px dashed #D1D5DB; margin-bottom: 6px; width: 150px;"></div>';
    }
    $pengesahanHtml .= '
                    <div style="font-size: 9px; font-weight: 700; color: #0F172A; margin-top: 4px;">' . e($penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik Purwadinata, S.Pd.') . '</div>
                    <div style="font-size: 7.5px; color: #4B5563;">' . e($penawaran->penyedia_jabatan_pimpinan ?: 'CEO Jatidiri') . '</div>
                </td>
                <td style="width: 3%;"></td>
                <td style="width: 40%; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 15px 16px; vertical-align: middle; color: #FFFFFF;">
                    <div style="font-size: 10.5px; font-weight: 700; line-height: 1.3; color: #FFFFFF;">Kenali Dirimu,<br>Raih Masa Depan Gemilang</div>
                    <div style="font-size: 7.5px; color: #DCE1FF; line-height: 1.45; margin-top: 8px; margin-bottom: 12px;">
                        Langkah berikutnya: diskusi pemetaan kebutuhan untuk menetapkan sasaran peserta, layanan, dan jadwal pelaksanaan.
                    </div>
                    <div style="display: inline-block; background-color: #FFFFFF; color: #0E0E82; font-size: 7.5px; font-weight: 700; padding: 5px 12px; border-radius: 999px;">
                        www.jatidiri.app
                    </div>
                </td>
            </tr>
        </table>';
@endphp

{{-- ======================== HALAMAN 1: COVER HERO JATIDIRI ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative mb-6 shadow-[0_10px_28px_rgba(30,27,75,0.10)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; height: 842px; background-color: #F0F7FD; font-family: 'Sora', sans-serif; color: #0F172A;">
    <img src="{{ $assetBase }}/header-jatidiri.png" alt="Header Jatidiri" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; display: block;">
    <img src="{{ $assetBase }}/footer-jatidiri.png" alt="Footer Jatidiri" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; display: block;">
    <div style="padding: 96px 38px 72px 38px;">
        <div style="width: 519px;">
@else
<div style="padding: 96px 38px 72px 38px; font-family: 'Sora', sans-serif; color: #0F172A;">
    <div style="width: 519px;">
@endif

    {{-- Top Pill Row --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
        <tr>
            <td style="text-align: left; vertical-align: middle;">
                <span style="display: inline-block; background-color: #E6EFF7; color: #4F4FF0; font-size: 7.5px; font-weight: 700; padding: 4px 11px; border-radius: 999px;">
                    &bull;&nbsp; Dokumen Penawaran Kerja Sama
                </span>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span style="display: inline-block; background-color: #FCE8E8; color: #B91C1C; font-size: 7px; font-weight: 700; letter-spacing: 0.4px; padding: 4px 11px; border-radius: 999px;">
                    &bull;&nbsp; RAHASIA / TERBATAS
                </span>
            </td>
        </tr>
    </table>

    {{-- Indigo Hero Banner Card --}}
    <div style="background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 16px; padding: 34px 28px 28px 28px; color: #FFFFFF; margin-bottom: 14px;">
        <div style="margin-bottom: 12px;">
            <span style="display: inline-block; background-color: #3636C7; border: 1px solid #5D5FF5; color: #E0E7FF; font-size: 7px; font-weight: 700; letter-spacing: 0.8px; padding: 4px 12px; border-radius: 999px;">
                PENAWARAN &bull; {{ $tahunSurat }}
            </span>
        </div>

        <div style="font-size: 19px; font-weight: 700; color: #FFFFFF; line-height: 1.25; margin-bottom: 10px;">
            {{ $penawaran->judul_penawaran ?: $penawaran->perihal }}
        </div>

        <div style="font-size: 8.5px; color: #DCE1FF; line-height: 1.5; margin-bottom: 22px;">
            {{ $penawaran->caption_produk ?: 'Program Asesmen Psikologi Digital, Talent Mapping, Konseling & Executive Dashboard Berbasis Data — Jatidiri.app' }}
        </div>

        <table style="border-collapse: collapse;">
            <tr>
                <td style="background-color: #FFFFFF; color: #0E0E82; font-size: 8px; font-weight: 700; padding: 6px 14px; border-radius: 999px;">
                    Jatidiri.app
                </td>
                <td style="color: #C7D2FE; font-size: 9px; padding: 0 8px; font-weight: 700;">&times;</td>
                <td style="background-color: #3131C4; border: 1px solid #6366F1; color: #FFFFFF; font-size: 8px; font-weight: 700; padding: 6px 14px; border-radius: 999px;">
                    {{ \Illuminate\Support\Str::limit($penawaran->kepada_nama, 42) }}
                </td>
            </tr>
        </table>
    </div>

    {{-- 2x2 White Grid Cards --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">DIAJUKAN KEPADA</div>
                <div style="font-size: 8.8px; font-weight: 700; color: #0F172A; line-height: 1.35;">{{ $penawaran->kepada_nama }}</div>
                <div style="font-size: 7.2px; color: #4B5563; margin-top: 3px;">{{ $penawaran->perihal }}</div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">DISUSUN OLEH</div>
                <div style="font-size: 8.8px; font-weight: 700; color: #0F172A; line-height: 1.35;">{{ $penawaran->disusun_oleh ?: 'Jatidiri.app' }}</div>
                <div style="font-size: 7.2px; color: #4B5563; margin-top: 3px;">{{ $penawaran->penyedia_nama ?: 'PT Hexagon Karyatama Indonesia' }}</div>
            </td>
        </tr>
        <tr><td colspan="3" style="height: 8px;"></td></tr>
        <tr>
            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">NOMOR &amp; TANGGAL</div>
                <div style="font-size: 8.8px; font-weight: 700; color: #0F172A;">{{ $penawaran->nomor_surat }}</div>
                <div style="font-size: 7.2px; color: #4B5563; margin-top: 3px;">{{ $tempatTanggal }}</div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">LAMPIRAN &amp; PENANGGUNG JAWAB</div>
                <div style="font-size: 8.8px; font-weight: 700; color: #0F172A;">{{ $penawaran->lampiran ?: '1 (Satu) Berkas' }}</div>
                <div style="font-size: 7.2px; color: #4B5563; margin-top: 3px;">{{ $penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik Purwadinata, S.Pd.' }}</div>
            </td>
        </tr>
    </table>

    @if($showHighlightCards)
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
            <tr>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #4B5563;">Cakupan / Jumlah</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">{{ $penawaran->highlight_jumlah ?: '-' }}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #4B5563;">Program Utama</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">{{ $penawaran->highlight_produk ?: '-' }}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #4B5563;">Estimasi / Skema</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">{{ $penawaran->highlight_harga_satuan ?: '-' }}</div>
                </td>
            </tr>
        </table>
    @endif

@if($isWeb)
        </div>
    </div>
</div>
@else
    </div>
</div>
<div style="page-break-before: always;"></div>
@endif

@php
    $renderHeading = function ($numBadge, $titleText, $subtitleText = '') {
        $badge = htmlspecialchars((string) $numBadge, ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars((string) $titleText, ENT_QUOTES, 'UTF-8');
        $sub = trim((string) $subtitleText) !== ''
            ? '<div style="font-size: 7.5px; color: #4B5563; margin-top: 1px;">' . htmlspecialchars($subtitleText, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        return '<table style="width: 100%; border-collapse: collapse; margin-top: 2px; margin-bottom: 8px; page-break-after: avoid;">
            <tr>
                <td style="width: 22px; height: 22px; border-radius: 11px; background-color: #E6EFF7; color: #4F4FF0; font-size: 8.5px; font-weight: 700; text-align: center; vertical-align: middle;">' . $badge . '</td>
                <td style="padding-left: 8px; vertical-align: middle;">
                    <div style="font-size: 11.5px; font-weight: 700; color: #0F172A; line-height: 1.25;">' . $title . '</div>
                    ' . $sub . '
                </td>
            </tr>
        </table>';
    };
@endphp

@if($isFlexible)
{{-- ======================== MODE FLEKSIBEL: RESTYLE PROPOSAL JATIDIRI ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative mb-6 shadow-[0_10px_28px_rgba(30,27,75,0.10)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; background-color: #F0F7FD; font-family: 'Sora', sans-serif; color: #0F172A;">
    <img src="{{ $assetBase }}/header-jatidiri.png" alt="Header Jatidiri" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; display: block;">
    <img src="{{ $assetBase }}/footer-jatidiri.png" alt="Footer Jatidiri" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; display: block;">
    <div style="padding: 96px 38px 76px 38px;">
        <div style="width: 519px;">
@else
<table style="width: 595px; border-collapse: collapse; font-family: 'Sora', sans-serif; color: #0F172A;">
    <thead>
        <tr><td style="padding: 0;"><div style="height: 92px;"></div></td></tr>
    </thead>
    <tbody>
@endif

    @foreach($penawaran->custom_sections as $sIdx => $sec)
        @php
            $blocks = $sec['blocks'] ?? [];
            $secNum = $sIdx + 1;
            $rawTitle = (string) ($sec['title'] ?? '');
            $cleanTitle = preg_replace('/^\d+[\.\)]\s*/', '', $rawTitle);
        @endphp

        @if(!$isWeb)
            @if(count($blocks) === 0 && $rawTitle !== '')
                <tr>
                    <td style="padding: 0 38px 6px 38px; width: 519px; vertical-align: top;">
                        {!! $renderHeading($secNum, $cleanTitle) !!}
                    </td>
                </tr>
            @endif
        @else
            <div style="margin-bottom: 12px;">
                @if($rawTitle !== '')
                    {!! $renderHeading($secNum, $cleanTitle) !!}
                @endif
        @endif

            @foreach($blocks as $bIdx => $blk)
                @php $bType = $blk['type'] ?? 'paragraph'; @endphp
                @if(!$isWeb)
                    <tr>
                        <td style="padding: 0 38px; width: 519px; vertical-align: top;">
                            @if($bIdx === 0 && $rawTitle !== '')
                                {!! $renderHeading($secNum, $cleanTitle) !!}
                            @endif
                @endif

                @if($bType === 'paragraph')
                    <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 15px; margin-bottom: 9px; font-size: 8.6px; color: #374151; line-height: 1.55; text-align: justify;">
                        {!! nl2br(e($blk['text'] ?? '')) !!}
                    </div>

                @elseif($bType === 'bullets')
                    <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 15px; margin-bottom: 10px; page-break-inside: avoid;">
                        @if(!empty($blk['heading']))
                            <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">{{ $blk['heading'] }}</div>
                        @endif
                        <table style="width: 100%; border-collapse: collapse;">
                            @foreach($blk['items'] ?? [] as $li)
                                <tr>
                                    <td style="width: 16px; font-size: 8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4.5px;">&bull;</td>
                                    <td style="font-size: 8.2px; color: #374151; line-height: 1.45; vertical-align: top; padding-bottom: 4.5px;">{{ $li }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>

                @elseif($bType === 'two_col_cards')
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
                        <tr>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                @if(!empty($blk['left_title']))
                                    <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">{{ $blk['left_title'] }}</div>
                                @endif
                                <table style="width: 100%; border-collapse: collapse;">
                                    @foreach($blk['left_items'] ?? [] as $li)
                                        <tr>
                                            <td style="width: 14px; font-size: 7.8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                                            <td style="font-size: 7.8px; color: #374151; line-height: 1.42; vertical-align: top; padding-bottom: 4px;">{{ $li }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                            <td style="width: 2%;"></td>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                @if(!empty($blk['right_title']))
                                    <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">{{ $blk['right_title'] }}</div>
                                @endif
                                <table style="width: 100%; border-collapse: collapse;">
                                    @foreach($blk['right_items'] ?? [] as $li)
                                        <tr>
                                            <td style="width: 14px; font-size: 7.8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                                            <td style="font-size: 7.8px; color: #374151; line-height: 1.42; vertical-align: top; padding-bottom: 4px;">{{ $li }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                    </table>

                @elseif($bType === 'table')
                    @php
                        $tblHeaders = $blk['headers'] ?? [];
                        $tblRows = $blk['rows'] ?? [];
                        $colCount = max(count($tblHeaders), count($tblRows[0] ?? []));
                    @endphp
                    <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden; margin-bottom: 10px; page-break-inside: avoid;">
                        <table style="width: 100%; border-collapse: collapse;">
                            @if(count($tblHeaders) > 0)
                                <thead>
                                    <tr>
                                        @foreach($tblHeaders as $hi => $thText)
                                            @php $isLast = $hi === count($tblHeaders) - 1 && (stripos($thText, 'rp') !== false || stripos($thText, 'jumlah') !== false || stripos($thText, 'total') !== false || stripos($thText, 'harga') !== false); @endphp
                                            <th style="background-color: #0E0E82; padding: 7px 10px; font-size: 7.6px; font-weight: 700; color: #FFFFFF; text-align: {{ $isLast ? 'right' : 'left' }};">{{ $thText }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @endif
                            <tbody>
                                @foreach($tblRows as $row)
                                    <tr>
                                        @foreach($row as $ci => $cellVal)
                                            @php
                                                $hdrName = $tblHeaders[$ci] ?? '';
                                                $isRight = $ci === count($row) - 1 && (stripos($hdrName, 'rp') !== false || stripos($hdrName, 'jumlah') !== false || stripos($hdrName, 'total') !== false || stripos($hdrName, 'harga') !== false);
                                            @endphp
                                            <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8px; color: {{ $ci === 0 ? '#111827' : '#4B5563' }}; font-weight: {{ $ci === 0 ? '700' : '400' }}; text-align: {{ $isRight ? 'right' : 'left' }}; vertical-align: top; line-height: 1.4;">
                                                {!! nl2br(e($cellVal)) !!}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                @if(!empty($blk['footer_label']) || !empty($blk['footer_value']))
                                    <tr>
                                        <td colspan="{{ max(1, $colCount - 1) }}" style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.4px; font-weight: 700; color: #0E0E82; text-align: right;">
                                            {{ $blk['footer_label'] ?: 'Total' }}
                                        </td>
                                        <td style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.4px; font-weight: 700; color: #4F4FF0; text-align: right; white-space: nowrap;">
                                            {{ $blk['footer_value'] ?? '' }}
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                @elseif($bType === 'highlight_box')
                    <div style="margin: 6px 0 11px 0; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 12px 16px; color: #FFFFFF; page-break-inside: avoid;">
                        @if(!empty($blk['label']))
                            <div style="font-size: 7px; font-weight: 700; color: #C7D2FE; letter-spacing: 0.4px;">{{ $blk['label'] }}</div>
                        @endif
                        @if(!empty($blk['amount']))
                            <div style="font-size: 13px; font-weight: 700; color: #FFFFFF; margin: 3px 0 4px 0;">{{ $blk['amount'] }}</div>
                        @endif
                        @if(!empty($blk['terbilang']))
                            <div style="font-size: 7.4px; font-weight: 700; color: #E0E7FF; line-height: 1.35;">{{ $blk['terbilang'] }}</div>
                        @endif
                        @if(!empty($blk['note']))
                            <div style="font-size: 6.8px; color: #C7D2FE; margin-top: 3px;">{{ $blk['note'] }}</div>
                        @endif
                    </div>

                @elseif($bType === 'summary_cards')
                    @if(!empty($blk['caption']))
                        <div style="font-size: 7px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin: 4px 0 6px 0;">{{ $blk['caption'] }}</div>
                    @endif
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
                        <tr>
                            @foreach(array_slice($blk['cards'] ?? [], 0, 4) as $kIdx => $card)
                                @if($kIdx > 0)<td style="width: 1.33%;"></td>@endif
                                <td style="width: 24%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 10px 8px; vertical-align: top;">
                                    <div style="font-size: 9.5px; font-weight: 700; color: #4F4FF0; margin-bottom: 3px;">{{ $card['label'] ?? '-' }}</div>
                                    <div style="font-size: 7px; color: #4B5563; line-height: 1.3;">{{ $card['value'] ?? '-' }}</div>
                                </td>
                            @endforeach
                        </tr>
                    </table>
                @endif

                @if(!$isWeb)
                        </td>
                    </tr>
                @endif
            @endforeach

        @if($isWeb)
            </div>
        @endif
    @endforeach

    {{-- Pengesahan + CTA Jatidiri --}}
    @if(!$isWeb)
        <tr>
            <td style="padding: 2px 38px 80px 38px; width: 519px; vertical-align: top;">
                {!! $pengesahanHtml !!}
            </td>
        </tr>
    @else
        {!! $pengesahanHtml !!}
    @endif

@if($isWeb)
        </div>
    </div>
</div>
@else
    </tbody>
</table>
@endif

@else
{{-- ======================== MODE STANDAR JATIDIRI ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative mb-6 shadow-[0_10px_28px_rgba(30,27,75,0.10)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; background-color: #F0F7FD; font-family: 'Sora', sans-serif; color: #0F172A;">
    <img src="{{ $assetBase }}/header-jatidiri.png" alt="Header Jatidiri" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; display: block;">
    <img src="{{ $assetBase }}/footer-jatidiri.png" alt="Footer Jatidiri" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; display: block;">
    <div style="padding: 96px 38px 76px 38px;">
        <div style="width: 519px;">
@else
<table style="width: 595px; border-collapse: collapse; font-family: 'Sora', sans-serif; color: #0F172A;">
    <thead>
        <tr><td style="padding: 0;"><div style="height: 92px;"></div></td></tr>
    </thead>
    <tbody>
@endif

    {{-- Bagian 1: Pengantar & Profil Program --}}
    @if(!$isWeb)<tr><td style="padding: 0 38px; width: 519px; vertical-align: top;">@endif
        {!! $renderHeading('1', 'Surat Pengantar & Gambaran Program', 'Penawaran kerja sama dan penyampaian proposal Jatidiri.app') !!}
        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 14px 16px; margin-bottom: 10px;">
            <div style="font-size: 8.6px; font-weight: 700; color: #0E0E82; margin-bottom: 6px; line-height: 1.45;">
                {!! nl2br(e($penawaran->salam_pembuka ?: "Assalamu'alaikum warahmatullahi wabarakatuh.\nDengan hormat,")) !!}
            </div>
            <div style="font-size: 8.6px; color: #374151; line-height: 1.55; text-align: justify;">
                {!! nl2br(e($penawaran->paragraf_pembuka)) !!}
            </div>
        </div>
    @if(!$isWeb)</td></tr>@endif

    {{-- Callout Banner --}}
    @if(!$isWeb)<tr><td style="padding: 0 38px; width: 519px; vertical-align: top;">@endif
        <div style="background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 12px 16px; color: #FFFFFF; margin-bottom: 12px; page-break-inside: avoid;">
            <div style="font-size: 8.6px; font-weight: 700; color: #FFFFFF; margin-bottom: 3px;">Prinsip Kerja Sama Jatidiri.app</div>
            <div style="font-size: 7.8px; color: #E0E7FF; line-height: 1.45;">
                Program dibangun sebagai sistem pendukung keputusan berbasis data &mdash; mengintegrasikan asesmen psikologi, Executive Dashboard, konsultasi tindak lanjut, layanan konseling profesional, serta menjaga kerahasiaan data peserta sesuai kode etik HIMPSI.
            </div>
        </div>
    @if(!$isWeb)</td></tr>@endif

    {{-- Bagian 2: Rincian Layanan / Biaya --}}
    @if(!$isWeb)<tr><td style="padding: 0 38px; width: 519px; vertical-align: top;">@endif
        {!! $renderHeading('2', $totalPenawaran > 0 ? 'Rincian Penawaran & Estimasi Investasi' : 'Komponen Program & Layanan yang Ditawarkan', 'Cakupan implementasi program bersama ' . ($penawaran->kepada_nama ?: 'Mitra')) !!}
        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden; margin-bottom: 10px; page-break-inside: avoid;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 8%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">No</th>
                        <th style="width: {{ $totalPenawaran > 0 ? '48%' : '62%' }}; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Layanan / Komponen</th>
                        <th style="width: 12%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Qty</th>
                        <th style="width: {{ $totalPenawaran > 0 ? '14%' : '18%' }}; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Satuan</th>
                        @if($totalPenawaran > 0)
                            <th style="width: 18%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: right;">Jumlah (Rp)</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($penawaran->items as $idx => $item)
                        <tr>
                            <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">{{ $idx + 1 }}</td>
                            <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9;">
                                <div style="font-size: 8.3px; font-weight: 700; color: #0F172A;">{{ $item->nama_item }}</div>
                                @if((float) $item->harga_satuan > 0)
                                    <div style="font-size: 6.8px; color: #4B5563; margin-top: 1px;">Harga satuan: Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">{{ $item->formatted_qty }}</td>
                            <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">{{ $item->satuan }}</td>
                            @if($totalPenawaran > 0)
                                <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #0F172A; font-weight: 700; text-align: right; white-space: nowrap;">{{ number_format((float) $item->jumlah_harga, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @endforeach
                    @if($totalPenawaran > 0)
                        <tr>
                            <td colspan="4" style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; color: #0E0E82; text-align: right;">Total</td>
                            <td style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; color: #4F4FF0; text-align: right; white-space: nowrap;">{{ number_format($totalPenawaran, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($totalPenawaran > 0)
            <div style="margin-bottom: 12px; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 11px 16px; color: #FFFFFF; page-break-inside: avoid;">
                <div style="font-size: 6.8px; font-weight: 700; color: #C7D2FE; letter-spacing: 0.4px;">{{ $penawaran->label_nilai_penawaran ?: 'ESTIMASI NILAI INVESTASI PROGRAM' }}</div>
                <div style="font-size: 13px; font-weight: 700; color: #FFFFFF; margin: 2px 0 3px 0;">Rp {{ number_format($totalPenawaran, 0, ',', '.') }},-</div>
                <div style="font-size: 7.2px; font-weight: 700; color: #E0E7FF;">TERBILANG: {{ $penawaran->terbilang_text }}</div>
                <div style="font-size: 6.8px; color: #C7D2FE; margin-top: 2px;">{{ $penawaran->ppn_note ?: '*Catatan: Harga belum termasuk PPN' }}</div>
            </div>
        @endif
    @if(!$isWeb)</td></tr>@endif

    {{-- Bagian 3: Ruang Lingkup & Mekanisme --}}
    @if(!$isWeb)<tr><td style="padding: 0 38px; width: 519px; vertical-align: top;">@endif
        {!! $renderHeading('3', 'Ruang Lingkup Layanan & Mekanisme', $penawaran->pengantar_ketentuan ?: 'Alur pelaksanaan, etika kerahasiaan, dan kontak koordinasi') !!}
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
            <tr>
                <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 11px 13px; vertical-align: top;">
                    <div style="font-size: 8px; font-weight: 700; color: #0E0E82; margin-bottom: 6px;">RUANG LINGKUP LAYANAN</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        @foreach($hargaLayanan as $item)
                            @if(trim((string) ($item['text'] ?? '')) !== '')
                                <tr>
                                    <td style="width: 12px; font-size: 7.5px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                                    <td style="font-size: 7.5px; color: #374151; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">
                                        @if(!empty($item['title']))<strong style="color: #111827;">{{ $item['title'] }}:</strong> @endif{{ $item['text'] }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </table>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 11px 13px; vertical-align: top;">
                    <div style="font-size: 8px; font-weight: 700; color: #0E0E82; margin-bottom: 6px;">MEKANISME &amp; NARAHUBUNG</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        @foreach($administrasi as $adm)
                            @php $admText = is_array($adm) ? ($adm['text'] ?? '') : $adm; @endphp
                            @if(trim((string) $admText) !== '')
                                <tr>
                                    <td style="width: 12px; font-size: 7.5px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                                    <td style="font-size: 7.5px; color: #374151; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">{{ $admText }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; page-break-inside: avoid;">
            <tr>
                @foreach($ringkasanKartu as $kIdx => $card)
                    @if($kIdx > 0)<td style="width: 1.33%;"></td>@endif
                    <td style="width: 24%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 9px 8px; vertical-align: top;">
                        <div style="font-size: 8.5px; font-weight: 700; color: #4F4FF0;">{{ $card['label'] ?? '-' }}</div>
                        <div style="font-size: 6.8px; color: #4B5563; margin-top: 2px; line-height: 1.3;">{{ $card['value'] ?? '-' }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @if(!$isWeb)</td></tr>@endif

    {{-- Bagian 4: Penutup & Pengesahan --}}
    @if(!$isWeb)<tr><td style="padding: 0 38px 80px 38px; width: 519px; vertical-align: top;">@endif
        <div style="page-break-inside: avoid;">
        {!! $renderHeading('4', 'Penutup & Pengesahan', 'Komitmen membangun ekosistem layanan psikologi digital yang terintegrasi') !!}
        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 11px 14px; margin-bottom: 8px; font-size: 8.5px; color: #374151; line-height: 1.5; text-align: justify;">
            {!! nl2br(e($penawaran->paragraf_penutup)) !!}
        </div>
        {!! $pengesahanHtml !!}
        </div>
    @if(!$isWeb)</td></tr>@endif

@if($isWeb)
        </div>
    </div>
</div>
@else
    </tbody>
</table>
@endif
@endif
