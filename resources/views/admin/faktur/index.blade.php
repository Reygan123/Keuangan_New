@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Daftar Faktur</h1>
            <p class="text-[14px] text-[#64748B] mt-1">Kelola data faktur (Hexagon) beserta rincian barang &amp; PPN</p>
        </div>
        <a href="{{ route('admin.faktur.create', ['usaha_id' => $currentUsaha?->id]) }}" class="w-full md:w-auto bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors duration-200 shadow-sm flex items-center justify-center gap-2 text-[13px]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Buat Faktur Baru</span>
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 bg-[#ECFDF5] border border-[#10B981]/20 text-[#10B981] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.faktur.index') }}" class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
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
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor faktur, penerima, atau lokasi..." class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl pl-11 pr-4 py-2.5 placeholder-[#94A3B8] text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all">
            </div>

            <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white rounded-xl text-[13px] font-semibold transition-colors">
                Cari
            </button>

            <a href="{{ route('admin.faktur.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] rounded-xl text-[13px] font-semibold transition-colors duration-200 border border-[#EEF2F6] flex items-center justify-center whitespace-nowrap">
                Reset
            </a>
        </div>
    </form>

    @if($fakturs->count() > 0)
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#EEF2F6]">
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Nomor Faktur</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Kepada Yth</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-right">Sub Total</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-right">Total + PPN</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F6]">
                    @foreach($fakturs as $faktur)
                    <tr class="hover:bg-[#F8FAFC] transition-colors">
                        <td class="px-6 py-4 text-[13px] font-bold text-[#0F172A]">
                            {{ $faktur->nomor_faktur }}
                            <div class="text-[11px] font-normal text-[#64748B] mt-0.5">{{ $faktur->items->count() }} item</div>
                        </td>
                        <td class="px-6 py-4 text-[13px] text-[#64748B]">
                            {{ $faktur->tanggal_faktur ? \Carbon\Carbon::parse($faktur->tanggal_faktur)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="px-6 py-4 text-[13px] text-[#0F172A]">
                            <div class="font-semibold">{{ $faktur->kepada_nama }}</div>
                            @if($faktur->kepada_lokasi)
                                <div class="text-[11px] text-[#64748B]">di {{ $faktur->kepada_lokasi }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-[13px] text-[#475569] text-right whitespace-nowrap">
                            Rp {{ number_format($faktur->sub_total, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-[13px] font-bold text-[#0F172A] text-right whitespace-nowrap">
                            Rp {{ number_format($faktur->grand_total, 0, ',', '.') }}
                            <div class="text-[11px] font-normal text-[#64748B]">
                                PPN: Rp {{ number_format($faktur->total_ppn, 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('admin.faktur.show', $faktur->id) }}" class="px-3 py-1.5 bg-[#EFF6FF] hover:bg-[#DBEAFE] text-[#2563EB] font-semibold rounded-lg transition-colors text-[12px] border border-[#BFDBFE]">
                                    Detail
                                </a>
                                <a href="{{ route('admin.faktur.export', $faktur->id) }}" target="_blank" class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] font-semibold rounded-lg transition-colors text-[12px] border border-[#C7D2FE]">
                                    PDF
                                </a>
                                <a href="{{ route('admin.faktur.edit', $faktur->id) }}" class="px-3 py-1.5 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] font-semibold rounded-lg transition-colors text-[12px] border border-[#E2E8F0]">
                                    Edit
                                </a>
                                <form action="{{ route('admin.faktur.destroy', $faktur->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus faktur {{ $faktur->nomor_faktur }}?')" class="inline">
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

        @if(method_exists($fakturs, 'links') && $fakturs->hasPages())
        <div class="px-6 py-4 border-t border-[#EEF2F6]">
            {{ $fakturs->links() }}
        </div>
        @endif
    </div>
    @else
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-12 text-center shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-[#EEF2FF] text-[#3B41E3] flex items-center justify-center mb-4">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <h3 class="text-[16px] font-bold text-[#0F172A]">Belum ada data faktur</h3>
        <p class="text-[13px] text-[#64748B] mt-1 mb-5">Buat faktur baru untuk mulai mengelola dan mencetak dokumen faktur.</p>
        <a href="{{ route('admin.faktur.create', ['usaha_id' => $currentUsaha?->id]) }}" class="inline-flex items-center gap-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors text-[13px]">
            <span>Buat Faktur Pertama</span>
        </a>
    </div>
    @endif
</div>
@endsection
