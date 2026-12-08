@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E6EFF7] text-[#0E0E82] text-[11px] font-bold uppercase tracking-wide mb-1.5">
                Otomasi Surat Jatidiri.app
            </div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Buat Surat Permohonan Audiensi</h1>
            <p class="text-[14px] text-[#4B5563] mt-1">Gunakan AI Composer atau Restyle dokumen luar ke standar Design System Jatidiri.App v2.0</p>
        </div>
        <a href="{{ route('admin.surat-audiensi.index') }}" class="px-4 py-2 rounded-xl bg-white border border-[#E2E8F0] text-[#374151] hover:bg-[#F0F7FD] text-[13px] font-semibold transition-all">
            &larr; Kembali ke Daftar
        </a>
    </div>

    @include('admin.surat-audiensi._form', [
        'formAction' => route('admin.surat-audiensi.store'),
        'isEdit' => false,
        'audiensi' => new \App\Models\SuratAudiensi(array_merge($defaults, [
            'usaha_id' => $defaultUsahaId,
            'nomor_surat' => $defaultNomor,
            'tanggal_surat' => now()->toDateString(),
            'layout_mode' => 'standard',
        ])),
    ])
</div>
@endsection
