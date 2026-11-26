@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Surat Penawaran Harga (AI)</h1>
            <p class="text-[14px] text-[#64748B] mt-1">Susun surat penawaran dengan bantuan Gemini AI, edit manual, export PDF, atau download Word (.docx)</p>
        </div>
        <a href="{{ route('admin.penawaran.create', ['usaha_id' => $currentUsaha?->id]) }}" class="w-full md:w-auto bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors duration-200 shadow-sm flex items-center justify-center gap-2 text-[13px]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
            <span>Buat Surat Penawaran (AI)</span>
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 bg-[#ECFDF5] border border-[#10B981]/20 text-[#10B981] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.penawaran.index') }}" class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <div class="flex flex-col sm:flex-row gap-3">
            @if($usahas->count() > 1)
            <select name="usaha_id" onchange="this.form.submit()" class="appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer min-w-[180px]">
                @foreach($usahas as $usahaItem)
                    <option value="{{ $usahaItem->id }}" {{ $currentUsaha && $currentUsaha->id == $usahaItem->id ? 'selected' : '' }}>{{ $usahaItem->nama }}</option>
                @endforeach
            </select>
            @elseif($currentUsaha)
                <input type="hidden" name="usaha_id" value="{{ $currentUsaha->id }}">
            @endif

            <div class="flex-1 relative">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-[#64748B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor surat, perihal, atau penerima..." class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl pl-11 pr-4 py-2.5 placeholder-[#94A3B8] text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all">
            </div>

            <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white rounded-xl text-[13px] font-semibold transition-colors">
                Cari
            </button>

            <a href="{{ route('admin.penawaran.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] rounded-xl text-[13px] font-semibold transition-colors duration-200 border border-[#EEF2F6] flex items-center justify-center whitespace-nowrap">
                Reset
            </a>
        </div>
    </form>

    @if($penawarans->count() > 0)
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#EEF2F6]">
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Nomor &amp; Tanggal</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Kepada Yth &amp; Perihal</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-right">Nilai Penawaran</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F6]">
                    @foreach($penawarans as $sp)
                    <tr class="hover:bg-[#F8FAFC] transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="text-[13px] font-bold text-[#0F172A]">{{ $sp->nomor_surat }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ ($sp->tipe_surat ?? 'hexa') === 'jatidiri' ? 'bg-[#E0E4FF] text-[#3D3BF3]' : 'bg-[#EEF2FF] text-[#0052CC]' }}">
                                    {{ ($sp->tipe_surat ?? 'hexa') === 'jatidiri' ? 'JATIDIRI' : 'HEXAGON' }}
                                </span>
                            </div>
                            <div class="text-[11px] text-[#64748B] mt-0.5">{{ $sp->tempat_tanggal_surat }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-[13px] font-semibold text-[#0F172A]">{{ $sp->kepada_nama }}</div>
                            <div class="text-[12px] text-[#64748B] truncate max-w-[320px]">{{ $sp->perihal }}</div>
                        </td>
                        <td class="px-6 py-4 text-[13px] font-bold text-[#0052CC] text-right whitespace-nowrap">
                            Rp {{ number_format($sp->total_penawaran, 0, ',', '.') }}
                            <div class="text-[11px] font-normal text-[#64748B]">{{ $sp->items->count() }} item</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <a href="{{ route('admin.penawaran.show', $sp->id) }}" class="px-3 py-1.5 bg-[#EFF6FF] hover:bg-[#DBEAFE] text-[#2563EB] font-semibold rounded-lg transition-colors text-[12px] border border-[#BFDBFE]">
                                    Preview
                                </a>
                                <a href="{{ route('admin.penawaran.export', $sp->id) }}" target="_blank" class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] font-semibold rounded-lg transition-colors text-[12px] border border-[#C7D2FE]">
                                    PDF
                                </a>
                                <a href="{{ route('admin.penawaran.export-word', $sp->id) }}" class="px-3 py-1.5 bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#059669] font-semibold rounded-lg transition-colors text-[12px] border border-[#A7F3D0]">
                                    Word
                                </a>
                                <a href="{{ route('admin.penawaran.edit', $sp->id) }}" class="px-3 py-1.5 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] font-semibold rounded-lg transition-colors text-[12px] border border-[#E2E8F0]">
                                    Edit
                                </a>
                                <form action="{{ route('admin.penawaran.destroy', $sp->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus surat penawaran {{ $sp->nomor_surat }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#E11D48] font-semibold rounded-lg transition-colors text-[12px] border border-[#FECDD3]">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if(method_exists($penawarans, 'links') && $penawarans->hasPages())
        <div class="px-6 py-4 border-t border-[#EEF2F6]">
            {{ $penawarans->links() }}
        </div>
        @endif
    </div>
    @else
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-12 text-center shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-[#EEF2FF] text-[#3B41E3] flex items-center justify-center mb-4">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </div>
        <h3 class="text-[16px] font-bold text-[#0F172A]">Belum ada Surat Penawaran Harga</h3>
        <p class="text-[13px] text-[#64748B] mt-1 mb-5">Jelaskan tujuan &amp; kebutuhan klien, biarkan AI menyusun surat penawaran sesuai format resmi Hexagon.</p>
        <a href="{{ route('admin.penawaran.create', ['usaha_id' => $currentUsaha?->id]) }}" class="inline-flex items-center gap-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors text-[13px]">
            <span>Buat Surat Penawaran Pertama</span>
        </a>
    </div>
    @endif
</div>
@endsection
