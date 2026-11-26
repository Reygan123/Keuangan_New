@php
    $assetBase = ($isWebPreview ?? false) ? asset('faktur') : public_path('faktur');

    $kepadaLokasi = trim((string) ($faktur->kepada_lokasi ?? ''));
    if ($kepadaLokasi !== '' && !str_starts_with(strtolower($kepadaLokasi), 'di ')) {
        $kepadaLokasi = 'di ' . $kepadaLokasi;
    }

    $tempatTtd = $faktur->tempat_ttd ?: 'Jakarta';
    $tanggalTtdDisplay = $faktur->tanggal_ttd
        ? \Carbon\Carbon::parse($faktur->tanggal_ttd)->locale('id')->translatedFormat('d F Y')
        : '...........................................';

    $namaPerusahaanTtd = $faktur->nama_perusahaan_ttd ?: 'PT. HEXAGON KARYATAMA INDONESIA';
    $namaPenandatangan = $faktur->nama_penandatangan ?: 'Maulis Taufik Kosasih';
    $jabatanPenandatangan = $faktur->jabatan_penandatangan ?: 'Direktur';

    $subTotal = $faktur->sub_total;
    $totalPpn = $faktur->total_ppn;
    $grandTotal = $faktur->grand_total;
    $terbilangDisplay = $faktur->terbilang_text;
@endphp

