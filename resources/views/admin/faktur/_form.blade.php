@php
    $isEdit = isset($faktur);
    $d = $defaults ?? \App\Models\Faktur::defaults();

    $valNomor = old('nomor_faktur', $isEdit ? $faktur->nomor_faktur : '');
    $valTanggalFaktur = old('tanggal_faktur', $isEdit && $faktur->tanggal_faktur ? \Carbon\Carbon::parse($faktur->tanggal_faktur)->format('Y-m-d') : ($isEdit ? '' : now()->format('Y-m-d')));
    $valTransaksiId = old('transaksi_id', $isEdit ? $faktur->transaksi_id : '');
    $valKepadaNama = old('kepada_nama', $isEdit ? $faktur->kepada_nama : '');
    $valKepadaLokasi = old('kepada_lokasi', $isEdit ? ($faktur->kepada_lokasi ?? $d['kepada_lokasi']) : $d['kepada_lokasi']);

    $valPpnType = old('ppn_type', $isEdit ? ($faktur->ppn_type ?: 'percent') : ($d['ppn_type'] ?? 'percent'));
    $valPpnValue = old('ppn_value', $isEdit ? (float) $faktur->ppn_value : ($d['ppn_value'] ?? 11));

    $valTempatTtd = old('tempat_ttd', $isEdit ? ($faktur->tempat_ttd ?: $d['tempat_ttd']) : $d['tempat_ttd']);
    $valTanggalTtd = old('tanggal_ttd', $isEdit && $faktur->tanggal_ttd ? \Carbon\Carbon::parse($faktur->tanggal_ttd)->format('Y-m-d') : '');
    $valPerusahaanTtd = old('nama_perusahaan_ttd', $isEdit ? ($faktur->nama_perusahaan_ttd ?: $d['nama_perusahaan_ttd']) : $d['nama_perusahaan_ttd']);
    $valNamaTtd = old('nama_penandatangan', $isEdit ? ($faktur->nama_penandatangan ?: $d['nama_penandatangan']) : $d['nama_penandatangan']);
    $valJabatanTtd = old('jabatan_penandatangan', $isEdit ? ($faktur->jabatan_penandatangan ?: $d['jabatan_penandatangan']) : $d['jabatan_penandatangan']);
    $valUseTtdImage = old('use_ttd_image', $isEdit ? ($faktur->use_ttd_image ? '1' : '0') : (($d['use_ttd_image'] ?? true) ? '1' : '0'));
    $valCatatan = old('catatan', $isEdit ? $faktur->catatan : '');

    $initialItems = old('items');
    if (!is_array($initialItems) || count($initialItems) === 0) {
        if ($isEdit && $faktur->items->count() > 0) {
            $initialItems = $faktur->items->map(function ($it) {
                return [
                    'nama_barang' => $it->nama_barang,
                    'rincian' => $it->rincian,
                    'qty' => (float) $it->qty == (int) $it->qty ? (int) $it->qty : (float) $it->qty,
                    'satuan' => $it->satuan,
                    'harga_satuan' => (float) $it->harga_satuan,
                ];
            })->toArray();
        } else {
            $initialItems = [[
                'nama_barang' => '',
                'rincian' => '',
                'qty' => 1,
                'satuan' => 'Paket',
                'harga_satuan' => '',
            ]];
        }
    }
@endphp

