@php
    $isEdit = isset($penawaran);
    $valTipeSurat = old('tipe_surat', $isEdit ? ($penawaran->tipe_surat ?: 'hexa') : request('tipe_surat', 'hexa'));
    if (!in_array($valTipeSurat, ['hexa', 'jatidiri'], true)) {
        $valTipeSurat = 'hexa';
    }
    $d = $defaults ?? \App\Models\SuratPenawaran::defaultsFor($valTipeSurat);

    $valNomor = old('nomor_surat', $isEdit ? $penawaran->nomor_surat : '');
    $valTempat = old('tempat_surat', $isEdit ? ($penawaran->tempat_surat ?: $d['tempat_surat']) : $d['tempat_surat']);
    $valTanggal = old('tanggal_surat', $isEdit && $penawaran->tanggal_surat ? \Carbon\Carbon::parse($penawaran->tanggal_surat)->format('Y-m-d') : now()->format('Y-m-d'));
    $valLampiran = old('lampiran', $isEdit ? ($penawaran->lampiran ?: $d['lampiran']) : $d['lampiran']);
    $valJudul = old('judul_penawaran', $isEdit ? $penawaran->judul_penawaran : '');
    $valPerihal = old('perihal', $isEdit ? $penawaran->perihal : '');
    $valKepada = old('kepada_nama', $isEdit ? $penawaran->kepada_nama : '');
    $valDisusun = old('disusun_oleh', $isEdit ? ($penawaran->disusun_oleh ?: $d['disusun_oleh']) : $d['disusun_oleh']);

    $valHjJumlah = old('highlight_jumlah', $isEdit ? $penawaran->highlight_jumlah : '');
    $valHjProduk = old('highlight_produk', $isEdit ? $penawaran->highlight_produk : '');
    $valHjHarga = old('highlight_harga_satuan', $isEdit ? $penawaran->highlight_harga_satuan : '');
    $valCaption = old('caption_produk', $isEdit ? $penawaran->caption_produk : '');

    $valSalam = old('salam_pembuka', $isEdit ? ($penawaran->salam_pembuka ?: $d['salam_pembuka']) : $d['salam_pembuka']);
    $valPembuka = old('paragraf_pembuka', $isEdit ? $penawaran->paragraf_pembuka : '');
    $valPenyediaNama = old('penyedia_nama', $isEdit ? ($penawaran->penyedia_nama ?: $d['penyedia_nama']) : $d['penyedia_nama']);
    $valPenyediaAlamat = old('penyedia_alamat', $isEdit ? ($penawaran->penyedia_alamat ?: $d['penyedia_alamat']) : $d['penyedia_alamat']);
    $valPenyediaNpwp = old('penyedia_npwp', $isEdit ? ($penawaran->penyedia_npwp ?: $d['penyedia_npwp']) : $d['penyedia_npwp']);
    $valPenyediaNib = old('penyedia_nib', $isEdit ? ($penawaran->penyedia_nib ?: $d['penyedia_nib']) : $d['penyedia_nib']);
    $valPenyediaJabatan = old('penyedia_jabatan_pimpinan', $isEdit ? ($penawaran->penyedia_jabatan_pimpinan ?: $d['penyedia_jabatan_pimpinan']) : $d['penyedia_jabatan_pimpinan']);
    $valPenyediaPimpinan = old('penyedia_nama_pimpinan', $isEdit ? ($penawaran->penyedia_nama_pimpinan ?: $d['penyedia_nama_pimpinan']) : $d['penyedia_nama_pimpinan']);

    $valLabelNilai = old('label_nilai_penawaran', $isEdit ? ($penawaran->label_nilai_penawaran ?: $d['label_nilai_penawaran']) : $d['label_nilai_penawaran']);
    $valPpnNote = old('ppn_note', $isEdit ? ($penawaran->ppn_note ?: $d['ppn_note']) : $d['ppn_note']);
    $valPengantarKetentuan = old('pengantar_ketentuan', $isEdit ? ($penawaran->pengantar_ketentuan ?: $d['pengantar_ketentuan']) : $d['pengantar_ketentuan']);
    $valPenutup = old('paragraf_penutup', $isEdit ? $penawaran->paragraf_penutup : '');
    $valUseTtd = old('use_ttd_image', $isEdit ? ($penawaran->use_ttd_image ? '1' : '0') : '1');
    $valPromptAi = old('prompt_ai', $isEdit ? $penawaran->prompt_ai : '');

    $valHargaLayanan = old('ketentuan_harga_layanan', $isEdit && is_array($penawaran->ketentuan_harga_layanan) ? $penawaran->ketentuan_harga_layanan : $d['ketentuan_harga_layanan']);
    $valAdministrasi = old('ketentuan_administrasi', $isEdit && is_array($penawaran->ketentuan_administrasi) ? $penawaran->ketentuan_administrasi : $d['ketentuan_administrasi']);
    $valRingkasan = old('ringkasan_kartu', $isEdit && is_array($penawaran->ringkasan_kartu) ? $penawaran->ringkasan_kartu : $d['ringkasan_kartu']);

    $valLayoutMode = old('layout_mode', $isEdit ? ($penawaran->layout_mode ?: 'standard') : 'standard');
    $oldCustom = old('custom_sections');
    if (is_string($oldCustom)) {
        $decodedCustom = json_decode($oldCustom, true);
        $valCustomSections = is_array($decodedCustom) ? $decodedCustom : [];
    } elseif (is_array($oldCustom)) {
        $valCustomSections = $oldCustom;
    } else {
        $valCustomSections = ($isEdit && is_array($penawaran->custom_sections)) ? $penawaran->custom_sections : [];
    }

    $initialItems = old('items');
    if (!is_array($initialItems) || count($initialItems) === 0) {
        if ($isEdit && $penawaran->items->count() > 0) {
            $initialItems = $penawaran->items->map(fn ($it) => [
                'nama_item' => $it->nama_item,
                'harga_satuan' => (float) $it->harga_satuan,
                'qty' => (float) $it->qty == (int) $it->qty ? (int) $it->qty : (float) $it->qty,
                'satuan' => $it->satuan,
            ])->toArray();
        } else {
            $initialItems = [[
                'nama_item' => '',
                'harga_satuan' => '',
                'qty' => 1,
                'satuan' => 'Paket',
            ]];
        }
    }

    $showManualDefault = $isEdit || $errors->any();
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
    <!-- Left Column: AI Prompt + Optional Manual Edit -->
    <div class="xl:col-span-6 space-y-5">
        <form action="{{ $formAction }}" method="POST" id="penawaranForm" class="space-y-5">
            @csrf
            @if($isEdit)
                @method('PUT')
            @else
                <input type="hidden" name="usaha_id" value="{{ $currentUsaha?->id }}">
            @endif
            <input type="hidden" name="tipe_surat" id="tipe_surat" value="{{ $valTipeSurat }}">
            <input type="hidden" name="layout_mode" id="layout_mode" value="{{ $valLayoutMode }}">
            <input type="hidden" name="custom_sections" id="custom_sections_json" value='@json($valCustomSections)'>

            <!-- Selector Brand Template: Hexagon vs Jatidiri -->
            <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-[12px] font-bold text-[#0F172A]">Pilih Template Brand &amp; Layout Surat</span>
                    <span class="text-[11px] text-[#64748B]">Beda header, footer, logo, TTD &amp; gaya halaman</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" id="btnBrandHexa" onclick="selectTipeSurat('hexa')" class="text-left p-3 rounded-2xl border-2 transition-all {{ $valTipeSurat === 'hexa' ? 'border-[#0052CC] bg-[#F0F4FF]' : 'border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-bold text-[#0F172A]">Hexagon Inc.</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E0E7FF] text-[#0052CC]">SPH</span>
                        </div>
                        <p class="text-[10.5px] text-[#64748B] mt-1">Korporat biru #0052CC, bersih &amp; formal</p>
                    </button>
                    <button type="button" id="btnBrandJatidiri" onclick="selectTipeSurat('jatidiri')" class="text-left p-3 rounded-2xl border-2 transition-all {{ $valTipeSurat === 'jatidiri' ? 'border-[#4F4FF0] bg-[#E6EFF7]' : 'border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#CBD5E1]' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-bold text-[#0F172A]">Jatidiri.app</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E6EFF7] text-[#4F4FF0]">PROPOSAL</span>
                        </div>
                        <p class="text-[10.5px] text-[#4B5563] mt-1">Jatidiri v2.0 (#4F4FF0) &amp; kanvas #F0F7FD</p>
                    </button>
                </div>
            </div>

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

            <!-- Card 1: AI Brief Composer / Restyle -->
            <div class="bg-white rounded-[20px] border border-[#C7D2FE] shadow-[0_6px_20px_rgba(59,65,227,0.06)] overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-[#EEF2FF] to-[#F8FAFC] border-b border-[#E0E7FF] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#3B41E3] text-white flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 id="composerBrandTitle" class="text-[14px] font-bold text-[#0F172A]">AI Penawaran Composer ({{ $valTipeSurat === 'jatidiri' ? 'Jatidiri.app' : 'Hexagon' }})</h2>
                            <p class="text-[11px] text-[#64748B]">Susun surat baru dari brief atau sesuaikan styling dokumen eksternal</p>
                        </div>
                    </div>
                    <span id="modeBadgeTop" class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-white text-[#3B41E3] border border-[#C7D2FE]">GEMINI AI</span>
                </div>

                <!-- Tab Switcher -->
                <div class="px-6 pt-4 flex gap-2 border-b border-[#EEF2F6]">
                    <button type="button" id="btnTabCompose" onclick="switchAiTab('compose')" class="px-3.5 py-2 text-[12px] font-bold border-b-2 border-[#3B41E3] text-[#3B41E3] -mb-px transition-colors">
                        Susun Baru (AI Brief)
                    </button>
                    <button type="button" id="btnTabRestyle" onclick="switchAiTab('restyle')" class="px-3.5 py-2 text-[12px] font-semibold border-b-2 border-transparent text-[#64748B] hover:text-[#0F172A] -mb-px transition-colors">
                        Sesuaikan Styling Dokumen (Restyle)
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <!-- Tab 1: Compose Brief -->
                    <div id="tabComposePane" class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-[13px] font-semibold text-[#0F172A]">Tujuan &amp; Kebutuhan Penawaran</label>
                                <button type="button" onclick="fillSamplePrompt()" class="text-[11px] font-semibold text-[#3B41E3] hover:underline">
                                    Isi contoh brief
                                </button>
                            </div>
                            <textarea name="prompt_ai" id="prompt_ai" rows="5" placeholder="Contoh: Buatkan surat penawaran harga untuk PT Fashion Stitch (Bpk. Joshua). Kebutuhan: 135 unit lisensi Windows 11 Pro GGWA dengan harga satuan Rp 3.740.000. Harga belum termasuk PPN 11%, pembayaran non-refundable, SLA infrastruktur 99,8%." class="w-full bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A] rounded-2xl px-4 py-3 text-[13px] leading-relaxed focus:outline-none focus:border-[#3B41E3] focus:bg-white transition-all">{{ $valPromptAi }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="aiGenerateBtn" onclick="runAiCompose(false)" class="px-4 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl shadow-sm transition-colors flex items-center gap-2" {{ !$currentUsaha ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <span id="aiBtnLabel">Susun dengan AI</span>
                            </button>

                            <button type="button" id="aiReviseBtn" onclick="runAiCompose(true)" class="px-4 py-2.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12.5px] font-semibold rounded-xl border border-[#C7D2FE] transition-colors" {{ !$currentUsaha ? 'disabled' : '' }}>
                                Revisi Draft saat ini
                            </button>
                        </div>
                    </div>

                    <!-- Tab 2: Restyle External Document -->
                    <div id="tabRestylePane" class="hidden space-y-4">
                        <div class="p-3 rounded-xl bg-[#F0F4FF] border border-[#C7D2FE] text-[11.5px] text-[#1E3A8A] leading-relaxed">
                            <strong class="font-bold">100% Konten Utuh &amp; Layout Fleksibel:</strong> Upload file <code>.docx</code>, <code>.pdf</code>, <code>.txt</code> atau paste teks penawaran yang dibuat di aplikasi lain. AI akan menata ulang struktur bab, tabel &amp; poinnya ke styling resmi Hexagon tanpa mengubah kata atau angka aslinya.
                        </div>

                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1.5">Upload Dokumen Sumber (.docx / .pdf / .txt)</label>
                            <input type="file" id="restyle_file" accept=".docx,.pdf,.txt,.md" class="block w-full text-[12px] text-[#64748B] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-[12px] file:font-semibold file:bg-[#EEF2FF] file:text-[#3B41E3] hover:file:bg-[#E0E7FF] bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl p-1.5">
                        </div>

                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1.5">Atau Paste Teks Mentah Dokumen</label>
                            <textarea id="restyle_text" rows="5" placeholder="Paste isi dokumen penawaran Anda di sini (boleh sekaligus dengan upload file atau hanya paste teks saja)..." class="w-full bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A] rounded-2xl px-4 py-3 text-[12.5px] leading-relaxed focus:outline-none focus:border-[#3B41E3] focus:bg-white transition-all"></textarea>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="aiRestyleBtn" onclick="runAiRestyle()" class="px-4 py-2.5 bg-[#0052CC] hover:bg-[#0041A3] text-white text-[13px] font-semibold rounded-xl shadow-sm transition-colors flex items-center gap-2" {{ !$currentUsaha ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                                </svg>
                                <span id="aiRestyleBtnLabel">Sesuaikan Styling (100% Konten Utuh)</span>
                            </button>
                        </div>
                    </div>

                    <div id="aiAlertBox" class="hidden p-3 rounded-xl text-[12px] font-medium"></div>

                    <div class="pt-2 border-t border-[#EEF2F6] flex justify-end">
                        <button type="button" id="toggleManualBtn" onclick="toggleManualPanel()" class="px-3.5 py-2 bg-[#F8FAFC] hover:bg-[#F1F5F9] text-[#0F172A] text-[12px] font-semibold rounded-xl border border-[#E2E8F0] transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span id="toggleManualLabel">{{ $showManualDefault ? 'Sembunyikan Edit Manual' : 'Edit Manual' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Card 2: Nomor & Tanggal Surat -->
            <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-5 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nomor Surat <span class="text-[#E11D48]">*</span></label>
                        <div class="flex gap-2">
                            <input type="text" name="nomor_surat" id="nomor_surat" value="{{ $valNomor }}" placeholder="001/SPH/HXGN/XI/2026" class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white" required {{ !$currentUsaha ? 'disabled' : '' }}>
                            <button type="button" id="generateNomorBtn" class="px-3 py-2 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl border border-[#C7D2FE] whitespace-nowrap" {{ !$currentUsaha ? 'disabled' : '' }}>
                                Generate
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" id="tanggal_surat" value="{{ $valTanggal }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-3.5 py-2 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white">
                    </div>
                </div>
            </div>

            <!-- Card 3: Collapsible Manual Editor -->
            <div id="manualEditPanel" class="{{ $showManualDefault ? '' : 'hidden' }} bg-white rounded-[20px] border border-[#EEF2F6] p-6 shadow-[0_4px_16px_rgba(15,23,42,0.02)] space-y-6">
                <div class="border-b border-[#EEF2F6] pb-3">
                    <h3 class="text-[14px] font-bold text-[#0F172A]">Edit Manual Konten Surat</h3>
                    <p class="text-[11.5px] text-[#64748B]">Semua perubahan langsung tampil di Live Preview (3 halaman)</p>
                </div>

                <!-- Cover & Metadata -->
                <div class="space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#3B41E3]">Halaman 1 &mdash; Cover &amp; Metadata</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Subjudul Cover</label>
                            <input type="text" name="judul_penawaran" id="judul_penawaran" value="{{ $valJudul }}" placeholder="Contoh: Penawaran Lisensi Windows" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Perihal <span class="text-[#E11D48]">*</span></label>
                            <input type="text" name="perihal" id="perihal" value="{{ $valPerihal }}" placeholder="Surat Penawaran Harga (SPH)..." class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Kepada Yth. <span class="text-[#E11D48]">*</span></label>
                            <input type="text" name="kepada_nama" id="kepada_nama" value="{{ $valKepada }}" placeholder="PT. Klien / Nama PIC" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Tempat Surat</label>
                            <input type="text" name="tempat_surat" id="tempat_surat" value="{{ $valTempat }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Lampiran</label>
                            <input type="text" name="lampiran" id="lampiran" value="{{ $valLampiran }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Disusun Oleh</label>
                            <input type="text" name="disusun_oleh" id="disusun_oleh" value="{{ $valDisusun }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Kartu Highlight: Jumlah</label>
                            <input type="text" name="highlight_jumlah" id="highlight_jumlah" value="{{ $valHjJumlah }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Kartu Highlight: Produk</label>
                            <input type="text" name="highlight_produk" id="highlight_produk" value="{{ $valHjProduk }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Kartu Highlight: Harga Satuan</label>
                            <input type="text" name="highlight_harga_satuan" id="highlight_harga_satuan" value="{{ $valHjHarga }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Caption Produk Cover</label>
                        <input type="text" name="caption_produk" id="caption_produk" value="{{ $valCaption }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[12.5px]">
                    </div>
                </div>

                <!-- Section 1 (Standard Only) -->
                <div id="standardSection1Wrapper" class="space-y-3 pt-4 border-t border-[#EEF2F6]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#3B41E3]">Halaman 2 &mdash; Pendahuluan &amp; Identitas Penyedia</p>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Salam Pembuka</label>
                        <input type="text" name="salam_pembuka" id="salam_pembuka" value="{{ $valSalam }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Paragraf Pembuka <span class="text-[#E11D48]">*</span></label>
                        <textarea name="paragraf_pembuka" id="paragraf_pembuka" rows="3" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]" {{ $valLayoutMode === 'flexible' ? '' : 'required' }}>{{ $valPembuka }}</textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Nama Perusahaan</label>
                            <input type="text" name="penyedia_nama" id="penyedia_nama" value="{{ $valPenyediaNama }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Alamat Perusahaan</label>
                            <input type="text" name="penyedia_alamat" id="penyedia_alamat" value="{{ $valPenyediaAlamat }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">NPWP</label>
                            <input type="text" name="penyedia_npwp" id="penyedia_npwp" value="{{ $valPenyediaNpwp }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">NIB</label>
                            <input type="text" name="penyedia_nib" id="penyedia_nib" value="{{ $valPenyediaNib }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Jabatan Pimpinan</label>
                            <input type="text" name="penyedia_jabatan_pimpinan" id="penyedia_jabatan_pimpinan" value="{{ $valPenyediaJabatan }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Nama Pimpinan</label>
                            <input type="text" name="penyedia_nama_pimpinan" id="penyedia_nama_pimpinan" value="{{ $valPenyediaPimpinan }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Items -->
                <div class="space-y-3 pt-4 border-t border-[#EEF2F6]">
                    <div class="flex items-center justify-between">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#3B41E3]">Rincian Penawaran (Item Harga)</p>
                        <button type="button" onclick="addPenawaranItem()" class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] text-[12px] font-bold rounded-xl border border-[#C7D2FE]">
                            + Tambah Item
                        </button>
                    </div>

                    <div id="itemsContainer" class="space-y-2.5">
                        @foreach($initialItems as $idx => $item)
                            <div class="sp-item-row p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="sp-item-label text-[11.5px] font-bold text-[#3B41E3]">Item #{{ $idx + 1 }}</span>
                                    <button type="button" onclick="removePenawaranItem(this)" class="sp-remove-btn text-[11px] font-semibold text-[#E11D48] hover:underline">Hapus</button>
                                </div>
                                <div>
                                    <input type="text" name="items[{{ $idx }}][nama_item]" value="{{ $item['nama_item'] ?? '' }}" placeholder="Nama Produk / Layanan" class="sp-in-nama w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]" required>
                                </div>
                                <div class="grid grid-cols-12 gap-2.5">
                                    <div class="col-span-5">
                                        <label class="block text-[10.5px] text-[#64748B] mb-0.5">Harga Satuan (Rp)</label>
                                        <input type="number" step="1" min="0" name="items[{{ $idx }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}" class="sp-in-harga w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]" required>
                                    </div>
                                    <div class="col-span-3">
                                        <label class="block text-[10.5px] text-[#64748B] mb-0.5">Qty</label>
                                        <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?? 1 }}" class="sp-in-qty w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]" required>
                                    </div>
                                    <div class="col-span-4">
                                        <label class="block text-[10.5px] text-[#64748B] mb-0.5">Satuan</label>
                                        <input type="text" name="items[{{ $idx }}][satuan]" value="{{ $item['satuan'] ?? 'Paket' }}" class="sp-in-satuan w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Label Box Nilai Penawaran</label>
                            <input type="text" name="label_nilai_penawaran" id="label_nilai_penawaran" value="{{ $valLabelNilai }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Catatan Pajak</label>
                            <input type="text" name="ppn_note" id="ppn_note" value="{{ $valPpnNote }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]">
                        </div>
                    </div>
                </div>

                <!-- Section 3 & 4 (Standard Only) -->
                <div id="standardSection3Wrapper" class="space-y-3 pt-4 border-t border-[#EEF2F6]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#3B41E3]">Halaman 3 &mdash; Syarat Ketentuan, Ringkasan &amp; Penutup</p>

                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Kalimat Pengantar Syarat &amp; Ketentuan</label>
                        <input type="text" name="pengantar_ketentuan" id="pengantar_ketentuan" value="{{ $valPengantarKetentuan }}" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[12.5px]">
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Ketentuan Harga &amp; Layanan (4 Poin)</label>
                        <div id="hargaLayananInputs" class="space-y-2">
                            @for($i = 0; $i < 4; $i++)
                                @php $hl = $valHargaLayanan[$i] ?? ['title' => '', 'text' => '']; @endphp
                                <div class="grid grid-cols-12 gap-2">
                                    <input type="text" name="ketentuan_harga_layanan[{{ $i }}][title]" value="{{ $hl['title'] ?? '' }}" placeholder="Judul" class="col-span-4 bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12px] hl-title">
                                    <input type="text" name="ketentuan_harga_layanan[{{ $i }}][text]" value="{{ $hl['text'] ?? '' }}" placeholder="Isi ketentuan..." class="col-span-8 bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12px] hl-text">
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Ketentuan Administrasi (4 Poin)</label>
                        <div id="administrasiInputs" class="space-y-2">
                            @for($i = 0; $i < 4; $i++)
                                @php
                                    $adm = $valAdministrasi[$i] ?? ['text' => ''];
                                    $admVal = is_array($adm) ? ($adm['text'] ?? '') : $adm;
                                @endphp
                                <input type="text" name="ketentuan_administrasi[{{ $i }}][text]" value="{{ $admVal }}" placeholder="Isi ketentuan administrasi..." class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12px] adm-text">
                            @endfor
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">4 Kartu Ringkasan Penawaran</label>
                        <div id="ringkasanInputs" class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                            @for($i = 0; $i < 4; $i++)
                                @php $rk = $valRingkasan[$i] ?? ['label' => '', 'value' => '']; @endphp
                                <div class="p-2.5 rounded-xl bg-[#F8FAFC] border border-[#EEF2F6] grid grid-cols-2 gap-2">
                                    <input type="text" name="ringkasan_kartu[{{ $i }}][label]" value="{{ $rk['label'] ?? '' }}" placeholder="Label" class="bg-white border border-[#EEF2F6] rounded-lg px-2.5 py-1 text-[12px] rk-label">
                                    <input type="text" name="ringkasan_kartu[{{ $i }}][value]" value="{{ $rk['value'] ?? '' }}" placeholder="Nilai" class="bg-white border border-[#EEF2F6] rounded-lg px-2.5 py-1 text-[12px] rk-value">
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div>
                        <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Paragraf Penutup <span class="text-[#E11D48]">*</span></label>
                        <textarea name="paragraf_penutup" id="paragraf_penutup" rows="3" class="w-full bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-3.5 py-2 text-[13px]" {{ $valLayoutMode === 'flexible' ? '' : 'required' }}>{{ $valPenutup }}</textarea>
                    </div>
                </div>

                <!-- Mode Fleksibel Editor (Restyle) -->
                <div id="flexibleEditorSection" class="{{ $valLayoutMode === 'flexible' ? '' : 'hidden' }} space-y-3 pt-4 border-t border-[#EEF2F6]">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-[#F0F4FF] border border-[#C7D2FE] rounded-xl px-3.5 py-2.5">
                        <div>
                            <p class="text-[11.5px] font-bold text-[#0052CC]">Blok Konten Fleksibel (Mode Restyle Aktif)</p>
                            <p class="text-[10.5px] text-[#475569]">Edit teks, poin, atau isi tabel tiap bab di bawah — langsung tampil di Live Preview, PDF &amp; Word.</p>
                        </div>
                        <button type="button" onclick="switchToStandardMode()" class="px-2.5 py-1.5 bg-white hover:bg-[#FEF2F2] text-[#E11D48] text-[11px] font-bold rounded-lg border border-[#FECDD3] transition-colors">
                            Kembali ke Mode Standar 4 Bab
                        </button>
                    </div>
                    <div id="flexibleSectionsContainer" class="space-y-3"></div>
                </div>

                <div class="pt-3 border-t border-[#EEF2F6]">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none pt-1">
                        <input type="checkbox" name="use_ttd_image" id="use_ttd_image" value="1" class="w-4 h-4 rounded border-[#CBD5E1] text-[#3B41E3]" {{ $valUseTtd == '1' ? 'checked' : '' }}>
                        <span class="text-[12.5px] font-semibold text-[#0F172A]">Tampilkan gambar tanda tangan resmi &amp; stempel (`ttd-hexa.png`)</span>
                    </label>
                </div>
            </div>

            <!-- Action Submit Bar -->
            <div class="bg-white rounded-[20px] border border-[#EEF2F6] px-6 py-4 flex flex-wrap items-center justify-between gap-3 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
                <a href="{{ route('admin.penawaran.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-white border border-[#E2E8F0] hover:bg-[#F1F5F9] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl transition-colors shadow-sm" {{ !$currentUsaha ? 'disabled' : '' }}>
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan & Buka Opsi Export' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Right Column: 3-Page 1:1 Live Preview -->
    <div class="xl:col-span-6 xl:sticky xl:top-6 space-y-3">
        <div class="flex items-center justify-between px-1">
            <div>
                <h2 id="previewTitleLabel" class="text-[14px] font-bold text-[#0F172A]">Live Preview Surat Penawaran (3 Halaman)</h2>
                <p class="text-[11px] text-[#64748B]">Tampilan 1:1 sesuai hasil PDF &amp; Word (.docx)</p>
            </div>
            <span id="previewBrandBadge" class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                {{ $valTipeSurat === 'jatidiri' ? 'JATIDIRI' : 'HEXAGON' }}
            </span>
        </div>

        <div id="previewScaleWrapper" class="w-full overflow-hidden">
            <div id="livePreviewStack" class="origin-top-left" style="width: 595px; font-family: 'Sora', sans-serif; color: #1D1D1F;"></div>
        </div>
    </div>
</div>

<script>
const ASSET_URLS = {
    headerHexa: @json(asset('penawaran/header-hexa.png')),
    footerHexa: @json(asset('penawaran/footer-hexa.png')),
    ttdHexa: @json(asset('penawaran/ttd-hexa.png')),
    headerJatidiri: @json(asset('penawaran/header-jatidiri.png')),
    footerJatidiri: @json(asset('penawaran/footer-jatidiri.png')),
    ttdJatidiri: @json(asset('penawaran/ttd-jatidiri.png')),
};
const DEFAULT_TEMPLATES = {
    hexa: @json(\App\Models\SuratPenawaran::defaultsHexa()),
    jatidiri: @json(\App\Models\SuratPenawaran::defaultsJatidiri()),
};
const CSRF_TOKEN = @json(csrf_token());
let nextItemIdx = {{ count($initialItems) }};
let currentLayoutMode = @json($valLayoutMode);
let currentCustomSections = @json($valCustomSections);
if (!Array.isArray(currentCustomSections)) currentCustomSections = [];

function getTipeSurat() {
    return document.getElementById('tipe_surat')?.value === 'jatidiri' ? 'jatidiri' : 'hexa';
}

function selectTipeSurat(tipe, syncDefaults = true) {
    const valid = tipe === 'jatidiri' ? 'jatidiri' : 'hexa';
    const prevTipe = getTipeSurat();
    const hidden = document.getElementById('tipe_surat');
    if (hidden) hidden.value = valid;

    const btnHexa = document.getElementById('btnBrandHexa');
    const btnJtd = document.getElementById('btnBrandJatidiri');
    if (btnHexa) {
        btnHexa.className = valid === 'hexa'
            ? 'text-left p-3 rounded-2xl border-2 transition-all border-[#0052CC] bg-[#F0F4FF]'
            : 'text-left p-3 rounded-2xl border-2 transition-all border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#CBD5E1]';
    }
    if (btnJtd) {
        btnJtd.className = valid === 'jatidiri'
            ? 'text-left p-3 rounded-2xl border-2 transition-all border-[#4F4FF0] bg-[#E6EFF7]'
            : 'text-left p-3 rounded-2xl border-2 transition-all border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#CBD5E1]';
    }

    const titleEl = document.getElementById('composerBrandTitle');
    if (titleEl) {
        titleEl.textContent = valid === 'jatidiri'
            ? 'AI Penawaran Composer (Jatidiri.app)'
            : 'AI Penawaran Composer (Hexagon)';
    }

    const badgeEl = document.getElementById('previewBrandBadge');
    if (badgeEl) {
        badgeEl.textContent = valid === 'jatidiri' ? 'JATIDIRI' : 'HEXAGON';
        badgeEl.className = valid === 'jatidiri'
            ? 'text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#E6EFF7] text-[#4F4FF0] border border-[#CBD5E1]'
            : 'text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]';
    }

    if (syncDefaults && prevTipe !== valid) {
        const dNew = DEFAULT_TEMPLATES[valid];
        const dPrev = DEFAULT_TEMPLATES[prevTipe];
        const simpleSync = [
            'tempat_surat', 'lampiran', 'disusun_oleh', 'salam_pembuka',
            'penyedia_nama', 'penyedia_alamat', 'penyedia_jabatan_pimpinan',
            'penyedia_nama_pimpinan', 'label_nilai_penawaran', 'ppn_note',
            'pengantar_ketentuan',
        ];
        simpleSync.forEach(fid => {
            const el = document.getElementById(fid);
            if (!el) return;
            const cur = (el.value || '').trim();
            if (cur === '' || cur === (dPrev[fid] || '').trim()) {
                el.value = dNew[fid] || '';
            }
        });

        // Update nomor surat format if empty or generated pattern
        const nomorEl = document.getElementById('nomor_surat');
        if (nomorEl && (!nomorEl.value.trim() || /\/(SPH\/HXGN|HKS-JTD)\//i.test(nomorEl.value))) {
            generateNomorSurat(false);
        }
    }

    syncModeUi();
    renderLivePreview();
}

function switchAiTab(tab) {
    const composeBtn = document.getElementById('btnTabCompose');
    const restyleBtn = document.getElementById('btnTabRestyle');
    const composePane = document.getElementById('tabComposePane');
    const restylePane = document.getElementById('tabRestylePane');
    const isRestyle = tab === 'restyle';

    if (composePane) composePane.classList.toggle('hidden', isRestyle);
    if (restylePane) restylePane.classList.toggle('hidden', !isRestyle);

    if (composeBtn) {
        composeBtn.className = isRestyle
            ? 'px-3.5 py-2 text-[12px] font-semibold border-b-2 border-transparent text-[#64748B] hover:text-[#0F172A] -mb-px transition-colors'
            : 'px-3.5 py-2 text-[12px] font-bold border-b-2 border-[#3B41E3] text-[#3B41E3] -mb-px transition-colors';
    }
    if (restyleBtn) {
        restyleBtn.className = isRestyle
            ? 'px-3.5 py-2 text-[12px] font-bold border-b-2 border-[#0052CC] text-[#0052CC] -mb-px transition-colors'
            : 'px-3.5 py-2 text-[12px] font-semibold border-b-2 border-transparent text-[#64748B] hover:text-[#0F172A] -mb-px transition-colors';
    }
}

function syncModeUi() {
    const modeInput = document.getElementById('layout_mode');
    const sectionsInput = document.getElementById('custom_sections_json');
    if (modeInput) modeInput.value = currentLayoutMode;
    if (sectionsInput) sectionsInput.value = JSON.stringify(currentCustomSections || []);

    const isFlex = currentLayoutMode === 'flexible' && Array.isArray(currentCustomSections) && currentCustomSections.length > 0;

    const s1 = document.getElementById('standardSection1Wrapper');
    const s3 = document.getElementById('standardSection3Wrapper');
    const flexSec = document.getElementById('flexibleEditorSection');
    const badgeTop = document.getElementById('modeBadgeTop');
    const previewTitle = document.getElementById('previewTitleLabel');

    if (s1) s1.classList.toggle('hidden', isFlex);
    if (s3) s3.classList.toggle('hidden', isFlex);
    if (flexSec) flexSec.classList.toggle('hidden', !isFlex);

    const pPembuka = document.getElementById('paragraf_pembuka');
    const pPenutup = document.getElementById('paragraf_penutup');
    if (pPembuka) pPembuka.required = !isFlex;
    if (pPenutup) pPenutup.required = !isFlex;

    if (badgeTop) badgeTop.textContent = isFlex ? 'RESTYLE FLEKSIBEL' : 'GEMINI AI';
    if (previewTitle) previewTitle.textContent = isFlex ? 'Live Preview Surat Penawaran (Mode Restyle)' : 'Live Preview Surat Penawaran (3 Halaman)';
}

function switchToStandardMode() {
    currentLayoutMode = 'standard';
    currentCustomSections = [];
    syncModeUi();
    renderLivePreview();
}

function saveFlexibleSectionsToHidden() {
    const sectionsInput = document.getElementById('custom_sections_json');
    if (sectionsInput) sectionsInput.value = JSON.stringify(currentCustomSections || []);
    renderLivePreview();
}

function moveFlexSection(idx, dir) {
    const target = idx + dir;
    if (target < 0 || target >= currentCustomSections.length) return;
    const temp = currentCustomSections[idx];
    currentCustomSections[idx] = currentCustomSections[target];
    currentCustomSections[target] = temp;
    renderFlexibleEditor();
    saveFlexibleSectionsToHidden();
}

function removeFlexSection(idx) {
    if (currentCustomSections.length <= 1) return;
    currentCustomSections.splice(idx, 1);
    renderFlexibleEditor();
    saveFlexibleSectionsToHidden();
}

function renderFlexibleEditor() {
    const container = document.getElementById('flexibleSectionsContainer');
    if (!container) return;

    container.innerHTML = currentCustomSections.map((sec, sIdx) => {
        const blocksHtml = (sec.blocks || []).map((blk, bIdx) => {
            const type = blk.type || 'paragraph';
            if (type === 'paragraph') {
                return `
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold uppercase text-[#64748B]">Paragraf</span>
                        <textarea rows="3" data-s="${sIdx}" data-b="${bIdx}" data-field="text" class="flex-blk-input w-full bg-white border border-[#E2E8F0] rounded-xl px-3 py-2 text-[12px] leading-relaxed">${escapeHtml(blk.text || '')}</textarea>
                    </div>
                `;
            }
            if (type === 'bullets') {
                const lines = (blk.items || []).join('\n');
                return `
                    <div class="space-y-1.5 bg-white border border-[#E2E8F0] rounded-xl p-2.5">
                        <span class="text-[10px] font-bold uppercase text-[#0052CC]">Kartu Poin / Bullets</span>
                        <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="heading" value="${escapeHtml(blk.heading || '')}" placeholder="Judul poin (opsional)" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1.5 text-[11.5px] font-semibold">
                        <textarea rows="3" data-s="${sIdx}" data-b="${bIdx}" data-field="items_lines" placeholder="1 baris = 1 poin" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1.5 text-[11.5px]">${escapeHtml(lines)}</textarea>
                    </div>
                `;
            }
            if (type === 'two_col_cards') {
                return `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 bg-white border border-[#E2E8F0] rounded-xl p-2.5">
                        <div class="space-y-1">
                            <span class="text-[10px] font-bold uppercase text-[#0052CC]">Kartu Kiri</span>
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="left_title" value="${escapeHtml(blk.left_title || '')}" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2 py-1 text-[11.5px] font-semibold">
                            <textarea rows="3" data-s="${sIdx}" data-b="${bIdx}" data-field="left_lines" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2 py-1 text-[11px]">${escapeHtml((blk.left_items || []).join('\n'))}</textarea>
                        </div>
                        <div class="space-y-1">
                            <span class="text-[10px] font-bold uppercase text-[#0052CC]">Kartu Kanan</span>
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="right_title" value="${escapeHtml(blk.right_title || '')}" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2 py-1 text-[11.5px] font-semibold">
                            <textarea rows="3" data-s="${sIdx}" data-b="${bIdx}" data-field="right_lines" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2 py-1 text-[11px]">${escapeHtml((blk.right_items || []).join('\n'))}</textarea>
                        </div>
                    </div>
                `;
            }
            if (type === 'table') {
                const headersLine = (blk.headers || []).join(' | ');
                const rowsLines = (blk.rows || []).map(r => (r || []).join(' | ')).join('\n');
                return `
                    <div class="space-y-1.5 bg-white border border-[#E2E8F0] rounded-xl p-2.5">
                        <span class="text-[10px] font-bold uppercase text-[#0052CC]">Tabel Dinamis (pisahkan kolom dengan tanda <code>|</code>)</span>
                        <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="table_headers" value="${escapeHtml(headersLine)}" placeholder="Kolom 1 | Kolom 2 | ..." class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11.5px] font-semibold">
                        <textarea rows="4" data-s="${sIdx}" data-b="${bIdx}" data-field="table_rows" placeholder="Baris 1 Kol 1 | Baris 1 Kol 2" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1.5 text-[11px] font-mono">${escapeHtml(rowsLines)}</textarea>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="footer_label" value="${escapeHtml(blk.footer_label || '')}" placeholder="Label Total (opsional)" class="flex-blk-input bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="footer_value" value="${escapeHtml(blk.footer_value || '')}" placeholder="Nilai Total (opsional)" class="flex-blk-input bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                        </div>
                    </div>
                `;
            }
            if (type === 'highlight_box') {
                return `
                    <div class="space-y-1.5 bg-[#F0F4FF] border border-[#C7D2FE] rounded-xl p-2.5">
                        <span class="text-[10px] font-bold uppercase text-[#0052CC]">Box Highlight Nilai</span>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="label" value="${escapeHtml(blk.label || '')}" placeholder="Label" class="flex-blk-input bg-white border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                            <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="amount" value="${escapeHtml(blk.amount || '')}" placeholder="Rp ..." class="flex-blk-input bg-white border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px] font-bold">
                        </div>
                        <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="terbilang" value="${escapeHtml(blk.terbilang || '')}" placeholder="Terbilang..." class="flex-blk-input w-full bg-white border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                        <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="note" value="${escapeHtml(blk.note || '')}" placeholder="Catatan..." class="flex-blk-input w-full bg-white border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                    </div>
                `;
            }
            if (type === 'summary_cards') {
                const cardLines = (blk.cards || []).map(c => `${c.label || ''} | ${c.value || ''}`).join('\n');
                return `
                    <div class="space-y-1.5 bg-white border border-[#E2E8F0] rounded-xl p-2.5">
                        <span class="text-[10px] font-bold uppercase text-[#0052CC]">Kartu Ringkasan (Label | Nilai per baris)</span>
                        <input type="text" data-s="${sIdx}" data-b="${bIdx}" data-field="caption" value="${escapeHtml(blk.caption || '')}" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">
                        <textarea rows="3" data-s="${sIdx}" data-b="${bIdx}" data-field="cards_lines" class="flex-blk-input w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg px-2.5 py-1 text-[11px]">${escapeHtml(cardLines)}</textarea>
                    </div>
                `;
            }
            return '';
        }).join('');

        return `
            <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5">
                <div class="flex items-center gap-2">
                    <input type="text" data-s="${sIdx}" class="flex-sec-title flex-1 bg-white border border-[#CBD5E1] rounded-xl px-3 py-1.5 text-[12px] font-bold text-[#0052CC]" value="${escapeHtml(sec.title || '')}" placeholder="Judul Bab / Bagian">
                    <button type="button" onclick="moveFlexSection(${sIdx}, -1)" class="px-2 py-1 text-[11px] bg-white border border-[#E2E8F0] rounded-lg hover:bg-[#F1F5F9]" title="Naik">&uarr;</button>
                    <button type="button" onclick="moveFlexSection(${sIdx}, 1)" class="px-2 py-1 text-[11px] bg-white border border-[#E2E8F0] rounded-lg hover:bg-[#F1F5F9]" title="Turun">&darr;</button>
                    <button type="button" onclick="removeFlexSection(${sIdx})" class="px-2 py-1 text-[11px] text-[#E11D48] bg-white border border-[#FECDD3] rounded-lg hover:bg-[#FEF2F2]">Hapus</button>
                </div>
                <div class="space-y-2">${blocksHtml}</div>
            </div>
        `;
    }).join('');

    container.querySelectorAll('.flex-sec-title').forEach(inp => {
        inp.addEventListener('input', e => {
            const sIdx = parseInt(e.target.dataset.s, 10);
            if (currentCustomSections[sIdx]) {
                currentCustomSections[sIdx].title = e.target.value;
                saveFlexibleSectionsToHidden();
            }
        });
    });

    container.querySelectorAll('.flex-blk-input').forEach(inp => {
        inp.addEventListener('input', e => {
            const sIdx = parseInt(e.target.dataset.s, 10);
            const bIdx = parseInt(e.target.dataset.b, 10);
            const field = e.target.dataset.field;
            const blk = currentCustomSections[sIdx]?.blocks?.[bIdx];
            if (!blk) return;

            const val = e.target.value;
            if (field === 'items_lines') {
                blk.items = val.split(/\r?\n/).map(x => x.trim()).filter(Boolean);
            } else if (field === 'left_lines') {
                blk.left_items = val.split(/\r?\n/).map(x => x.trim()).filter(Boolean);
            } else if (field === 'right_lines') {
                blk.right_items = val.split(/\r?\n/).map(x => x.trim()).filter(Boolean);
            } else if (field === 'table_headers') {
                blk.headers = val.split('|').map(x => x.trim());
            } else if (field === 'table_rows') {
                blk.rows = val.split(/\r?\n/).filter(l => l.trim() !== '').map(line => line.split('|').map(c => c.trim()));
            } else if (field === 'cards_lines') {
                blk.cards = val.split(/\r?\n/).filter(l => l.trim() !== '').slice(0, 4).map(line => {
                    const [lbl, ...rest] = line.split('|');
                    return { label: (lbl || '').trim(), value: rest.join('|').trim() };
                });
            } else {
                blk[field] = val;
            }
            saveFlexibleSectionsToHidden();
        });
    });
}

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

function formatRupiahNum(num) {
    const n = Math.round(Number(num) || 0);
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatTanggalIndo(dateStr) {
    if (!dateStr) return '-';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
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

function getTerbilangUpper(num) {
    const val = Math.round(Number(num) || 0);
    if (val <= 0) return 'NOL RUPIAH.';
    return (terbilang(val).replace(/\s+/g, ' ').trim() + ' RUPIAH.').toUpperCase();
}

function toggleManualPanel(forceOpen = null) {
    const panel = document.getElementById('manualEditPanel');
    const lbl = document.getElementById('toggleManualLabel');
    if (!panel) return;
    const isHidden = panel.classList.contains('hidden');
    const shouldShow = forceOpen !== null ? forceOpen : isHidden;
    panel.classList.toggle('hidden', !shouldShow);
    if (lbl) lbl.textContent = shouldShow ? 'Sembunyikan Edit Manual' : 'Edit Manual';
}

function fillSamplePrompt() {
    if (getTipeSurat() === 'jatidiri') {
        document.getElementById('prompt_ai').value =
            'Buatkan surat penawaran kerja sama dan penyampaian proposal Jatidiri Sekolah untuk Kepala SMK Negeri 1 Bandung (Dra. Lilis Yuyun, M.M.Pd.). Ruang lingkup: Tes Kecerdasan, Bakat Akademik, Kepribadian, Gaya Belajar, Minat Karier, Kepribadian Kerja, Kesehatan Mental, Jatidiri Kesiapan Kerja Luar Negeri kelas XII, serta Executive Dashboard, BK Digital, dan HalloPsy.';
        return;
    }
    document.getElementById('prompt_ai').value =
        'Buatkan Surat Penawaran Harga (SPH) untuk PT. Fashion Stitch / Bpk. Joshua atas kebutuhan 135 unit lisensi Windows 11 Pro GGWA (Windows GGWA – Windows 11 Pro – Legalization Get Genuine) dengan harga satuan Rp 3.740.000 per unit. Harga belum termasuk PPN 11%, SLA infrastruktur 99,8%, dokumen wajib PO/KTP/NPWP, invoice softcopy via email.';
}

function createPenawaranItemHtml(idx, data = {}) {
    return `
        <div class="sp-item-row p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#EEF2F6] space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="sp-item-label text-[11.5px] font-bold text-[#3B41E3]">Item #${idx + 1}</span>
                <button type="button" onclick="removePenawaranItem(this)" class="sp-remove-btn text-[11px] font-semibold text-[#E11D48] hover:underline">Hapus</button>
            </div>
            <div>
                <input type="text" name="items[${idx}][nama_item]" value="${escapeHtml(data.nama_item || '')}" placeholder="Nama Produk / Layanan" class="sp-in-nama w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-2 text-[12.5px]" required>
            </div>
            <div class="grid grid-cols-12 gap-2.5">
                <div class="col-span-5">
                    <label class="block text-[10.5px] text-[#64748B] mb-0.5">Harga Satuan (Rp)</label>
                    <input type="number" step="1" min="0" name="items[${idx}][harga_satuan]" value="${data.harga_satuan ?? 0}" class="sp-in-harga w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]" required>
                </div>
                <div class="col-span-3">
                    <label class="block text-[10.5px] text-[#64748B] mb-0.5">Qty</label>
                    <input type="number" step="0.01" min="0.01" name="items[${idx}][qty]" value="${data.qty ?? 1}" class="sp-in-qty w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]" required>
                </div>
                <div class="col-span-4">
                    <label class="block text-[10.5px] text-[#64748B] mb-0.5">Satuan</label>
                    <input type="text" name="items[${idx}][satuan]" value="${escapeHtml(data.satuan ?? 'Paket')}" class="sp-in-satuan w-full bg-white border border-[#EEF2F6] rounded-xl px-3 py-1.5 text-[12.5px]">
                </div>
            </div>
        </div>
    `;
}

function addPenawaranItem(data = {}) {
    const container = document.getElementById('itemsContainer');
    container.insertAdjacentHTML('beforeend', createPenawaranItemHtml(nextItemIdx++, data));
    refreshItemLabels();
    renderLivePreview();
}

function removePenawaranItem(btn) {
    const rows = document.querySelectorAll('#itemsContainer .sp-item-row');
    if (rows.length <= 1) return;
    btn.closest('.sp-item-row').remove();
    refreshItemLabels();
    renderLivePreview();
}

function refreshItemLabels() {
    const rows = document.querySelectorAll('#itemsContainer .sp-item-row');
    rows.forEach((row, i) => {
        const lbl = row.querySelector('.sp-item-label');
        if (lbl) lbl.textContent = `Item #${i + 1}`;
        const rm = row.querySelector('.sp-remove-btn');
        if (rm) rm.style.display = rows.length > 1 ? 'inline' : 'none';
    });
}

function collectCurrentDraft() {
    const items = [];
    document.querySelectorAll('#itemsContainer .sp-item-row').forEach(row => {
        const nama = row.querySelector('.sp-in-nama')?.value || '';
        const harga = parseFloat(row.querySelector('.sp-in-harga')?.value || 0) || 0;
        const qty = parseFloat(row.querySelector('.sp-in-qty')?.value || 1) || 1;
        const satuan = row.querySelector('.sp-in-satuan')?.value || 'Paket';
        items.push({ nama_item: nama, harga_satuan: harga, qty, satuan, jumlah_harga: Math.round(harga * qty) });
    });

    const hargaLayanan = [];
    document.querySelectorAll('#hargaLayananInputs > div').forEach(row => {
        hargaLayanan.push({
            title: row.querySelector('.hl-title')?.value || '',
            text: row.querySelector('.hl-text')?.value || '',
        });
    });

    const administrasi = [];
    document.querySelectorAll('#administrasiInputs .adm-text').forEach(inp => {
        administrasi.push({ text: inp.value || '' });
    });

    const ringkasan = [];
    document.querySelectorAll('#ringkasanInputs > div').forEach(box => {
        ringkasan.push({
            label: box.querySelector('.rk-label')?.value || '',
            value: box.querySelector('.rk-value')?.value || '',
        });
    });

    return {
        judul_penawaran: document.getElementById('judul_penawaran')?.value || '',
        perihal: document.getElementById('perihal')?.value || '',
        kepada_nama: document.getElementById('kepada_nama')?.value || '',
        lampiran: document.getElementById('lampiran')?.value || '',
        highlight_jumlah: document.getElementById('highlight_jumlah')?.value || '',
        highlight_produk: document.getElementById('highlight_produk')?.value || '',
        highlight_harga_satuan: document.getElementById('highlight_harga_satuan')?.value || '',
        caption_produk: document.getElementById('caption_produk')?.value || '',
        salam_pembuka: document.getElementById('salam_pembuka')?.value || '',
        paragraf_pembuka: document.getElementById('paragraf_pembuka')?.value || '',
        items,
        label_nilai_penawaran: document.getElementById('label_nilai_penawaran')?.value || '',
        ppn_note: document.getElementById('ppn_note')?.value || '',
        pengantar_ketentuan: document.getElementById('pengantar_ketentuan')?.value || '',
        ketentuan_harga_layanan: hargaLayanan,
        ketentuan_administrasi: administrasi,
        ringkasan_kartu: ringkasan,
        paragraf_penutup: document.getElementById('paragraf_penutup')?.value || '',
    };
}

function applyDraftToForm(draft) {
    const simpleFields = [
        'judul_penawaran', 'perihal', 'kepada_nama', 'lampiran',
        'highlight_jumlah', 'highlight_produk', 'highlight_harga_satuan', 'caption_produk',
        'salam_pembuka', 'paragraf_pembuka', 'label_nilai_penawaran', 'ppn_note',
        'pengantar_ketentuan', 'paragraf_penutup',
    ];
    simpleFields.forEach(f => {
        const el = document.getElementById(f);
        if (el && draft[f] !== undefined) el.value = draft[f];
    });

    if (Array.isArray(draft.items) && draft.items.length > 0) {
        const container = document.getElementById('itemsContainer');
        container.innerHTML = '';
        nextItemIdx = 0;
        draft.items.forEach(it => addPenawaranItem(it));
    }

    if (Array.isArray(draft.ketentuan_harga_layanan)) {
        const rows = document.querySelectorAll('#hargaLayananInputs > div');
        rows.forEach((row, i) => {
            const d = draft.ketentuan_harga_layanan[i] || { title: '', text: '' };
            if (row.querySelector('.hl-title')) row.querySelector('.hl-title').value = d.title || '';
            if (row.querySelector('.hl-text')) row.querySelector('.hl-text').value = d.text || '';
        });
    }

    if (Array.isArray(draft.ketentuan_administrasi)) {
        const inputs = document.querySelectorAll('#administrasiInputs .adm-text');
        inputs.forEach((inp, i) => {
            const d = draft.ketentuan_administrasi[i];
            inp.value = d ? (typeof d === 'string' ? d : (d.text || '')) : '';
        });
    }

    if (Array.isArray(draft.ringkasan_kartu)) {
        const boxes = document.querySelectorAll('#ringkasanInputs > div');
        boxes.forEach((box, i) => {
            const d = draft.ringkasan_kartu[i] || { label: '', value: '' };
            if (box.querySelector('.rk-label')) box.querySelector('.rk-label').value = d.label || '';
            if (box.querySelector('.rk-value')) box.querySelector('.rk-value').value = d.value || '';
        });
    }

    // Auto generate nomor jika nomor surat masih kosong
    const nomorInp = document.getElementById('nomor_surat');
    if (nomorInp && !nomorInp.value.trim()) {
        generateNomorSurat(false);
    }

    renderLivePreview();
}

function showAiAlert(msg, isError = false) {
    const box = document.getElementById('aiAlertBox');
    if (!box) return;
    box.className = isError
        ? 'p-3 rounded-xl text-[12px] font-medium bg-[#FEF2F2] text-[#E11D48] border border-[#FECDD3]'
        : 'p-3 rounded-xl text-[12px] font-medium bg-[#ECFDF5] text-[#059669] border border-[#A7F3D0]';
    box.textContent = msg;
    box.classList.remove('hidden');
}

function runAiCompose(isRevise) {
    const promptText = document.getElementById('prompt_ai')?.value?.trim() || '';
    if (promptText.length < 5) {
        showAiAlert('Tuliskan dulu tujuan, klien, atau kebutuhan penawaran minimal beberapa kata.', true);
        return;
    }

    const genBtn = document.getElementById('aiGenerateBtn');
    const revBtn = document.getElementById('aiReviseBtn');
    const lbl = document.getElementById('aiBtnLabel');
    if (genBtn) genBtn.disabled = true;
    if (revBtn) revBtn.disabled = true;
    if (lbl) lbl.textContent = isRevise ? 'Merevisi...' : 'Menyusun dengan AI...';

    const payload = {
        prompt: promptText,
        tipe_surat: getTipeSurat(),
        current_draft: isRevise ? collectCurrentDraft() : null,
    };

    fetch(@json(route('admin.penawaran.ai-generate')), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
    })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                showAiAlert(data.message || 'Gagal menyusun penawaran dengan AI.', true);
                return;
            }
            applyDraftToForm(data.draft);
            currentLayoutMode = 'standard';
            currentCustomSections = [];
            syncModeUi();
            renderLivePreview();
            showAiAlert('Berhasil disusun oleh AI! Cek Live Preview di kanan atau klik "Edit Manual" jika perlu penyesuaian.', false);
        })
        .catch(err => {
            console.error(err);
            showAiAlert('Terjadi kesalahan jaringan saat menghubungi AI.', true);
        })
        .finally(() => {
            if (genBtn) genBtn.disabled = false;
            if (revBtn) revBtn.disabled = false;
            if (lbl) lbl.textContent = 'Susun dengan AI';
        });
}

function runAiRestyle() {
    const fileInput = document.getElementById('restyle_file');
    const textInput = document.getElementById('restyle_text');
    const file = fileInput?.files?.[0] || null;
    const rawText = textInput?.value?.trim() || '';

    if (!file && rawText.length < 20) {
        showAiAlert('Upload file (.docx / .pdf / .txt) atau paste teks dokumen minimal 20 karakter terlebih dahulu.', true);
        return;
    }

    const btn = document.getElementById('aiRestyleBtn');
    const lbl = document.getElementById('aiRestyleBtnLabel');
    if (btn) btn.disabled = true;
    if (lbl) lbl.textContent = 'Menyesuaikan styling (100% konten utuh)...';

    const fd = new FormData();
    fd.append('tipe_surat', getTipeSurat());
    if (file) fd.append('file', file);
    if (rawText) fd.append('raw_text', rawText);

    fetch(@json(route('admin.penawaran.ai-restyle')), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json',
        },
        body: fd,
    })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                showAiAlert(data.message || 'Gagal menyesuaikan styling dokumen.', true);
                return;
            }
            const draft = data.draft || {};
            if (draft.nomor_surat) {
                const nomorEl = document.getElementById('nomor_surat');
                if (nomorEl) nomorEl.value = draft.nomor_surat;
            }
            applyDraftToForm(draft);
            currentLayoutMode = 'flexible';
            currentCustomSections = Array.isArray(draft.custom_sections) ? draft.custom_sections : [];
            syncModeUi();
            renderFlexibleEditor();
            renderLivePreview();
            const brandTxt = getTipeSurat() === 'jatidiri' ? 'Jatidiri.app' : 'Hexagon';
            showAiAlert(`Styling resmi ${brandTxt} berhasil diterapkan dengan konten 100% utuh! Periksa Live Preview atau klik Edit Manual.`, false);
        })
        .catch(err => {
            console.error(err);
            showAiAlert('Terjadi kesalahan jaringan saat memproses dokumen.', true);
        })
        .finally(() => {
            if (btn) btn.disabled = false;
            if (lbl) lbl.textContent = 'Sesuaikan Styling (100% Konten Utuh)';
        });
}

function generateNomorSurat(reRender = true) {
    const tgl = document.getElementById('tanggal_surat')?.value || '';
    const tipe = getTipeSurat();
    const url = `{{ route('admin.penawaran.generate-nomor') }}?tanggal_surat=${encodeURIComponent(tgl)}&tipe_surat=${encodeURIComponent(tipe)}`;
    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.nomor_surat) {
                document.getElementById('nomor_surat').value = data.nomor_surat;
                if (reRender) renderLivePreview();
            }
        })
        .catch(err => console.error('Generate nomor penawaran error:', err));
}

function renderJatidiriSectionHeadingHtml(numBadge, titleText, subtitleText = '') {
    const sub = subtitleText ? `<div style="font-size: 7.5px; color: #6B7280; margin-top: 1px;">${escapeHtml(subtitleText)}</div>` : '';
    return `
        <table style="width: 100%; border-collapse: collapse; margin-top: 2px; margin-bottom: 8px;">
            <tr>
                <td style="width: 26px; vertical-align: middle;">
                    <div style="width: 22px; height: 22px; line-height: 22px; border-radius: 11px; background-color: #E6EFF7; color: #4F4FF0; font-size: 8.5px; font-weight: 700; text-align: center;">${escapeHtml(numBadge)}</div>
                </td>
                <td style="padding-left: 6px; vertical-align: middle;">
                    <div style="font-size: 11.5px; font-weight: 700; color: #111827; line-height: 1.25;">${escapeHtml(titleText)}</div>
                    ${sub}
                </td>
            </tr>
        </table>
    `;
}

function renderJatidiriFlexibleSectionsHtml(sections) {
    return (sections || []).map((sec, sIdx) => {
        const cleanTitle = (sec.title || '').replace(/^\d+[\.\)]\s*/, '');
        const titleHtml = sec.title ? renderJatidiriSectionHeadingHtml(sIdx + 1, cleanTitle) : '';
        const blocksHtml = (sec.blocks || []).map(blk => {
            const t = blk.type || 'paragraph';
            if (t === 'paragraph') {
                return `<div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 15px; margin-bottom: 9px; font-size: 8.6px; color: #1F2937; line-height: 1.55; text-align: justify;">${nl2brHtml(blk.text || '')}</div>`;
            }
            if (t === 'bullets') {
                const liRows = (blk.items || []).map(li => `<tr><td style="width: 16px; font-size: 8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4.5px;">&bull;</td><td style="font-size: 8.2px; color: #374151; line-height: 1.45; vertical-align: top; padding-bottom: 4.5px;">${escapeHtml(li)}</td></tr>`).join('');
                return `<div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 15px; margin-bottom: 10px;">${blk.heading ? `<div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">${escapeHtml(blk.heading)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${liRows}</table></div>`;
            }
            if (t === 'two_col_cards') {
                const lRows = (blk.left_items || []).map(li => `<tr><td style="width: 14px; font-size: 7.8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td><td style="font-size: 7.8px; color: #374151; line-height: 1.42; vertical-align: top; padding-bottom: 4px;">${escapeHtml(li)}</td></tr>`).join('');
                const rRows = (blk.right_items || []).map(li => `<tr><td style="width: 14px; font-size: 7.8px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td><td style="font-size: 7.8px; color: #374151; line-height: 1.42; vertical-align: top; padding-bottom: 4px;">${escapeHtml(li)}</td></tr>`).join('');
                return `<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;"><tr><td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">${blk.left_title ? `<div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">${escapeHtml(blk.left_title)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${lRows}</table></td><td style="width: 2%;"></td><td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">${blk.right_title ? `<div style="font-size: 8.2px; font-weight: 700; color: #0E0E82; margin-bottom: 7px;">${escapeHtml(blk.right_title)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${rRows}</table></td></tr></table>`;
            }
            if (t === 'table') {
                const headers = blk.headers || [];
                const rows = blk.rows || [];
                const colCount = Math.max(headers.length, (rows[0] || []).length, 1);
                const thHtml = headers.length ? `<thead><tr>${headers.map((h, hi) => {
                    const isR = hi === headers.length - 1 && /rp|jumlah|total|harga/i.test(h);
                    return `<th style="background-color: #0E0E82; padding: 7px 10px; font-size: 7.6px; font-weight: 700; color: #FFFFFF; text-align: ${isR ? 'right' : 'left'};">${escapeHtml(h)}</th>`;
                }).join('')}</tr></thead>` : '';
                const trHtml = rows.map(r => `<tr>${r.map((cell, ci) => {
                    const hdr = headers[ci] || '';
                    const isR = ci === r.length - 1 && /rp|jumlah|total|harga/i.test(hdr);
                    return `<td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8px; color: ${ci === 0 ? '#111827' : '#4B5563'}; font-weight: ${ci === 0 ? '700' : '400'}; text-align: ${isR ? 'right' : 'left'}; vertical-align: top; line-height: 1.4;">${nl2brHtml(cell)}</td>`;
                }).join('')}</tr>`).join('');
                const footHtml = (blk.footer_label || blk.footer_value) ? `<tr><td colspan="${Math.max(1, colCount - 1)}" style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.4px; font-weight: 700; color: #0E0E82; text-align: right;">${escapeHtml(blk.footer_label || 'Total')}</td><td style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.4px; font-weight: 700; color: #4F4FF0; text-align: right; white-space: nowrap;">${escapeHtml(blk.footer_value || '')}</td></tr>` : '';
                return `<div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; margin-bottom: 10px;"><table style="width: 100%; border-collapse: collapse;">${thHtml}<tbody>${trHtml}${footHtml}</tbody></table></div>`;
            }
            if (t === 'highlight_box') {
                return `<div style="margin: 6px 0 11px 0; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 12px 16px; color: #FFFFFF;">${blk.label ? `<div style="font-size: 7px; font-weight: 700; color: #C7D2FE; letter-spacing: 0.4px;">${escapeHtml(blk.label)}</div>` : ''}${blk.amount ? `<div style="font-size: 13px; font-weight: 700; color: #FFFFFF; margin: 3px 0 4px 0;">${escapeHtml(blk.amount)}</div>` : ''}${blk.terbilang ? `<div style="font-size: 7.4px; font-weight: 700; color: #E0E7FF;">${escapeHtml(blk.terbilang)}</div>` : ''}${blk.note ? `<div style="font-size: 6.8px; color: #C7D2FE; margin-top: 3px;">${escapeHtml(blk.note)}</div>` : ''}</div>`;
            }
            if (t === 'summary_cards') {
                const cHtml = (blk.cards || []).slice(0, 4).map((c, idx) => `${idx > 0 ? '<td style="width: 1.33%;"></td>' : ''}<td style="width: 24%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 10px 8px; vertical-align: top;"><div style="font-size: 9.5px; font-weight: 700; color: #4F4FF0; margin-bottom: 3px;">${escapeHtml(c.label || '-')}</div><div style="font-size: 7px; color: #6B7280; line-height: 1.3;">${escapeHtml(c.value || '-')}</div></td>`).join('');
                return `${blk.caption ? `<div style="font-size: 7px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin: 4px 0 6px 0;">${escapeHtml(blk.caption)}</div>` : ''}<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;"><tr>${cHtml}</tr></table>`;
            }
            return '';
        }).join('');
        return `<div style="margin-bottom: 12px;">${titleHtml}${blocksHtml}</div>`;
    }).join('');
}

