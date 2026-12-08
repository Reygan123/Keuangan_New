@php
    $isEdit = $isEdit ?? false;
    $agendaList = old('agenda_items', $audiensi->agenda_items ?? ($defaults['agenda_items'] ?? []));
    if (!is_array($agendaList) || count($agendaList) === 0) {
        $agendaList = [''];
    }

    $currentMode = old('layout_mode', $audiensi->layout_mode ?? 'standard');
    $customSectionsRaw = old('custom_sections_json');
    if ($customSectionsRaw === null && is_array($audiensi->custom_sections ?? null)) {
        $customSectionsRaw = json_encode($audiensi->custom_sections, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    $initialTanggal = old(
        'tanggal_surat',
        $audiensi->tanggal_surat
            ? \Carbon\Carbon::parse($audiensi->tanggal_surat)->format('Y-m-d')
            : now()->format('Y-m-d')
    );
@endphp

<style>
    @font-face {
        font-family: 'SoraPdf';
        src: url('{{ asset('fonts/Sora-Regular.ttf') }}') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    @font-face {
        font-family: 'SoraPdf';
        src: url('{{ asset('fonts/Sora-Bold.ttf') }}') format('truetype');
        font-weight: 700;
        font-style: normal;
    }
</style>

@if($errors->any())
    <div class="bg-[#FEF2F2] border border-[#FECACA] text-[#991B1B] rounded-2xl p-4 text-[13px]">
        <div class="font-bold mb-1">Periksa kembali isian formulir:</div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="audiensiForm" method="POST" action="{{ $formAction }}" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <input type="hidden" name="layout_mode" id="layout_mode" value="{{ $currentMode }}">
    <input type="hidden" name="custom_sections_json" id="custom_sections_json" value="{{ $customSectionsRaw ?? '[]' }}">

    {{-- Left Column: AI Tools & Manual Fields --}}
    <div class="xl:col-span-6 space-y-5">
        {{-- Top AI Mode Switcher --}}
        <div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm space-y-4">
            <div class="flex flex-wrap gap-2 border-b border-[#E2E8F0] pb-3">
                <button type="button" onclick="switchAudiensiTab('ai')" id="tabBtnAi"
                        class="px-4 py-2 rounded-full text-[12px] font-bold bg-[#4F4FF0] text-white transition-all">
                    AI Composer Brief
                </button>
                <button type="button" onclick="switchAudiensiTab('restyle')" id="tabBtnRestyle"
                        class="px-4 py-2 rounded-full text-[12px] font-bold bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#CBD5E1] transition-all">
                    AI Restyle Dokumen
                </button>
                <button type="button" onclick="switchAudiensiTab('manual')" id="tabBtnManual"
                        class="px-4 py-2 rounded-full text-[12px] font-bold bg-[#F0F7FD] text-[#374151] hover:bg-[#E6EFF7] transition-all">
                    Mode Edit Manual
                </button>
            </div>

            {{-- AI Composer Panel --}}
            <div id="panelAi" class="space-y-3">
                <div>
                    <label class="block text-[12px] font-bold text-[#0E0E82] mb-1.5">
                        Ceritakan Instansi Tujuan &amp; Konteks Audiensi
                    </label>
                    <textarea id="aiPromptInput" name="prompt_ai" rows="3"
                              placeholder="Contoh: Buatkan surat permohonan audiensi untuk Ketua Pengurus Yayasan Al Ghifari Bandung terkait Program Jatidiri Sekolah, sertakan PIC admin +62 851-4239-8721 dan tim Marketing +62 822-6218-7654 (Fahru)."
                              class="w-full bg-[#F0F7FD] border border-[#CBD5E1] rounded-xl px-3.5 py-2.5 text-[13px] text-[#0F172A] focus:outline-none focus:border-[#4F4FF0] focus:bg-white">{{ old('prompt_ai', $audiensi->prompt_ai ?? '') }}</textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div id="aiComposerStatus" class="text-[12px] text-[#4B5563]"></div>
                    <button type="button" onclick="runAiGenerate()" id="btnAiGenerate"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[12px] font-bold transition-all">
                        <span>Susun Otomatis dengan AI</span>
                    </button>
                </div>
            </div>

            {{-- AI Restyle Panel --}}
            <div id="panelRestyle" class="hidden space-y-3">
                <div class="bg-[#F0F7FD] border border-[#CBD5E1] rounded-xl p-3 text-[12px] text-[#0E0E82]">
                    Unggah file surat audiensi (<code>.docx</code>, <code>.pdf</code>, <code>.txt</code>) atau tempel teks mentah. Konten asli 100% dipertahankan dan ditata ulang ke Design System Jatidiri v2.0.
                </div>
                <div>
                    <label class="block text-[12px] font-bold text-[#0F172A] mb-1">Unggah Dokumen Sumber (Opsional jika menempel teks)</label>
                    <input type="file" id="restyleFile" accept=".docx,.pdf,.txt"
                           class="w-full text-[12px] text-[#374151] file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[12px] file:font-bold file:bg-[#E6EFF7] file:text-[#0E0E82] hover:file:bg-[#4F4FF0] hover:file:text-white">
                </div>
                <div>
                    <label class="block text-[12px] font-bold text-[#0F172A] mb-1">Atau Tempel Teks Surat Asli</label>
                    <textarea id="restyleRawText" rows="4"
                              placeholder="Tempel isi surat permohonan audiensi dari Word / Google Docs di sini..."
                              class="w-full bg-[#F0F7FD] border border-[#CBD5E1] rounded-xl px-3.5 py-2.5 text-[13px] text-[#0F172A] focus:outline-none focus:border-[#4F4FF0] focus:bg-white"></textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div id="restyleStatus" class="text-[12px] text-[#4B5563]"></div>
                    <button type="button" onclick="runAiRestyle()" id="btnAiRestyle"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#0E0E82] hover:bg-[#4F4FF0] text-white text-[12px] font-bold transition-all">
                        <span>Restyle ke Format Jatidiri v2.0</span>
                    </button>
                </div>
            </div>

            {{-- Manual Info Pill --}}
            <div id="panelManual" class="hidden text-[12px] text-[#4B5563] bg-[#F0F7FD] rounded-xl px-3.5 py-2.5 border border-[#E2E8F0]">
                Mode Manual aktif. Ubah kolom di bawah ini, dan Live Preview di kanan akan langsung menyesuaikan.
            </div>
        </div>

        {{-- Identity & Header Card --}}
        <div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2.5">
                <h2 class="text-[15px] font-bold text-[#0F172A]">1. Identitas &amp; Kop Surat</h2>
                <div class="inline-flex items-center rounded-full bg-[#F0F7FD] p-1 border border-[#E2E8F0]">
                    <button type="button" onclick="setLayoutMode('standard')" id="btnModeStandard"
                            class="px-3 py-1 rounded-full text-[11px] font-bold transition-all">
                        Standard
                    </button>
                    <button type="button" onclick="setLayoutMode('flexible')" id="btnModeFlexible"
                            class="px-3 py-1 rounded-full text-[11px] font-bold transition-all">
                        Fleksibel
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Unit Usaha *</label>
                    <select name="usaha_id" id="usaha_id" class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                        @foreach($usahas as $u)
                            <option value="{{ $u->id }}" {{ old('usaha_id', $audiensi->usaha_id) == $u->id ? 'selected' : '' }}>
                                {{ $u->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Tanggal Surat *</label>
                    <input type="date" name="tanggal_surat" id="tanggal_surat" value="{{ $initialTanggal }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Nomor Surat *</label>
                    <div class="flex gap-2">
                        <input type="text" name="nomor_surat" id="nomor_surat" value="{{ old('nomor_surat', $audiensi->nomor_surat) }}"
                               class="flex-1 bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A] font-semibold" required>
                        <button type="button" onclick="generateNomor()"
                                class="px-3 py-2 rounded-xl bg-[#E6EFF7] hover:bg-[#4F4FF0] text-[#0E0E82] hover:text-white text-[12px] font-bold transition-all whitespace-nowrap">
                            Auto Nomor
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Tempat Surat</label>
                    <input type="text" name="tempat_surat" id="tempat_surat" value="{{ old('tempat_surat', $audiensi->tempat_surat ?: 'Cimahi') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Lampiran</label>
                    <input type="text" name="lampiran" id="lampiran" value="{{ old('lampiran', $audiensi->lampiran) }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Hal / Perihal *</label>
                    <input type="text" name="perihal" id="perihal" value="{{ old('perihal', $audiensi->perihal) }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Kepada Yth. (Jabatan &amp; Instansi) *</label>
                    <input type="text" name="kepada_jabatan" id="kepada_jabatan"
                           value="{{ old('kepada_jabatan', $audiensi->kepada_jabatan) }}"
                           placeholder="Contoh: Ketua Pengurus Yayasan Al Ghifari"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Di Tempat / Kota</label>
                    <input type="text" name="kepada_tempat" id="kepada_tempat"
                           value="{{ old('kepada_tempat', $audiensi->kepada_tempat ?: 'Di Tempat') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">
                </div>
            </div>
        </div>

        {{-- Standard Body Fields --}}
        <div id="standardFieldsWrapper" class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-sm space-y-4">
            <h2 class="text-[15px] font-bold text-[#0F172A] border-b border-[#E2E8F0] pb-2.5">2. Isi Surat &amp; Agenda Audiensi</h2>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Salam Pembuka</label>
                <input type="text" name="salam_pembuka" id="salam_pembuka"
                       value="{{ old('salam_pembuka', $audiensi->salam_pembuka ?: 'Dengan hormat,') }}"
                       class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Paragraf Pembuka *</label>
                <textarea name="paragraf_pembuka" id="paragraf_pembuka" rows="3"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('paragraf_pembuka', $audiensi->paragraf_pembuka) }}</textarea>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Paragraf Program Jatidiri</label>
                <textarea name="paragraf_program" id="paragraf_program" rows="3"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('paragraf_program', $audiensi->paragraf_program) }}</textarea>
            </div>

            <div class="bg-[#F0F7FD] border border-[#CBD5E1] rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <input type="text" name="judul_agenda" id="judul_agenda"
                           value="{{ old('judul_agenda', $audiensi->judul_agenda ?: 'Agenda Audiensi yang Diusulkan:') }}"
                           class="flex-1 bg-white border border-[#E2E8F0] rounded-xl px-3 py-1.5 text-[13px] font-bold text-[#0E0E82]">
                    <button type="button" onclick="addAgendaRow()"
                            class="px-3 py-1.5 rounded-full bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[11px] font-bold">
                        + Tambah Agenda
                    </button>
                </div>

                <div id="agendaRows" class="space-y-2">
                    @foreach($agendaList as $agendaText)
                        <div class="flex items-start gap-2 agenda-row">
                            <input type="text" name="agenda_items[]" value="{{ $agendaText }}"
                                   class="flex-1 bg-white border border-[#E2E8F0] rounded-xl px-3 py-2 text-[12.5px] text-[#0F172A] agenda-input"
                                   placeholder="Tulis poin agenda audiensi...">
                            <button type="button" onclick="removeAgendaRow(this)"
                                    class="px-2.5 py-2 rounded-xl bg-[#FEF2F2] text-[#DC2626] hover:bg-[#FEE2E2] text-[12px] font-bold">
                                &times;
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Kalimat Kesediaan Waktu</label>
                <textarea name="kalimat_kesediaan" id="kalimat_kesediaan" rows="2"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('kalimat_kesediaan', $audiensi->kalimat_kesediaan) }}</textarea>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Informasi Kontak PIC</label>
                <textarea name="kontak_pic" id="kontak_pic" rows="2"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('kontak_pic', $audiensi->kontak_pic) }}</textarea>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Kalimat Lampiran</label>
                <textarea name="kalimat_lampiran" id="kalimat_lampiran" rows="2"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('kalimat_lampiran', $audiensi->kalimat_lampiran) }}</textarea>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1">Paragraf Penutup</label>
                <textarea name="paragraf_penutup" id="paragraf_penutup" rows="2"
                          class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">{{ old('paragraf_penutup', $audiensi->paragraf_penutup) }}</textarea>
            </div>
        </div>

        {{-- Flexible JSON Block Editor --}}
        <div id="flexibleFieldsWrapper" class="hidden bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <div>
                    <h2 class="text-[15px] font-bold text-[#0F172A]">2. Blok Konten Fleksibel (Hasil Restyle)</h2>
                    <p class="text-[12px] text-[#4B5563]">Edit JSON blok jika perlu menyesuaikan isi tanpa mengubah struktur styling v2.0.</p>
                </div>
            </div>
            <textarea id="customSectionsEditor" rows="12"
                      class="w-full font-mono text-[12px] bg-[#F0F7FD] border border-[#CBD5E1] rounded-xl px-3.5 py-2.5 text-[#0F172A]">{{ $customSectionsRaw ?? '[]' }}</textarea>
        </div>

        {{-- Signature Card --}}
        <div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-sm space-y-4">
            <h2 class="text-[15px] font-bold text-[#0F172A] border-b border-[#E2E8F0] pb-2.5">3. Penandatangan Resmi</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Salam Penutup</label>
                    <input type="text" name="salam_penutup" id="salam_penutup"
                           value="{{ old('salam_penutup', $audiensi->salam_penutup ?: 'Hormat kami,') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]">
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Nama Perusahaan / Brand *</label>
                    <input type="text" name="nama_perusahaan_ttd" id="nama_perusahaan_ttd"
                           value="{{ old('nama_perusahaan_ttd', $audiensi->nama_perusahaan_ttd ?: 'PT Hexagon Karyatama Indonesia / Jatidiri.app') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Nama Penandatangan *</label>
                    <input type="text" name="nama_penandatangan" id="nama_penandatangan"
                           value="{{ old('nama_penandatangan', $audiensi->nama_penandatangan ?: 'Maulis Taufik Kosasih, S.Pd.') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1">Jabatan Penandatangan *</label>
                    <input type="text" name="jabatan_penandatangan" id="jabatan_penandatangan"
                           value="{{ old('jabatan_penandatangan', $audiensi->jabatan_penandatangan ?: 'Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app') }}"
                           class="w-full bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-3 py-2 text-[13px] text-[#0F172A]" required>
                </div>
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none pt-1">
                <input type="checkbox" name="use_ttd_image" id="use_ttd_image" value="1"
                       {{ old('use_ttd_image', $audiensi->use_ttd_image ?? true) ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-[#CBD5E1] text-[#4F4FF0] focus:ring-[#4F4FF0]">
                <span class="text-[13px] font-semibold text-[#0F172A]">Sertakan gambar tanda tangan &amp; cap digital Jatidiri</span>
            </label>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pb-6">
            <a href="{{ route('admin.surat-audiensi.index') }}"
               class="px-5 py-2.5 rounded-full bg-white border border-[#E2E8F0] text-[#374151] hover:bg-[#F0F7FD] text-[13px] font-semibold">
                Batal
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-full bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[13px] font-bold shadow-sm transition-all">
                {{ $isEdit ? 'Simpan Perubahan Surat' : 'Simpan Surat Audiensi' }}
            </button>
        </div>
    </div>

    {{-- Right Column: 1:1 Jatidiri Design System v2.0 Live Preview --}}
    <div class="xl:col-span-6 xl:sticky xl:top-6 space-y-3">
        <div class="flex items-center justify-between px-1">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E6EFF7] text-[#0E0E82] text-[11px] font-bold uppercase tracking-wide">
                Live Preview 1:1 &bull; Jatidiri v2.0
            </span>
            <span class="text-[12px] text-[#4B5563]">Sinkron real-time dengan hasil PDF &amp; Word</span>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-2xl p-3 shadow-sm">
            <div id="audiensiScaleWrapper" class="w-full overflow-hidden">
                <div id="livePreviewContainer" class="origin-top-left" style="width: 595px; font-family: 'Sora', Helvetica, Arial, sans-serif; color: #374151;"></div>
            </div>
        </div>
    </div>
</form>

<script>
const audiensiEndpoints = {
    generateNomor: @json(route('admin.surat-audiensi.generate-nomor')),
    aiGenerate: @json(route('admin.surat-audiensi.ai-generate')),
    aiRestyle: @json(route('admin.surat-audiensi.ai-restyle')),
    headerImg: @json(asset('penawaran/header-jatidiri.png')),
    footerImg: @json(asset('penawaran/footer-jatidiri.png')),
    ttdImg: @json(asset('penawaran/ttd-jatidiri.png')),
    csrf: @json(csrf_token()),
};

function switchAudiensiTab(tab) {
    ['ai', 'restyle', 'manual'].forEach(key => {
        const panel = document.getElementById('panel' + key.charAt(0).toUpperCase() + key.slice(1));
        const btn = document.getElementById('tabBtn' + key.charAt(0).toUpperCase() + key.slice(1));
        if (!panel || !btn) return;
        if (key === tab) {
            panel.classList.remove('hidden');
            btn.className = 'px-4 py-2 rounded-full text-[12px] font-bold bg-[#4F4FF0] text-white transition-all';
        } else {
            panel.classList.add('hidden');
            btn.className = 'px-4 py-2 rounded-full text-[12px] font-bold bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#CBD5E1] transition-all';
        }
    });
}

function setLayoutMode(mode) {
    document.getElementById('layout_mode').value = mode;
    const isFlex = mode === 'flexible';

    document.getElementById('standardFieldsWrapper').classList.toggle('hidden', isFlex);
    document.getElementById('flexibleFieldsWrapper').classList.toggle('hidden', !isFlex);

    document.getElementById('btnModeStandard').className = isFlex
        ? 'px-3 py-1 rounded-full text-[11px] font-bold text-[#4B5563] transition-all'
        : 'px-3 py-1 rounded-full text-[11px] font-bold bg-[#4F4FF0] text-white transition-all';

    document.getElementById('btnModeFlexible').className = isFlex
        ? 'px-3 py-1 rounded-full text-[11px] font-bold bg-[#4F4FF0] text-white transition-all'
        : 'px-3 py-1 rounded-full text-[11px] font-bold text-[#4B5563] transition-all';

    renderAudiensiPreview();
}

function addAgendaRow(value = '') {
    const container = document.getElementById('agendaRows');
    const row = document.createElement('div');
    row.className = 'flex items-start gap-2 agenda-row';
    row.innerHTML = `
        <input type="text" name="agenda_items[]" class="flex-1 bg-white border border-[#E2E8F0] rounded-xl px-3 py-2 text-[12.5px] text-[#0F172A] agenda-input" placeholder="Tulis poin agenda audiensi...">
        <button type="button" onclick="removeAgendaRow(this)" class="px-2.5 py-2 rounded-xl bg-[#FEF2F2] text-[#DC2626] hover:bg-[#FEE2E2] text-[12px] font-bold">&times;</button>
    `;
    const input = row.querySelector('input');
    input.value = value;
    input.addEventListener('input', renderAudiensiPreview);
    container.appendChild(row);
    renderAudiensiPreview();
}

function removeAgendaRow(btn) {
    const rows = document.querySelectorAll('#agendaRows .agenda-row');
    if (rows.length <= 1) {
        rows[0].querySelector('input').value = '';
    } else {
        btn.closest('.agenda-row').remove();
    }
    renderAudiensiPreview();
}

async function generateNomor() {
    const usahaId = document.getElementById('usaha_id').value;
    const tanggal = document.getElementById('tanggal_surat').value;
    const url = `${audiensiEndpoints.generateNomor}?usaha_id=${encodeURIComponent(usahaId)}&tanggal_surat=${encodeURIComponent(tanggal)}`;
    const res = await fetch(url);
    if (res.ok) {
        const json = await res.json();
        if (json.nomor_surat) {
            document.getElementById('nomor_surat').value = json.nomor_surat;
            renderAudiensiPreview();
        }
    }
}

async function runAiGenerate() {
    const prompt = document.getElementById('aiPromptInput').value.trim();
    const status = document.getElementById('aiComposerStatus');
    const btn = document.getElementById('btnAiGenerate');
    if (!prompt) {
        status.textContent = 'Isi deskripsi kebutuhan audiensi terlebih dahulu.';
        status.className = 'text-[12px] text-[#DC2626] font-semibold';
        return;
    }

    btn.disabled = true;
    btn.classList.add('opacity-60');
    status.textContent = 'Menyusun surat audiensi dengan Gemini AI...';
    status.className = 'text-[12px] text-[#4F4FF0] font-semibold';

    try {
        const res = await fetch(audiensiEndpoints.aiGenerate, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': audiensiEndpoints.csrf,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ prompt }),
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal memproses permintaan AI.');
        }

        applyDraftToForm(json.data, false);
        status.textContent = 'Draf surat audiensi berhasil disusun!';
        status.className = 'text-[12px] text-[#059669] font-semibold';
    } catch (err) {
        status.textContent = err.message;
        status.className = 'text-[12px] text-[#DC2626] font-semibold';
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-60');
    }
}

async function runAiRestyle() {
    const status = document.getElementById('restyleStatus');
    const btn = document.getElementById('btnAiRestyle');
    const fileInput = document.getElementById('restyleFile');
    const rawText = document.getElementById('restyleRawText').value.trim();

    if (!fileInput.files.length && !rawText) {
        status.textContent = 'Unggah file atau tempel teks sumber terlebih dahulu.';
        status.className = 'text-[12px] text-[#DC2626] font-semibold';
        return;
    }

    const fd = new FormData();
    if (fileInput.files.length) fd.append('file', fileInput.files[0]);
    if (rawText) fd.append('raw_text', rawText);

    btn.disabled = true;
    btn.classList.add('opacity-60');
    status.textContent = 'Merapikan layout ke Design System Jatidiri v2.0...';
    status.className = 'text-[12px] text-[#4F4FF0] font-semibold';

    try {
        const res = await fetch(audiensiEndpoints.aiRestyle, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': audiensiEndpoints.csrf,
                'Accept': 'application/json',
            },
            body: fd,
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal merapikan dokumen.');
        }

        applyDraftToForm(json.data, true);
        status.textContent = 'Dokumen berhasil di-restyle ke mode Fleksibel Jatidiri v2.0!';
        status.className = 'text-[12px] text-[#059669] font-semibold';
    } catch (err) {
        status.textContent = err.message;
        status.className = 'text-[12px] text-[#DC2626] font-semibold';
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-60');
    }
}

function applyDraftToForm(data, isFlexible) {
    const map = [
        'nomor_surat', 'lampiran', 'perihal', 'kepada_jabatan', 'kepada_tempat',
        'salam_pembuka', 'paragraf_pembuka', 'paragraf_program', 'judul_agenda',
        'kalimat_kesediaan', 'kontak_pic', 'kalimat_lampiran', 'paragraf_penutup',
    ];
    map.forEach(key => {
        const el = document.getElementById(key);
        if (el && typeof data[key] === 'string' && data[key].trim() !== '') {
            el.value = data[key];
        }
    });

    if (Array.isArray(data.agenda_items) && data.agenda_items.length > 0) {
        const container = document.getElementById('agendaRows');
        container.innerHTML = '';
        data.agenda_items.forEach(txt => addAgendaRow(txt));
    }

    if (isFlexible && Array.isArray(data.custom_sections)) {
        const pretty = JSON.stringify(data.custom_sections, null, 2);
        document.getElementById('custom_sections_json').value = pretty;
        document.getElementById('customSectionsEditor').value = pretty;
        setLayoutMode('flexible');
    } else {
        setLayoutMode('standard');
    }

    renderAudiensiPreview();
}

function esc(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatDateId(dateStr) {
    if (!dateStr) return '';
    const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const m = parseInt(parts[1], 10) - 1;
    const day = String(parseInt(parts[2], 10)).padStart(2, '0');
    return `${day} ${months[m] || parts[1]} ${parts[0]}`;
}

function renderFlexibleBlocks(sections) {
    return sections.map(sec => {
        const titleHtml = sec.title
            ? `<div style="margin:4px 0 5px 0;"><span style="display:inline-block;background-color:#E6EFF7;color:#0E0E82;border-radius:999px;padding:3px 10px;font-size:7.8px;font-weight:700;">${esc(sec.title)}</span></div>`
            : '';

        const blocksHtml = (sec.blocks || []).map(blk => {
            if (blk.type === 'paragraph') {
                return `<p style="margin:0 0 6px 0;font-size:8.2px;line-height:1.45;color:#374151;text-align:justify;">${esc(blk.text).replace(/\n/g, '<br>')}</p>`;
            }
            if (blk.type === 'bullets') {
                const itemsHtml = (blk.items || []).map((txt, idx) => `
                    <tr>
                        <td style="width:20px;vertical-align:top;padding:2px 0;">
                            <div style="width:15px;height:15px;line-height:15px;text-align:center;background-color:#E6EFF7;color:#4F4FF0;border-radius:999px;font-size:7.2px;font-weight:700;">${idx + 1}</div>
                        </td>
                        <td style="vertical-align:top;padding:2px 0 2px 5px;font-size:8px;line-height:1.4;color:#374151;">${esc(txt)}</td>
                    </tr>`).join('');
                return `<div style="background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:8px 12px;margin:3px 0 7px 0;">
                    ${blk.heading ? `<div style="font-size:8.2px;font-weight:700;color:#0E0E82;margin-bottom:4px;">${esc(blk.heading)}</div>` : ''}
                    <table style="width:100%;border-collapse:collapse;">${itemsHtml}</table>
                </div>`;
            }
            if (blk.type === 'highlight_box') {
                return `<div style="background-color:#E6EFF7;border:1px solid #CBD5E1;border-left:4px solid #4F4FF0;border-radius:10px;padding:7px 11px;margin:4px 0 7px 0;">
                    ${blk.label ? `<div style="font-size:7.2px;font-weight:700;color:#4F4FF0;text-transform:uppercase;letter-spacing:0.4px;">${esc(blk.label)}</div>` : ''}
                    ${blk.amount ? `<div style="font-size:9.5px;font-weight:700;color:#0E0E82;margin-top:1px;">${esc(blk.amount)}</div>` : ''}
                    ${blk.terbilang ? `<div style="font-size:7.6px;font-style:italic;color:#3B3B94;margin-top:1px;">${esc(blk.terbilang)}</div>` : ''}
                    ${blk.note ? `<div style="font-size:7.8px;color:#374151;margin-top:2px;line-height:1.38;">${esc(blk.note)}</div>` : ''}
                </div>`;
            }
            if (blk.type === 'two_col_cards') {
                const li = (blk.left_items || []).map(x => `<tr><td style="width:10px;vertical-align:top;color:#4F4FF0;font-weight:700;font-size:8px;">&bull;</td><td style="vertical-align:top;font-size:7.8px;line-height:1.38;color:#374151;padding-bottom:2px;">${esc(x)}</td></tr>`).join('');
                const ri = (blk.right_items || []).map(x => `<tr><td style="width:10px;vertical-align:top;color:#4F4FF0;font-weight:700;font-size:8px;">&bull;</td><td style="vertical-align:top;font-size:7.8px;line-height:1.38;color:#374151;padding-bottom:2px;">${esc(x)}</td></tr>`).join('');
                return `<table style="width:100%;table-layout:fixed;border-collapse:collapse;margin:4px 0 7px 0;">
                    <tr>
                        <td style="width:48.5%;vertical-align:top;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:8px 10px;">
                            ${blk.left_title ? `<div style="font-size:8.2px;font-weight:700;color:#0E0E82;margin-bottom:4px;">${esc(blk.left_title)}</div>` : ''}
                            <table style="width:100%;border-collapse:collapse;">${li}</table>
                        </td>
                        <td style="width:3%;"></td>
                        <td style="width:48.5%;vertical-align:top;background-color:#E6EFF7;border:1px solid #CBD5E1;border-radius:10px;padding:8px 10px;">
                            ${blk.right_title ? `<div style="font-size:8.2px;font-weight:700;color:#0E0E82;margin-bottom:4px;">${esc(blk.right_title)}</div>` : ''}
                            <table style="width:100%;border-collapse:collapse;">${ri}</table>
                        </td>
                    </tr>
                </table>`;
            }
            if (blk.type === 'table') {
                const colCount = Math.max(1, (blk.headers || []).length);
                const ths = (blk.headers || []).map(h => `<th style="background-color:#4F4FF0;color:#FFFFFF;font-weight:700;text-align:left;padding:5px 8px;">${esc(h)}</th>`).join('');
                const trs = (blk.rows || []).map((r, rIdx) => `<tr style="background-color:${rIdx % 2 === 0 ? '#FFFFFF' : '#F8FAFC'};">${r.map(c => `<td style="padding:5px 8px;color:#374151;border-bottom:1px solid #E2E8F0;vertical-align:top;">${esc(c)}</td>`).join('')}</tr>`).join('');
                const ftr = (blk.footer_label || blk.footer_value)
                    ? `<tr style="background-color:#E6EFF7;"><td colspan="${Math.max(1, colCount - 1)}" style="padding:5px 8px;font-weight:700;color:#0E0E82;">${esc(blk.footer_label || '')}</td><td style="padding:5px 8px;font-weight:700;color:#4F4FF0;text-align:right;">${esc(blk.footer_value || '')}</td></tr>`
                    : '';
                return `<div style="background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;margin:4px 0 7px 0;">
                    <table style="width:100%;border-collapse:collapse;font-size:7.8px;">
                        ${ths ? `<thead><tr>${ths}</tr></thead>` : ''}
                        <tbody>${trs}${ftr}</tbody>
                    </table>
                </div>`;
            }
            return '';
        }).join('');

        return `<div>${titleHtml}${blocksHtml}</div>`;
    }).join('');
}

function fitAudiensiPreview() {
    const wrapper = document.getElementById('audiensiScaleWrapper');
    const sheet = document.getElementById('livePreviewContainer');
    if (!wrapper || !sheet) return;
    const w = wrapper.clientWidth;
    if (w <= 0) return;
    const scale = Math.min(1, w / 595);
    sheet.style.transform = `scale(${scale})`;
    wrapper.style.height = (sheet.offsetHeight * scale) + 'px';
}

function renderAudiensiPreview() {
    const mode = document.getElementById('layout_mode').value;
    const nomor = document.getElementById('nomor_surat').value || '-';
    const lampiran = document.getElementById('lampiran').value || '-';
    const perihal = document.getElementById('perihal').value || 'Permohonan Audiensi';
    const tempat = document.getElementById('tempat_surat').value || 'Cimahi';
    const tgl = formatDateId(document.getElementById('tanggal_surat').value);
    const kepada = document.getElementById('kepada_jabatan').value || 'Pimpinan Instansi Mitra';
    const kepadaTempat = document.getElementById('kepada_tempat').value || 'Di Tempat';
    const salam = document.getElementById('salam_pembuka').value || 'Dengan hormat,';
    const p1 = document.getElementById('paragraf_pembuka').value;
    const p2 = document.getElementById('paragraf_program').value;
    const judulAgenda = document.getElementById('judul_agenda').value || 'Agenda Audiensi yang Diusulkan:';
    const agendas = Array.from(document.querySelectorAll('.agenda-input')).map(i => i.value.trim()).filter(Boolean);
    const kesediaan = document.getElementById('kalimat_kesediaan').value;
    const pic = document.getElementById('kontak_pic').value;
    const kalLampiran = document.getElementById('kalimat_lampiran').value;
    const penutup = document.getElementById('paragraf_penutup').value;
    const salamPenutup = document.getElementById('salam_penutup').value || 'Hormat kami,';
    const compTtd = document.getElementById('nama_perusahaan_ttd').value || 'PT Hexagon Karyatama Indonesia / Jatidiri.app';
    const namaTtd = document.getElementById('nama_penandatangan').value || 'Maulis Taufik Kosasih, S.Pd.';
    const jabTtd = document.getElementById('jabatan_penandatangan').value || 'Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app';
    const useTtd = document.getElementById('use_ttd_image').checked;

    let bodyHtml = '';
    if (mode === 'flexible') {
        try {
            const parsed = JSON.parse(document.getElementById('custom_sections_json').value || '[]');
            bodyHtml = renderFlexibleBlocks(Array.isArray(parsed) ? parsed : []);
        } catch (e) {
            bodyHtml = `<div style="color:#DC2626;font-size:8.2px;">Format JSON blok fleksibel belum valid.</div>`;
        }
    } else {
        const agendaRowsHtml = agendas.map((txt, idx) => `
            <tr>
                <td style="width:20px;vertical-align:top;padding:1.5px 0;">
                    <div style="width:15px;height:15px;line-height:15px;text-align:center;background-color:#E6EFF7;color:#4F4FF0;border-radius:999px;font-size:7.2px;font-weight:700;">${idx + 1}</div>
                </td>
                <td style="vertical-align:top;padding:1.5px 0 1.5px 5px;font-size:8px;line-height:1.38;color:#374151;">${esc(txt)}</td>
            </tr>`).join('');

        bodyHtml = `
            ${p1 ? `<p style="margin:0 0 5px 0;font-size:8.2px;line-height:1.42;color:#374151;text-align:justify;">${esc(p1).replace(/\n/g,'<br>')}</p>` : ''}
            ${p2 ? `<p style="margin:0 0 6px 0;font-size:8.2px;line-height:1.42;color:#374151;text-align:justify;">${esc(p2).replace(/\n/g,'<br>')}</p>` : ''}
            ${agendas.length ? `
                <div style="background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:7px 11px;margin:1px 0 6px 0;">
                    <div style="font-size:8.2px;font-weight:700;color:#0E0E82;margin-bottom:4px;">${esc(judulAgenda)}</div>
                    <table style="width:100%;border-collapse:collapse;">${agendaRowsHtml}</table>
                </div>` : ''}
            ${kesediaan ? `<p style="margin:0 0 5px 0;font-size:8.2px;line-height:1.4;color:#374151;text-align:justify;">${esc(kesediaan).replace(/\n/g,'<br>')}</p>` : ''}
            ${pic ? `<div style="background-color:#E6EFF7;border:1px solid #CBD5E1;border-left:4px solid #4F4FF0;border-radius:9px;padding:6px 10px;margin:3px 0 5px 0;font-size:7.9px;line-height:1.38;color:#0E0E82;font-weight:600;">${esc(pic).replace(/\n/g,'<br>')}</div>` : ''}
            ${kalLampiran ? `<p style="margin:0 0 5px 0;font-size:8.2px;line-height:1.4;color:#374151;text-align:justify;">${esc(kalLampiran).replace(/\n/g,'<br>')}</p>` : ''}
            ${penutup ? `<p style="margin:0 0 6px 0;font-size:8.2px;line-height:1.4;color:#374151;text-align:justify;">${esc(penutup).replace(/\n/g,'<br>')}</p>` : ''}
        `;
    }

    document.getElementById('livePreviewContainer').innerHTML = `
        <div style="width:595px;min-height:842px;background-color:#F0F7FD;border:1px solid #E2E8F0;overflow:hidden;font-family:'SoraPdf','Sora',Helvetica,Arial,sans-serif;font-size:9.5px;line-height:1.45;color:#374151;position:relative;box-sizing:border-box;">
            <img src="${audiensiEndpoints.headerImg}" style="position:absolute;top:0;left:0;width:595px;height:84px;max-width:none;display:block;z-index:10;" alt="Header Jatidiri">
            <img src="${audiensiEndpoints.footerImg}" style="position:absolute;bottom:0;left:0;width:595px;height:64px;max-width:none;display:block;z-index:10;" alt="Footer Jatidiri">
            <div style="padding:88px 38px 72px 38px;">
                <table style="width:100%;border-collapse:collapse;margin-bottom:7px;">
                    <tr>
                        <td style="width:68%;vertical-align:top;padding-right:10px;">
                            <div style="background-color:#FFFFFF;border:1px solid #E2E8F0;border-left:4px solid #4F4FF0;border-radius:10px;padding:7px 12px;">
                                <table style="width:100%;border-collapse:collapse;font-size:8.2px;line-height:1.4;">
                                    <tr>
                                        <td style="width:56px;color:#4B5563;font-weight:600;vertical-align:top;">Nomor</td>
                                        <td style="width:10px;color:#4B5563;vertical-align:top;">:</td>
                                        <td style="color:#0F172A;font-weight:700;">${esc(nomor)}</td>
                                    </tr>
                                    <tr>
                                        <td style="color:#4B5563;font-weight:600;vertical-align:top;">Lampiran</td>
                                        <td style="color:#4B5563;vertical-align:top;">:</td>
                                        <td style="color:#374151;">${esc(lampiran)}</td>
                                    </tr>
                                    <tr>
                                        <td style="color:#4B5563;font-weight:600;vertical-align:top;">Hal</td>
                                        <td style="color:#4B5563;vertical-align:top;">:</td>
                                        <td style="color:#0E0E82;font-weight:700;">${esc(perihal)}</td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                        <td style="width:32%;vertical-align:top;text-align:right;">
                            <div style="display:inline-block;background-color:#E6EFF7;color:#0E0E82;border:1px solid #CBD5E1;border-radius:999px;padding:4px 10px;font-size:8px;font-weight:700;">
                                ${esc(tempat)}, ${esc(tgl)}
                            </div>
                            <div style="margin-top:4px;font-size:6.8px;color:#4B5563;letter-spacing:0.5px;font-weight:700;">
                                JATIDIRI.APP &bull; AUDIENSI
                            </div>
                        </td>
                    </tr>
                </table>

                <div style="background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:7px 12px;margin-bottom:7px;">
                    <div style="font-size:7.8px;color:#4B5563;font-weight:600;">Kepada Yth.</div>
                    <div style="font-size:9.2px;color:#0F172A;font-weight:700;margin-top:1px;">${esc(kepada)}</div>
                    <div style="font-size:8.2px;color:#4F4FF0;font-weight:600;margin-top:1px;">${esc(kepadaTempat)}</div>
                </div>

                <p style="margin:0 0 5px 0;font-size:8.5px;font-weight:700;color:#0F172A;">${esc(salam)}</p>

                ${bodyHtml}

                <div style="padding-top:2px;">
                    <table style="width:100%;border-collapse:collapse;">
                        <tr>
                            <td style="width:46%;"></td>
                            <td style="width:54%;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:8px 12px;vertical-align:top;">
                                <div style="font-size:7.6px;color:#4B5563;">${esc(tempat)}, ${esc(tgl)}</div>
                                <div style="font-size:8px;color:#0F172A;font-weight:700;margin-top:1px;">${esc(salamPenutup)}</div>
                                <div style="font-size:7.6px;color:#4F4FF0;font-weight:700;margin-top:1px;">${esc(compTtd)}</div>
                                ${useTtd
                                    ? `<div style="margin:4px 0;"><img src="${audiensiEndpoints.ttdImg}" style="width:118px;height:auto;display:block;" alt="TTD"></div>`
                                    : '<div style="height:36px;"></div>'}
                                <div style="font-size:8.4px;font-weight:700;color:#0F172A;text-decoration:underline;">${esc(namaTtd)}</div>
                                <div style="font-size:7.2px;color:#4B5563;margin-top:1px;">${esc(jabTtd)}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    `;

    fitAudiensiPreview();
}

document.addEventListener('DOMContentLoaded', () => {
    setLayoutMode(document.getElementById('layout_mode').value || 'standard');
    window.addEventListener('resize', fitAudiensiPreview);

    document.getElementById('audiensiForm').addEventListener('input', (e) => {
        if (e.target && e.target.id === 'customSectionsEditor') {
            document.getElementById('custom_sections_json').value = e.target.value;
        }
        renderAudiensiPreview();
    });

    document.getElementById('use_ttd_image').addEventListener('change', renderAudiensiPreview);
    renderAudiensiPreview();
});
</script>
