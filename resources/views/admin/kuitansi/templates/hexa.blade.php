@php
    $assetBase = ($isWebPreview ?? false) ? asset('kuitansi') : public_path('kuitansi');
    $tanggalFormatted = $kuitansi->tanggal_pembayaran
        ? \Carbon\Carbon::parse($kuitansi->tanggal_pembayaran)->locale('id')->translatedFormat('d F Y')
        : '';
    $terbilangDisplay = $terbilang ?? $kuitansi->terbilang_text;
    $labelPenandatangan = $kuitansi->label_penandatangan ?: 'PT. Hexagon Karyatama Indonesia';
    $namaPenandatangan = $kuitansi->tanda_tangan_penerima ?: 'Maulis Taufik kosasih';
@endphp

<div class="kw-sheet-inner" style="font-family: 'Sora', sans-serif; color: #111827; width: 533px; line-height: 1.38;">
    {{-- Header --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-top: 2px;">
                <img src="{{ $assetBase }}/logo-hexa.png" alt="Hexagon Inc." style="width: 77px; height: 72px; display: block;">
            </td>
            <td style="width: 50%; text-align: right; vertical-align: top;">
                <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Kwitansi</div>
                <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Nomor: {{ $kuitansi->nomor_kuitansi }}</div>
            </td>
        </tr>
    </table>

    {{-- Dari --}}
    <div style="margin-bottom: 16px;">
        <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">Dari</div>
        <div style="font-size: 12px; line-height: 1.5; color: #111827;">
            <div>{{ $kuitansi->sender_name }}</div>
            <div>No Rekening : {{ $kuitansi->sender_rekening }}</div>
            <div>{{ $kuitansi->sender_address }}</div>
        </div>
    </div>

    {{-- Tabel 5 Baris Kwitansi --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 174px; padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top;">Tanggal</td>
            <td style="padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top;">: {{ $tanggalFormatted }}</td>
        </tr>
        <tr>
            <td style="width: 174px; padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top;">Telah Terima Dari</td>
            <td style="padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top;">: {{ $kuitansi->payer_display_name }}</td>
        </tr>
        <tr>
            <td style="width: 174px; padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top;">Jumlah Pembayaran</td>
            <td style="padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; font-weight: 700; color: #111827; vertical-align: top;">: Rp {{ number_format((float) $kuitansi->jumlah_dibayar, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="width: 174px; padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: middle;">Terbilang</td>
            <td style="padding: 10px 0; border-top: 1px solid #C7D2FE; font-size: 12px; font-weight: 700; font-style: italic; color: #111827; vertical-align: top; line-height: 1.4;">: {{ strtolower($terbilangDisplay) }}</td>
        </tr>
        <tr>
            <td style="width: 174px; padding: 10px 0; border-top: 1px solid #C7D2FE; border-bottom: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: middle;">Untuk Pembayaran</td>
            <td style="padding: 10px 0; border-top: 1px solid #C7D2FE; border-bottom: 1px solid #C7D2FE; font-size: 12px; color: #111827; vertical-align: top; line-height: 1.4;">: {!! nl2br(e($kuitansi->payment_purpose)) !!}</td>
        </tr>
    </table>

    {{-- Ucapan & Tanda Tangan --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
        <tr>
            <td style="width: 55%; vertical-align: top; font-size: 10px; color: #111827;">
                Terima Kasih Atas Pembayaran Anda.
            </td>
            <td style="width: 45%; vertical-align: top; text-align: center; padding-top: 6px;">
                <div style="font-size: 10px; color: #111827;">{{ $labelPenandatangan }}</div>
                <div style="height: 62px;"></div>
                <div style="font-size: 10px; color: #111827;">[.................................]</div>
                <div style="font-size: 9px; color: #111827; margin-top: 4px;">{{ $namaPenandatangan }}</div>
                @if($kuitansi->jabatan_penandatangan)
                    <div style="font-size: 9px; color: #111827;">{{ $kuitansi->jabatan_penandatangan }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
