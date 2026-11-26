@extends('layouts.admin.app')

@section('content')
@php
    $tipe = $invoice->resolved_tipe;
    $bgFile = $tipe === 'hexa' ? 'bg-hexa.png' : 'bg-jd.png';
    $partialName = match ($tipe) {
        'jatidiri_1' => 'admin.invoices.templates.jatidiri-1',
        'jatidiri_2' => 'admin.invoices.templates.jatidiri-2',
        default => 'admin.invoices.templates.hexa',
    };
@endphp

<style>
    .inv-sheet-reset, .inv-sheet-reset * {
        box-sizing: border-box;
    }
    .inv-sheet-reset table {
        border-collapse: collapse;
    }
</style>

<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Detail Invoice</h1>
                <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                    {{ $invoice->tipe_label }}
                </span>
            </div>
            <p class="text-[14px] text-[#64748B] mt-1">{{ $invoice->nomor_invoice }} &bull; {{ $invoice->usaha->nama ?? '-' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @switch($invoice->status_invoice)
                @case('unpaid')
                    <span class="inline-flex px-3 py-1.5 text-[12px] font-bold rounded-xl uppercase tracking-wide bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]">Unpaid</span>
                    @break
                @case('pending')
                    <span class="inline-flex px-3 py-1.5 text-[12px] font-bold rounded-xl uppercase tracking-wide bg-[#FFFBEB] text-[#D97706] border border-[#FDE68A]">Pending</span>
                    @break
                @case('paid')
                    <span class="inline-flex px-3 py-1.5 text-[12px] font-bold rounded-xl uppercase tracking-wide bg-[#ECFDF5] text-[#10B981] border border-[#A7F3D0]">Paid</span>
                    @break
                @case('cancelled')
                    <span class="inline-flex px-3 py-1.5 text-[12px] font-bold rounded-xl uppercase tracking-wide bg-[#FEF2F2] text-[#E11D48] border border-[#FECDD3]">Cancelled</span>
                    @break
                @case('overdue')
                    <span class="inline-flex px-3 py-1.5 text-[12px] font-bold rounded-xl uppercase tracking-wide bg-[#F1F5F9] text-[#475569] border border-[#E2E8F0]">Overdue</span>
                    @break
            @endswitch

            <a href="{{ route('admin.invoices.index', ['usaha_id' => $invoice->usaha_id]) }}" class="px-4 py-2 bg-white hover:bg-[#F8FAFC] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors border border-[#E2E8F0]">
                Kembali
            </a>

            <a href="{{ route('admin.invoices.export', $invoice->id) }}" target="_blank" class="px-4 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[13px] font-semibold rounded-xl transition-colors border border-[#E2E8F0] flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Download / Preview PDF
            </a>

            <a href="{{ route('admin.invoices.edit', $invoice->id) }}" class="px-4 py-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl transition-colors shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit
            </a>
        </div>
    </div>

    <!-- Exact 595x842 Canvas Scaled Cleanly to Match PDF 1:1 -->
    <div class="w-full flex justify-center pb-6">
        <div id="showPreviewOuter" class="w-full max-w-[794px] overflow-hidden rounded-[16px] border border-[#E2E8F0] shadow-[0_12px_36px_rgba(15,23,42,0.08)] bg-white">
            <div id="showPreviewPaper"
                 class="inv-sheet-reset relative bg-white origin-top-left"
                 style="width: 595px; min-height: 842px;">
                <img src="{{ asset('invoice/' . $bgFile) }}"
                     alt=""
                     class="pointer-events-none select-none absolute top-0 left-0 z-0"
                     style="width: 595px; height: 842px;">
                <div class="relative z-10" style="padding: 28px 31px 52px 31px;">
                    @include($partialName, ['invoice' => $invoice, 'isWebPreview' => true])
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fitShowPaper() {
    const outer = document.getElementById('showPreviewOuter');
    const paper = document.getElementById('showPreviewPaper');
    if (!outer || !paper) return;
    const w = outer.clientWidth;
    if (w <= 0) return;
    const scale = w / 595;
    paper.style.transform = `scale(${scale})`;
    outer.style.height = (paper.offsetHeight * scale) + 'px';
}
window.addEventListener('resize', fitShowPaper);
document.addEventListener('DOMContentLoaded', fitShowPaper);
</script>
@endsection