<div class="fk-sheet-inner" style="font-family: 'Sora', sans-serif; color: #111827; width: 533px; line-height: 1.28;">
    <table style="width: 533px; border-collapse: collapse;">
        <tr>
            <td style="height: 508px; vertical-align: top; padding: 0;">
                {{-- Header --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px;">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding-top: 4px; padding-left: 4px;">
                            <img src="{{ $assetBase }}/logo-hexa.png" alt="Hexagon Inc." style="width: 68px; height: 64px; display: block;">
                        </td>
                        <td style="width: 50%; text-align: right; vertical-align: top; padding-right: 12px;">
                            <div style="display: inline-block; text-align: left;">
                                <div style="font-size: 46px; font-weight: 700; color: #2432F8; line-height: 0.96; letter-spacing: -0.5px;">Faktur</div>
                                <div style="font-size: 10px; color: #111827; margin-top: 5px;">Nomor: {{ $faktur->nomor_faktur }}</div>
                            </div>
                        </td>
                    </tr>
                </table>

                {{-- Kepada Yth --}}
                <div style="margin-bottom: 16px;">
                    <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 5px;">Kepada Yth,</div>
                    <div style="font-size: 12px; color: #111827; line-height: 1.26;">
                        <div>{{ $faktur->kepada_nama ?: '-' }}</div>
                        @if($kepadaLokasi !== '')
                            <div>{{ $kepadaLokasi }}</div>
                        @endif
                    </div>
                </div>

                {{-- Tabel Barang (5 Kolom Pill Header) --}}
                <table style="width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="width: 6%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 2px 8px 8px; line-height: 1.15; white-space: nowrap; border-top-left-radius: 17px; border-bottom-left-radius: 17px;">
                                No.
                            </th>
                            <th style="width: 45%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 4px; line-height: 1.15; white-space: nowrap;">
                                Nama Barang
                            </th>
                            <th style="width: 12.5%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 2px; line-height: 1.15; white-space: nowrap;">
                                Banyaknya
                            </th>
                            <th style="width: 17.5%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 4px; line-height: 1.15; white-space: nowrap;">
                                Harga Satuan
                            </th>
                            <th style="width: 19%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 8px 8px 4px; line-height: 1.15; white-space: nowrap; border-top-right-radius: 17px; border-bottom-right-radius: 17px;">
                                Jumlah Harga
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($faktur->items as $idx => $item)
                            @php
                                $rincianLines = $item->rincian_lines;
                            @endphp
                            <tr>
                                <td style="padding: 12px 4px 4px 8px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top;">
                                    {{ $idx + 1 }}.
                                </td>
                                <td style="padding: 12px 2px 4px 0; vertical-align: top; color: #111827;">
                                    <div style="font-size: 11.5px; line-height: 1.24;">{{ $item->nama_barang }}</div>
                                    @if(count($rincianLines) > 0)
                                        <table style="width: 100%; border-collapse: collapse; margin-top: 7px;">
                                            @foreach($rincianLines as $line)
                                                <tr>
                                                    <td style="width: 15px; font-size: 9.5px; line-height: 1.22; color: #111827; vertical-align: top; padding: 0 0 2.2px 0;">
                                                        {{ $line['prefix'] }}
                                                    </td>
                                                    <td style="font-size: 9.5px; line-height: 1.22; color: #111827; vertical-align: top; padding: 0 0 2.2px 0;">
                                                        {{ $line['text'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    @endif
                                </td>
                                <td style="padding: 12px 2px 4px 2px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">
                                    {{ $item->formatted_qty }}
                                </td>
                                <td style="padding: 12px 4px 4px 4px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">
                                    {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                                </td>
                                <td style="padding: 12px 8px 4px 4px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">
                                    {{ number_format((float) $item->jumlah_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 16px; text-align: center; color: #64748B; font-size: 12px;">
                                    Tidak ada item barang/jasa
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td style="vertical-align: bottom; padding: 8px 0 0 0;">
                {{-- Terbilang + Ringkasan Nominal --}}
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 48%; vertical-align: top; padding-right: 16px;">
                            <div style="font-size: 12px; color: #111827; margin-bottom: 8px;">Terbilang</div>
                            <div style="font-size: 12px; font-weight: 700; font-style: italic; color: #111827; line-height: 1.26;">
                                {{ $terbilangDisplay }}
                            </div>
                        </td>
                        <td style="width: 52%; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 2.5px 0; text-align: left;">Sub Total</td>
                                    <td style="font-size: 12px; color: #111827; padding: 2.5px 10px 2.5px 8px; text-align: right; white-space: nowrap;">
                                        Rp {{ number_format($subTotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 4px 0; text-align: left;">Total PPN</td>
                                    <td style="font-size: 12px; color: #111827; padding: 4px 10px 4px 8px; text-align: right; white-space: nowrap;">
                                        Rp {{ number_format($totalPpn, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 5px 0 2px 0; text-align: left;">
                                        Sub Total + Total PPN
                                    </td>
                                    <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 5px 10px 2px 8px; text-align: right; white-space: nowrap;">
                                        Rp {{ number_format($grandTotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                {{-- Blok Tanda Tangan --}}
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                    <tr>
                        <td style="width: 60%; vertical-align: top; padding-right: 14px; font-size: 9px; color: #475569; line-height: 1.35;">
                            @if($faktur->catatan)
                                <div style="font-weight: 700; color: #1E293B; margin-bottom: 2px;">Catatan:</div>
                                <div>{!! nl2br(e($faktur->catatan)) !!}</div>
                            @endif
                        </td>
                        <td style="width: 40%; vertical-align: top; text-align: center;">
                            <div style="font-size: 10px; color: #111827;">Hormat kami,</div>
                            <div style="font-size: 10px; color: #111827; margin-top: 2px;">{{ $tempatTtd }}, {{ $tanggalTtdDisplay }}</div>
                            <div style="font-size: 10px; font-weight: 700; color: #111827; margin-top: 2px; white-space: nowrap;">{{ $namaPerusahaanTtd }}</div>

                            @if($faktur->use_ttd_image)
                                <img src="{{ $assetBase }}/ttd.png" alt="Tanda Tangan" style="width: 102px; height: auto; display: block; margin: 2px auto 0 auto;">
                            @else
                                <div style="height: 46px;"></div>
                            @endif

                            <div style="font-size: 10px; font-weight: 700; color: #111827; margin-top: 1px;">{{ $namaPenandatangan }}</div>
                            @if($jabatanPenandatangan !== '')
                                <div style="font-size: 10px; color: #111827; margin-top: 1px;">{{ $jabatanPenandatangan }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>
