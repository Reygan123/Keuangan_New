@php
    $assetBase = ($isWebPreview ?? false) ? asset('invoice') : public_path('invoice');
    $items = $invoice->line_items;
    $dueDate = $invoice->tanggal_jatuh_tempo
        ? \Carbon\Carbon::parse($invoice->tanggal_jatuh_tempo)->locale('id')->translatedFormat('d F Y')
        : '-';
@endphp

<div class="inv-sheet-inner" style="font-family: 'Sora', sans-serif; color: #111827; width: 533px; line-height: 1.38;">
    <table style="width: 533px; border-collapse: collapse;">
        <tr>
            <td style="height: 595px; vertical-align: top; padding: 0;">
                {{-- Header --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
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
                <div style="margin-bottom: 12px;">
                    <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 5px;">Dari</div>
                    <div style="font-size: 12px; color: #111827;">{{ $invoice->sender_name }}</div>
                    @if($invoice->sender_address)
                        <div style="font-size: 10px; line-height: 1.35; color: #1E293B; margin-top: 6px;">
                            {!! nl2br(e($invoice->sender_address)) !!}
                        </div>
                    @endif
                </div>

                {{-- To & Tenggat --}}
                <div style="margin-bottom: 14px;">
                    <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">To</div>
                    <div style="font-size: 12px; color: #111827; margin-bottom: 3px;">{{ $invoice->client_display_name }}</div>
                    <div style="font-size: 8px; color: #1E293B;">Tenggat : {{ $dueDate }}</div>
                </div>

                {{-- Tabel Item (5 Kolom: No | Deskripsi | Tanggal | Qty | Harga) --}}
                <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="width: 11%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px; border-top-left-radius: 18px; border-bottom-left-radius: 18px;">
                                No
                            </th>
                            <th style="width: 39%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">
                                Deskripsi
                            </th>
                            <th style="width: 18%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px;">
                                Tanggal
                            </th>
                            <th style="width: 10%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px;">
                                Qty
                            </th>
                            <th style="width: 22%; background-color: #2932F8; color: #FFFFFF; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 10px; border-top-right-radius: 18px; border-bottom-right-radius: 18px;">
                                Harga
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $index => $item)
                            <tr>
                                <td style="padding: 6px 6px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    {{ $index + 1 }}
                                </td>
                                <td style="padding: 6px 8px; font-size: 10px; color: #111827; text-align: left; vertical-align: middle; line-height: 1.3;">
                                    {!! nl2br(e($item->description)) !!}
                                </td>
                                <td style="padding: 6px 6px; font-size: 10px; color: #111827; text-align: center; vertical-align: middle;">
                                    {{ $item->tanggal_item ? \Carbon\Carbon::parse($item->tanggal_item)->locale('id')->translatedFormat('d F') : '-' }}
                                </td>
                                <td style="padding: 6px 6px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    {{ $item->qty_display }}
                                </td>
                                <td style="padding: 6px 10px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    Rp {{ number_format($item->harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 16px; text-align: center; color: #64748B; font-size: 10px;">Tidak ada item</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                {{-- Garis Pembatas & Baris Total --}}
                <div style="border-top: 1px solid #C7D2FE; padding-top: 10px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 47%; vertical-align: middle; padding-left: 52px;">
                                @if($invoice->include_tax_note || $invoice->catatan_pajak)
                                    <span style="font-size: 8px; color: #1E293B;">{{ $invoice->catatan_pajak ?: '*Total Sudah Termasuk Pajak' }}</span>
                                @endif
                            </td>
                            <td style="width: 22%; vertical-align: middle; font-size: 12px; font-weight: 700; color: #0F172A;">
                                @if($invoice->discount_amount > 0)
                                    <div style="margin-bottom: 4px;">Diskon</div>
                                @endif
                                @if($invoice->jumlah_pajak > 0)
                                    <div style="margin-bottom: 4px;">Pajak</div>
                                @endif
                                <div>Total</div>
                            </td>
                            <td style="width: 31%; vertical-align: middle; text-align: center; font-size: 12px; color: #111827;">
                                @if($invoice->discount_amount > 0)
                                    <div style="margin-bottom: 4px;">- Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</div>
                                @endif
                                @if($invoice->jumlah_pajak > 0)
                                    <div style="margin-bottom: 4px;">Rp {{ number_format($invoice->jumlah_pajak, 0, ',', '.') }}</div>
                                @endif
                                <div>Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</div>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- NPWP, Metode Pembayaran & Penandatangan --}}
                <div style="margin-top: 16px;">
                    @if($invoice->npwp)
                        <div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">
                            No NPWP: {{ $invoice->npwp }}
                        </div>
                    @endif

                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 68%; vertical-align: top;">
                                <div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 5px;">Metode Pembayaran</div>
                                <div style="font-size: 12px; color: #111827;">
                                    {{ $invoice->nama_bank ?: 'Bank Mandiri' }} : {{ $invoice->nomor_rekening ?: '1320529111818' }}
                                </div>
                                @if($invoice->atas_nama_rekening)
                                    <div style="font-size: 8px; color: #1E293B; margin-top: 3px;">a/n {{ $invoice->atas_nama_rekening }}</div>
                                @endif
                                @if($invoice->terms_pembayaran)
                                    <div style="font-size: 8px; color: #475569; margin-top: 6px;">
                                        {!! nl2br(e($invoice->terms_pembayaran)) !!}
                                    </div>
                                @endif
                            </td>
                            <td style="width: 32%; vertical-align: bottom; text-align: right; padding-top: 14px;">
                                <div style="font-size: 10px; font-weight: 700; color: #0F172A;">
                                    {{ $invoice->nama_penandatangan ?: 'Irma Ropiah' }}
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
</div>