function renderJatidiriPreview(draft, meta) {
    const tahunSurat = (meta.rawDate || '').split('-')[0] || new Date().getFullYear();
    const total = draft.items.reduce((sum, it) => sum + it.jumlah_harga, 0);
    const terbilangUpper = getTerbilangUpper(total);
    const showHighlights = (draft.highlight_jumlah || '').trim() !== ''
        || (draft.highlight_produk || '').trim() !== ''
        || (draft.highlight_harga_satuan || '').trim() !== '';

    const coverHighlights = showHighlights ? `
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
            <tr>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #6B7280;">Cakupan / Jumlah</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">${escapeHtml(draft.highlight_jumlah || '-')}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #6B7280;">Program Utama</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">${escapeHtml(draft.highlight_produk || '-')}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 6.8px; color: #6B7280;">Estimasi / Skema</div>
                    <div style="font-size: 9.2px; font-weight: 700; color: #4F4FF0; margin-top: 2px;">${escapeHtml(draft.highlight_harga_satuan || '-')}</div>
                </td>
            </tr>
        </table>
    ` : '';

    const coverHtml = `
        <div class="relative mb-5 shadow-[0_10px_28px_rgba(30,27,75,0.10)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; height: 842px; background-color: #F0F7FD;">
            <img src="${ASSET_URLS.headerJatidiri}" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; display: block;">
            <img src="${ASSET_URLS.footerJatidiri}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; display: block;">
            <div style="padding: 96px 38px 72px 38px;">
                <div style="width: 519px;">
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
                        <tr>
                            <td style="text-align: left;"><span style="display: inline-block; background-color: #E6EFF7; color: #4F4FF0; font-size: 7.5px; font-weight: 700; padding: 4px 11px; border-radius: 999px;">&bull;&nbsp; Dokumen Penawaran Kerja Sama</span></td>
                            <td style="text-align: right;"><span style="display: inline-block; background-color: #FCE8E8; color: #B91C1C; font-size: 7px; font-weight: 700; letter-spacing: 0.4px; padding: 4px 11px; border-radius: 999px;">&bull;&nbsp; RAHASIA / TERBATAS</span></td>
                        </tr>
                    </table>
                    <div style="background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 16px; padding: 34px 28px 28px 28px; color: #FFFFFF; margin-bottom: 14px;">
                        <div style="margin-bottom: 12px;"><span style="display: inline-block; background-color: #3636C7; border: 1px solid #5D5FF5; color: #E0E7FF; font-size: 7px; font-weight: 700; letter-spacing: 0.8px; padding: 4px 12px; border-radius: 999px;">PENAWARAN &bull; ${escapeHtml(tahunSurat)}</span></div>
                        <div style="font-size: 19px; font-weight: 700; color: #FFFFFF; line-height: 1.25; margin-bottom: 10px;">${escapeHtml(draft.judul_penawaran || draft.perihal || 'Proposal Kerja Sama Jatidiri')}</div>
                        <div style="font-size: 8.5px; color: #DCE1FF; line-height: 1.5; margin-bottom: 22px;">${escapeHtml(draft.caption_produk || 'Program Asesmen Psikologi Digital, Talent Mapping, Konseling & Executive Dashboard Berbasis Data — Jatidiri.app')}</div>
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="background-color: #FFFFFF; color: #0E0E82; font-size: 8px; font-weight: 700; padding: 6px 14px; border-radius: 999px;">Jatidiri.app</td>
                                <td style="color: #C7D2FE; font-size: 9px; padding: 0 8px; font-weight: 700;">&times;</td>
                                <td style="background-color: #3131C4; border: 1px solid #6366F1; color: #FFFFFF; font-size: 8px; font-weight: 700; padding: 6px 14px; border-radius: 999px;">${escapeHtml((draft.kepada_nama || 'Calon Mitra').slice(0, 42))}</td>
                            </tr>
                        </table>
                    </div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">DIAJUKAN KEPADA</div>
                                <div style="font-size: 8.8px; font-weight: 700; color: #111827; line-height: 1.35;">${escapeHtml(draft.kepada_nama || '-')}</div>
                                <div style="font-size: 7.2px; color: #6B7280; margin-top: 3px;">${escapeHtml(draft.perihal || '-')}</div>
                            </td>
                            <td style="width: 2%;"></td>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">DISUSUN OLEH</div>
                                <div style="font-size: 8.8px; font-weight: 700; color: #111827; line-height: 1.35;">${escapeHtml(meta.disusun || 'Jatidiri.app')}</div>
                                <div style="font-size: 7.2px; color: #6B7280; margin-top: 3px;">${escapeHtml(meta.pNama || 'PT Hexagon Karyatama Indonesia')}</div>
                            </td>
                        </tr>
                        <tr><td colspan="3" style="height: 8px;"></td></tr>
                        <tr>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">NOMOR &amp; TANGGAL</div>
                                <div style="font-size: 8.8px; font-weight: 700; color: #111827;">${escapeHtml(meta.nomor)}</div>
                                <div style="font-size: 7.2px; color: #6B7280; margin-top: 3px;">${escapeHtml(meta.tempatTanggal)}</div>
                            </td>
                            <td style="width: 2%;"></td>
                            <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px 14px; vertical-align: top;">
                                <div style="font-size: 6.8px; font-weight: 700; color: #4F46E5; letter-spacing: 0.4px; margin-bottom: 4px;">LAMPIRAN &amp; PENANGGUNG JAWAB</div>
                                <div style="font-size: 8.8px; font-weight: 700; color: #111827;">${escapeHtml(draft.lampiran || '1 (Satu) Berkas')}</div>
                                <div style="font-size: 7.2px; color: #6B7280; margin-top: 3px;">${escapeHtml(meta.pPimp)}</div>
                            </td>
                        </tr>
                    </table>
                    ${coverHighlights}
                </div>
            </div>
        </div>
    `;

    const pengesahanFooter = `
        <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
            <tr>
                <td style="width: 57%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 14px 16px; vertical-align: top;">
                    <div style="font-size: 8px; color: #6B7280;">${escapeHtml(meta.tempatTanggal)}</div>
                    <div style="font-size: 8.5px; font-weight: 700; color: #0E0E82; margin-top: 2px; margin-bottom: 6px;">JATIDIRI.APP &bull; PT HEXAGON KARYATAMA INDONESIA</div>
                    ${meta.useTtd
                        ? `<div style="margin: 4px 0;"><img src="${ASSET_URLS.ttdJatidiri}" alt="TTD Jatidiri" style="width: 148px; height: auto; display: block;"></div>`
                        : `<div style="height: 44px; border-bottom: 1px dashed #D1D5DB; margin-bottom: 6px; width: 150px;"></div>`
                    }
                    <div style="font-size: 9px; font-weight: 700; color: #111827; margin-top: 4px;">${escapeHtml(meta.pPimp)}</div>
                    <div style="font-size: 7.5px; color: #6B7280;">${escapeHtml(meta.pJab)}</div>
                </td>
                <td style="width: 3%;"></td>
                <td style="width: 40%; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 15px 16px; vertical-align: middle; color: #FFFFFF;">
                    <div style="font-size: 10.5px; font-weight: 700; line-height: 1.3; color: #FFFFFF;">Kenali Dirimu,<br>Raih Masa Depan Gemilang</div>
                    <div style="font-size: 7.5px; color: #DCE1FF; line-height: 1.45; margin-top: 8px; margin-bottom: 12px;">Langkah berikutnya: diskusi pemetaan kebutuhan untuk menetapkan sasaran peserta, layanan, dan jadwal pelaksanaan.</div>
                    <div style="display: inline-block; background-color: #FFFFFF; color: #0E0E82; font-size: 7.5px; font-weight: 700; padding: 5px 12px; border-radius: 999px;">www.jatidiri.app</div>
                </td>
            </tr>
        </table>
    `;

    let bodyHtml = '';
    if (currentLayoutMode === 'flexible' && Array.isArray(currentCustomSections) && currentCustomSections.length > 0) {
        bodyHtml = renderJatidiriFlexibleSectionsHtml(currentCustomSections);
    } else {
        const itemRows = draft.items.map((it, idx) => `
            <tr>
                <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">${idx + 1}</td>
                <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9;">
                    <div style="font-size: 8.3px; font-weight: 700; color: #111827;">${escapeHtml(it.nama_item || '-')}</div>
                    ${it.harga_satuan > 0 ? `<div style="font-size: 6.8px; color: #6B7280; margin-top: 1px;">Harga satuan: Rp ${formatRupiahNum(it.harga_satuan)}</div>` : ''}
                </td>
                <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">${it.qty}</td>
                <td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #4B5563;">${escapeHtml(it.satuan)}</td>
                ${total > 0 ? `<td style="padding: 7px 10px; border-bottom: 1px solid #F1F5F9; font-size: 8.2px; color: #111827; font-weight: 700; text-align: right; white-space: nowrap;">${formatRupiahNum(it.jumlah_harga)}</td>` : ''}
            </tr>
        `).join('');

        const hlRows = draft.ketentuan_harga_layanan.filter(r => r.text.trim() !== '').map(r => `<tr><td style="width: 12px; font-size: 7.5px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td><td style="font-size: 7.5px; color: #374151; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">${r.title ? `<strong style="color: #111827;">${escapeHtml(r.title)}:</strong> ` : ''}${escapeHtml(r.text)}</td></tr>`).join('');
        const admRows = draft.ketentuan_administrasi.filter(r => r.text.trim() !== '').map(r => `<tr><td style="width: 12px; font-size: 7.5px; font-weight: 700; color: #4F46E5; vertical-align: top; padding-bottom: 4px;">&bull;</td><td style="font-size: 7.5px; color: #374151; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">${escapeHtml(r.text)}</td></tr>`).join('');
        const statCards = draft.ringkasan_kartu.slice(0, 4).map((c, i) => `${i > 0 ? '<td style="width: 1.33%;"></td>' : ''}<td style="width: 24%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 9px 8px; vertical-align: top;"><div style="font-size: 8.5px; font-weight: 700; color: #4F4FF0;">${escapeHtml(c.label || '-')}</div><div style="font-size: 6.8px; color: #6B7280; margin-top: 2px; line-height: 1.3;">${escapeHtml(c.value || '-')}</div></td>`).join('');

        bodyHtml = `
            ${renderJatidiriSectionHeadingHtml('1', 'Surat Pengantar & Gambaran Program', 'Penawaran kerja sama dan penyampaian proposal Jatidiri.app')}
            <div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 14px 16px; margin-bottom: 10px;">
                <div style="font-size: 8.6px; font-weight: 700; color: #0E0E82; margin-bottom: 6px; line-height: 1.45;">${nl2brHtml(draft.salam_pembuka || "Assalamu'alaikum warahmatullahi wabarakatuh.\nDengan hormat,")}</div>
                <div style="font-size: 8.6px; color: #1F2937; line-height: 1.55; text-align: justify;">${nl2brHtml(draft.paragraf_pembuka || 'Tuliskan brief dan klik "Susun dengan AI" untuk menyusun penawaran Jatidiri.')}</div>
            </div>
            <div style="background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 12px 16px; color: #FFFFFF; margin-bottom: 12px;">
                <div style="font-size: 8.6px; font-weight: 700; color: #FFFFFF; margin-bottom: 3px;">Prinsip Kerja Sama Jatidiri.app</div>
                <div style="font-size: 7.8px; color: #E0E7FF; line-height: 1.45;">Program dibangun sebagai sistem pendukung keputusan berbasis data &mdash; mengintegrasikan asesmen psikologi, Executive Dashboard, konsultasi tindak lanjut, layanan konseling profesional, serta menjaga kerahasiaan data peserta sesuai kode etik HIMPSI.</div>
            </div>
            ${renderJatidiriSectionHeadingHtml('2', total > 0 ? 'Rincian Penawaran & Estimasi Investasi' : 'Komponen Program & Layanan yang Ditawarkan', 'Cakupan implementasi program bersama ' + (draft.kepada_nama || 'Mitra'))}
            <div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; margin-bottom: 10px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 8%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">No</th>
                            <th style="width: ${total > 0 ? '48%' : '62%'}; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Layanan / Komponen</th>
                            <th style="width: 12%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Qty</th>
                            <th style="width: ${total > 0 ? '14%' : '18%'}; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: left;">Satuan</th>
                            ${total > 0 ? '<th style="width: 18%; background-color: #0E0E82; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #FFFFFF; text-align: right;">Jumlah (Rp)</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
                        ${itemRows}
                        ${total > 0 ? `<tr><td colspan="4" style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; color: #0E0E82; text-align: right;">Total</td><td style="background-color: #E6EFF7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; color: #4F4FF0; text-align: right; white-space: nowrap;">${formatRupiahNum(total)}</td></tr>` : ''}
                    </tbody>
                </table>
            </div>
            ${total > 0 ? `<div style="margin-bottom: 12px; background-color: #4F4FF0; background-image: linear-gradient(135deg, #4F4FF0 0%, #0E0E82 100%); border-radius: 12px; padding: 11px 16px; color: #FFFFFF;"><div style="font-size: 6.8px; font-weight: 700; color: #C7D2FE;">${escapeHtml(draft.label_nilai_penawaran || 'ESTIMASI NILAI INVESTASI PROGRAM')}</div><div style="font-size: 13px; font-weight: 700; color: #FFFFFF; margin: 2px 0 3px 0;">Rp ${formatRupiahNum(total)},-</div><div style="font-size: 7.2px; font-weight: 700; color: #E0E7FF;">TERBILANG: ${escapeHtml(terbilangUpper)}</div><div style="font-size: 6.8px; color: #C7D2FE; margin-top: 2px;">${escapeHtml(draft.ppn_note || '')}</div></div>` : ''}
            ${renderJatidiriSectionHeadingHtml('3', 'Ruang Lingkup Layanan & Mekanisme', draft.pengantar_ketentuan || 'Alur pelaksanaan, etika kerahasiaan, dan kontak koordinasi')}
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
                <tr>
                    <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 11px 13px; vertical-align: top;"><div style="font-size: 8px; font-weight: 700; color: #0E0E82; margin-bottom: 6px;">RUANG LINGKUP LAYANAN</div><table style="width: 100%; border-collapse: collapse;">${hlRows}</table></td>
                    <td style="width: 2%;"></td>
                    <td style="width: 49%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 11px 13px; vertical-align: top;"><div style="font-size: 8px; font-weight: 700; color: #0E0E82; margin-bottom: 6px;">MEKANISME &amp; NARAHUBUNG</div><table style="width: 100%; border-collapse: collapse;">${admRows}</table></td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;"><tr>${statCards}</tr></table>
            ${renderJatidiriSectionHeadingHtml('4', 'Penutup & Pengesahan', 'Komitmen membangun ekosistem layanan psikologi digital yang terintegrasi')}
            <div style="background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 13px 16px; margin-bottom: 10px; font-size: 8.6px; color: #1F2937; line-height: 1.55; text-align: justify;">${nl2brHtml(draft.paragraf_penutup || '')}</div>
        `;
    }

    document.getElementById('livePreviewStack').innerHTML = `
        ${coverHtml}
        <div class="relative shadow-[0_10px_28px_rgba(30,27,75,0.10)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px; background-color: #F0F7FD;">
            <img src="${ASSET_URLS.headerJatidiri}" style="position: absolute; top: 0; left: 0; width: 595px; height: 84px; display: block;">
            <img src="${ASSET_URLS.footerJatidiri}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 64px; display: block;">
            <div style="padding: 96px 38px 76px 38px;">
                <div style="width: 519px;">
                    ${bodyHtml}
                    ${pengesahanFooter}
                </div>
            </div>
        </div>
    `;
    fitPreviewPages();
}

function renderLivePreview() {
    const draft = collectCurrentDraft();
    const rawDate = document.getElementById('tanggal_surat')?.value || '';
    const isJtd = getTipeSurat() === 'jatidiri';
    const nomor = document.getElementById('nomor_surat')?.value || (isJtd ? '001/HKS-JTD/XI/2026' : '001/SPH/HXGN/XI/2026');
    const tempat = document.getElementById('tempat_surat')?.value || (isJtd ? 'Cimahi' : 'Bandung');
    const tgl = formatTanggalIndo(rawDate);
    const tempatTanggal = `${tempat}, ${tgl}`;
    const disusun = document.getElementById('disusun_oleh')?.value || (isJtd ? 'Jatidiri.app' : 'PT Hexagon Karyatama Indonesia');

    const pNama = document.getElementById('penyedia_nama')?.value || 'PT Hexagon Karyatama Indonesia';
    const pAlamat = document.getElementById('penyedia_alamat')?.value || '';
    const pNpwp = document.getElementById('penyedia_npwp')?.value || '';
    const pNib = document.getElementById('penyedia_nib')?.value || '';
    const pJab = document.getElementById('penyedia_jabatan_pimpinan')?.value || (isJtd ? 'CEO Jatidiri' : 'Chief Executive Officer');
    const pPimp = document.getElementById('penyedia_nama_pimpinan')?.value || (isJtd ? 'Maulis Taufik Purwadinata, S.Pd.' : 'Maulis Taufik K. Purwadinata');
    const useTtd = document.getElementById('use_ttd_image')?.checked;

    if (isJtd) {
        renderJatidiriPreview(draft, {
            rawDate,
            nomor,
            tempatTanggal,
            disusun,
            pNama,
            pJab,
            pPimp,
            useTtd,
        });
        return;
    }

    const total = draft.items.reduce((sum, it) => sum + it.jumlah_harga, 0);
    const terbilangUpper = getTerbilangUpper(total);

    const itemRowsHtml = draft.items.map((it, idx) => `
        <tr>
            <td style="padding: 8px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">${idx + 1}</td>
            <td style="padding: 8px 10px; border-bottom: 1px solid #E5E5EA; vertical-align: middle;">
                <div style="font-size: 8.5px; font-weight: 700; color: #1D1D1F; line-height: 1.3;">${escapeHtml(it.nama_item || '-')}</div>
                <div style="font-size: 6.5px; color: #86868B; margin-top: 2px;">Harga satuan: Rp ${formatRupiahNum(it.harga_satuan)}</div>
            </td>
            <td style="padding: 8px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">${Number.isInteger(it.qty) ? it.qty : it.qty}</td>
            <td style="padding: 8px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; vertical-align: middle;">${escapeHtml(it.satuan)}</td>
            <td style="padding: 8px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154; text-align: right; vertical-align: middle; white-space: nowrap;">${formatRupiahNum(it.jumlah_harga)}</td>
        </tr>
    `).join('');

    const hlHtml = draft.ketentuan_harga_layanan.filter(r => r.text.trim() !== '').map(r => `
        <tr>
            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 4px;">&bull;</td>
            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">
                ${r.title ? `<strong style="color: #1D1D1F;">${escapeHtml(r.title)}:</strong> ` : ''}${escapeHtml(r.text)}
            </td>
        </tr>
    `).join('');

    const admHtml = draft.ketentuan_administrasi.filter(r => r.text.trim() !== '').map(r => `
        <tr>
            <td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 4px;">&bull;</td>
            <td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 4px;">${escapeHtml(r.text)}</td>
        </tr>
    `).join('');

    const ringkasanHtml = draft.ringkasan_kartu.slice(0, 4).map((c, i) => `
        ${i > 0 ? '<td style="width: 1.33%;"></td>' : ''}
        <td style="width: 24%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 8px 6px; text-align: center; vertical-align: top;">
            <div style="width: 16px; height: 16px; line-height: 12px; padding-top: 2px; background-color: #0052CC; color: #FFFFFF; border-radius: 8px; font-size: 7.5px; font-weight: 700; margin: 0 auto 4px auto; text-align: center;">${i + 1}</div>
            <div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">${escapeHtml(c.label || '-')}</div>
            <div style="font-size: 6.5px; color: #86868B; margin-top: 2px; line-height: 1.25;">${escapeHtml(c.value || '-')}</div>
        </td>
    `).join('');

    const ttdBlockHtml = useTtd
        ? `<img src="${ASSET_URLS.ttdHexa}" alt="Pengesahan" style="width: 108px; height: auto; display: block; margin: 0 auto;">`
        : `<div style="font-size: 8px; color: #1D1D1F;">Hormat kami</div><div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">Hexagon Inc.</div><div style="height: 46px;"></div><div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">${escapeHtml(pPimp)}</div><div style="font-size: 7.5px; color: #515154;">${escapeHtml(pJab)}</div>`;

    const showCoverHighlights = (draft.highlight_jumlah || '').trim() !== ''
        || (draft.highlight_produk || '').trim() !== ''
        || (draft.highlight_harga_satuan || '').trim() !== '';

    const coverHighlightsHtml = showCoverHighlights ? `
        <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
            <tr>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Jumlah</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">${escapeHtml(draft.highlight_jumlah || '-')}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Produk</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">${escapeHtml(draft.highlight_produk || '-')}</div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 32%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; vertical-align: top;">
                    <div style="font-size: 7px; color: #86868B;">Harga Satuan</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; margin-top: 2px;">${escapeHtml(draft.highlight_harga_satuan || '-')}</div>
                </td>
            </tr>
        </table>
    ` : '';

    const coverHtml = `
        <!-- HALAMAN 1 -->
        <div class="relative bg-white mb-5 shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; height: 842px;">
            <img src="${ASSET_URLS.headerHexa}" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
            <img src="${ASSET_URLS.footerHexa}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
            <div style="padding: 88px 44px 82px 44px;">
                <div style="width: 507px;">
                <div style="padding-top: 46px; text-align: center;">
                    <div style="font-size: 14px; font-weight: 700; color: #1D1D1F; letter-spacing: 0.4px;">SURAT PENAWARAN HARGA</div>
                    <div style="font-size: 8.5px; font-weight: 700; color: #86868B; margin-top: 4px;">${escapeHtml(draft.judul_penawaran || draft.perihal || 'Judul Penawaran')}</div>
                </div>
                <div style="height: 195px;"></div>
                <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 14px 16px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-right: 10px;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">NOMOR SURAT</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(nomor)}</div>
                            </td>
                            <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-left: 10px;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">TANGGAL</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(tempatTanggal)}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-right: 10px;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">LAMPIRAN</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(draft.lampiran || '1 (Satu) Berkas')}</div>
                            </td>
                            <td style="width: 50%; vertical-align: top; padding-bottom: 10px; padding-left: 10px;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">PERIHAL</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(draft.perihal || '-')}</div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="vertical-align: top; padding-bottom: 10px;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">KEPADA YTH.</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(draft.kepada_nama || '-')}</div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="vertical-align: top;">
                                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px;">DISUSUN OLEH</div>
                                <div style="font-size: 9px; font-weight: 700; color: #1D1D1F; margin-top: 2px;">${escapeHtml(disusun)}</div>
                            </td>
                        </tr>
                    </table>
                </div>
                ${coverHighlightsHtml}
                ${draft.caption_produk ? `<div style="text-align: center; font-size: 7px; font-style: italic; color: #86868B; margin-top: 16px;">${escapeHtml(draft.caption_produk)}</div>` : ''}
                </div>
            </div>
        </div>
    `;

    if (currentLayoutMode === 'flexible' && Array.isArray(currentCustomSections) && currentCustomSections.length > 0) {
        const flexHtml = renderFlexibleSectionsHtml(currentCustomSections);
        document.getElementById('livePreviewStack').innerHTML = `
            ${coverHtml}
            <div class="relative bg-white shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px;">
                <img src="${ASSET_URLS.headerHexa}" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
                <img src="${ASSET_URLS.footerHexa}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
                <div style="padding: 92px 44px 96px 44px;">
                    <div style="width: 507px;">
                        ${flexHtml}
                        <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 12px 16px; margin-top: 10px;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="width: 68%;"></td>
                                    <td style="width: 32%; text-align: center; vertical-align: top;">
                                        <div style="font-size: 7.5px; color: #515154; margin-bottom: 4px;">${escapeHtml(tempatTanggal)}</div>
                                        ${ttdBlockHtml}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        `;
        fitPreviewPages();
        return;
    }

    document.getElementById('livePreviewStack').innerHTML = `
        ${coverHtml}

        <!-- HALAMAN 2 -->
        <div class="relative bg-white mb-5 shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px;">
            <img src="${ASSET_URLS.headerHexa}" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
            <img src="${ASSET_URLS.footerHexa}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
            <div style="padding: 86px 44px 78px 44px;">
                <div style="width: 507px;">
                <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin-bottom: 12px;">1. PENDAHULUAN DAN IDENTITAS PENYEDIA</div>
                <div style="font-size: 9px; color: #1D1D1F; margin-bottom: 8px;">${escapeHtml(draft.salam_pembuka || 'Dengan hormat,')}</div>
                <div style="font-size: 9px; color: #1D1D1F; line-height: 1.5; margin-bottom: 14px; text-align: justify;">${nl2brHtml(draft.paragraf_pembuka || 'Tuliskan brief dan klik "Susun dengan AI" untuk menyusun paragraf pembuka secara otomatis.')}</div>
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                    <thead>
                        <tr>
                            <th style="width: 34%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Identitas Penyedia</th>
                            <th style="width: 66%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: left;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700;">Nama Perusahaan</td><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">${escapeHtml(pNama)}</td></tr>
                        <tr><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700;">Alamat</td><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">${escapeHtml(pAlamat)}</td></tr>
                        <tr><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700;">NPWP</td><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">${escapeHtml(pNpwp)}</td></tr>
                        <tr><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700;">NIB</td><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">${escapeHtml(pNib)}</td></tr>
                        <tr><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; font-weight: 700;">${escapeHtml(pJab)}</td><td style="padding: 7px 10px; border-bottom: 1px solid #E5E5EA; font-size: 8.5px; color: #515154;">${escapeHtml(pPimp)}</td></tr>
                    </tbody>
                </table>
                <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin-bottom: 12px;">2. RINCIAN PENAWARAN</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 10%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; text-align: left;">No</th>
                            <th style="width: 45%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; text-align: left;">Produk / Layanan</th>
                            <th style="width: 14%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; text-align: left;">Qty</th>
                            <th style="width: 14%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; text-align: left;">Satuan</th>
                            <th style="width: 17%; background-color: #F5F5F7; padding: 7px 10px; font-size: 7.5px; font-weight: 700; text-align: right;">Jumlah (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemRowsHtml}
                        <tr>
                            <td colspan="4" style="background-color: #F5F5F7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; text-align: right;">Total</td>
                            <td style="background-color: #F5F5F7; padding: 7px 10px; font-size: 8.5px; font-weight: 700; color: #0052CC; text-align: right; white-space: nowrap;">${formatRupiahNum(total)}</td>
                        </tr>
                    </tbody>
                </table>
                <div style="margin-top: 10px; background-color: #F0F4FF; border: 1.5px solid #0052CC; border-radius: 10px; padding: 10px 14px;">
                    <div style="font-size: 6.5px; font-weight: 700; color: #0052CC;">${escapeHtml(draft.label_nilai_penawaran || 'NILAI PENAWARAN (SEBELUM PPN)')}</div>
                    <div style="font-size: 13px; font-weight: 700; color: #0052CC; margin: 3px 0 4px 0;">Rp ${formatRupiahNum(total)},-</div>
                    <div style="font-size: 7px; font-weight: 700; color: #1D1D1F;">TERBILANG: ${escapeHtml(terbilangUpper)}</div>
                    <div style="font-size: 6.5px; color: #86868B; margin-top: 2px;">${escapeHtml(draft.ppn_note || '*Catatan: Harga belum termasuk Pajak')}</div>
                </div>
                </div>
            </div>
        </div>

        <!-- HALAMAN 3 -->
        <div class="relative bg-white shadow-[0_10px_28px_rgba(15,23,42,0.08)] border border-[#E2E8F0] overflow-hidden" style="width: 595px; min-height: 842px;">
            <img src="${ASSET_URLS.headerHexa}" style="position: absolute; top: 0; left: 0; width: 595px; height: 80px; display: block;">
            <img src="${ASSET_URLS.footerHexa}" style="position: absolute; bottom: 0; left: 0; width: 595px; height: 82px; display: block;">
            <div style="padding: 88px 44px 82px 44px;">
                <div style="width: 507px;">
                <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin-bottom: 10px;">3. SYARAT DAN KETENTUAN PENAWARAN</div>
                <div style="font-size: 9px; color: #1D1D1F; margin-bottom: 12px;">${escapeHtml(draft.pengantar_ketentuan)}</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                            <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 7px;">KETENTUAN HARGA DAN LAYANAN</div>
                            <table style="width: 100%; border-collapse: collapse;">${hlHtml}</table>
                        </td>
                        <td style="width: 2%;"></td>
                        <td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">
                            <div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 7px;">KETENTUAN ADMINISTRASI</div>
                            <table style="width: 100%; border-collapse: collapse;">${admHtml}</table>
                        </td>
                    </tr>
                </table>
                <div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px; margin: 12px 0 6px 0;">RINGKASAN PENAWARAN</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>${ringkasanHtml}</tr>
                </table>
                <div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 5px; margin: 16px 0 10px 0;">4. PENUTUP DAN PENGESAHAN</div>
                <div style="font-size: 9px; color: #1D1D1F; line-height: 1.5; margin-bottom: 14px; text-align: justify;">${nl2brHtml(draft.paragraf_penutup || 'Paragraf penutup akan muncul di sini setelah disusun oleh AI.')}</div>
                <div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 10px; padding: 12px 16px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 68%;"></td>
                            <td style="width: 32%; text-align: center; vertical-align: top;">
                                <div style="font-size: 7.5px; color: #515154; margin-bottom: 4px;">${escapeHtml(tempatTanggal)}</div>
                                ${ttdBlockHtml}
                            </td>
                        </tr>
                    </table>
                </div>
                </div>
            </div>
        </div>
    `;
    fitPreviewPages();
}

function renderFlexibleSectionsHtml(sections) {
    return (sections || []).map(sec => {
        const titleHtml = sec.title
            ? `<div style="font-size: 9.5px; font-weight: 700; color: #0052CC; letter-spacing: 0.4px; border-bottom: 1px solid #D2D2D7; padding-bottom: 4px; margin-bottom: 10px;">${escapeHtml(sec.title)}</div>`
            : '';

        const blocksHtml = (sec.blocks || []).map(blk => {
            const t = blk.type || 'paragraph';
            if (t === 'paragraph') {
                return `<div style="font-size: 9px; color: #1D1D1F; line-height: 1.5; margin-bottom: 8px; text-align: justify;">${nl2brHtml(blk.text || '')}</div>`;
            }
            if (t === 'bullets') {
                const liRows = (blk.items || []).map(li => `<tr><td style="width: 11px; font-size: 8px; color: #515154; vertical-align: top; padding-bottom: 3px;">&bull;</td><td style="font-size: 8px; color: #515154; line-height: 1.42; vertical-align: top; padding-bottom: 3px;">${escapeHtml(li)}</td></tr>`).join('');
                return `<div style="background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 9px 12px; margin-bottom: 10px;">${blk.heading ? `<div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 5px;">${escapeHtml(blk.heading)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${liRows}</table></div>`;
            }
            if (t === 'two_col_cards') {
                const lRows = (blk.left_items || []).map(li => `<tr><td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 3.5px;">&bull;</td><td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 3.5px;">${escapeHtml(li)}</td></tr>`).join('');
                const rRows = (blk.right_items || []).map(li => `<tr><td style="width: 10px; font-size: 7.5px; color: #515154; vertical-align: top; padding-bottom: 3.5px;">&bull;</td><td style="font-size: 7.5px; color: #515154; line-height: 1.4; vertical-align: top; padding-bottom: 3.5px;">${escapeHtml(li)}</td></tr>`).join('');
                return `<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;"><tr><td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">${blk.left_title ? `<div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 6px;">${escapeHtml(blk.left_title)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${lRows}</table></td><td style="width: 2%;"></td><td style="width: 49%; background-color: #FBFBFD; border: 1px solid #D2D2D7; border-radius: 8px; padding: 10px 12px; vertical-align: top;">${blk.right_title ? `<div style="font-size: 7.5px; font-weight: 700; color: #0052CC; margin-bottom: 6px;">${escapeHtml(blk.right_title)}</div>` : ''}<table style="width: 100%; border-collapse: collapse;">${rRows}</table></td></tr></table>`;
            }
            if (t === 'table') {
                const headers = blk.headers || [];
                const rows = blk.rows || [];
                const colCount = Math.max(headers.length, (rows[0] || []).length, 1);
                const thHtml = headers.length ? `<thead><tr>${headers.map((h, hi) => {
                    const isR = hi === headers.length - 1 && /rp|jumlah|total|harga/i.test(h);
                    return `<th style="background-color: #F5F5F7; padding: 6px 8px; font-size: 7.5px; font-weight: 700; color: #1D1D1F; text-align: ${isR ? 'right' : 'left'};">${escapeHtml(h)}</th>`;
                }).join('')}</tr></thead>` : '';
                const trHtml = rows.map(r => `<tr>${r.map((cell, ci) => {
                    const hdr = headers[ci] || '';
                    const isR = ci === r.length - 1 && /rp|jumlah|total|harga/i.test(hdr);
                    return `<td style="padding: 6px 8px; border-bottom: 1px solid #E5E5EA; font-size: 8.2px; color: ${ci === 0 ? '#1D1D1F' : '#515154'}; font-weight: ${(colCount === 2 && ci === 0) ? '700' : '400'}; text-align: ${isR ? 'right' : 'left'}; vertical-align: top;">${nl2brHtml(cell)}</td>`;
                }).join('')}</tr>`).join('');
                const footHtml = (blk.footer_label || blk.footer_value) ? `<tr><td colspan="${Math.max(1, colCount - 1)}" style="background-color: #F5F5F7; padding: 6px 8px; font-size: 8.5px; font-weight: 700; color: #1D1D1F; text-align: right;">${escapeHtml(blk.footer_label || 'Total')}</td><td style="background-color: #F5F5F7; padding: 6px 8px; font-size: 8.5px; font-weight: 700; color: #0052CC; text-align: right; white-space: nowrap;">${escapeHtml(blk.footer_value || '')}</td></tr>` : '';
                return `<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">${thHtml}<tbody>${trHtml}${footHtml}</tbody></table>`;
            }
            if (t === 'highlight_box') {
                return `<div style="margin: 8px 0 12px 0; background-color: #F0F4FF; border: 1.5px solid #0052CC; border-radius: 10px; padding: 10px 14px;">${blk.label ? `<div style="font-size: 6.5px; font-weight: 700; color: #0052CC;">${escapeHtml(blk.label)}</div>` : ''}${blk.amount ? `<div style="font-size: 13px; font-weight: 700; color: #0052CC; margin: 3px 0 4px 0;">${escapeHtml(blk.amount)}</div>` : ''}${blk.terbilang ? `<div style="font-size: 7px; font-weight: 700; color: #1D1D1F;">${escapeHtml(blk.terbilang)}</div>` : ''}${blk.note ? `<div style="font-size: 6.5px; color: #86868B; margin-top: 2px;">${escapeHtml(blk.note)}</div>` : ''}</div>`;
            }
            if (t === 'summary_cards') {
                const cHtml = (blk.cards || []).slice(0, 4).map((c, idx) => `${idx > 0 ? '<td style="width: 1.33%;"></td>' : ''}<td style="width: 24%; background-color: #F5F5F7; border: 1px solid #D2D2D7; border-radius: 8px; padding: 8px 6px; text-align: center; vertical-align: top;"><div style="width: 16px; height: 16px; line-height: 12px; padding-top: 2px; background-color: #0052CC; color: #FFFFFF; border-radius: 8px; font-size: 7.5px; font-weight: 700; margin: 0 auto 4px auto; text-align: center;">${idx + 1}</div><div style="font-size: 8px; font-weight: 700; color: #1D1D1F;">${escapeHtml(c.label || '-')}</div><div style="font-size: 6.5px; color: #86868B; margin-top: 2px; line-height: 1.25;">${escapeHtml(c.value || '-')}</div></td>`).join('');
                return `${blk.caption ? `<div style="font-size: 7px; font-weight: 700; color: #86868B; letter-spacing: 0.3px; margin: 10px 0 6px 0;">${escapeHtml(blk.caption)}</div>` : ''}<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;"><tr>${cHtml}</tr></table>`;
            }
            return '';
        }).join('');

        return `<div style="margin-bottom: 14px;">${titleHtml}${blocksHtml}</div>`;
    }).join('');
}

function fitPreviewPages() {
    const wrapper = document.getElementById('previewScaleWrapper');
    const stack = document.getElementById('livePreviewStack');
    if (!wrapper || !stack) return;
    const w = wrapper.clientWidth;
    if (w <= 0) return;
    const scale = Math.min(1, w / 595);
    stack.style.transform = `scale(${scale})`;
    wrapper.style.height = (stack.offsetHeight * scale) + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('penawaranForm');
    if (form) {
        form.addEventListener('input', renderLivePreview);
        form.addEventListener('change', renderLivePreview);
    }

    const genBtn = document.getElementById('generateNomorBtn');
    if (genBtn) {
        genBtn.addEventListener('click', () => generateNomorSurat(true));
    }

    window.addEventListener('resize', fitPreviewPages);
    refreshItemLabels();
    if (currentLayoutMode === 'flexible' && currentCustomSections.length > 0) {
        switchAiTab('restyle');
        renderFlexibleEditor();
    }
    syncModeUi();
    renderLivePreview();
});
</script>
