@extends('layouts.admin.app')

@section('content')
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
    .sa-sheet-reset, .sa-sheet-reset * {
        box-sizing: border-box;
    }
</style>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E6EFF7] text-[#0E0E82] text-[11px] font-bold uppercase tracking-wide mb-1.5">
                {{ $audiensi->layout_mode === 'flexible' ? 'Mode Restyle Fleksibel' : 'Template Standard Jatidiri v2.0' }}
            </div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">{{ $audiensi->perihal }}</h1>
            <p class="text-[14px] text-[#4B5563] mt-1">{{ $audiensi->nomor_surat }} &bull; {{ $audiensi->tempat_tanggal_surat }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.surat-audiensi.export-word', $audiensi) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0] text-[13px] font-semibold transition-all">
                Download Word (.docx)
            </a>
            <a href="{{ route('admin.surat-audiensi.export', $audiensi) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[13px] font-semibold transition-all">
                Export / Cetak PDF
            </a>
            <a href="{{ route('admin.surat-audiensi.edit', $audiensi) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white hover:bg-[#F0F7FD] text-[#0F172A] border border-[#E2E8F0] text-[13px] font-semibold transition-all">
                Edit Surat
            </a>
            <a href="{{ route('admin.surat-audiensi.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-[#E6EFF7] hover:bg-[#CBD5E1] text-[#0E0E82] text-[13px] font-semibold transition-all">
                Daftar
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-[#ECFDF5] border border-[#A7F3D0] text-[#065F46] rounded-2xl px-4 py-3 text-[13px] font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex items-center justify-center gap-2">
        <button type="button" id="btnViewHtml" onclick="switchDetailMode('html')"
                class="px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#4F4FF0] text-white transition-all">
            Preview A4 1:1
        </button>
        <button type="button" id="btnViewPdf" onclick="switchDetailMode('pdf')"
                class="px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#CBD5E1] transition-all">
            Lihat PDF Langsung
        </button>
    </div>

    <div id="detailHtmlPane" class="w-full flex justify-center pb-8">
        <div id="audiensiShowOuter" class="w-full max-w-[760px] overflow-hidden">
            <div id="audiensiShowStack" class="sa-sheet-reset origin-top-left" style="width: 595px;">
                @include('admin.surat-audiensi.templates.jatidiri', [
                    'audiensi' => $audiensi,
                    'isWebPreview' => true,
                ])
            </div>
        </div>
    </div>

    <div id="detailPdfPane" class="hidden max-w-[820px] mx-auto bg-white border border-[#E2E8F0] rounded-2xl overflow-hidden shadow-lg">
        <iframe id="detailPdfFrame" data-src="{{ route('admin.surat-audiensi.export', $audiensi) }}#view=FitH"
                class="w-full h-[900px] border-0" title="Preview PDF Surat Audiensi"></iframe>
    </div>
</div>

<script>
function fitAudiensiShowPages() {
    const outer = document.getElementById('audiensiShowOuter');
    const stack = document.getElementById('audiensiShowStack');
    if (!outer || !stack) return;
    const w = outer.clientWidth;
    if (w <= 0) return;
    const scale = Math.min(1.25, w / 595);
    stack.style.transform = `scale(${scale})`;
    outer.style.height = (stack.offsetHeight * scale) + 'px';
}

function switchDetailMode(mode) {
    const htmlPane = document.getElementById('detailHtmlPane');
    const pdfPane = document.getElementById('detailPdfPane');
    const btnHtml = document.getElementById('btnViewHtml');
    const btnPdf = document.getElementById('btnViewPdf');
    const frame = document.getElementById('detailPdfFrame');

    if (mode === 'pdf') {
        htmlPane.classList.add('hidden');
        pdfPane.classList.remove('hidden');
        btnPdf.className = 'px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#4F4FF0] text-white transition-all';
        btnHtml.className = 'px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#CBD5E1] transition-all';
        if (frame && !frame.src) {
            frame.src = frame.dataset.src;
        }
    } else {
        pdfPane.classList.add('hidden');
        htmlPane.classList.remove('hidden');
        btnHtml.className = 'px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#4F4FF0] text-white transition-all';
        btnPdf.className = 'px-4 py-1.5 rounded-full text-[12px] font-bold bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#CBD5E1] transition-all';
        fitAudiensiShowPages();
    }
}

window.addEventListener('resize', fitAudiensiShowPages);
document.addEventListener('DOMContentLoaded', fitAudiensiShowPages);
</script>
@endsection
