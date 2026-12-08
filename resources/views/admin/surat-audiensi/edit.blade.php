@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Edit Surat Permohonan Audiensi</h1>
            <p class="text-[14px] text-[#4B5563] mt-1">{{ $audiensi->nomor_surat }} &bull; Edit manual atau minta AI merevisi isi surat</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.surat-audiensi.export-word', $audiensi) }}" class="px-4 py-2 bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#059669] text-[13px] font-semibold rounded-xl border border-[#A7F3D0]">
                Download Word (.docx)
            </a>
            <a href="{{ route('admin.surat-audiensi.export', $audiensi) }}" target="_blank" class="px-4 py-2 bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[13px] font-semibold rounded-xl">
                Preview PDF
            </a>
            <a href="{{ route('admin.surat-audiensi.show', $audiensi) }}" class="px-4 py-2 bg-white hover:bg-[#F0F7FD] text-[#374151] text-[13px] font-semibold rounded-xl border border-[#E2E8F0]">
                Detail
            </a>
        </div>
    </div>

    @include('admin.surat-audiensi._form', [
        'formAction' => route('admin.surat-audiensi.update', $audiensi),
        'isEdit' => true,
        'audiensi' => $audiensi,
    ])
</div>
@endsection
