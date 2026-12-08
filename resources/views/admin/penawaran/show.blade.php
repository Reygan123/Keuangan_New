@extends('layouts.admin.app')

@section('content')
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

        .sp-sheet-reset,
        .sp-sheet-reset * {
            box-sizing: border-box;
        }
    </style>

    <div class="space-y-6">
        @if(session('success'))
            <div
                class="p-4 bg-[#ECFDF5] border border-[#10B981]/20 text-[#10B981] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
                <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Top Action Bar -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Preview Surat Penawaran</h1>
                    @if(($penawaran->tipe_surat ?? 'hexa') === 'jatidiri')
                        <span
                            class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg bg-[#E6EFF7] text-[#4F4FF0] border border-[#CBD5E1]">
                            JATIDIRI
                        </span>
                    @else
                        <span
                            class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                            HEXAGON
                        </span>
                    @endif
                    @if(($penawaran->layout_mode ?? 'standard') === 'flexible')
                        <span
                            class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg bg-[#F0F4FF] text-[#0052CC] border border-[#BFDBFE]">
                            RESTYLE FLEKSIBEL
                        </span>
                    @endif
                </div>
                <p class="text-[14px] text-[#64748B] mt-1">{{ $penawaran->nomor_surat }} &bull;
                    {{ $penawaran->kepada_nama }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.penawaran.index', ['usaha_id' => $penawaran->usaha_id]) }}"
                    class="px-4 py-2 bg-white hover:bg-[#F8FAFC] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors border border-[#E2E8F0]">
                    Kembali
                </a>

                <a href="{{ route('admin.penawaran.export-word', $penawaran->id) }}"
                    class="px-4 py-2 bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#059669] text-[13px] font-semibold rounded-xl transition-colors border border-[#A7F3D0] flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Download Word (.docx)
                </a>

                <a href="{{ route('admin.penawaran.export', $penawaran->id) }}" target="_blank"
                    class="px-4 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors border border-[#E2E8F0] flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download / Preview PDF
                </a>

                <a href="{{ route('admin.penawaran.edit', $penawaran->id) }}"
                    class="px-4 py-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl transition-colors shadow-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit Manual / AI
                </a>
            </div>
        </div>

        <!-- 3-Page 595x842 Preview -->
        <div class="w-full flex justify-center pb-8">
            <div id="showPagesOuter" class="w-full max-w-[760px] overflow-hidden">
                <div id="showPagesStack" class="sp-sheet-reset origin-top-left" style="width: 595px;">
                    @include(($penawaran->tipe_surat ?? 'hexa') === 'jatidiri' ? 'admin.penawaran.templates.jatidiri' : 'admin.penawaran.templates.hexa', ['penawaran' => $penawaran, 'isWebPreview' => true])
                </div>
            </div>
        </div>
    </div>

    <script>
        function fitShowPages() {
            const outer = document.getElementById('showPagesOuter');
            const stack = document.getElementById('showPagesStack');
            if (!outer || !stack) return;
            const w = outer.clientWidth;
            if (w <= 0) return;
            const scale = Math.min(1.25, w / 595);
            stack.style.transform = `scale(${scale})`;
            outer.style.height = (stack.offsetHeight * scale) + 'px';
        }
        window.addEventListener('resize', fitShowPages);
        document.addEventListener('DOMContentLoaded', fitShowPages);
    </script>
@endsection