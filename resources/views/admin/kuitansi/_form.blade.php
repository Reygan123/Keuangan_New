@php
    $isEdit = isset($kuitansi);
    $initialTipe = old('tipe_kuitansi', $isEdit ? $kuitansi->resolved_tipe : ($defaultTipe ?? 'hexa'));
    $initialDefaults = $defaultsByType[$initialTipe] ?? $defaultsByType['hexa'];

    $valDariNama = old('dari_nama', $isEdit ? ($kuitansi->dari_nama ?: $initialDefaults['dari_nama']) : $initialDefaults['dari_nama']);
    $valNoRekening = old('no_rekening', $isEdit ? ($kuitansi->no_rekening ?: $initialDefaults['no_rekening']) : $initialDefaults['no_rekening']);
    $valDariAlamat = old('dari_alamat', $isEdit ? ($kuitansi->dari_alamat ?: $initialDefaults['dari_alamat']) : $initialDefaults['dari_alamat']);
    $valTanggal = old('tanggal_pembayaran', $isEdit && $kuitansi->tanggal_pembayaran ? \Carbon\Carbon::parse($kuitansi->tanggal_pembayaran)->format('Y-m-d') : ($isEdit ? '' : now()->format('Y-m-d')));
    $valTelahTerima = old('telah_terima_dari', $isEdit ? ($kuitansi->telah_terima_dari ?: $kuitansi->payer_display_name) : '');
    $valUntuk = old('untuk_pembayaran', $isEdit ? ($kuitansi->untuk_pembayaran ?: $kuitansi->payment_purpose) : '');
    $valMetode = old('metode_pembayaran', $isEdit ? ($kuitansi->metode_pembayaran ?: 'Transfer') : 'Transfer');
    $valJumlah = old('jumlah_dibayar', $isEdit ? (float) $kuitansi->jumlah_dibayar : '');
    $valLabelTtd = old('label_penandatangan', $isEdit ? ($kuitansi->label_penandatangan ?: $initialDefaults['label_penandatangan']) : $initialDefaults['label_penandatangan']);
    $valNamaTtd = old('tanda_tangan_penerima', $isEdit ? ($kuitansi->tanda_tangan_penerima ?: $initialDefaults['tanda_tangan_penerima']) : $initialDefaults['tanda_tangan_penerima']);
    $valJabatanTtd = old('jabatan_penandatangan', $isEdit ? ($kuitansi->jabatan_penandatangan ?? $initialDefaults['jabatan_penandatangan']) : $initialDefaults['jabatan_penandatangan']);
    $valTransaksiId = old('transaksi_id', $isEdit ? $kuitansi->transaksi_id : '');
