@php
    $isWebPreview = $isWebPreview ?? false;
    $isFlexible = ($audiensi->layout_mode ?? 'standard') === 'flexible';
    $customSections = is_array($audiensi->custom_sections ?? null) ? $audiensi->custom_sections : [];
    $agendaItems = is_array($audiensi->agenda_items ?? null) ? $audiensi->agenda_items : [];
    $ttdSrc = $isWebPreview ? asset('penawaran/ttd-jatidiri.png') : public_path('penawaran/ttd-jatidiri.png');
    $tdOpen = $isWebPreview ? '<div>' : '<tr><td style="padding: 0 38px; vertical-align: top;">';
    $tdClose = $isWebPreview ? '</div>' : '</td></tr>';
@endphp

@if($isWebPreview)
<div style="width: 595px; min-height: 842px; margin: 0 auto; background-color: #F0F7FD; border: 1px solid #E2E8F0; overflow: hidden; font-family: 'SoraPdf', 'Sora', Helvetica, Arial, sans-serif; font-size: 9.5px; line-height: 1.45; color: #374151; position: relative; box-shadow: 0 10px 28px rgba(30,27,75,0.10); box-sizing: border-box;">
    <img src="{{ asset('penawaran/header-jatidiri.png') }}" alt="Header Jatidiri" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; max-width: none; display: block; z-index: 10;">
    <img src="{{ asset('penawaran/footer-jatidiri.png') }}" alt="Footer Jatidiri" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; max-width: none; display: block; z-index: 10;">
    <div style="padding: 88px 38px 72px 38px;">
@else
<table style="width: 595px; table-layout: fixed; border-collapse: collapse; margin: 0; padding: 0; font-family: 'Sora', Helvetica, Arial, sans-serif; color: #374151;">
    <thead>
        <tr>
            <td style="padding: 0; margin: 0;">
                <div style="height: 88px;"></div>
            </td>
        </tr>
    </thead>
    <tbody>
