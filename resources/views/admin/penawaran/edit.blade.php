@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Edit Surat Penawaran</h1>
            <p class="text-[14px] text-[#64748B] mt-1">{{ $penawaran->nomor_surat }} &bull; Edit manual atau minta AI merevisi isi surat</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.penawaran.export-word', $penawaran->id) }}" class="px-4 py-2 bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#059669] text-[13px] font-semibold rounded-xl border border-[#A7F3D0]">
                Download Word (.docx)
            </a>
            <a href="{{ route('admin.penawaran.export', $penawaran->id) }}" target="_blank" class="px-4 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[13px] font-semibold rounded-xl border border-[#E2E8F0]">
                Preview PDF
            </a>
        </div>
    </div>

    @include('admin.penawaran._form', [
        'formAction' => route('admin.penawaran.update', $penawaran->id),
        'penawaran' => $penawaran,
    ])
</div>
@endsection
