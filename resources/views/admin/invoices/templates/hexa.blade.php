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
            <td style="height: 495px; vertical-align: top; padding: 0;">
                {{-- Header --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding-top: 2px;">
                            <img src="{{ $assetBase }}/logo-hexa.png" alt="Hexagon Inc." style="width: 77px; height: 72px; display: block;">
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
                    <div style="font-size: 12px; line-height: 1.42; color: #111827;">
                        <div>Nama : {{ $invoice->sender_name }}</div>
                        @if($invoice->nama_bank)
                            <div>Nama Bank : {{ $invoice->nama_bank }}</div>
                        @endif
                        @if($invoice->nomor_rekening)
                            <div>Nomor Rekening : {{ $invoice->nomor_rekening }}</div>
                        @endif
                    </div>
                    @if($invoice->sender_address)
                        <div style="font-size: 10px; line-height: 1.35; color: #1E293B; margin-top: 6px;">
                            {!! nl2br(e($invoice->sender_address)) !!}
                        </div>
                    @endif
                </div>

                {{-- Ke & Jatuh Tempo --}}
                <div style="margin-bottom: 14px;">
                    <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">Ke</div>
                    <div style="font-size: 12px; color: #111827;">{{ $invoice->client_display_name }}</div>
                    <div style="font-size: 12px; color: #111827; margin-top: 10px;">Tanggal Jatuh Tempo : {{ $dueDate }}</div>
                </div>

                {{-- Tabel Item (2 Kolom: Deskripsi | Total) --}}
                <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="width: 58%; background-color: #2932F8; color: #FFFFFF; font-size: 14px; font-weight: 700; text-align: center; padding: 8px 16px; border-top-left-radius: 18px; border-bottom-left-radius: 18px;">
                                Deskripsi
                            </th>
                            <th style="width: 42%; background-color: #2932F8; color: #FFFFFF; font-size: 14px; font-weight: 700; text-align: center; padding: 8px 16px; border-top-right-radius: 18px; border-bottom-right-radius: 18px;">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td style="padding: 16px 14px 16px 52px; font-size: 12px; color: #111827; vertical-align: top; line-height: 1.4;">
                                    {!! nl2br(e($item->description)) !!}
                                </td>
                                <td style="padding: 16px 16px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">
                                    Rp {{ number_format($item->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="padding: 16px; text-align: center; color: #64748B; font-size: 12px;">Tidak ada item</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                {{-- Garis Pembatas & Ringkasan --}}
                <div style="border-top: 1px solid #C7D2FE; padding-top: 12px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 66%; vertical-align: top; font-size: 10px; color: #475569; padding-right: 16px;">
                                @if($invoice->terms_pembayaran)
                                    <div style="font-weight: 700; color: #1E293B; margin-bottom: 2px;">Terms Pembayaran:</div>
                                    <div>{!! nl2br(e($invoice->terms_pembayaran)) !!}</div>
                                @endif
                            </td>
                            <td style="width: 34%; vertical-align: top;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="padding: 4px 10px 4px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Sub Total</td>
                                        <td style="padding: 4px 0; font-size: 12px; color: #111827; text-align: right;">Rp {{ number_format($invoice->computed_subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                    @if($invoice->discount_amount > 0)
                                        <tr>
                                            <td style="padding: 4px 10px 4px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">
                                                Diskon{{ $invoice->diskon_type === 'percent' ? ' (' . rtrim(rtrim(number_format($invoice->diskon_value, 2, '.', ''), '0'), '.') . '%)' : '' }}
                                            </td>
                                            <td style="padding: 4px 0; font-size: 12px; color: #111827; text-align: right;">- Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</td>
                                        </tr>
                                    @endif
                                    @if($invoice->jumlah_pajak > 0)
                                        <tr>
                                            <td style="padding: 4px 10px 4px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Pajak</td>
                                            <td style="padding: 4px 0; font-size: 12px; color: #111827; text-align: right;">Rp {{ number_format($invoice->jumlah_pajak, 0, ',', '.') }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td style="padding: 6px 10px 4px 0; font-size: 12px; font-weight: 700; color: #0F172A; text-align: left;">Total</td>
                                        <td style="padding: 6px 0 4px 0; font-size: 12px; color: #111827; text-align: right;">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- Tanda Tangan --}}
                <div style="margin-top: 22px; text-align: right;">
                    <img src="{{ $assetBase }}/ttd.png" alt="Tanda Tangan" style="width: 115px; height: 142px; display: inline-block;">
                </div>
            </td>
        </tr>
    </table>
</div>