<style>
    @font-face {
        font-family: 'Sora';
        src: url('{{ asset('fonts/Sora-Regular.ttf') }}') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    @font-face {
        font-family: 'Sora';
        src: url('{{ asset('fonts/Sora-Bold.ttf') }}') format('truetype');
        font-weight: 700;
        font-style: normal;
    }
</style>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Left Column: Form -->
    <div class="xl:col-span-7 bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <form action="{{ $formAction }}" method="POST" id="fakturForm">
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

                <!-- Nomor, Tanggal & Transaksi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Nomor Faktur <span class="text-[#E11D48]">*</span></label>
                        <div class="flex gap-2">
                            <input type="text" name="nomor_faktur" id="nomor_faktur" value="{{ $valNomor }}" placeholder="001/Faktur/HXGN/XI/2026" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white" required {{ !$currentUsaha ? 'disabled' : '' }}>
                            <button type="button" id="generateBtn" class="px-3.5 py-2.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl transition-colors border border-[#C7D2FE] flex items-center gap-1.5 whitespace-nowrap" {{ !$currentUsaha ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Generate
                            </button>
                        </div>
                        <p class="text-[11px] text-[#64748B] mt-1">Format: 001/Faktur/HXGN/XI/2026</p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Tanggal Faktur</label>
                        <input type="date" name="tanggal_faktur" id="tanggal_faktur" value="{{ $valTanggalFaktur }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>
                </div>

                <!-- Transaksi Opsional -->
                <div>
                    <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Referensi Transaksi (Opsional)</label>
                    <select name="transaksi_id" id="transaksi_id" class="w-full appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white cursor-pointer" {{ !$currentUsaha ? 'disabled' : '' }}>
                        <option value="">Input Manual (Tanpa Transaksi)</option>
                        @foreach($transaksis as $trx)
                            @php
                                $trxPayer = $trx->pelanggan?->nama ?? $trx->supplier?->nama ?? '';
                                $trxDate = $trx->tanggal ? \Carbon\Carbon::parse($trx->tanggal)->format('Y-m-d') : '';
                                $trxItems = $trx->detailProduks->map(function ($dp) {
                                    return [
                                        'nama_barang' => $dp->product?->nama ?? ($dp->keterangan ?? 'Item'),
                                        'qty' => (float) ($dp->qty ?? 1),
                                        'satuan' => 'Unit',
                                        'harga_satuan' => (float) ($dp->harga ?? $dp->subtotal ?? 0),
                                    ];
                                })->values()->toArray();
                            @endphp
                            <option value="{{ $trx->id }}"
                                data-payer="{{ $trxPayer }}"
                                data-tanggal="{{ $trxDate }}"
                                data-jumlah="{{ $trx->jumlah }}"
                                data-keterangan="{{ $trx->keterangan }}"
                                data-items='@json($trxItems)'
                                {{ (string) $valTransaksiId === (string) $trx->id ? 'selected' : '' }}>
                                {{ $trx->kode_transaksi }} - {{ $trxPayer ?: ($trx->keterangan ?: 'Tanpa Nama') }} (Rp {{ number_format($trx->jumlah, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Kepada Yth -->
                <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-4">
                    <p class="text-[12px] font-bold uppercase tracking-wider text-[#64748B]">Kepada Yth</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Instansi / Penerima <span class="text-[#E11D48]">*</span></label>
                            <input type="text" name="kepada_nama" id="kepada_nama" value="{{ $valKepadaNama }}" placeholder="Contoh: KADISINFOLAHTAD" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Lokasi ("di ...")</label>
                            <input type="text" name="kepada_lokasi" id="kepada_lokasi" value="{{ $valKepadaLokasi }}" placeholder="Jakarta" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>
                </div>

                <!-- Daftar Barang / Jasa -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <label class="block text-[13px] font-semibold text-[#0F172A]">Daftar Barang / Jasa <span class="text-[#E11D48]">*</span></label>
                            <p class="text-[11px] text-[#64748B]">Setiap baris di kolom rincian otomatis diberi penomoran a., b., c...</p>
                        </div>
                        <button type="button" id="addItemBtn" class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl border border-[#C7D2FE] transition-colors flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Tambah Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="space-y-3">
                        @foreach($initialItems as $idx => $item)
                            <div class="fk-item-row p-4 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-3" data-index="{{ $idx }}">
                                <div class="flex items-center justify-between">
                                    <span class="fk-item-title text-[12px] font-bold text-[#3B41E3]">Item #{{ $idx + 1 }}</span>
                                    <button type="button" onclick="removeItemRow(this)" class="fk-remove-btn text-[11px] font-semibold text-[#E11D48] hover:underline">
                                        Hapus
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Barang / Paket <span class="text-[#E11D48]">*</span></label>
                                    <input type="text" name="items[{{ $idx }}][nama_barang]" value="{{ $item['nama_barang'] ?? '' }}" placeholder="Contoh: Pemeliharaan Jaringan Komputer LAN dan Intranet..." class="fk-in-nama w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                                </div>

                                <div class="grid grid-cols-12 gap-3">
                                    <div class="col-span-3">
                                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Banyaknya <span class="text-[#E11D48]">*</span></label>
                                        <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?? 1 }}" class="fk-in-qty w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                                    </div>
                                    <div class="col-span-3">
                                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Satuan</label>
                                        <input type="text" name="items[{{ $idx }}][satuan]" value="{{ $item['satuan'] ?? 'Paket' }}" placeholder="Paket" class="fk-in-satuan w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                                    </div>
                                    <div class="col-span-6">
                                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Harga Satuan (Rp) <span class="text-[#E11D48]">*</span></label>
                                        <input type="number" step="1" min="0" name="items[{{ $idx }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}" placeholder="0" class="fk-in-harga w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Rincian Sub-Item (Opsional, 1 baris = 1 poin)</label>
                                    <textarea name="items[{{ $idx }}][rincian]" rows="3" placeholder="1 baris = 1 poin rincian (otomatis menjadi a., b., c...)" class="fk-in-rincian w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[12.5px] focus:outline-none focus:border-[#C7D2FE]">{{ $item['rincian'] ?? '' }}</textarea>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- PPN & Ringkasan -->
                <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-4">
                    <p class="text-[12px] font-bold uppercase tracking-wider text-[#64748B]">Perhitungan PPN &amp; Total</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Jenis PPN</label>
                            <select name="ppn_type" id="ppn_type" class="w-full appearance-none bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE] cursor-pointer">
                                <option value="percent" {{ $valPpnType === 'percent' ? 'selected' : '' }}>Persentase (%)</option>
                                <option value="nominal" {{ $valPpnType === 'nominal' ? 'selected' : '' }}>Nominal Manual (Rp)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1" id="ppnValueLabel">Nilai PPN (%)</label>
                            <input type="number" step="0.01" min="0" name="ppn_value" id="ppn_value" value="{{ $valPpnValue }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-[#E2E8F0]">
                        <div class="bg-white rounded-xl p-3 border border-[#EEF2F6]">
                            <div class="text-[11px] text-[#64748B]">Sub Total</div>
                            <div id="summarySubTotal" class="text-[13px] font-bold text-[#0F172A] mt-0.5">Rp 0</div>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-[#EEF2F6]">
                            <div class="text-[11px] text-[#64748B]">Total PPN</div>
                            <div id="summaryPpn" class="text-[13px] font-bold text-[#0F172A] mt-0.5">Rp 0</div>
                        </div>
                        <div class="bg-[#EEF2FF] rounded-xl p-3 border border-[#C7D2FE]">
                            <div class="text-[11px] text-[#3B41E3] font-semibold">Sub Total + Total PPN</div>
                            <div id="summaryGrandTotal" class="text-[13px] font-bold text-[#1D279B] mt-0.5">Rp 0</div>
                        </div>
                    </div>
                    <p id="terbilangHint" class="text-[11px] text-[#475569] italic"></p>
                </div>

                <!-- Tanda Tangan & Catatan -->
                <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-4">
                    <p class="text-[12px] font-bold uppercase tracking-wider text-[#64748B]">Penandatanganan &amp; Catatan</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Tempat TTD</label>
                            <input type="text" name="tempat_ttd" id="tempat_ttd" value="{{ $valTempatTtd }}" placeholder="Jakarta" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Tanggal TTD (Kosongkan untuk titik-titik)</label>
                            <input type="date" name="tanggal_ttd" id="tanggal_ttd" value="{{ $valTanggalTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Perusahaan</label>
                            <input type="text" name="nama_perusahaan_ttd" id="nama_perusahaan_ttd" value="{{ $valPerusahaanTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Penandatangan</label>
                            <input type="text" name="nama_penandatangan" id="nama_penandatangan" value="{{ $valNamaTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Jabatan</label>
                            <input type="text" name="jabatan_penandatangan" id="jabatan_penandatangan" value="{{ $valJabatanTtd }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="use_ttd_image" id="use_ttd_image" value="1" class="w-4 h-4 rounded border-[#CBD5E1] text-[#3B41E3] focus:ring-[#3B41E3]" {{ $valUseTtdImage == '1' ? 'checked' : '' }}>
                            <span class="text-[12.5px] font-semibold text-[#0F172A]">Sertakan gambar tanda tangan &amp; stempel (`ttd.png`)</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Catatan (Opsional)</label>
                        <textarea name="catatan" id="catatan" rows="2" placeholder="Catatan tambahan (jika diperlukan)" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">{{ $valCatatan }}</textarea>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-[#F8FAFC] border-t border-[#EEF2F6] flex justify-end gap-3">
                <a href="{{ route('admin.faktur.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-white border border-[#E2E8F0] hover:bg-[#F1F5F9] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl transition-colors shadow-sm" {{ !$currentUsaha ? 'disabled' : '' }}>
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Faktur' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Right Column: Live 1:1 595x842 Preview -->
    <div class="xl:col-span-5 xl:sticky xl:top-6 space-y-3">
        <div class="flex items-center justify-between px-1">
            <div>
                <h2 class="text-[14px] font-bold text-[#0F172A]">Live Preview Faktur</h2>
                <p class="text-[11px] text-[#64748B]">Tampilan 1:1 sesuai hasil PDF</p>
            </div>
            <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                HEXAGON
            </span>
        </div>

        <div id="previewScaleWrapper" class="w-full overflow-hidden rounded-[16px] border border-[#E2E8F0] shadow-[0_10px_30px_rgba(15,23,42,0.08)] bg-white">
            <div id="livePreviewPaper" class="relative bg-white origin-top-left" style="width: 595px; min-height: 842px; font-family: 'Sora', sans-serif; color: #111827;">
                <img src="{{ asset('faktur/bg-hexa.png') }}" alt="" class="pointer-events-none select-none absolute top-0 left-0 z-0" style="width: 595px; height: 842px;">
                <div id="previewContent" class="relative z-10" style="padding: 26px 31px 16px 31px;"></div>
            </div>
        </div>
    </div>
</div>

<script>
const ASSET_URLS = {
    logoHexa: @json(asset('faktur/logo-hexa.png')),
    ttdHexa: @json(asset('faktur/ttd.png')),
};

let nextItemIndex = {{ count($initialItems) }};

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function nl2brHtml(str) {
    return escapeHtml(str).replace(/\r\n|\r|\n/g, '<br>');
}

function formatRupiah(num) {
    const n = Math.round(Number(num) || 0);
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatTanggalIndo(dateStr) {
    if (!dateStr) return '...........................................';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const mIdx = parseInt(parts[1], 10) - 1;
    const day = parseInt(parts[2], 10);
    return `${day} ${months[mIdx] || parts[1]} ${parts[0]}`;
}

function terbilang(n) {
    n = Math.floor(Math.abs(Number(n) || 0));
    const baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if (n < 12) return baca[n];
    if (n < 20) return terbilang(n - 10) + ' Belas';
    if (n < 100) return terbilang(Math.floor(n / 10)) + ' Puluh ' + terbilang(n % 10);
    if (n < 200) return 'Seratus ' + terbilang(n - 100);
    if (n < 1000) return terbilang(Math.floor(n / 100)) + ' Ratus ' + terbilang(n % 100);
    if (n < 2000) return 'Seribu ' + terbilang(n - 1000);
    if (n < 1000000) return terbilang(Math.floor(n / 1000)) + ' Ribu ' + terbilang(n % 1000);
    if (n < 1000000000) return terbilang(Math.floor(n / 1000000)) + ' Juta ' + terbilang(n % 1000000);
    if (n < 1000000000000) return terbilang(Math.floor(n / 1000000000)) + ' Milyar ' + terbilang(n % 1000000000);
    if (n < 1000000000000000) return terbilang(Math.floor(n / 1000000000000)) + ' Triliun ' + terbilang(n % 1000000000000);
    return '';
}

function getTerbilangRupiah(num) {
    const val = Math.round(Number(num) || 0);
    if (val <= 0) return 'Nol rupiah.';
    const str = terbilang(val).replace(/\s+/g, ' ').trim().toLowerCase() + ' rupiah.';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function indexToAlpha(idx) {
    const letters = 'abcdefghijklmnopqrstuvwxyz';
    if (idx < 26) return letters[idx];
    return indexToAlpha(Math.floor(idx / 26) - 1) + letters[idx % 26];
}

function parseRincianLines(text) {
    if (!text) return [];
    const lines = String(text).split(/\r\n|\r|\n/).map(s => s.trim()).filter(Boolean);
    return lines.map((line, i) => {
        const match = line.match(/^([a-zA-Z0-9]+[\.\)])\s+(.*)$/);
        if (match) {
            return { prefix: match[1], text: match[2] };
        }
        return { prefix: indexToAlpha(i) + '.', text: line };
    });
}

function refreshItemNumbers() {
    const rows = document.querySelectorAll('#itemsContainer .fk-item-row');
    rows.forEach((row, i) => {
        const title = row.querySelector('.fk-item-title');
        if (title) title.textContent = `Item #${i + 1}`;
        const removeBtn = row.querySelector('.fk-remove-btn');
        if (removeBtn) {
            removeBtn.style.display = rows.length > 1 ? 'inline' : 'none';
        }
    });
}

function createItemRowHtml(idx, data = {}) {
    return `
        <div class="fk-item-row p-4 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-3" data-index="${idx}">
            <div class="flex items-center justify-between">
                <span class="fk-item-title text-[12px] font-bold text-[#3B41E3]">Item #${idx + 1}</span>
                <button type="button" onclick="removeItemRow(this)" class="fk-remove-btn text-[11px] font-semibold text-[#E11D48] hover:underline">Hapus</button>
            </div>
            <div>
                <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Barang / Paket <span class="text-[#E11D48]">*</span></label>
                <input type="text" name="items[${idx}][nama_barang]" value="${escapeHtml(data.nama_barang || '')}" placeholder="Contoh: Pemeliharaan Jaringan Komputer LAN dan Intranet..." class="fk-in-nama w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
            </div>
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-3">
                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Banyaknya <span class="text-[#E11D48]">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="items[${idx}][qty]" value="${data.qty ?? 1}" class="fk-in-qty w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                </div>
                <div class="col-span-3">
                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Satuan</label>
                    <input type="text" name="items[${idx}][satuan]" value="${escapeHtml(data.satuan ?? 'Paket')}" placeholder="Paket" class="fk-in-satuan w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                </div>
                <div class="col-span-6">
                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Harga Satuan (Rp) <span class="text-[#E11D48]">*</span></label>
                    <input type="number" step="1" min="0" name="items[${idx}][harga_satuan]" value="${data.harga_satuan ?? ''}" placeholder="0" class="fk-in-harga w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]" required>
                </div>
            </div>
            <div>
                <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Rincian Sub-Item (Opsional, 1 baris = 1 poin)</label>
                <textarea name="items[${idx}][rincian]" rows="3" placeholder="1 baris = 1 poin rincian (otomatis menjadi a., b., c...)" class="fk-in-rincian w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[12.5px] focus:outline-none focus:border-[#C7D2FE]">${escapeHtml(data.rincian || '')}</textarea>
            </div>
        </div>
    `;
}

function addItemRow(data = {}) {
    const container = document.getElementById('itemsContainer');
    container.insertAdjacentHTML('beforeend', createItemRowHtml(nextItemIndex++, data));
    refreshItemNumbers();
    renderLivePreview();
}

function removeItemRow(btn) {
    const rows = document.querySelectorAll('#itemsContainer .fk-item-row');
    if (rows.length <= 1) return;
    btn.closest('.fk-item-row').remove();
    refreshItemNumbers();
    renderLivePreview();
}

function collectItems() {
    const rows = document.querySelectorAll('#itemsContainer .fk-item-row');
    const items = [];
    rows.forEach((row) => {
        const nama = row.querySelector('.fk-in-nama')?.value || '';
        const qty = parseFloat(row.querySelector('.fk-in-qty')?.value || 0) || 0;
        const satuan = row.querySelector('.fk-in-satuan')?.value || 'Paket';
        const harga = parseFloat(row.querySelector('.fk-in-harga')?.value || 0) || 0;
        const rincian = row.querySelector('.fk-in-rincian')?.value || '';
        const jumlah = Math.round(qty * harga);
        items.push({ nama, qty, satuan, harga, rincian, jumlah });
    });
    return items;
}

function renderLivePreview() {
    const nomor = document.getElementById('nomor_faktur')?.value || '001/Faktur/HXGN/XI/2026';
    const kepadaNama = document.getElementById('kepada_nama')?.value || '-';
    let kepadaLokasi = (document.getElementById('kepada_lokasi')?.value || '').trim();
    if (kepadaLokasi !== '' && !kepadaLokasi.toLowerCase().startsWith('di ')) {
        kepadaLokasi = 'di ' + kepadaLokasi;
    }

    const ppnType = document.getElementById('ppn_type')?.value || 'percent';
    const ppnVal = parseFloat(document.getElementById('ppn_value')?.value || 0) || 0;
    const ppnLabel = document.getElementById('ppnValueLabel');
    if (ppnLabel) {
        ppnLabel.textContent = ppnType === 'percent' ? 'Nilai PPN (%)' : 'Nominal PPN (Rp)';
    }

    const items = collectItems();
    const subTotal = items.reduce((acc, it) => acc + it.jumlah, 0);
    const totalPpn = ppnType === 'nominal'
        ? Math.round(ppnVal)
        : Math.round(subTotal * (ppnVal / 100));
    const grandTotal = subTotal + totalPpn;
    const terbilangText = getTerbilangRupiah(grandTotal);

    document.getElementById('summarySubTotal').textContent = 'Rp ' + formatRupiah(subTotal);
    document.getElementById('summaryPpn').textContent = 'Rp ' + formatRupiah(totalPpn);
    document.getElementById('summaryGrandTotal').textContent = 'Rp ' + formatRupiah(grandTotal);
    document.getElementById('terbilangHint').textContent = 'Terbilang: ' + terbilangText;

    const tempatTtd = document.getElementById('tempat_ttd')?.value || 'Jakarta';
    const tanggalTtd = formatTanggalIndo(document.getElementById('tanggal_ttd')?.value || '');
    const perusahaanTtd = document.getElementById('nama_perusahaan_ttd')?.value || 'PT. HEXAGON KARYATAMA INDONESIA';
    const namaTtd = document.getElementById('nama_penandatangan')?.value || 'Maulis Taufik Kosasih';
    const jabatanTtd = document.getElementById('jabatan_penandatangan')?.value || 'Direktur';
    const useTtdImg = document.getElementById('use_ttd_image')?.checked;
    const catatan = document.getElementById('catatan')?.value || '';

    const itemsRowsHtml = items.map((item, idx) => {
        const qtyStr = (Number.isInteger(item.qty) ? item.qty : item.qty) + (item.satuan ? ' ' + item.satuan : '');
        const rincianLines = parseRincianLines(item.rincian);
        const rincianHtml = rincianLines.length > 0
            ? `<table style="width: 100%; border-collapse: collapse; margin-top: 7px;">` +
                rincianLines.map(ln => `
                    <tr>
                        <td style="width: 15px; font-size: 9.5px; line-height: 1.22; color: #111827; vertical-align: top; padding: 0 0 2.2px 0;">${escapeHtml(ln.prefix)}</td>
                        <td style="font-size: 9.5px; line-height: 1.22; color: #111827; vertical-align: top; padding: 0 0 2.2px 0;">${escapeHtml(ln.text)}</td>
                    </tr>
                `).join('') + `</table>`
            : '';

        return `
            <tr>
                <td style="padding: 12px 4px 4px 8px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top;">${idx + 1}.</td>
                <td style="padding: 12px 2px 4px 0; vertical-align: top; color: #111827;">
                    <div style="font-size: 11.5px; line-height: 1.24;">${escapeHtml(item.nama || '-')}</div>
                    ${rincianHtml}
                </td>
                <td style="padding: 12px 2px 4px 2px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">${escapeHtml(qtyStr)}</td>
                <td style="padding: 12px 4px 4px 4px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">${formatRupiah(item.harga)}</td>
                <td style="padding: 12px 8px 4px 4px; font-size: 11.5px; color: #111827; text-align: center; vertical-align: top; white-space: nowrap;">${formatRupiah(item.jumlah)}</td>
            </tr>
        `;
    }).join('');

    const ttdImgHtml = useTtdImg
        ? `<img src="${ASSET_URLS.ttdHexa}" alt="Tanda Tangan" style="width: 102px; height: auto; display: block; margin: 2px auto 0 auto;">`
        : `<div style="height: 46px;"></div>`;

    document.getElementById('previewContent').innerHTML = `
        <div style="width: 533px; line-height: 1.28;">
            <table style="width: 533px; border-collapse: collapse;">
                <tr>
                    <td style="height: 508px; vertical-align: top; padding: 0;">
                        <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px;">
                            <tr>
                                <td style="width: 50%; vertical-align: top; padding-top: 4px; padding-left: 4px;">
                                    <img src="${ASSET_URLS.logoHexa}" alt="Hexagon Inc." style="width: 68px; height: 64px; display: block;">
                                </td>
                                <td style="width: 50%; text-align: right; vertical-align: top; padding-right: 12px;">
                                    <div style="display: inline-block; text-align: left;">
                                        <div style="font-size: 46px; font-weight: 700; color: #2432F8; line-height: 0.96; letter-spacing: -0.5px;">Faktur</div>
                                        <div style="font-size: 10px; color: #111827; margin-top: 5px;">Nomor: ${escapeHtml(nomor)}</div>
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <div style="margin-bottom: 16px;">
                            <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 5px;">Kepada Yth,</div>
                            <div style="font-size: 12px; color: #111827; line-height: 1.26;">
                                <div>${escapeHtml(kepadaNama)}</div>
                                ${kepadaLokasi ? `<div>${escapeHtml(kepadaLokasi)}</div>` : ''}
                            </div>
                        </div>

                        <table style="width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0;">
                            <thead>
                                <tr>
                                    <th style="width: 6%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 2px 8px 8px; line-height: 1.15; white-space: nowrap; border-top-left-radius: 17px; border-bottom-left-radius: 17px;">No.</th>
                                    <th style="width: 45%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 4px; line-height: 1.15; white-space: nowrap;">Nama Barang</th>
                                    <th style="width: 12.5%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 2px; line-height: 1.15; white-space: nowrap;">Banyaknya</th>
                                    <th style="width: 17.5%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 4px; line-height: 1.15; white-space: nowrap;">Harga Satuan</th>
                                    <th style="width: 19%; background-color: #2932F8; color: #FFFFFF; font-size: 11.5px; font-weight: 700; text-align: center; padding: 8px 8px 8px 4px; line-height: 1.15; white-space: nowrap; border-top-right-radius: 17px; border-bottom-right-radius: 17px;">Jumlah Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsRowsHtml}
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: bottom; padding: 8px 0 0 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 48%; vertical-align: top; padding-right: 16px;">
                                    <div style="font-size: 12px; color: #111827; margin-bottom: 8px;">Terbilang</div>
                                    <div style="font-size: 12px; font-weight: 700; font-style: italic; color: #111827; line-height: 1.26;">${escapeHtml(terbilangText)}</div>
                                </td>
                                <td style="width: 52%; vertical-align: top;">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        <tr>
                                            <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 2.5px 0; text-align: left;">Sub Total</td>
                                            <td style="font-size: 12px; color: #111827; padding: 2.5px 10px 2.5px 8px; text-align: right; white-space: nowrap;">Rp ${formatRupiah(subTotal)}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 4px 0; text-align: left;">Total PPN</td>
                                            <td style="font-size: 12px; color: #111827; padding: 4px 10px 4px 8px; text-align: right; white-space: nowrap;">Rp ${formatRupiah(totalPpn)}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 5px 0 2px 0; text-align: left;">Sub Total + Total PPN</td>
                                            <td style="font-size: 12px; font-weight: 700; color: #111827; padding: 5px 10px 2px 8px; text-align: right; white-space: nowrap;">Rp ${formatRupiah(grandTotal)}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                            <tr>
                                <td style="width: 60%; vertical-align: top; padding-right: 14px; font-size: 9px; color: #475569; line-height: 1.35;">
                                    ${catatan ? `<div style="font-weight: 700; color: #1E293B; margin-bottom: 2px;">Catatan:</div><div>${nl2brHtml(catatan)}</div>` : ''}
                                </td>
                                <td style="width: 40%; vertical-align: top; text-align: center;">
                                    <div style="font-size: 10px; color: #111827;">Hormat kami,</div>
                                    <div style="font-size: 10px; color: #111827; margin-top: 2px;">${escapeHtml(tempatTtd)}, ${escapeHtml(tanggalTtd)}</div>
                                    <div style="font-size: 10px; font-weight: 700; color: #111827; margin-top: 2px; white-space: nowrap;">${escapeHtml(perusahaanTtd)}</div>
                                    ${ttdImgHtml}
                                    <div style="font-size: 10px; font-weight: 700; color: #111827; margin-top: 1px;">${escapeHtml(namaTtd)}</div>
                                    ${jabatanTtd ? `<div style="font-size: 10px; color: #111827; margin-top: 1px;">${escapeHtml(jabatanTtd)}</div>` : ''}
                                </td>
                            </tr>
                        </table>
                    </td>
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
    const form = document.getElementById('fakturForm');
    if (form) {
        form.addEventListener('input', renderLivePreview);
        form.addEventListener('change', renderLivePreview);
    }

    const addItemBtn = document.getElementById('addItemBtn');
    if (addItemBtn) {
        addItemBtn.addEventListener('click', () => addItemRow({ qty: 1, satuan: 'Paket' }));
    }

    const trxSelect = document.getElementById('transaksi_id');
    if (trxSelect) {
        trxSelect.addEventListener('change', function() {
            if (!this.value) return;
            const opt = this.options[this.selectedIndex];
            const kepadaInput = document.getElementById('kepada_nama');
            if (opt.dataset.payer && kepadaInput && !kepadaInput.value) {
                kepadaInput.value = opt.dataset.payer;
            }
            const tglInput = document.getElementById('tanggal_faktur');
            if (opt.dataset.tanggal && tglInput && !tglInput.value) {
                tglInput.value = opt.dataset.tanggal;
            }

            const rows = document.querySelectorAll('#itemsContainer .fk-item-row');
            const firstNama = rows[0]?.querySelector('.fk-in-nama')?.value?.trim();
            const firstHarga = rows[0]?.querySelector('.fk-in-harga')?.value?.trim();
            if (rows.length === 1 && !firstNama && !firstHarga) {
                let trxItems = [];
                try {
                    trxItems = JSON.parse(opt.dataset.items || '[]');
                } catch (e) {
                    trxItems = [];
                }
                const container = document.getElementById('itemsContainer');
                if (trxItems.length > 0) {
                    container.innerHTML = '';
                    nextItemIndex = 0;
                    trxItems.forEach(it => addItemRow(it));
                } else if (opt.dataset.jumlah) {
                    rows[0].querySelector('.fk-in-nama').value = opt.dataset.keterangan || 'Pembayaran Transaksi';
                    rows[0].querySelector('.fk-in-harga').value = Math.round(parseFloat(opt.dataset.jumlah) || 0);
                }
            }
            renderLivePreview();
        });
    }

    const generateBtn = document.getElementById('generateBtn');
    if (generateBtn) {
        generateBtn.addEventListener('click', function() {
            const tgl = document.getElementById('tanggal_faktur')?.value || '';
            const url = `{{ route('admin.faktur.generate-nomor') }}?tanggal_faktur=${encodeURIComponent(tgl)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.nomor_faktur) {
                        document.getElementById('nomor_faktur').value = data.nomor_faktur;
                        renderLivePreview();
                    }
                })
                .catch(err => console.error('Generate nomor faktur error:', err));
        });
    }

    window.addEventListener('resize', fitPreviewPaper);
    refreshItemNumbers();
    renderLivePreview();
});
</script>
