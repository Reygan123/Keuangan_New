@php
    $isWeb = $isWebPreview ?? false;
    $assetBase = $isWeb ? asset('penawaran') : public_path('penawaran');
    $totalPenawaran = $penawaran->total_penawaran;
    $tempatTanggal = $penawaran->tempat_tanggal_surat;
    $isFlexible = ($penawaran->layout_mode ?? 'standard') === 'flexible' && is_array($penawaran->custom_sections) && count($penawaran->custom_sections) > 0;

    $hargaLayanan = is_array($penawaran->ketentuan_harga_layanan) && count($penawaran->ketentuan_harga_layanan) > 0
        ? $penawaran->ketentuan_harga_layanan
        : (\App\Models\SuratPenawaran::defaultsHexa()['ketentuan_harga_layanan']);

    $administrasi = is_array($penawaran->ketentuan_administrasi) && count($penawaran->ketentuan_administrasi) > 0
        ? $penawaran->ketentuan_administrasi
        : (\App\Models\SuratPenawaran::defaultsHexa()['ketentuan_administrasi']);

    $ringkasanKartu = is_array($penawaran->ringkasan_kartu) && count($penawaran->ringkasan_kartu) > 0
        ? array_slice($penawaran->ringkasan_kartu, 0, 4)
        : (\App\Models\SuratPenawaran::defaultsHexa()['ringkasan_kartu']);

    $showHighlightCards = trim((string) $penawaran->highlight_jumlah) !== ''
        || trim((string) $penawaran->highlight_produk) !== ''
        || trim((string) $penawaran->highlight_harga_satuan) !== '';
@endphp

