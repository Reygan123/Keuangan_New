@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Edit Kuitansi</h1>
            <p class="text-[14px] text-[#64748B] mt-1">{{ $kuitansi->nomor_kuitansi }}</p>
        </div>
        @if($usahas->count() > 1 && $currentUsaha)
            <div class="bg-[#F8FAFC] border border-[#EEF2F6] rounded-xl px-4 py-2.5 flex items-center gap-2">
                <span class="text-[13px] text-[#64748B] font-medium">Usaha:</span>
                <span class="text-[13px] text-[#0F172A] font-bold">{{ $currentUsaha->nama }}</span>
            </div>
        @endif
    </div>

    @include('admin.kuitansi._form', [
        'formAction' => route('admin.kuitansi.update', $kuitansi->id),
        'kuitansi' => $kuitansi,
    ])
</div>
@endsection
