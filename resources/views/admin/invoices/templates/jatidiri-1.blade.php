@php
    $assetBase = ($isWebPreview ?? false) ? asset('invoice') : public_path('invoice');
    $items = $invoice->line_items;
    $issueDate = \Carbon\Carbon::parse($invoice->tanggal_invoice ?? $invoice->created_at)->locale('id')->translatedFormat('d F Y');
    $dueDate = $invoice->tanggal_jatuh_tempo
        ? \Carbon\Carbon::parse($invoice->tanggal_jatuh_tempo)->locale('id')->translatedFormat('d F Y')
        : '-';
@endphp

<div class="inv-sheet-inner" style="font-family: 'Sora', sans-serif; color: #111827; width: 533px; line-height: 1.4;">
    <table style="width: 533px; border-collapse: collapse;">
        <tr>
            <td style="height: 495px; vertical-align: top; padding: 0;">
                {{-- Header --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px;">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding-top: 6px;">
                            <img src="{{ $assetBase }}/logo-jd.png" alt="Jatidiri" style="width: 119px; height: 32px; display: block;">
                        </td>
                        <td style="width: 50%; text-align: right; vertical-align: top;">
                            <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Invoice</div>
                            <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Number :{{ $invoice->nomor_invoice }}</div>
                        </td>
                    </tr>
                </table>

                {{-- Dari --}}
                <div style="margin-bottom: 18px;">
                    <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">Dari</div>
                    <div style="font-size: 12px; color: #111827;">{{ $invoice->sender_name }}</div>
                    @if($invoice->sender_address)
                        <div style="font-size: 10px; line-height: 1.35; color: #1E293B; margin-top: 8px;">
                            {!! nl2br(e($invoice->sender_address)) !!}
                        </div>
                    @endif
                </div>

                {{-- To, Tanggal, Tenggat --}}
                <div style="margin-bottom: 22px;">
                    <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">To</div>
                    <div style="font-size: 12px; color: #111827; margin-bottom: 5px;">{{ $invoice->client_display_name }}</div>
                    <div style="font-size: 8px; color: #1E293B; line-height: 1.45;">
                        <div>Tanggal : {{ $issueDate }}</div>
                        <div>Tenggat : {{ $dueDate }}</div>
                    </div>
                </div>

                {{-- Tabel Item (4 Kolom: Deskripsi | Qty | Harga | Total) --}}
                <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="width: 39%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 12px; border-top-left-radius: 18px; border-bottom-left-radius: 18px;">
                                Deskripsi
                            </th>
                            <th style="width: 17%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">
                                Qty
                            </th>
                            <th style="width: 22%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">
                                Harga
                            </th>
                            <th style="width: 22%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 12px; border-top-right-radius: 18px; border-bottom-right-radius: 18px;">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td style="padding: 15px 12px; font-size: 10px; color: #111827; text-align: center; vertical-align: middle;">
                                    {!! nl2br(e($item->description)) !!}
                                </td>
                                <td style="padding: 15px 8px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    {{ $item->qty_display }}
                                </td>
                                <td style="padding: 15px 8px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    Rp {{ number_format($item->harga, 0, ',', '.') }}
                                </td>
                                <td style="padding: 15px 12px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    Rp {{ number_format($item->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 15px; text-align: center; color: #64748B; font-size: 10px;">Tidak ada item</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                {{-- Garis Pembatas --}}
                <div style="border-top: 1px solid #C7D2FE; margin-bottom: 42px;"></div>

                {{-- Bagian Bawah: Metode Pembayaran & Ringkasan + TTD --}}
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 58%; vertical-align: top;">
                            <div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 8px;">Metode Pembayaran</div>
                            <div style="font-size: 12px; color: #111827;">
                                {{ $invoice->nama_bank ?: 'Bank Mandiri' }} : {{ $invoice->nomor_rekening ?: '1320529111818' }}
                            </div>
                            @if($invoice->atas_nama_rekening)
                                <div style="font-size: 8px; color: #1E293B; margin-top: 4px;">a/n {{ $invoice->atas_nama_rekening }}</div>
                            @endif
                            @if($invoice->terms_pembayaran)
                                <div style="font-size: 8px; color: #475569; margin-top: 10px;">
                                    {!! nl2br(e($invoice->terms_pembayaran)) !!}
                                </div>
                            @endif
                        </td>
                        <td style="width: 42%; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse;">
                                @if($invoice->discount_amount > 0)
                                    <tr>
                                        <td style="padding: 3px 10px 3px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Diskon</td>
                                        <td style="padding: 3px 0; font-size: 12px; color: #111827; text-align: right;">
                                            @if($invoice->diskon_type === 'percent')
                                                {{ rtrim(rtrim(number_format($invoice->diskon_value, 2, '.', ''), '0'), '.') }}%
                                            @else
                                                Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($invoice->jumlah_pajak > 0)
                                    <tr>
                                        <td style="padding: 3px 10px 3px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Pajak</td>
                                        <td style="padding: 3px 0; font-size: 12px; color: #111827; text-align: right;">
                                            Rp {{ number_format($invoice->jumlah_pajak, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding: 4px 10px 4px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Total</td>
                                    <td style="padding: 4px 0; font-size: 12px; color: #111827; text-align: right;">
                                        Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>

                            <div style="margin-top: 12px; text-align: right;">
                                <img src="{{ $assetBase }}/ttd.png" alt="Tanda Tangan" style="width: 115px; height: 142px; display: inline-block;">
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>
