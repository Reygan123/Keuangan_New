@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E6EFF7] text-[#0E0E82] text-[11px] font-bold tracking-wide uppercase mb-2">
                <span>Jatidiri.App Design v2.0</span>
            </div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Surat Permohonan Audiensi</h1>
            <p class="text-[14px] text-[#4B5563] mt-1">Kelola surat audiensi resmi Jatidiri dengan AI Composer, AI Restyle, PDF &amp; Word (.docx)</p>
        </div>

        <a href="{{ route('admin.surat-audiensi.create') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[13px] font-semibold shadow-sm transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Buat Surat Audiensi
        </a>
    </div>

    @if(session('success'))
        <div class="bg-[#ECFDF5] border border-[#A7F3D0] text-[#065F46] rounded-2xl px-4 py-3 text-[13px] font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.surat-audiensi.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari nomor surat, perihal, atau instansi tujuan..."
                   class="flex-1 bg-[#F0F7FD] border border-[#E2E8F0] rounded-xl px-4 py-2.5 text-[13px] text-[#0F172A] focus:outline-none focus:border-[#4F4FF0] focus:bg-white">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E6EFF7] hover:bg-[#4F4FF0] text-[#0E0E82] hover:text-white text-[13px] font-semibold transition-all">
                Cari
            </button>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl overflow-hidden shadow-sm">
        @if($audiensis->isEmpty())
            <div class="p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-[#F0F7FD] text-[#4F4FF0] flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-[15px] font-bold text-[#0F172A]">Belum ada Surat Permohonan Audiensi</p>
                <p class="text-[13px] text-[#4B5563] mt-1">Klik tombol "Buat Surat Audiensi" untuk menyusun draf menggunakan AI Composer atau template standar Jatidiri.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F0F7FD] border-b border-[#E2E8F0] text-[12px] font-bold text-[#0E0E82] uppercase tracking-wider">
                            <th class="px-5 py-3.5">Nomor &amp; Tanggal</th>
                            <th class="px-5 py-3.5">Perihal &amp; Tujuan</th>
                            <th class="px-5 py-3.5">Mode</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-[13px]">
                        @foreach($audiensis as $item)
                            <tr class="hover:bg-[#F0F7FD]/60 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <div class="font-bold text-[#0F172A]">{{ $item->nomor_surat }}</div>
                                    <div class="text-[12px] text-[#4B5563] mt-0.5">{{ $item->tempat_tanggal_surat }}</div>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <div class="font-semibold text-[#0E0E82]">{{ $item->perihal }}</div>
                                    <div class="text-[12px] text-[#374151] mt-0.5">Yth. {{ $item->kepada_jabatan }}</div>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $item->layout_mode === 'flexible' ? 'bg-[#E6EFF7] text-[#4F4FF0]' : 'bg-[#F0F7FD] text-[#0E0E82]' }}">
                                        {{ $item->layout_mode === 'flexible' ? 'Restyle Fleksibel' : 'Standard Jatidiri' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-top text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.surat-audiensi.show', $item) }}" class="px-3 py-1.5 rounded-lg bg-[#E6EFF7] text-[#0E0E82] hover:bg-[#4F4FF0] hover:text-white text-[12px] font-semibold transition-all">Detail</a>
                                        <a href="{{ route('admin.surat-audiensi.export', $item) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[12px] font-semibold transition-all">PDF</a>
                                        <a href="{{ route('admin.surat-audiensi.export-word', $item) }}" class="px-3 py-1.5 rounded-lg bg-[#ECFDF5] text-[#059669] border border-[#A7F3D0] hover:bg-[#D1FAE5] text-[12px] font-semibold transition-all">Word</a>
                                        <a href="{{ route('admin.surat-audiensi.edit', $item) }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#E2E8F0] text-[#374151] hover:bg-[#F8FAFC] text-[12px] font-semibold transition-all">Edit</a>
                                        <form method="POST" action="{{ route('admin.surat-audiensi.destroy', $item) }}" onsubmit="return confirm('Hapus surat audiensi ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#FEF2F2] text-[#DC2626] hover:bg-[#FEE2E2] text-[12px] font-semibold transition-all">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($audiensis->hasPages())
                <div class="px-5 py-4 border-t border-[#E2E8F0]">
                    {{ $audiensis->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