@endphp

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Left Column: Form -->
    <div class="xl:col-span-7 bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <form action="{{ $formAction }}" method="POST" id="kuitansiForm">
            @csrf
            @if($isEdit)
                @method('PUT')
            @else
                <input type="hidden" name="usaha_id" value="{{ $currentUsaha?->id }}">
            @endif

            <div class="p-6 space-y-6">
                @if(session('error'))
                    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] text-[13px] font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] text-[13px] space-y-1">
                        <p class="font-bold">Periksa kembali input berikut:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Pilihan Jenis Kuitansi -->
                <div>
                    <label class="block text-[13px] font-semibold text-[#0F172A] mb-2.5">Jenis Kuitansi <span class="text-[#E11D48]">*</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="kw-tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all {{ $initialTipe === 'hexa' ? 'border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]' : 'border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                            <input type="radio" name="tipe_kuitansi" value="hexa" class="sr-only" {{ $initialTipe === 'hexa' ? 'checked' : '' }} onchange="onTipeChange('hexa')">
                            <div class="flex items-center justify-between mb-1.5">
                                <img src="{{ asset('kuitansi/logo-hexa.png') }}" alt="Hexa" class="h-6 w-auto object-contain">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#1E28A8] border border-[#C7D2FE]">HEXA</span>
                            </div>
                            <p class="text-[13px] font-bold text-[#0F172A]">Kwitansi Hexa</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">Rekening 1300021882983 &bull; PT. Hexagon Karyatama Indonesia</p>
                        </label>

                        <label class="kw-tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all {{ $initialTipe === 'jatidiri' ? 'border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]' : 'border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                            <input type="radio" name="tipe_kuitansi" value="jatidiri" class="sr-only" {{ $initialTipe === 'jatidiri' ? 'checked' : '' }} onchange="onTipeChange('jatidiri')">
                            <div class="flex items-center justify-between mb-1.5">
                                <img src="{{ asset('kuitansi/logo-jd.png') }}" alt="Jatidiri" class="h-5 w-auto object-contain">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#1E28A8] border border-[#C7D2FE]">JATIDIRI</span>
                            </div>
                            <p class="text-[13px] font-bold text-[#0F172A]">Kwitansi Jatidiri</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">Rekening 1320529111818 &bull; Penerima Finance</p>
                        </label>
                    </div>
                </div>

                <!-- Nomor & Transaksi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Nomor Kuitansi <span class="text-[#E11D48]">*</span></label>
                        <div class="flex gap-2">
                            <input type="text" name="nomor_kuitansi" id="nomor_kuitansi" value="{{ old('nomor_kuitansi', $isEdit ? $kuitansi->nomor_kuitansi : '') }}" placeholder="KW-001/XI/2026" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white" required {{ !$currentUsaha ? 'disabled' : '' }}>
                            <button type="button" id="generateBtn" class="px-3.5 py-2.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl transition-colors border border-[#C7D2FE] flex items-center gap-1.5 whitespace-nowrap" {{ !$currentUsaha ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Generate
                            </button>
                        </div>
                        <p class="text-[11px] text-[#64748B] mt-1">Format: KW-001/XI/2026</p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Transaksi (Opsional)</label>
                        <select name="transaksi_id" id="transaksi_id" class="w-full appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white cursor-pointer" {{ !$currentUsaha ? 'disabled' : '' }}>
                            <option value="">Input Manual (Tanpa Transaksi)</option>
                            @foreach($transaksis as $trx)
                                @php
                                    $trxPayer = $trx->pelanggan?->nama ?? $trx->supplier?->nama ?? '';
                                    $trxDate = $trx->tanggal ? \Carbon\Carbon::parse($trx->tanggal)->format('Y-m-d') : '';
                                @endphp
                                <option value="{{ $trx->id }}"
                                        data-payer="{{ $trxPayer }}"
                                        data-jumlah="{{ (float) $trx->jumlah }}"
                                        data-tanggal="{{ $trxDate }}"
                                        data-keterangan="{{ $trx->keterangan }}"
                                        {{ $valTransaksiId == $trx->id ? 'selected' : '' }}>
                                    {{ $trx->keterangan ?: ($trxPayer ?: 'Transaksi #' . $trx->id) }} - Rp {{ number_format($trx->jumlah, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Informasi Pengirim (Dari) -->
                <div class="bg-[#F8FAFC] border border-[#EEF2F6] p-4 rounded-[16px] space-y-4">
                    <h3 class="text-[13px] font-bold text-[#0F172A]">Informasi Pengirim (Dari)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Perusahaan</label>
                            <input type="text" name="dari_nama" id="dari_nama" value="{{ $valDariNama }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">No Rekening</label>
                            <input type="text" name="no_rekening" id="no_rekening" value="{{ $valNoRekening }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Alamat</label>
                            <input type="text" name="dari_alamat" id="dari_alamat" value="{{ $valDariAlamat }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                    </div>
                </div>

                <!-- Rincian Pembayaran -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Tanggal Pembayaran</label>
                        <input type="date" name="tanggal_pembayaran" id="tanggal_pembayaran" value="{{ $valTanggal }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Metode Pembayaran</label>
                        <input type="text" name="metode_pembayaran" id="metode_pembayaran" value="{{ $valMetode }}" placeholder="Transfer / Tunai" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Telah Terima Dari <span class="text-[#E11D48]">*</span></label>
                        <input type="text" name="telah_terima_dari" id="telah_terima_dari" value="{{ $valTelahTerima }}" placeholder="Contoh: SMK 1 Sangkuriang Cimahi" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" required {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Jumlah Pembayaran (Rp) <span class="text-[#E11D48]">*</span></label>
                        <div class="flex">
                            <span class="px-4 py-2.5 bg-[#F1F5F9] border border-[#EEF2F6] border-r-0 text-[#64748B] text-[13px] rounded-l-xl font-medium">Rp</span>
                            <input type="number" name="jumlah_dibayar" id="jumlah_dibayar" value="{{ $valJumlah }}" min="0" step="1" placeholder="0" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-r-xl px-4 py-2.5 text-[13px]" required {{ !$currentUsaha ? 'disabled' : '' }}>
                        </div>
                        <p class="text-[11px] text-[#3B41E3] font-medium italic mt-1" id="terbilangHint">Terbilang: -</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Untuk Pembayaran <span class="text-[#E11D48]">*</span></label>
                        <textarea name="untuk_pembayaran" id="untuk_pembayaran" rows="3" placeholder="Contoh: Program Pengembangan Diri dan Character Building" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" required {{ !$currentUsaha ? 'disabled' : '' }}>{{ $valUntuk }}</textarea>
                    </div>
                </div>

                <!-- Pengesahan / Penandatangan -->
                <div class="bg-[#F8FAFC] border border-[#EEF2F6] p-4 rounded-[16px] space-y-4">
                    <h3 class="text-[13px] font-bold text-[#0F172A]">Pengesahan Penerima</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Header TTD</label>
                            <input type="text" name="label_penandatangan" id="label_penandatangan" value="{{ $valLabelTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Penandatangan</label>
                            <input type="text" name="tanda_tangan_penerima" id="tanda_tangan_penerima" value="{{ $valNamaTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Jabatan (Opsional)</label>
                            <input type="text" name="jabatan_penandatangan" id="jabatan_penandatangan" value="{{ $valJabatanTtd }}" placeholder="Finance" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-[#EEF2F6] bg-[#F8FAFC] flex justify-end gap-3">
                <a href="{{ route('admin.kuitansi.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-white hover:bg-[#F8FAFC] text-[#0F172A] font-semibold rounded-xl transition-colors text-[13px] border border-[#EEF2F6]">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold rounded-xl transition-colors text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    {{ $isEdit ? 'Update Kuitansi' : 'Simpan Kuitansi' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Right Column: Live Preview Layout (1:1 595x842) -->
    <div class="xl:col-span-5 xl:sticky xl:top-6 space-y-3">
        <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-[14px] font-bold text-[#0F172A]">Live Preview Kwitansi</h3>
                    <p class="text-[11px] text-[#64748B]">Identik dengan hasil Download PDF (A4)</p>
                </div>
                <span id="previewBadge" class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                    Kwitansi Hexa
                </span>
            </div>

            <div class="w-full overflow-hidden rounded-xl border border-[#E2E8F0] bg-[#F1F5F9] flex justify-center p-2">
                <div id="previewScaleWrapper" class="relative origin-top-left" style="width: 100%; overflow: hidden;">
                    <div id="livePreviewPaper" class="relative bg-white shadow-md origin-top-left" style="width: 595px; min-height: 842px;">
                        <img id="previewBgImg" src="{{ asset('kuitansi/bg-hexa.png') }}" alt="" class="absolute top-0 left-0 pointer-events-none select-none" style="width: 595px; height: 842px;">
                        <div id="previewContent" class="relative z-10" style="padding: 28px 31px 44px 31px; font-family: 'Sora', sans-serif; color: #111827;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const IS_EDIT_MODE = @json($isEdit);
const DEFAULTS_BY_TYPE = @json($defaultsByType);
const ASSET_URLS = {
    bgHexa: @json(asset('kuitansi/bg-hexa.png')),
    bgJd: @json(asset('kuitansi/bg-jd.png')),
    logoHexa: @json(asset('kuitansi/logo-hexa.png')),
    logoJd: @json(asset('kuitansi/logo-jd.png')),
};

let currentTipe = @json($initialTipe);
const ID_MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function nl2brHtml(str) {
    return escapeHtml(str).replace(/\n/g, '<br>');
}

function formatDateId(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const day = parts[2];
    const month = ID_MONTHS[parseInt(parts[1], 10) - 1] || '';
    return `${day} ${month} ${parts[0]}`;
}

function terbilangCore(n) {
    const baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    n = Math.floor(Math.abs(n));
    if (n < 12) return baca[n];
    if (n < 20) return (terbilangCore(n - 10) + ' Belas').trim();
    if (n < 100) return (terbilangCore(Math.floor(n / 10)) + ' Puluh ' + terbilangCore(n % 10)).trim();
    if (n < 200) return ('Seratus ' + terbilangCore(n - 100)).trim();
    if (n < 1000) return (terbilangCore(Math.floor(n / 100)) + ' Ratus ' + terbilangCore(n % 100)).trim();
    if (n < 2000) return ('Seribu ' + terbilangCore(n - 1000)).trim();
    if (n < 1000000) return (terbilangCore(Math.floor(n / 1000)) + ' Ribu ' + terbilangCore(n % 1000)).trim();
    if (n < 1000000000) return (terbilangCore(Math.floor(n / 1000000)) + ' Juta ' + terbilangCore(n % 1000000)).trim();
    if (n < 1000000000000) return (terbilangCore(Math.floor(n / 1000000000)) + ' Miliar ' + terbilangCore(n % 1000000000)).trim();
    return (terbilangCore(Math.floor(n / 1000000000000)) + ' Triliun ' + terbilangCore(n % 1000000000000)).trim();
}

function getTerbilangRupiah(amount) {
    const val = Math.round(Number(amount) || 0);
    if (val <= 0) return 'Nol Rupiah';
    return terbilangCore(val).replace(/\s+/g, ' ').trim() + ' Rupiah';
}

function isKnownDefault(field, val) {
    const trimmed = (val ?? '').trim();
    if (trimmed === '') return true;
    return Object.values(DEFAULTS_BY_TYPE).some(def => (def[field] ?? '').trim() === trimmed);
}

function onTipeChange(tipe) {
    currentTipe = tipe;
    document.querySelectorAll('.kw-tipe-card').forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        if (radio && radio.value === tipe) {
            card.className = 'kw-tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]';
        } else {
            card.className = 'kw-tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]';
        }
    });

    const def = DEFAULTS_BY_TYPE[tipe] || DEFAULTS_BY_TYPE.hexa;
    ['dari_nama', 'no_rekening', 'dari_alamat', 'label_penandatangan', 'tanda_tangan_penerima', 'jabatan_penandatangan'].forEach(field => {
        const el = document.getElementById(field);
        if (!el) return;
        if (!IS_EDIT_MODE && isKnownDefault(field, el.value)) {
            el.value = def[field] ?? '';
        } else if (IS_EDIT_MODE && isKnownDefault(field, el.value)) {
            el.value = def[field] ?? '';
        }
    });

    renderLivePreview();
}

function renderLivePreview() {
    const isJd = currentTipe === 'jatidiri';
    document.getElementById('previewBadge').textContent = isJd ? 'Kwitansi Jatidiri' : 'Kwitansi Hexa';
    document.getElementById('previewBgImg').src = isJd ? ASSET_URLS.bgJd : ASSET_URLS.bgHexa;

    const nomor = document.getElementById('nomor_kuitansi')?.value || 'KW-001/XI/2026';
    const dariNama = document.getElementById('dari_nama')?.value || 'Hexagon Karyatama Indonesia';
    const noRek = document.getElementById('no_rekening')?.value || (isJd ? '1320529111818' : '1300021882983');
    const dariAlamat = document.getElementById('dari_alamat')?.value || 'Jl. Abdul Halim No.128, Cimahi Tengah, Kota Cimahi 40522';
    const tanggal = formatDateId(document.getElementById('tanggal_pembayaran')?.value || '');
    const terimaDari = document.getElementById('telah_terima_dari')?.value || '-';
    const jumlah = parseFloat(document.getElementById('jumlah_dibayar')?.value) || 0;
    const jumlahFormatted = 'Rp ' + Math.round(jumlah).toLocaleString('id-ID');
    const terbilang = getTerbilangRupiah(jumlah);
    const untukPembayaran = document.getElementById('untuk_pembayaran')?.value || '-';
    const labelTtd = document.getElementById('label_penandatangan')?.value || (isJd ? 'Penerima' : 'PT. Hexagon Karyatama Indonesia');
    const namaTtd = document.getElementById('tanda_tangan_penerima')?.value || (isJd ? 'Irma Ropiah' : 'Maulis Taufik kosasih');
    const jabatanTtd = document.getElementById('jabatan_penandatangan')?.value || '';

    document.getElementById('terbilangHint').textContent = 'Terbilang: ' + terbilang;

    const logoHtml = isJd
        ? `<img src="${ASSET_URLS.logoJd}" style="width: 119px; height: 32px; display: block;">`
        : `<img src="${ASSET_URLS.logoHexa}" style="width: 77px; height: 72px; display: block;">`;

    const rowPad = isJd ? '12px 0' : '10px 0';
    const terbilangStr = isJd ? terbilang : terbilang.toLowerCase();

    const sigBlock = isJd
        ? `
            <td style="width: 32%; vertical-align: top; text-align: center; padding-top: 22px;">
                <div style="font-size: 10px; color: #111827;">${escapeHtml(labelTtd)}</div>
                <div style="height: 66px;"></div>
                <table style="width: 112px; margin: 0 auto; border-collapse: collapse;">
                    <tr>
                        <td style="text-align: left; font-size: 10px; color: #111827;">[</td>
                        <td style="text-align: right; font-size: 10px; color: #111827;">]</td>
                    </tr>
                </table>
                <div style="font-size: 10px; font-weight: 700; color: #111827; margin-top: 4px;">${escapeHtml(namaTtd)}</div>
                ${jabatanTtd ? `<div style="font-size: 10px; font-weight: 700; color: #111827;">${escapeHtml(jabatanTtd)}</div>` : ''}
            </td>
        `
        : `
            <td style="width: 45%; vertical-align: top; text-align: center; padding-top: 6px;">
                <div style="font-size: 10px; color: #111827;">${escapeHtml(labelTtd)}</div>
                <div style="height: 62px;"></div>
                <div style="font-size: 10px; color: #111827;">[.................................]</div>
                <div style="font-size: 9px; color: #111827; margin-top: 4px;">${escapeHtml(namaTtd)}</div>
                ${jabatanTtd ? `<div style="font-size: 9px; color: #111827;">${escapeHtml(jabatanTtd)}</div>` : ''}
            </td>
        `;

    document.getElementById('previewContent').innerHTML = `
        <div style="width: 533px; line-height: 1.38;">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: ${isJd ? '22px' : '18px'};">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding-top: ${isJd ? '6px' : '2px'};">${logoHtml}</td>
                    <td style="width: 50%; text-align: right; vertical-align: top;">
                        <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Kwitansi</div>
                        <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Nomor: ${escapeHtml(nomor)}</div>
                    </td>
                </tr>
            </table>
            <div style="margin-bottom: ${isJd ? '18px' : '16px'};">
                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">Dari</div>
                <div style="font-size: 12px; line-height: 1.5; color: #111827;">
                    <div>${escapeHtml(dariNama)}</div>
                    <div>No Rekening : ${escapeHtml(noRek)}</div>
                    <div>${escapeHtml(dariAlamat)}</div>
                </div>
            </div>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 174px; padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: top;">Tanggal</td>
                    <td style="padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: top;">: ${escapeHtml(tanggal)}</td>
                </tr>
                <tr>
                    <td style="width: 174px; padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: top;">Telah Terima Dari</td>
                    <td style="padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: top;">: ${escapeHtml(terimaDari)}</td>
                </tr>
                <tr>
                    <td style="width: 174px; padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: top;">Jumlah Pembayaran</td>
                    <td style="padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; font-weight: 700; vertical-align: top;">: ${escapeHtml(jumlahFormatted)}</td>
                </tr>
                <tr>
                    <td style="width: 174px; padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; vertical-align: middle;">Terbilang</td>
                    <td style="padding: ${rowPad}; border-top: 1px solid #C7D2FE; font-size: 12px; font-weight: 700; font-style: italic; vertical-align: top; line-height: 1.45;">: ${escapeHtml(terbilangStr)}</td>
                </tr>
                <tr>
                    <td style="width: 174px; padding: ${rowPad}; border-top: 1px solid #C7D2FE; border-bottom: 1px solid #C7D2FE; font-size: 12px; vertical-align: middle;">Untuk Pembayaran</td>
                    <td style="padding: ${rowPad}; border-top: 1px solid #C7D2FE; border-bottom: 1px solid #C7D2FE; font-size: 12px; vertical-align: top; line-height: 1.45;">: ${nl2brHtml(untukPembayaran)}</td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-top: ${isJd ? '16px' : '14px'};">
                <tr>
                    <td style="width: ${isJd ? '68%' : '55%'}; vertical-align: top; font-size: 10px; color: #111827;">
                        Terima Kasih Atas Pembayaran Anda.
                    </td>
                    ${sigBlock}
                </tr>
            </table>
        </div>
    `;
    fitPreviewPaper();
}

function fitPreviewPaper() {
    const wrapper = document.getElementById('previewScaleWrapper');
    const paper = document.getElementById('livePreviewPaper');
    if (!wrapper || !paper) return;
    const w = wrapper.clientWidth;
    if (w <= 0) return;
    const scale = Math.min(1, w / 595);
    paper.style.transform = `scale(${scale})`;
    wrapper.style.height = (paper.offsetHeight * scale) + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('kuitansiForm');
    if (form) {
        form.addEventListener('input', renderLivePreview);
        form.addEventListener('change', renderLivePreview);
    }

    const trxSelect = document.getElementById('transaksi_id');
    if (trxSelect) {
        trxSelect.addEventListener('change', function() {
            if (!this.value) return;
            const opt = this.options[this.selectedIndex];
            if (opt.dataset.payer && !document.getElementById('telah_terima_dari').value) {
                document.getElementById('telah_terima_dari').value = opt.dataset.payer;
            }
            if (opt.dataset.jumlah && !document.getElementById('jumlah_dibayar').value) {
                document.getElementById('jumlah_dibayar').value = Math.round(parseFloat(opt.dataset.jumlah) || 0);
            }
            if (opt.dataset.tanggal && !document.getElementById('tanggal_pembayaran').value) {
                document.getElementById('tanggal_pembayaran').value = opt.dataset.tanggal;
            }
            if (opt.dataset.keterangan && !document.getElementById('untuk_pembayaran').value) {
                document.getElementById('untuk_pembayaran').value = opt.dataset.keterangan;
            }
            renderLivePreview();
        });
    }

    const generateBtn = document.getElementById('generateBtn');
    if (generateBtn) {
        generateBtn.addEventListener('click', function() {
            const tgl = document.getElementById('tanggal_pembayaran')?.value || '';
            const url = `{{ route('admin.kuitansi.generate-nomor') }}?tanggal_pembayaran=${encodeURIComponent(tgl)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.nomor_kuitansi) {
                        document.getElementById('nomor_kuitansi').value = data.nomor_kuitansi;
                        renderLivePreview();
                    }
                })
                .catch(err => console.error('Generate nomor kuitansi error:', err));
        });
    }

    window.addEventListener('resize', fitPreviewPaper);
    onTipeChange(currentTipe);
});
</script>
