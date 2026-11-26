@php
    $isEdit = isset($invoice);
    $initialTipe = old('tipe_invoice', $isEdit ? $invoice->resolved_tipe : ($defaultTipe ?? 'hexa'));
    $initialDefaults = $defaultsByType[$initialTipe] ?? $defaultsByType['hexa'];

    $valDariNama = old('dari_nama', $isEdit ? ($invoice->dari_nama ?: $initialDefaults['dari_nama']) : $initialDefaults['dari_nama']);
    $valDariAlamat = old('dari_alamat', $isEdit ? ($invoice->dari_alamat ?: $initialDefaults['dari_alamat']) : $initialDefaults['dari_alamat']);
    $valNamaBank = old('nama_bank', $isEdit ? ($invoice->nama_bank ?: $initialDefaults['nama_bank']) : $initialDefaults['nama_bank']);
    $valNoRekening = old('nomor_rekening', $isEdit ? ($invoice->nomor_rekening ?: $initialDefaults['nomor_rekening']) : $initialDefaults['nomor_rekening']);
    $valAtasNama = old('atas_nama_rekening', $isEdit ? ($invoice->atas_nama_rekening ?: $initialDefaults['atas_nama_rekening']) : $initialDefaults['atas_nama_rekening']);
    $valNpwp = old('npwp', $isEdit ? ($invoice->npwp ?? $initialDefaults['npwp']) : $initialDefaults['npwp']);
    $valCatatanPajak = old('catatan_pajak', $isEdit ? ($invoice->catatan_pajak ?? $initialDefaults['catatan_pajak']) : $initialDefaults['catatan_pajak']);
    $valIncludeTaxNote = old('include_tax_note', $isEdit ? (bool) $invoice->include_tax_note : ($initialTipe === 'jatidiri_2'));
    $valPenandatangan = old('nama_penandatangan', $isEdit ? ($invoice->nama_penandatangan ?: $initialDefaults['nama_penandatangan']) : $initialDefaults['nama_penandatangan']);

    $valTanggalInvoice = old('tanggal_invoice', $isEdit && $invoice->tanggal_invoice ? $invoice->tanggal_invoice->format('Y-m-d') : ($isEdit && $invoice->created_at ? $invoice->created_at->format('Y-m-d') : now()->format('Y-m-d')));
    $valJatuhTempo = old('tanggal_jatuh_tempo', $isEdit && $invoice->tanggal_jatuh_tempo ? $invoice->tanggal_jatuh_tempo->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'));
    $valTransaksiId = old('transaksi_id', $isEdit ? $invoice->transaksi_id : '');
    $valStatus = old('status_invoice', $isEdit ? $invoice->status_invoice : 'pending');

    $existingItems = old('items');
    if ($existingItems === null) {
        if ($isEdit && $invoice->invoiceItems->count() > 0) {
            $existingItems = $invoice->invoiceItems->map(fn ($item) => [
                'description' => $item->description,
                'tanggal_item' => $item->tanggal_item ? $item->tanggal_item->format('Y-m-d') : '',
                'qty' => rtrim(rtrim(number_format((float) $item->qty, 2, '.', ''), '0'), '.'),
                'satuan' => $item->satuan ?? '',
                'harga' => (float) $item->harga,
            ])->toArray();
        } else {
            $existingItems = [
                ['description' => '', 'tanggal_item' => '', 'qty' => '1', 'satuan' => '', 'harga' => ''],
            ];
        }
    }
@endphp

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Left Column: Form Inputs -->
    <div class="xl:col-span-7 bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <form action="{{ $formAction }}" method="POST" id="invoiceForm">
            @csrf
            @if($isEdit)
                @method('PUT')
            @else
                <input type="hidden" name="usaha_id" value="{{ $currentUsaha?->id }}">
            @endif

            <div class="p-6 space-y-6">
                @if(session('error'))
                    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] text-[13px] space-y-1">
                        <p class="font-bold">Periksa kembali input berikut:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(!$currentUsaha)
                    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
                        <span>Pilih usaha terlebih dahulu sebelum membuat invoice.</span>
                    </div>
                @endif

                <!-- Pilihan Jenis & Tipe Invoice -->
                <div>
                    <label class="block text-[13px] font-semibold text-[#0F172A] mb-2.5">Jenis & Tipe Invoice <span class="text-[#E11D48]">*</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all {{ $initialTipe === 'hexa' ? 'border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]' : 'border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                            <input type="radio" name="tipe_invoice" value="hexa" class="sr-only" {{ $initialTipe === 'hexa' ? 'checked' : '' }} onchange="onTipeChange('hexa')">
                            <div class="flex items-center justify-between mb-1.5">
                                <img src="{{ asset('invoice/logo-hexa.png') }}" alt="Hexa" class="h-6 w-auto object-contain">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#1E28A8] border border-[#C7D2FE]">HEXA</span>
                            </div>
                            <p class="text-[13px] font-bold text-[#0F172A]">Invoice Hexa</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5 leading-snug">Deskripsi &amp; Total, Bank di blok Dari, TTD Finance</p>
                        </label>

                        <label class="tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all {{ $initialTipe === 'jatidiri_1' ? 'border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]' : 'border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                            <input type="radio" name="tipe_invoice" value="jatidiri_1" class="sr-only" {{ $initialTipe === 'jatidiri_1' ? 'checked' : '' }} onchange="onTipeChange('jatidiri_1')">
                            <div class="flex items-center justify-between mb-1.5">
                                <img src="{{ asset('invoice/logo-jd.png') }}" alt="Jatidiri" class="h-5 w-auto object-contain">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#1E28A8] border border-[#C7D2FE]">TIPE 1</span>
                            </div>
                            <p class="text-[13px] font-bold text-[#0F172A]">Jatidiri - Tipe 1</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5 leading-snug">Qty/Satuan, Harga, Total, Diskon &amp; TTD Finance</p>
                        </label>

                        <label class="tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all {{ $initialTipe === 'jatidiri_2' ? 'border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]' : 'border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                            <input type="radio" name="tipe_invoice" value="jatidiri_2" class="sr-only" {{ $initialTipe === 'jatidiri_2' ? 'checked' : '' }} onchange="onTipeChange('jatidiri_2')">
                            <div class="flex items-center justify-between mb-1.5">
                                <img src="{{ asset('invoice/logo-jd.png') }}" alt="Jatidiri" class="h-5 w-auto object-contain">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#1E28A8] border border-[#C7D2FE]">TIPE 2</span>
                            </div>
                            <p class="text-[13px] font-bold text-[#0F172A]">Jatidiri - Tipe 2</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5 leading-snug">No, Tanggal Item, Qty, Harga, NPWP &amp; Penandatangan</p>
                        </label>
                    </div>
                </div>

                <!-- Nomor & Transaksi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Nomor Invoice <span class="text-[#E11D48]">*</span></label>
                        <div class="flex gap-2">
                            <input type="text" name="nomor_invoice" id="nomor_invoice" value="{{ old('nomor_invoice', $isEdit ? $invoice->nomor_invoice : '') }}" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all" placeholder="001/INV/HKI/XI/2026" required {{ !$currentUsaha ? 'disabled' : '' }}>
                            <button type="button" id="generateBtn" title="Generate Nomor Otomatis" class="px-3.5 py-2.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl transition-colors border border-[#C7D2FE] flex items-center gap-1.5 whitespace-nowrap" {{ !$currentUsaha ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Generate
                            </button>
                        </div>
                        <p class="text-[11px] text-[#64748B] mt-1">Format otomatis: <span id="nomorFormatHint">001/INV/HKI/XI/2026</span></p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Transaksi (Opsional)</label>
                        <select name="transaksi_id" id="transaksi_id" class="w-full appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer" {{ !$currentUsaha ? 'disabled' : '' }}>
                            <option value="">Input Item Manual (Tanpa Transaksi)</option>
                            @foreach($transaksis as $transaksi)
                                @php
                                    $trxClient = $transaksi->pelanggan?->nama ?? $transaksi->supplier?->nama ?? 'Tanpa Relasi';
                                    $trxItems = $transaksi->detailProduks->count() > 0
                                        ? $transaksi->detailProduks->map(fn ($d) => [
                                            'description' => $d->product?->nama ?? ($transaksi->keterangan ?: 'Produk'),
                                            'tanggal_item' => $transaksi->tanggal ? \Carbon\Carbon::parse($transaksi->tanggal)->format('Y-m-d') : '',
                                            'qty' => (float) ($d->kuantitas ?? 1),
                                            'satuan' => $d->product?->satuan_unit ?? '',
                                            'harga' => (float) ($d->harga_satuan ?? 0),
                                        ])->values()
                                        : collect([[
                                            'description' => $transaksi->keterangan ?: 'Transaksi',
                                            'tanggal_item' => $transaksi->tanggal ? \Carbon\Carbon::parse($transaksi->tanggal)->format('Y-m-d') : '',
                                            'qty' => 1,
                                            'satuan' => '',
                                            'harga' => (float) $transaksi->jumlah,
                                        ]]);
                                @endphp
                                <option value="{{ $transaksi->id }}"
                                        data-jumlah="{{ $transaksi->jumlah }}"
                                        data-client="{{ $trxClient }}"
                                        data-items='@json($trxItems)'
                                        {{ $valTransaksiId == $transaksi->id ? 'selected' : '' }}>
                                    {{ $trxClient }} - Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Informasi Pengirim (Dari) & Klien (Ke / To) -->
                <div class="bg-[#F8FAFC] border border-[#EEF2F6] p-4 rounded-[16px] space-y-4">
                    <h3 class="text-[13px] font-bold text-[#0F172A]">Informasi Pengirim (Dari) &amp; Klien (Ke / To)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Pengirim (Dari)</label>
                            <input type="text" name="dari_nama" id="dari_nama" value="{{ $valDariNama }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div id="clientFieldWrapper">
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Klien (Ke / To) <span class="text-[#E11D48]">*</span></label>
                            <input type="text" name="to_client_name" id="to_client_name" value="{{ old('to_client_name', $isEdit ? $invoice->to_client_name : '') }}" placeholder="Contoh: Markas Besar TNI-AD / PT Combiphar" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Alamat Pengirim</label>
                            <textarea name="dari_alamat" id="dari_alamat" rows="2" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE] resize-none">{{ $valDariAlamat }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Informasi Pembayaran (Bank) & NPWP -->
                <div class="bg-[#F8FAFC] border border-[#EEF2F6] p-4 rounded-[16px] space-y-4">
                    <h3 class="text-[13px] font-bold text-[#0F172A]">Informasi Rekening &amp; Identitas Pajak</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Bank</label>
                            <input type="text" name="nama_bank" id="nama_bank" value="{{ $valNamaBank }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nomor Rekening</label>
                            <input type="text" name="nomor_rekening" id="nomor_rekening" value="{{ $valNoRekening }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div id="atasNamaWrapper">
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Atas Nama (a/n)</label>
                            <input type="text" name="atas_nama_rekening" id="atas_nama_rekening" value="{{ $valAtasNama }}" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>

                    <div id="jatidiri2ExtraFields" class="{{ $initialTipe === 'jatidiri_2' ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#E2E8F0]">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">No NPWP</label>
                            <input type="text" name="npwp" id="npwp" value="{{ $valNpwp }}" placeholder="65.715.439.9-429.000" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#334155] mb-1">Nama Penandatangan</label>
                            <input type="text" name="nama_penandatangan" id="nama_penandatangan" value="{{ $valPenandatangan }}" placeholder="Irma Ropiah" class="w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                        <div class="md:col-span-2 flex flex-col sm:flex-row sm:items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-[12px] font-semibold text-[#334155] cursor-pointer">
                                <input type="checkbox" name="include_tax_note" id="include_tax_note" value="1" {{ $valIncludeTaxNote ? 'checked' : '' }} class="rounded border-[#CBD5E1] text-[#3B41E3] focus:ring-[#3B41E3]">
                                <span>Tampilkan Catatan Pajak</span>
                            </label>
                            <input type="text" name="catatan_pajak" id="catatan_pajak" value="{{ $valCatatanPajak }}" placeholder="*Total Sudah Termasuk Pajak" class="flex-1 bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[12px] focus:outline-none focus:border-[#C7D2FE]">
                        </div>
                    </div>
                </div>

                <!-- Invoice Items Section -->
                <div id="invoiceItemsSection" class="{{ $valTransaksiId ? 'hidden' : '' }} space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-[14px] font-bold text-[#0F172A]">Daftar Item Invoice</h3>
                        <button type="button" onclick="addItem()" class="flex items-center gap-1.5 px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl transition-colors border border-[#C7D2FE]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="space-y-3">
                        @foreach($existingItems as $idx => $item)
                            <div class="item-row bg-[#F8FAFC] border border-[#EEF2F6] rounded-2xl p-3 space-y-2.5">
                                <div class="flex items-start gap-2">
                                    <div class="flex-1">
                                        <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Deskripsi <span class="text-[#E11D48]">*</span></label>
                                        <textarea name="items[{{ $idx }}][description]" rows="2" placeholder="Contoh: Counseling Center Jatidiri" class="item-desc w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]">{{ $item['description'] ?? '' }}</textarea>
                                    </div>
                                    <button type="button" onclick="removeItem(this)" title="Hapus Item" class="mt-6 text-[#F43F5E] hover:text-[#E11D48] p-2 bg-[#FEF2F2] rounded-xl transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    <div class="col-tanggal {{ $initialTipe === 'jatidiri_2' ? '' : 'hidden' }}">
                                        <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Tanggal Item</label>
                                        <input type="date" name="items[{{ $idx }}][tanggal_item]" value="{{ $item['tanggal_item'] ?? '' }}" class="item-tanggal w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
                                    </div>
                                    <div class="col-qty {{ $initialTipe === 'hexa' ? 'hidden' : '' }}">
                                        <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Qty</label>
                                        <input type="number" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?? '1' }}" min="0.01" step="0.01" class="item-qty w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
                                    </div>
                                    <div class="col-satuan {{ $initialTipe === 'jatidiri_1' ? '' : 'hidden' }}">
                                        <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Satuan</label>
                                        <input type="text" name="items[{{ $idx }}][satuan]" value="{{ $item['satuan'] ?? '' }}" placeholder="Sesi / Pcs" class="item-satuan w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
                                    </div>
                                    <div class="col-harga {{ $initialTipe === 'hexa' ? 'col-span-2 sm:col-span-4' : '' }}">
                                        <label class="block text-[11px] font-semibold text-[#64748B] mb-1 label-harga">{{ $initialTipe === 'hexa' ? 'Total Harga (Rp)' : 'Harga Satuan (Rp)' }}</label>
                                        <input type="number" name="items[{{ $idx }}][harga]" value="{{ $item['harga'] ?? '' }}" min="0" step="0.01" placeholder="0" class="item-harga w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Tanggal, Diskon, Pajak & Status -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div id="tanggalInvoiceWrapper" class="{{ $initialTipe === 'jatidiri_1' ? '' : 'hidden' }}">
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Tanggal Invoice</label>
                        <input type="date" name="tanggal_invoice" id="tanggal_invoice" value="{{ $valTanggalInvoice }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Tanggal Jatuh Tempo / Tenggat <span class="text-[#E11D48]">*</span></label>
                        <input type="date" name="tanggal_jatuh_tempo" id="tanggal_jatuh_tempo" value="{{ $valJatuhTempo }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" required {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Diskon</label>
                        <div class="flex gap-2">
                            <select name="diskon_type" id="diskon_type" class="bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2.5 text-[13px]">
                                <option value="percent" {{ old('diskon_type', $isEdit ? $invoice->diskon_type : 'percent') === 'percent' ? 'selected' : '' }}>%</option>
                                <option value="nominal" {{ old('diskon_type', $isEdit ? $invoice->diskon_type : 'percent') === 'nominal' ? 'selected' : '' }}>Rp</option>
                            </select>
                            <input type="number" name="diskon_value" id="diskon_value" value="{{ old('diskon_value', $isEdit ? ($invoice->diskon_value ?? 0) : 0) }}" min="0" step="0.01" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Jumlah Pajak (Rp)</label>
                        <input type="number" name="jumlah_pajak" id="jumlah_pajak" value="{{ old('jumlah_pajak', $isEdit ? ($invoice->jumlah_pajak ?? 0) : 0) }}" min="0" step="0.01" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Status Invoice <span class="text-[#E11D48]">*</span></label>
                        <select name="status_invoice" id="status_invoice" class="w-full appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" required {{ !$currentUsaha ? 'disabled' : '' }}>
                            <option value="pending" {{ $valStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="unpaid" {{ $valStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="paid" {{ $valStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="cancelled" {{ $valStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="overdue" {{ $valStatus === 'overdue' ? 'selected' : '' }}>Overdue</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#0F172A] mb-1.5">Terms Pembayaran (Opsional)</label>
                        <input type="text" name="terms_pembayaran" id="terms_pembayaran" value="{{ old('terms_pembayaran', $isEdit ? $invoice->terms_pembayaran : '') }}" placeholder="Contoh: Pembayaran dalam 30 hari" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    </div>
                </div>

                <!-- Ringkasan Angka -->
                <div class="bg-[#F8FAFC] border border-[#EEF2F6] rounded-[16px] p-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <p class="text-[11px] font-bold text-[#64748B] uppercase">Subtotal</p>
                        <p id="subtotal" class="text-[15px] font-bold text-[#0F172A]">Rp 0</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-[#64748B] uppercase">Diskon</p>
                        <p id="diskonDisplay" class="text-[15px] font-bold text-[#E11D48]">Rp 0</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-[#64748B] uppercase">Pajak</p>
                        <p id="pajak" class="text-[15px] font-bold text-[#0F172A]">Rp 0</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-[#64748B] uppercase">Total Akhir</p>
                        <p id="total" class="text-[16px] font-bold text-[#3B41E3]">Rp 0</p>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-[#EEF2F6] bg-[#F8FAFC] flex justify-end gap-3">
                <a href="{{ route('admin.invoices.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-white hover:bg-[#F8FAFC] text-[#0F172A] font-semibold rounded-xl transition-colors text-[13px] border border-[#EEF2F6]">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold rounded-xl transition-colors text-[13px]" {{ !$currentUsaha ? 'disabled' : '' }}>
                    {{ $isEdit ? 'Update Invoice' : 'Simpan Invoice' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Right Column: Live Preview of Selected Invoice Template -->
    <div class="xl:col-span-5 xl:sticky xl:top-6 space-y-3">
        <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-[14px] font-bold text-[#0F172A]">Live Preview Layout</h3>
                    <p class="text-[11px] text-[#64748B]">Menampilkan preview sesuai pilihan tipe &amp; input Anda</p>
                </div>
                <span id="previewBadge" class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                    Invoice Hexa
                </span>
            </div>

            <!-- Scaled A4 Preview Container -->
            <div class="w-full overflow-hidden rounded-xl border border-[#E2E8F0] bg-[#F1F5F9] flex justify-center p-2">
                <div id="previewScaleWrapper" class="relative origin-top-left" style="width: 100%; overflow: hidden;">
                    <div id="livePreviewPaper" class="relative bg-white shadow-md origin-top-left" style="width: 595px; min-height: 842px;">
                        <img id="previewBgImg" src="{{ asset('invoice/bg-hexa.png') }}" alt="" class="absolute top-0 left-0 pointer-events-none select-none" style="width: 595px; height: 842px;">
                        <div id="previewContent" class="relative z-10" style="padding: 28px 31px 52px 31px; font-family: 'Sora', sans-serif; color: #111827;"></div>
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
    bgHexa: @json(asset('invoice/bg-hexa.png')),
    bgJd: @json(asset('invoice/bg-jd.png')),
    logoHexa: @json(asset('invoice/logo-hexa.png')),
    logoJd: @json(asset('invoice/logo-jd.png')),
    ttd: @json(asset('invoice/ttd.png')),
};

let currentTipe = @json($initialTipe);
let itemCount = {{ count($existingItems) }};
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

function formatRupiah(num) {
    const val = Math.round(Number(num) || 0);
    return 'Rp ' + val.toLocaleString('id-ID');
}

function formatDateId(dateStr, includeYear = true) {
    if (!dateStr) return '-';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const day = parts[2];
    const month = ID_MONTHS[parseInt(parts[1], 10) - 1] || '';
    return includeYear ? `${day} ${month} ${parts[0]}` : `${day} ${month}`;
}

function formatQtyStr(qty, satuan) {
    const num = parseFloat(qty);
    if (isNaN(num)) return '-';
    const clean = parseFloat(num.toFixed(2)).toString();
    return satuan ? `${clean} ${satuan}` : clean;
}

function isKnownDefault(field, val) {
    const trimmed = (val ?? '').trim();
    if (trimmed === '') return true;
    return Object.values(DEFAULTS_BY_TYPE).some(def => (def[field] ?? '').trim() === trimmed);
}

function applyDefaultsForType(tipe) {
    const def = DEFAULTS_BY_TYPE[tipe] || DEFAULTS_BY_TYPE.hexa;
    ['dari_nama', 'dari_alamat', 'nama_bank', 'nomor_rekening', 'atas_nama_rekening', 'npwp', 'catatan_pajak', 'nama_penandatangan'].forEach(field => {
        const el = document.getElementById(field);
        if (!el) return;
        if (!IS_EDIT_MODE || isKnownDefault(field, el.value)) {
            if (isKnownDefault(field, el.value)) {
                el.value = def[field] ?? '';
            }
        }
    });

    const taxNoteCb = document.getElementById('include_tax_note');
    if (taxNoteCb && !IS_EDIT_MODE) {
        taxNoteCb.checked = (tipe === 'jatidiri_2');
    }
}

function onTipeChange(tipe) {
    currentTipe = tipe;

    document.querySelectorAll('.tipe-card').forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        if (radio && radio.value === tipe) {
            card.className = 'tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all border-[#3B41E3] bg-[#EEF2FF]/60 ring-2 ring-[#C7D2FE]';
        } else {
            card.className = 'tipe-card cursor-pointer block border rounded-2xl p-3.5 transition-all border-[#EEF2F6] bg-[#F8FAFC] hover:border-[#CBD5E1]';
        }
    });

    document.getElementById('jatidiri2ExtraFields').classList.toggle('hidden', tipe !== 'jatidiri_2');
    document.getElementById('tanggalInvoiceWrapper').classList.toggle('hidden', tipe !== 'jatidiri_1');
    document.getElementById('nomorFormatHint').textContent = tipe === 'hexa' ? '001/INV/HKI/XI/2026' : '001/INV/JD/XI/2026';

    document.querySelectorAll('.item-row').forEach(row => updateItemRowVisibility(row));

    applyDefaultsForType(tipe);
    updateRingkasanAndPreview();
}

function updateItemRowVisibility(row) {
    const colTanggal = row.querySelector('.col-tanggal');
    const colQty = row.querySelector('.col-qty');
    const colSatuan = row.querySelector('.col-satuan');
    const colHarga = row.querySelector('.col-harga');
    const labelHarga = row.querySelector('.label-harga');

    if (colTanggal) colTanggal.classList.toggle('hidden', currentTipe !== 'jatidiri_2');
    if (colQty) colQty.classList.toggle('hidden', currentTipe === 'hexa');
    if (colSatuan) colSatuan.classList.toggle('hidden', currentTipe !== 'jatidiri_1');
    if (colHarga) {
        colHarga.className = currentTipe === 'hexa' ? 'col-harga col-span-2 sm:col-span-4' : 'col-harga';
    }
    if (labelHarga) {
        labelHarga.textContent = currentTipe === 'hexa' ? 'Total Harga (Rp)' : 'Harga Satuan (Rp)';
    }
}

function toggleTransaksiMode() {
    const transaksiSelect = document.getElementById('transaksi_id');
    const isTrx = transaksiSelect && transaksiSelect.value !== '';
    document.getElementById('invoiceItemsSection').classList.toggle('hidden', isTrx);
    document.getElementById('clientFieldWrapper').classList.toggle('hidden', isTrx);
    const toClient = document.getElementById('to_client_name');
    if (toClient) toClient.required = !isTrx;
    updateRingkasanAndPreview();
}

function addItem() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'item-row bg-[#F8FAFC] border border-[#EEF2F6] rounded-2xl p-3 space-y-2.5';
    newRow.innerHTML = `
        <div class="flex items-start gap-2">
            <div class="flex-1">
                <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Deskripsi <span class="text-[#E11D48]">*</span></label>
                <textarea name="items[${itemCount}][description]" rows="2" placeholder="Deskripsi layanan / produk" class="item-desc w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE]"></textarea>
            </div>
            <button type="button" onclick="removeItem(this)" title="Hapus Item" class="mt-6 text-[#F43F5E] hover:text-[#E11D48] p-2 bg-[#FEF2F2] rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div class="col-tanggal hidden">
                <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Tanggal Item</label>
                <input type="date" name="items[${itemCount}][tanggal_item]" class="item-tanggal w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
            </div>
            <div class="col-qty">
                <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Qty</label>
                <input type="number" name="items[${itemCount}][qty]" value="1" min="0.01" step="0.01" class="item-qty w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
            </div>
            <div class="col-satuan hidden">
                <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Satuan</label>
                <input type="text" name="items[${itemCount}][satuan]" placeholder="Sesi / Pcs" class="item-satuan w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
            </div>
            <div class="col-harga">
                <label class="block text-[11px] font-semibold text-[#64748B] mb-1 label-harga">Harga Satuan (Rp)</label>
                <input type="number" name="items[${itemCount}][harga]" min="0" step="0.01" placeholder="0" class="item-harga w-full bg-white border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3 py-2 text-[12px]">
            </div>
        </div>
    `;
    container.appendChild(newRow);
    itemCount++;
    updateItemRowVisibility(newRow);
    newRow.querySelectorAll('input, textarea').forEach(el => el.addEventListener('input', updateRingkasanAndPreview));
    updateRingkasanAndPreview();
}

function removeItem(button) {
    if (document.querySelectorAll('.item-row').length > 1) {
        button.closest('.item-row').remove();
        updateRingkasanAndPreview();
    }
}

function gatherLineItems() {
    const transaksiSelect = document.getElementById('transaksi_id');
    if (transaksiSelect && transaksiSelect.value !== '') {
        const opt = transaksiSelect.options[transaksiSelect.selectedIndex];
        try {
            const parsed = JSON.parse(opt.dataset.items || '[]');
            return parsed.map(it => ({
                description: it.description || 'Transaksi',
                tanggal_item: it.tanggal_item || '',
                qty: parseFloat(it.qty) || 1,
                satuan: it.satuan || '',
                harga: parseFloat(it.harga) || 0,
                total: (parseFloat(it.qty) || 1) * (parseFloat(it.harga) || 0),
            }));
        } catch (e) {
            return [];
        }
    }

    const items = [];
    document.querySelectorAll('.item-row').forEach(row => {
        const description = row.querySelector('.item-desc')?.value || '';
        const tanggal_item = row.querySelector('.item-tanggal')?.value || '';
        const qtyVal = currentTipe === 'hexa' ? 1 : (parseFloat(row.querySelector('.item-qty')?.value) || 0);
        const satuan = currentTipe === 'jatidiri_1' ? (row.querySelector('.item-satuan')?.value || '') : '';
        const harga = parseFloat(row.querySelector('.item-harga')?.value) || 0;
        items.push({
            description,
            tanggal_item,
            qty: qtyVal,
            satuan,
            harga,
            total: qtyVal * harga,
        });
    });
    return items;
}

function updateRingkasanAndPreview() {
    const transaksiSelect = document.getElementById('transaksi_id');
    const isTrx = transaksiSelect && transaksiSelect.value !== '';
    const items = gatherLineItems();

    let subtotal = 0;
    if (isTrx) {
        const opt = transaksiSelect.options[transaksiSelect.selectedIndex];
        subtotal = parseFloat(opt.dataset.jumlah) || 0;
    } else {
        subtotal = items.reduce((sum, it) => sum + it.total, 0);
    }

    const diskonType = document.getElementById('diskon_type')?.value || 'percent';
    const diskonValue = parseFloat(document.getElementById('diskon_value')?.value) || 0;
    const discountAmount = diskonValue > 0
        ? (diskonType === 'percent' ? subtotal * (diskonValue / 100) : Math.min(subtotal, diskonValue))
        : 0;
    const pajak = parseFloat(document.getElementById('jumlah_pajak')?.value) || 0;
    const grandTotal = Math.max(0, subtotal - discountAmount) + pajak;

    document.getElementById('subtotal').textContent = formatRupiah(subtotal);
    document.getElementById('diskonDisplay').textContent = discountAmount > 0 ? '- ' + formatRupiah(discountAmount) : 'Rp 0';
    document.getElementById('pajak').textContent = formatRupiah(pajak);
    document.getElementById('total').textContent = formatRupiah(grandTotal);

    renderLivePreview(items, subtotal, diskonType, diskonValue, discountAmount, pajak, grandTotal);
}

function renderLivePreview(items, subtotal, diskonType, diskonValue, discountAmount, pajak, grandTotal) {
    const badges = { hexa: 'Invoice Hexa', jatidiri_1: 'Jatidiri - Tipe 1', jatidiri_2: 'Jatidiri - Tipe 2' };
    document.getElementById('previewBadge').textContent = badges[currentTipe] || 'Invoice Hexa';
    document.getElementById('previewBgImg').src = currentTipe === 'hexa' ? ASSET_URLS.bgHexa : ASSET_URLS.bgJd;

    const nomor = document.getElementById('nomor_invoice')?.value || '001/INV/...';
    const dariNama = document.getElementById('dari_nama')?.value || 'Hexagon Karyatama Indonesia';
    const dariAlamat = document.getElementById('dari_alamat')?.value || '';
    const bank = document.getElementById('nama_bank')?.value || '';
    const norek = document.getElementById('nomor_rekening')?.value || '';
    const atasNama = document.getElementById('atas_nama_rekening')?.value || '';
    const tglInvoice = document.getElementById('tanggal_invoice')?.value || '';
    const jatuhTempo = document.getElementById('tanggal_jatuh_tempo')?.value || '';
    const npwp = document.getElementById('npwp')?.value || '';
    const showTaxNote = document.getElementById('include_tax_note')?.checked;
    const catatanPajak = document.getElementById('catatan_pajak')?.value || '*Total Sudah Termasuk Pajak';
    const penandatangan = document.getElementById('nama_penandatangan')?.value || 'Irma Ropiah';

    const transaksiSelect = document.getElementById('transaksi_id');
    let clientName = document.getElementById('to_client_name')?.value || 'Nama Klien';
    if (transaksiSelect && transaksiSelect.value !== '') {
        clientName = transaksiSelect.options[transaksiSelect.selectedIndex].dataset.client || clientName;
    }

    const displayItems = items.filter(it => it.description.trim() !== '' || it.harga > 0);
    let html = '';

    if (currentTipe === 'hexa') {
        const rowsHtml = displayItems.length
            ? displayItems.map(it => `
                <tr>
                    <td style="padding: 16px 14px 16px 52px; font-size: 12px; color: #111827; vertical-align: top; line-height: 1.4;">${nl2brHtml(it.description)}</td>
                    <td style="padding: 16px 16px; font-size: 12px; color: #111827; text-align: center; vertical-align: middle;">${formatRupiah(it.total)}</td>
                </tr>`).join('')
            : `<tr><td colspan="2" style="padding: 16px; text-align: center; color: #94A3B8; font-size: 12px;">Contoh item akan tampil di sini</td></tr>`;

        html = `
            <div style="width: 533px; line-height: 1.38;">
                <table style="width: 533px; border-collapse: collapse;">
                    <tr>
                        <td style="height: 495px; vertical-align: top; padding: 0;">
                            <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
                                <tr>
                                    <td style="width: 50%; vertical-align: top; padding-top: 2px;"><img src="${ASSET_URLS.logoHexa}" style="width: 77px; height: 72px; display: block;"></td>
                                    <td style="width: 50%; text-align: right; vertical-align: top;">
                                        <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Invoice</div>
                                        <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Number :${escapeHtml(nomor)}</div>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-bottom: 12px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 5px;">Dari</div>
                                <div style="font-size: 12px; line-height: 1.42; color: #111827;">
                                    <div>Nama : ${escapeHtml(dariNama)}</div>
                                    ${bank ? `<div>Nama Bank : ${escapeHtml(bank)}</div>` : ''}
                                    ${norek ? `<div>Nomor Rekening : ${escapeHtml(norek)}</div>` : ''}
                                </div>
                                ${dariAlamat ? `<div style="margin-top: 6px; font-size: 10px; line-height: 1.35; color: #1E293B;">${nl2brHtml(dariAlamat)}</div>` : ''}
                            </div>
                            <div style="margin-bottom: 14px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">Ke</div>
                                <div style="font-size: 12px; color: #111827;">${escapeHtml(clientName)}</div>
                                <div style="font-size: 12px; color: #111827; margin-top: 10px;">Tanggal Jatuh Tempo : ${formatDateId(jatuhTempo)}</div>
                            </div>
                            <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 58%; background: #2932F8; color: #fff; font-size: 14px; font-weight: 700; text-align: center; padding: 8px 16px; border-radius: 18px 0 0 18px;">Deskripsi</th>
                                        <th style="width: 42%; background: #2932F8; color: #fff; font-size: 14px; font-weight: 700; text-align: center; padding: 8px 16px; border-radius: 0 18px 18px 0;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                            <div style="border-top: 1px solid #C7D2FE; padding-top: 12px;">
                                <table style="width: 34%; margin-left: auto; font-size: 12px; border-collapse: collapse;">
                                    <tr><td style="font-weight: 700; padding: 4px 10px 4px 0;">Sub Total</td><td style="text-align: right; padding: 4px 0;">${formatRupiah(subtotal)}</td></tr>
                                    ${discountAmount > 0 ? `<tr><td style="font-weight: 700; padding: 4px 10px 4px 0;">Diskon</td><td style="text-align: right; padding: 4px 0;">- ${formatRupiah(discountAmount)}</td></tr>` : ''}
                                    ${pajak > 0 ? `<tr><td style="font-weight: 700; padding: 4px 10px 4px 0;">Pajak</td><td style="text-align: right; padding: 4px 0;">${formatRupiah(pajak)}</td></tr>` : ''}
                                    <tr><td style="font-weight: 700; padding: 6px 10px 4px 0;">Total</td><td style="text-align: right; padding: 6px 0 4px 0;">${formatRupiah(grandTotal)}</td></tr>
                                </table>
                            </div>
                            <div style="margin-top: 22px; text-align: right;">
                                <img src="${ASSET_URLS.ttd}" style="width: 115px; height: 142px; display: inline-block;">
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        `;
    } else if (currentTipe === 'jatidiri_1') {
        const rowsHtml = displayItems.length
            ? displayItems.map(it => `
                <tr>
                    <td style="padding: 15px 12px; font-size: 10px; color: #111827; text-align: center;">${nl2brHtml(it.description)}</td>
                    <td style="padding: 15px 8px; font-size: 12px; color: #111827; text-align: center;">${escapeHtml(formatQtyStr(it.qty, it.satuan))}</td>
                    <td style="padding: 15px 8px; font-size: 12px; color: #111827; text-align: center;">${formatRupiah(it.harga)}</td>
                    <td style="padding: 15px 12px; font-size: 12px; color: #111827; text-align: center;">${formatRupiah(it.total)}</td>
                </tr>`).join('')
            : `<tr><td colspan="4" style="padding: 15px; text-align: center; color: #94A3B8; font-size: 10px;">Contoh item akan tampil di sini</td></tr>`;

        html = `
            <div style="width: 533px; line-height: 1.4;">
                <table style="width: 533px; border-collapse: collapse;">
                    <tr>
                        <td style="height: 495px; vertical-align: top; padding: 0;">
                            <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px;">
                                <tr>
                                    <td style="width: 50%; vertical-align: top; padding-top: 6px;"><img src="${ASSET_URLS.logoJd}" style="width: 119px; height: 32px; display: block;"></td>
                                    <td style="width: 50%; text-align: right; vertical-align: top;">
                                        <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Invoice</div>
                                        <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Number :${escapeHtml(nomor)}</div>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-bottom: 18px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">Dari</div>
                                <div style="font-size: 12px; color: #111827;">${escapeHtml(dariNama)}</div>
                                ${dariAlamat ? `<div style="margin-top: 8px; font-size: 10px; line-height: 1.35; color: #1E293B;">${nl2brHtml(dariAlamat)}</div>` : ''}
                            </div>
                            <div style="margin-bottom: 22px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">To</div>
                                <div style="font-size: 12px; color: #111827; margin-bottom: 5px;">${escapeHtml(clientName)}</div>
                                <div style="font-size: 8px; color: #1E293B; line-height: 1.45;">
                                    <div>Tanggal : ${formatDateId(tglInvoice)}</div>
                                    <div>Tenggat : ${formatDateId(jatuhTempo)}</div>
                                </div>
                            </div>
                            <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 39%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 12px; border-radius: 18px 0 0 18px;">Deskripsi</th>
                                        <th style="width: 17%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">Qty</th>
                                        <th style="width: 22%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">Harga</th>
                                        <th style="width: 22%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 12px; border-radius: 0 18px 18px 0;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                            <div style="border-top: 1px solid #C7D2FE; margin-bottom: 42px;"></div>
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="width: 58%; vertical-align: top;">
                                        <div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 8px;">Metode Pembayaran</div>
                                        <div style="font-size: 12px; color: #111827;">${escapeHtml(bank || 'Bank Mandiri')} : ${escapeHtml(norek || '1320529111818')}</div>
                                        ${atasNama ? `<div style="font-size: 8px; color: #1E293B; margin-top: 4px;">a/n ${escapeHtml(atasNama)}</div>` : ''}
                                    </td>
                                    <td style="width: 42%; vertical-align: top;">
                                        <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
                                            ${discountAmount > 0 ? `<tr><td style="font-weight: 700; padding: 3px 10px 3px 0;">Diskon</td><td style="text-align: right; padding: 3px 0;">${diskonType === 'percent' ? diskonValue + '%' : formatRupiah(discountAmount)}</td></tr>` : ''}
                                            ${pajak > 0 ? `<tr><td style="font-weight: 700; padding: 3px 10px 3px 0;">Pajak</td><td style="text-align: right; padding: 3px 0;">${formatRupiah(pajak)}</td></tr>` : ''}
                                            <tr><td style="font-weight: 700; padding: 4px 10px 4px 0;">Total</td><td style="text-align: right; padding: 4px 0;">${formatRupiah(grandTotal)}</td></tr>
                                        </table>
                                        <div style="margin-top: 12px; text-align: right;">
                                            <img src="${ASSET_URLS.ttd}" style="width: 115px; height: 142px; display: inline-block;">
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        `;
    } else {
        const rowsHtml = displayItems.length
            ? displayItems.map((it, idx) => `
                <tr>
                    <td style="padding: 6px 6px; font-size: 12px; color: #111827; text-align: center;">${idx + 1}</td>
                    <td style="padding: 6px 8px; font-size: 10px; color: #111827; text-align: left; line-height: 1.3;">${nl2brHtml(it.description)}</td>
                    <td style="padding: 6px 6px; font-size: 10px; color: #111827; text-align: center;">${formatDateId(it.tanggal_item, false)}</td>
                    <td style="padding: 6px 6px; font-size: 12px; color: #111827; text-align: center;">${escapeHtml(formatQtyStr(it.qty, ''))}</td>
                    <td style="padding: 6px 10px; font-size: 12px; color: #111827; text-align: center;">${formatRupiah(it.harga)}</td>
                </tr>`).join('')
            : `<tr><td colspan="5" style="padding: 16px; text-align: center; color: #94A3B8; font-size: 10px;">Contoh item akan tampil di sini</td></tr>`;

        html = `
            <div style="width: 533px; line-height: 1.38;">
                <table style="width: 533px; border-collapse: collapse;">
                    <tr>
                        <td style="height: 595px; vertical-align: top; padding: 0;">
                            <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
                                <tr>
                                    <td style="width: 50%; vertical-align: top; padding-top: 6px;"><img src="${ASSET_URLS.logoJd}" style="width: 119px; height: 32px; display: block;"></td>
                                    <td style="width: 50%; text-align: right; vertical-align: top;">
                                        <div style="font-size: 46px; font-weight: 700; color: #1D279B; line-height: 0.98; letter-spacing: -0.5px;">Invoice</div>
                                        <div style="font-size: 10px; color: #1E293B; margin-top: 5px;">Number :${escapeHtml(nomor)}</div>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-bottom: 12px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 5px;">Dari</div>
                                <div style="font-size: 12px; color: #111827;">${escapeHtml(dariNama)}</div>
                                ${dariAlamat ? `<div style="margin-top: 6px; font-size: 10px; line-height: 1.35; color: #1E293B;">${nl2brHtml(dariAlamat)}</div>` : ''}
                            </div>
                            <div style="margin-bottom: 14px;">
                                <div style="font-size: 14px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">To</div>
                                <div style="font-size: 12px; color: #111827; margin-bottom: 3px;">${escapeHtml(clientName)}</div>
                                <div style="font-size: 8px; color: #1E293B;">Tenggat : ${formatDateId(jatuhTempo)}</div>
                            </div>
                            <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 11%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px; border-radius: 18px 0 0 18px;">No</th>
                                        <th style="width: 39%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 8px;">Deskripsi</th>
                                        <th style="width: 18%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px;">Tanggal</th>
                                        <th style="width: 10%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 6px;">Qty</th>
                                        <th style="width: 22%; background: #2932F8; color: #fff; font-size: 12px; font-weight: 700; text-align: center; padding: 9px 10px; border-radius: 0 18px 18px 0;">Harga</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="vertical-align: bottom; padding: 12px 0 0 0;">
                            <div style="border-top: 1px solid #C7D2FE; padding-top: 10px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 47%; padding-left: 52px; font-size: 8px; color: #1E293B;">
                                            ${showTaxNote ? escapeHtml(catatanPajak) : ''}
                                        </td>
                                        <td style="width: 22%; font-size: 12px; font-weight: 700; color: #0F172A;">
                                            ${discountAmount > 0 ? '<div style="margin-bottom: 4px;">Diskon</div>' : ''}
                                            ${pajak > 0 ? '<div style="margin-bottom: 4px;">Pajak</div>' : ''}
                                            <div>Total</div>
                                        </td>
                                        <td style="width: 31%; font-size: 12px; color: #111827; text-align: center;">
                                            ${discountAmount > 0 ? `<div style="margin-bottom: 4px;">- ${formatRupiah(discountAmount)}</div>` : ''}
                                            ${pajak > 0 ? `<div style="margin-bottom: 4px;">${formatRupiah(pajak)}</div>` : ''}
                                            <div>${formatRupiah(grandTotal)}</div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div style="margin-top: 16px;">
                                ${npwp ? `<div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 6px;">No NPWP: ${escapeHtml(npwp)}</div>` : ''}
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 68%; vertical-align: top;">
                                            <div style="font-size: 12px; font-weight: 700; color: #0F172A; margin-bottom: 5px;">Metode Pembayaran</div>
                                            <div style="font-size: 12px; color: #111827;">${escapeHtml(bank || 'Bank Mandiri')} : ${escapeHtml(norek || '1320529111818')}</div>
                                            ${atasNama ? `<div style="font-size: 8px; color: #1E293B; margin-top: 3px;">a/n ${escapeHtml(atasNama)}</div>` : ''}
                                        </td>
                                        <td style="width: 32%; vertical-align: bottom; text-align: right; padding-top: 14px; font-size: 10px; font-weight: 700; color: #0F172A;">
                                            ${escapeHtml(penandatangan)}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        `;
    }

    document.getElementById('previewContent').innerHTML = html;
    fitPreviewPaper();
}

function fitPreviewPaper() {
    const wrapper = document.getElementById('previewScaleWrapper');
    const paper = document.getElementById('livePreviewPaper');
    if (!wrapper || !paper) return;

    const availableWidth = wrapper.clientWidth;
    if (availableWidth <= 0) return;

    const scale = Math.min(1, availableWidth / 595);
    paper.style.transform = `scale(${scale})`;
    wrapper.style.height = (paper.offsetHeight * scale) + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('invoiceForm');
    if (form) {
        form.addEventListener('input', updateRingkasanAndPreview);
        form.addEventListener('change', updateRingkasanAndPreview);
    }

    const transaksiSelect = document.getElementById('transaksi_id');
    if (transaksiSelect) {
        transaksiSelect.addEventListener('change', toggleTransaksiMode);
    }

    const generateBtn = document.getElementById('generateBtn');
    const currentUsahaId = @json($currentUsaha?->id);
    if (generateBtn) {
        generateBtn.addEventListener('click', function() {
            if (!currentUsahaId) return;
            const tgl = document.getElementById('tanggal_invoice')?.value || '';
            const url = `{{ route('admin.invoices.generate-nomor') }}?usaha_id=${currentUsahaId}&tipe_invoice=${currentTipe}&tanggal_invoice=${encodeURIComponent(tgl)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.nomor_invoice) {
                        document.getElementById('nomor_invoice').value = data.nomor_invoice;
                        updateRingkasanAndPreview();
                    }
                })
                .catch(err => console.error('Generate nomor error:', err));
        });
    }

    window.addEventListener('resize', fitPreviewPaper);
    onTipeChange(currentTipe);
    toggleTransaksiMode();
});
</script>