@endif

    {{-- Row 1: Metadata Card + Date Pill --}}
    {!! $tdOpen !!}
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 7px;">
            <tr>
                <td style="width: 68%; vertical-align: top; padding-right: 10px;">
                    <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-left: 4px solid #4F4FF0; border-radius: 10px; padding: 7px 12px;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 8.2px; line-height: 1.4;">
                            <tr>
                                <td style="width: 56px; color: #4B5563; font-weight: 600; vertical-align: top;">Nomor</td>
                                <td style="width: 10px; color: #4B5563; vertical-align: top;">:</td>
                                <td style="color: #0F172A; font-weight: 700;">{{ $audiensi->nomor_surat }}</td>
                            </tr>
                            <tr>
                                <td style="color: #4B5563; font-weight: 600; vertical-align: top;">Lampiran</td>
                                <td style="color: #4B5563; vertical-align: top;">:</td>
                                <td style="color: #374151;">{{ $audiensi->lampiran ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td style="color: #4B5563; font-weight: 600; vertical-align: top;">Hal</td>
                                <td style="color: #4B5563; vertical-align: top;">:</td>
                                <td style="color: #0E0E82; font-weight: 700;">{{ $audiensi->perihal }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 32%; vertical-align: top; text-align: right;">
                    <div style="display: inline-block; background-color: #E6EFF7; color: #0E0E82; border: 1px solid #CBD5E1; border-radius: 999px; padding: 4px 10px; font-size: 8px; font-weight: 700;">
                        {{ $audiensi->tempat_tanggal_surat }}
                    </div>
                    <div style="margin-top: 4px; font-size: 6.8px; color: #4B5563; letter-spacing: 0.5px; font-weight: 700;">
                        JATIDIRI.APP &bull; AUDIENSI
                    </div>
                </td>
            </tr>
        </table>
    {!! $tdClose !!}

    {{-- Row 2: Kepada Yth. + Salam Pembuka --}}
    {!! $tdOpen !!}
        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 7px 12px; margin-bottom: 7px;">
            <div style="font-size: 7.8px; color: #4B5563; font-weight: 600;">Kepada Yth.</div>
            <div style="font-size: 9.2px; color: #0F172A; font-weight: 700; margin-top: 1px;">{{ $audiensi->kepada_jabatan }}</div>
            <div style="font-size: 8.2px; color: #4F4FF0; font-weight: 600; margin-top: 1px;">{{ $audiensi->kepada_tempat ?: 'Di Tempat' }}</div>
        </div>
        <p style="margin: 0 0 5px 0; font-size: 8.5px; font-weight: 700; color: #0F172A;">
            {{ $audiensi->salam_pembuka ?: 'Dengan hormat,' }}
        </p>
    {!! $tdClose !!}

    @if($isFlexible && count($customSections) > 0)
        @foreach($customSections as $section)
            {!! $tdOpen !!}
                @if(!empty($section['title']))
                    <div style="margin: 4px 0 5px 0;">
                        <span style="display: inline-block; background-color: #E6EFF7; color: #0E0E82; border-radius: 999px; padding: 3px 10px; font-size: 7.8px; font-weight: 700;">
                            {{ $section['title'] }}
                        </span>
                    </div>
                @endif
            {!! $tdClose !!}

            @foreach($section['blocks'] ?? [] as $blk)
                @php $type = $blk['type'] ?? 'paragraph'; @endphp
                {!! $tdOpen !!}
                    @if($type === 'paragraph')
                        <p style="margin: 0 0 6px 0; font-size: 8.2px; line-height: 1.45; color: #374151; text-align: justify;">
                            {!! nl2br(e($blk['text'] ?? '')) !!}
                        </p>
                    @elseif($type === 'bullets')
                        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 8px 12px; margin: 3px 0 7px 0; page-break-inside: avoid;">
                            @if(!empty($blk['heading']))
                                <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 4px;">
                                    {{ $blk['heading'] }}
                                </div>
                            @endif
                            <table style="width: 100%; border-collapse: collapse;">
                                @foreach($blk['items'] ?? [] as $idx => $itemText)
                                    <tr>
                                        <td style="width: 20px; vertical-align: top; padding: 2px 0;">
                                            <div style="width: 15px; height: 15px; line-height: 15px; text-align: center; background-color: #E6EFF7; color: #4F4FF0; border-radius: 999px; font-size: 7.2px; font-weight: 700;">
                                                {{ $idx + 1 }}
                                            </div>
                                        </td>
                                        <td style="vertical-align: top; padding: 2px 0 2px 5px; font-size: 8px; line-height: 1.4; color: #374151;">
                                            {{ $itemText }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    @elseif($type === 'two_col_cards')
                        <table style="width: 100%; table-layout: fixed; border-collapse: collapse; margin: 4px 0 7px 0; page-break-inside: avoid;">
                            <tr>
                                <td style="width: 48.5%; vertical-align: top; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 8px 10px;">
                                    @if(!empty($blk['left_title']))
                                        <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 4px;">{{ $blk['left_title'] }}</div>
                                    @endif
                                    <table style="width: 100%; border-collapse: collapse;">
                                        @foreach($blk['left_items'] ?? [] as $li)
                                            <tr>
                                                <td style="width: 10px; vertical-align: top; color: #4F4FF0; font-weight: 700; font-size: 8px;">&bull;</td>
                                                <td style="vertical-align: top; font-size: 7.8px; line-height: 1.38; color: #374151; padding-bottom: 2px;">{{ $li }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                                <td style="width: 3%;"></td>
                                <td style="width: 48.5%; vertical-align: top; background-color: #E6EFF7; border: 1px solid #CBD5E1; border-radius: 10px; padding: 8px 10px;">
                                    @if(!empty($blk['right_title']))
                                        <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 4px;">{{ $blk['right_title'] }}</div>
                                    @endif
                                    <table style="width: 100%; border-collapse: collapse;">
                                        @foreach($blk['right_items'] ?? [] as $ri)
                                            <tr>
                                                <td style="width: 10px; vertical-align: top; color: #4F4FF0; font-weight: 700; font-size: 8px;">&bull;</td>
                                                <td style="vertical-align: top; font-size: 7.8px; line-height: 1.38; color: #374151; padding-bottom: 2px;">{{ $ri }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    @elseif($type === 'table')
                        <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; overflow: hidden; margin: 4px 0 7px 0; page-break-inside: avoid;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 7.8px;">
                                @if(!empty($blk['headers']))
                                    <thead>
                                        <tr>
                                            @foreach($blk['headers'] as $hdr)
                                                <th style="background-color: #4F4FF0; color: #FFFFFF; font-weight: 700; text-align: left; padding: 5px 8px;">
                                                    {{ $hdr }}
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                @endif
                                <tbody>
                                    @foreach($blk['rows'] ?? [] as $rIdx => $row)
                                        <tr style="background-color: {{ $rIdx % 2 === 0 ? '#FFFFFF' : '#F8FAFC' }};">
                                            @foreach($row as $cell)
                                                <td style="padding: 5px 8px; color: #374151; border-bottom: 1px solid #E2E8F0; vertical-align: top;">
                                                    {{ $cell }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    @if(!empty($blk['footer_label']) || !empty($blk['footer_value']))
                                        <tr style="background-color: #E6EFF7;">
                                            <td colspan="{{ max(1, count($blk['headers'] ?? []) - 1) }}" style="padding: 5px 8px; font-weight: 700; color: #0E0E82;">
                                                {{ $blk['footer_label'] ?? '' }}
                                            </td>
                                            <td style="padding: 5px 8px; font-weight: 700; color: #4F4FF0; text-align: right;">
                                                {{ $blk['footer_value'] ?? '' }}
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    @elseif($type === 'highlight_box')
                        <div style="background-color: #E6EFF7; border: 1px solid #CBD5E1; border-left: 4px solid #4F4FF0; border-radius: 10px; padding: 7px 11px; margin: 4px 0 7px 0; page-break-inside: avoid;">
                            @if(!empty($blk['label']))
                                <div style="font-size: 7.2px; font-weight: 700; color: #4F4FF0; text-transform: uppercase; letter-spacing: 0.4px;">
                                    {{ $blk['label'] }}
                                </div>
                            @endif
                            @if(!empty($blk['amount']))
                                <div style="font-size: 9.5px; font-weight: 700; color: #0E0E82; margin-top: 1px;">
                                    {{ $blk['amount'] }}
                                </div>
                            @endif
                            @if(!empty($blk['terbilang']))
                                <div style="font-size: 7.6px; font-style: italic; color: #3B3B94; margin-top: 1px;">
                                    {{ $blk['terbilang'] }}
                                </div>
                            @endif
                            @if(!empty($blk['note']))
                                <div style="font-size: 7.8px; color: #374151; margin-top: 2px; line-height: 1.38;">
                                    {{ $blk['note'] }}
                                </div>
                            @endif
                        </div>
                    @endif
                {!! $tdClose !!}
            @endforeach
        @endforeach
    @else
        {{-- Standard Row 3: Paragraf Pembuka & Program --}}
        {!! $tdOpen !!}
            @if(!empty($audiensi->paragraf_pembuka))
                <p style="margin: 0 0 5px 0; font-size: 8.2px; line-height: 1.42; color: #374151; text-align: justify;">
                    {!! nl2br(e($audiensi->paragraf_pembuka)) !!}
                </p>
            @endif
            @if(!empty($audiensi->paragraf_program))
                <p style="margin: 0 0 6px 0; font-size: 8.2px; line-height: 1.42; color: #374151; text-align: justify;">
                    {!! nl2br(e($audiensi->paragraf_program)) !!}
                </p>
            @endif
        {!! $tdClose !!}

        {{-- Standard Row 4: Agenda Box --}}
        @if(count($agendaItems) > 0)
            {!! $tdOpen !!}
                <div style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 7px 11px; margin: 1px 0 6px 0; page-break-inside: avoid;">
                    <div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 4px;">
                        {{ $audiensi->judul_agenda ?: 'Agenda Audiensi yang Diusulkan:' }}
                    </div>
                    <table style="width: 100%; border-collapse: collapse;">
                        @foreach($agendaItems as $idx => $item)
                            <tr>
                                <td style="width: 20px; vertical-align: top; padding: 1.5px 0;">
                                    <div style="width: 15px; height: 15px; line-height: 15px; text-align: center; background-color: #E6EFF7; color: #4F4FF0; border-radius: 999px; font-size: 7.2px; font-weight: 700;">
                                        {{ $idx + 1 }}
                                    </div>
                                </td>
                                <td style="vertical-align: top; padding: 1.5px 0 1.5px 5px; font-size: 8px; line-height: 1.38; color: #374151;">
                                    {{ $item }}
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            {!! $tdClose !!}
        @endif

        {{-- Standard Row 5: Kesediaan, PIC, Lampiran, Penutup --}}
        {!! $tdOpen !!}
            @if(!empty($audiensi->kalimat_kesediaan))
                <p style="margin: 0 0 5px 0; font-size: 8.2px; line-height: 1.4; color: #374151; text-align: justify;">
                    {!! nl2br(e($audiensi->kalimat_kesediaan)) !!}
                </p>
            @endif

            @if(!empty($audiensi->kontak_pic))
                <div style="background-color: #E6EFF7; border: 1px solid #CBD5E1; border-left: 4px solid #4F4FF0; border-radius: 9px; padding: 6px 10px; margin: 3px 0 5px 0; font-size: 7.9px; line-height: 1.38; color: #0E0E82; font-weight: 600; page-break-inside: avoid;">
                    {!! nl2br(e($audiensi->kontak_pic)) !!}
                </div>
            @endif

            @if(!empty($audiensi->kalimat_lampiran))
                <p style="margin: 0 0 5px 0; font-size: 8.2px; line-height: 1.4; color: #374151; text-align: justify;">
                    {!! nl2br(e($audiensi->kalimat_lampiran)) !!}
                </p>
            @endif

            @if(!empty($audiensi->paragraf_penutup))
                <p style="margin: 0 0 6px 0; font-size: 8.2px; line-height: 1.4; color: #374151; text-align: justify;">
                    {!! nl2br(e($audiensi->paragraf_penutup)) !!}
                </p>
            @endif
        {!! $tdClose !!}
    @endif

    {{-- Final Row: Signature Card + Footer Clearance --}}
    @if($isWebPreview)
        <div>
    @else
        <tr><td style="padding: 2px 38px 72px 38px; vertical-align: top;">
    @endif
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tr>
                <td style="width: 46%;"></td>
                <td style="width: 54%; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 8px 12px; vertical-align: top;">
                    <div style="font-size: 7.6px; color: #4B5563;">{{ $audiensi->tempat_tanggal_surat }}</div>
                    <div style="font-size: 8px; color: #0F172A; font-weight: 700; margin-top: 1px;">
                        {{ $audiensi->salam_penutup ?: 'Hormat kami,' }}
                    </div>
                    <div style="font-size: 7.6px; color: #4F4FF0; font-weight: 700; margin-top: 1px;">
                        {{ $audiensi->nama_perusahaan_ttd ?: 'PT Hexagon Karyatama Indonesia / Jatidiri.app' }}
                    </div>

                    @if($audiensi->use_ttd_image && file_exists(public_path('penawaran/ttd-jatidiri.png')))
                        <div style="margin: 4px 0;">
                            <img src="{{ $ttdSrc }}" alt="Tanda Tangan" style="width: 118px; height: auto; max-width: none; display: block;">
                        </div>
                    @else
                        <div style="height: 36px;"></div>
                    @endif

                    <div style="font-size: 8.4px; font-weight: 700; color: #0F172A; text-decoration: underline;">
                        {{ $audiensi->nama_penandatangan ?: 'Maulis Taufik Kosasih, S.Pd.' }}
                    </div>
                    <div style="font-size: 7.2px; color: #4B5563; margin-top: 1px;">
                        {{ $audiensi->jabatan_penandatangan ?: 'Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app' }}
                    </div>
                </td>
            </tr>
        </table>
    @if($isWebPreview)
        </div>
    </div>
</div>
@else
        </td></tr>
    </tbody>
</table>
@endif