{{-- ======================== HALAMAN 1: COVER & INFO SURAT ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative bg-white mb-6 shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; height: 842px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <img src="{{ $assetBase }}/header-hexa.png" alt="Header" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
    <img src="{{ $assetBase }}/footer-hexa.png" alt="Footer" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
    <div style="padding: 88px 44px 82px 44px;">
        <div style="width: 507px;">
@else
<div style="padding: 88px 44px 82px 44px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <div style="width: 507px;">
@endif

    <div style="padding-top: 46px; text-align: center;">
        <div style="font-size: 14px; font-weight: 700; color: #1D1D1F; letter-spacing: 0.4px;">SURAT PENAWARAN HARGA</div>
        <div style="font-size: 8.5px; font-weight: 700; color: #86868B; margin-top: 4px;">
            {{ $penawaran->judul_penawaran ?: $penawaran->perihal }}
        </div>
    </div>

    <div style="height: 195px;"></div>

    {{-- Kartu Metadata --}}
    <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 14px 16px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-right: 10px;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">NOMOR SURAT</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $penawaran->nomor_surat }}</div>
                </td>
                <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-left: 10px;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">TANGGAL</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $tempatTanggal }}</div>
                </td>
            </tr>
            <tr>
                <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-right: 10px;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">LAMPIRAN</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $penawaran->lampiran ?: '1 (Satu) Berkas' }}</div>
                </td>
                <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-left: 10px;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">PERIHAL</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $penawaran->perihal }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="vertical-align: top; padding-bottom: 10px;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">KEPADA YTH.</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $penawaran->kepada_nama }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="vertical-align: top;">
                    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">DISUSUN OLEH</div>
                    <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">{{ $penawaran->disusun_oleh ?: 'PT Hexagon Karyatama Indonesia' }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if($showHighlightCards)
        {{-- 3 Kartu Highlight --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
            <tr>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Jumlah</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">{{ $penawaran->highlight_jumlah ?: '-' }}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Produk</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">{{ $penawaran->highlight_produk ?: '-' }}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Harga Satuan</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">{{ $penawaran->highlight_harga_satuan ?: '-' }}</div>
                </td>
            </tr>
        </table>
    @endif

    @if($penawaran->caption_produk)
        <div style="text-align: center; font-size: 7px; font-style: italic; color: #86868B; margin-top: 16px;">
            {{ $penawaran->caption_produk }}
        </div>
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

@if($isFlexible)
{{-- ======================== MODE FLEKSIBEL: RESTYLE SECTIONS ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative bg-white mb-6 shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <img src="{{ $assetBase }}/header-hexa.png" alt="Header" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
    <img src="{{ $assetBase }}/footer-hexa.png" alt="Footer" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
    <div style="padding: 92px 44px 96px 44px;">
        <div style="width: 507px;">
@else
<table style="width: 595px; border-collapse: collapse; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <thead>
        <tr><td style="height: 92px; padding: 0; font-size: 0; line-height: 0;">&nbsp;</td></tr>
    </thead>
    <tfoot>
        <tr><td style="height: 90px; padding: 0; font-size: 0; line-height: 0;">&nbsp;</td></tr>
    </tfoot>
    <tbody>
@endif

    @foreach($penawaran->custom_sections as $sec)
        @php $blocks = $sec['blocks'] ?? []; @endphp
        @if(!$isWeb)
            @if(count($blocks) === 0 && !empty($sec['title']))
                <tr>
                    <td style="padding: 0 44px 6px 44px; width: 507px; vertical-align: top;">
                        <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-bottom: 8px;">{{ $sec['title'] }}</div>
                    </td>
                </tr>
            @endif
        @else
            <div style="margin-bottom: 14px;">
                @if(!empty($sec['title']))
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-bottom: 10px;">
                        {{ $sec['title'] }}
                    </div>
                @endif
        @endif

            @foreach($blocks as $bIdx => $blk)
                @php $bType = $blk['type'] ?? 'paragraph'; @endphp
                @if(!$isWeb)
                    <tr>
                        <td style="padding: 0 44px; width: 507px; vertical-align: top;">
                            @if($bIdx === 0 && !empty($sec['title']))
                                <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-top: 2px; margin-bottom: 10px; page-break-after: avoid;">
                                    {{ $sec['title'] }}
                                </div>
                            @endif
                @endif

                @if($bType === 'paragraph')
                    <div style="font-size: 9px; color: #1D1D1F; line-height: 1.5; margin-bottom: 8px; text-align: justify;">
                        {!! nl2br(e($blk['text'] ?? '')) !!}
                    </div>

                @elseif($bType === 'bullets')
                    <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; margin-bottom: 10px; page-break-inside: avoid;">
                        @if(!empty($blk['heading']))
                            <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 5px;">{{ $blk['heading'] }}</div>
                        @endif
                        <table style="width: 100%; border-collapse: collapse;">
                            @foreach($blk['items'] ?? [] as $li)
                                <tr>
                                    <td style="width: 11px; font-size: 8px; color: #515154; vertical-align: top; padding-bottom: 3px;">&bull;</td>
                                    <td style="font-size: 8px; color: #515154; line-height: 1.42; vertical-align: top; padding-bottom: 3px;">{{ $li }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>

                @elseif($bType === 'two_col_cards')
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
                        <tr>
                            <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                                @if(!empty($blk['left_title']))
                                    <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 6px;">{{ $blk['left_title'] }}</div>
                                @endif
                                <table style="width: 100%; border-collapse: collapse;">
                                    @foreach($blk['left_items'] ?? [] as $li)
                                        <tr>
                                            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 3.5px;">&bull;</td>
                                            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 3.5px;">{{ $li }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                            <td style="width: 2%;"></td>
                            <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                                @if(!empty($blk['right_title']))
                                    <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 6px;">{{ $blk['right_title'] }}</div>
                                @endif
                                <table style="width: 100%; border-collapse: collapse;">
                                    @foreach($blk['right_items'] ?? [] as $li)
                                        <tr>
                                            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 3.5px;">&bull;</td>
                                            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 3.5px;">{{ $li }}</td>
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
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
                        @if(count($tblHeaders) > 0)
                            <thead>
                                <tr>
                                    @foreach($tblHeaders as $hi => $thText)
                                        @php $isLast = $hi === count($tblHeaders) - 1 && (stripos($thText, 'rp') !== false || stripos($thText, 'jumlah') !== false || stripos($thText, 'total') !== false || stripos($thText, 'harga') !== false); @endphp
                                        <th style="background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: {{ $isLast ? 'right' : 'left' }};">{{ $thText }}</th>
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
                                        <td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; font-size: 8.2px; color: {{ $ci === 0 ? '#1D1D1F' : '#515154' }}; font-weight: {{ ($colCount === 2 && $ci === 0) ? '700' : '400' }}; text-align: {{ $isRight ? 'right' : 'left' }}; vertical-align: top;">
                                            {!! nl2br(e($cellVal)) !!}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            @if(!empty($blk['footer_label']) || !empty($blk['footer_value']))
                                <tr>
                                    <td colspan="{{ max(1, $colCount - 1) }}" style="background-color: #F5F5F7; padding: 6px 8px; font-size: 8.5px; font-weight: 700; color: #1D1D1F; text-align: right;">
                                        {{ $blk['footer_label'] ?: 'Total' }}
                                    </td>
                                    <td style="background-color: #F5F5F7; padding: 6px 8px; font-size: 8.5px; font-weight: 700; color: #0052CC; text-align: right; white-space: nowrap;">
                                        {{ $blk['footer_value'] ?? '' }}
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                @elseif($bType === 'highlight_box')
                    <div style="margin: 8px 0 12px 0; background-color: #F0F4FF; border: 1.5px solid #0052CC; border-radius: 10px; padding: 10px 14px; page-break-inside: avoid;">
                        @if(!empty($blk['label']))
                            <div style="font-size: 6.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.3px;">{{ $blk['label'] }}</div>
                        @endif
                        @if(!empty($blk['amount']))
                            <div style="font-size: 13px; font-weight: 700; color: #0052CC; margin: 3px 0 4px 0;">{{ $blk['amount'] }}</div>
                        @endif
                        @if(!empty($blk['terbilang']))
                            <div style="font-size: 7px; font-weight: 700; color: #1D1D1F; line-height: 1.3;">{{ $blk['terbilang'] }}</div>
                        @endif
                        @if(!empty($blk['note']))
                            <div style="font-size: 6.5px; color: #86868B; margin-top: 2px;">{{ $blk['note'] }}</div>
                        @endif
                    </div>

                @elseif($bType === 'summary_cards')
                    @if(!empty($blk['caption']))
                        <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px; margin: 10px 0 6px 0;">{{ $blk['caption'] }}</div>
                    @endif
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
                        <tr>
                            @foreach(array_slice($blk['cards'] ?? [], 0, 4) as $kIdx => $card)
                                @if($kIdx > 0)<td style="width: 1.33%;"></td>@endif
                                <td style="width: 24%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 8px 6px; text-align: center; vertical-align: top;">
                                    <div style="width: 16px; height: 16px; background-color: #0052CC; color: #FFFFFF; border-radius: 8px; font-size: 7.5px; font-weight: 700; line-height: 12px; padding-top: 2px; margin: 0 auto 4px auto; text-align: center;">{{ $kIdx + 1 }}</div>
                                    <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">{{ $card['label'] ?? '-' }}</div>
                                    <div style="font-size: 6.5px; color: #86868B; margin-top: 2px; line-height: 1.25;">{{ $card['value'] ?? '-' }}</div>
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

    {{-- Kartu Pengesahan di bagian akhir --}}
    @if(!$isWeb)
        <tr>
            <td style="padding: 4px 44px 0 44px; width: 507px; vertical-align: top;">
    @endif
    <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 12px 16px; margin-top: 10px; page-break-inside: avoid;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 68%;"></td>
                <td style="width: 32%; text-align: center; vertical-align: top;">
                    <div style="font-size: 7.5px; color: #515154; margin-bottom: 4px;">{{ $tempatTanggal }}</div>
                    @if($penawaran->use_ttd_image)
                        <img src="{{ $assetBase }}/ttd-hexa.png" alt="Pengesahan" style="width: 108px; height: auto; display: block; margin: 0 auto;">
                    @else
                        <div style="font-size: 8px; color: #1D1D1F;">Hormat kami</div>
                        <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">Hexagon Inc.</div>
                        <div style="height: 46px;"></div>
                        <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">{{ $penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik K. Purwadinata' }}</div>
                        <div style="font-size: 7.5px; color: #515154;">{{ $penawaran->penyedia_jabatan_pimpinan ?: 'Chief Executive Officer' }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
    @if(!$isWeb)
            </td>
        </tr>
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
{{-- ======================== MODE STANDAR: HALAMAN 2 & HALAMAN 3 ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative bg-white mb-6 shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <img src="{{ $assetBase }}/header-hexa.png" alt="Header" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
    <img src="{{ $assetBase }}/footer-hexa.png" alt="Footer" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
    <div style="padding: 86px 44px 78px 44px;">
        <div style="width: 507px;">
@else
<div style="padding: 86px 44px 78px 44px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <div style="width: 507px;">
@endif

    {{-- Section 1 --}}
    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-bottom: 10px;">
        1. PENDAHULUAN DAN IDENTITAS PENYEDIA
    </div>

    <div style="font-size: 9px; color: #1D1D1F; margin-bottom: 6px;">{{ $penawaran->salam_pembuka ?: 'Dengan hormat,' }}</div>
    <div style="font-size: 8.8px; color: #1D1D1F; line-height: 1.45; margin-bottom: 10px; text-align: justify;">
        {!! nl2br(e($penawaran->paragraf_pembuka)) !!}
    </div>

    {{-- Tabel Identitas Penyedia --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="width: 34%; background-color: #F5F5F7; padding: 6px 10px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Identitas Penyedia</th>
                <th style="width: 66%; background-color: #F5F5F7; padding: 6px 10px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700; color: #1D1D1F;">Nama Perusahaan</td>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">{{ $penawaran->penyedia_nama ?: 'PT Hexagon Karyatama Indonesia' }}</td>
            </tr>
            <tr>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700; color: #1D1D1F;">Alamat</td>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">{{ $penawaran->penyedia_alamat ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700; color: #1D1D1F;">NPWP</td>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">{{ $penawaran->penyedia_npwp ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700; color: #1D1D1F;">NIB</td>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">{{ $penawaran->penyedia_nib ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700; color: #1D1D1F;">{{ $penawaran->penyedia_jabatan_pimpinan ?: 'Chief Executive Officer' }}</td>
                <td style="padding: 5.5px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">{{ $penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik K. Purwadinata' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Section 2 --}}
    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-bottom: 10px;">
        2. RINCIAN PENAWARAN
    </div>

    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th style="width: 8%; background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">No</th>
                <th style="width: 47%; background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Produk / Layanan</th>
                <th style="width: 12%; background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Qty</th>
                <th style="width: 13%; background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Satuan</th>
                <th style="width: 20%; background-color: #F5F5F7; padding: 6px 10px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: right;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($penawaran->items as $idx => $item)
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">{{ $idx + 1 }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; vertical-align: middle;">
                        <div style="font-size: 8.5px; font-weight: 700; color: #1D1D1F; line-height: 1.28;">{{ $item->nama_item }}</div>
                        <div style="font-size: 6.5px; color: #86868B; margin-top: 1.5px;">Harga satuan: Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</div>
                    </td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">{{ $item->formatted_qty }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">{{ $item->satuan }}</td>
                    <td style="padding: 6px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; text-align: right; vertical-align: middle; white-space: nowrap;">
                        {{ number_format((float) $item->jumlah_harga, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" style="background-color: #F5F5F7; padding: 6px 10px; font-size: 8.5px; font-weight: 700; color: #1D1D1F; text-align: right;">Total</td>
                <td style="background-color: #F5F5F7; padding: 6px 10px; font-size: 8.5px; font-weight: 700; color: #0052CC; text-align: right; white-space: nowrap;">
                    {{ number_format($totalPenawaran, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Kotak Highlight Total --}}
    <div style="margin-top: 10px; background-color: #F0F4FF; border: 1.5px solid #0052CC; border-radius: 10px; padding: 10px 14px;">
        <div style="font-size: 6.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.3px;">
            {{ $penawaran->label_nilai_penawaran ?: 'NILAI PENAWARAN (SEBELUM PPN)' }}
        </div>
        <div style="font-size: 13px; font-weight: 700; color: #0052CC; margin: 3px 0 4px 0;">
            Rp {{ number_format($totalPenawaran, 0, ',', '.') }},-
        </div>
        <div style="font-size: 7px; font-weight: 700; color: #1D1D1F; line-height: 1.3;">
            TERBILANG: {{ $penawaran->terbilang_text }}
        </div>
        <div style="font-size: 6.5px; color: #86868B; margin-top: 2px;">
            {{ $penawaran->ppn_note ?: '*Catatan: Harga belum termasuk Pajak' }}
        </div>
    </div>

@if($isWeb)
        </div>
    </div>
</div>
@else
    </div>
</div>
<div style="page-break-before: always;"></div>
@endif

{{-- ======================== HALAMAN 3: SYARAT KETENTUAN & PENGESAHAN ======================== --}}
@if($isWeb)
<div class="sp-page-sheet relative bg-white shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <img src="{{ $assetBase }}/header-hexa.png" alt="Header" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
    <img src="{{ $assetBase }}/footer-hexa.png" alt="Footer" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
    <div style="padding: 88px 44px 82px 44px;">
        <div style="width: 507px;">
@else
<div style="padding: 88px 44px 82px 44px; font-family: 'Sora', sans-serif; color: #1D1D1F;">
    <div style="width: 507px;">
@endif

    {{-- Section 3 --}}
    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin-bottom: 10px;">
        3. SYARAT DAN KETENTUAN PENAWARAN
    </div>
    <div style="font-size: 9px; color: #1D1D1F; margin-bottom: 12px;">
        {{ $penawaran->pengantar_ketentuan ?: 'Berikut syarat dan ketentuan yang berlaku untuk Surat Penawaran Harga ini.' }}
    </div>

    {{-- 2 Kartu Ketentuan Berdampingan --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 7px;">KETENTUAN HARGA DAN LAYANAN</div>
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach($hargaLayanan as $row)
                        <tr>
                            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">
                                @if(!empty($row['title']))
                                    <strong style="color: #1D1D1F;">{{ $row['title'] }}:</strong>
                                @endif
                                {{ $row['text'] ?? '' }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 7px;">KETENTUAN ADMINISTRASI</div>
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach($administrasi as $row)
                        @php $admText = is_array($row) ? ($row['text'] ?? '') : (string) $row; @endphp
                        <tr>
                            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 4px;">&bull;</td>
                            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">{{ $admText }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    {{-- Ringkasan Penawaran --}}
    <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px; margin: 12px 0 6px 0;">RINGKASAN PENAWARAN</div>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            @foreach($ringkasanKartu as $kIdx => $card)
                @if($kIdx > 0)<td style="width: 1.33%;"></td>@endif
                <td style="width: 24%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 8px 6px; text-align: center; vertical-align: top;">
                    <div style="width: 16px; height: 16px; background-color: #0052CC; color: #FFFFFF; border-radius: 8px; font-size: 7.5px; font-weight: 700; line-height: 12px; padding-top: 2px; margin: 0 auto 4px auto; text-align: center;">
                        {{ $kIdx + 1 }}
                    </div>
                    <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">{{ $card['label'] ?? '-' }}</div>
                    <div style="font-size: 6.5px; color: #86868B; margin-top: 2px; line-height: 1.25;">{{ $card['value'] ?? '-' }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    {{-- Section 4 --}}
    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin: 16px 0 10px 0;">
        4. PENUTUP DAN PENGESAHAN
    </div>

    <div style="font-size: 9px; color: #1D1D1F; line-height: 1.5; margin-bottom: 14px; text-align: justify;">
        {!! nl2br(e($penawaran->paragraf_penutup)) !!}
    </div>

    {{-- Kartu Pengesahan --}}
    <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 12px 16px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 68%;"></td>
                <td style="width: 32%; text-align: center; vertical-align: top;">
                    <div style="font-size: 7.5px; color: #515154; margin-bottom: 4px;">{{ $tempatTanggal }}</div>
                    @if($penawaran->use_ttd_image)
                        <img src="{{ $assetBase }}/ttd-hexa.png" alt="Pengesahan" style="width: 108px; height: auto; display: block; margin: 0 auto;">
                    @else
                        <div style="font-size: 8px; color: #1D1D1F;">Hormat kami</div>
                        <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">Hexagon Inc.</div>
                        <div style="height: 46px;"></div>
                        <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">{{ $penawaran->penyedia_nama_pimpinan ?: 'Maulis Taufik K. Purwadinata' }}</div>
                        <div style="font-size: 7.5px; color: #515154;">{{ $penawaran->penyedia_jabatan_pimpinan ?: 'Chief Executive Officer' }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

@if($isWeb)
        </div>
    </div>
</div>
@else
    </div>
</div>
@endif
@endif
