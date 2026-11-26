@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Daftar Invoice</h1>
            <p class="text-[14px] text-[#64748B] mt-1">Kelola data tagihan dan invoice (Hexa &amp; Jatidiri)</p>
        </div>
        <a href="{{ route('admin.invoices.create', ['usaha_id' => $currentUsaha?->id]) }}" class="w-full md:w-auto bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors duration-200 shadow-sm flex items-center justify-center gap-2 text-[13px]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Invoice</span>
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 bg-[#ECFDF5] border border-[#10B981]/20 text-[#10B981] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] flex items-start gap-3 text-[13px] font-medium">
        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.invoices.index') }}" class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <div class="flex flex-col sm:flex-row gap-3">
            @if($usahas->count() > 1)
            <select name="usaha_id" id="usahaFilter" onchange="this.form.submit()" class="appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer min-w-[180px]">
                @foreach($usahas as $usahaItem)
                    <option value="{{ $usahaItem->id }}" {{ $currentUsaha && $currentUsaha->id == $usahaItem->id ? 'selected' : '' }}>{{ $usahaItem->nama }}</option>
                @endforeach
            </select>
            @elseif($currentUsaha)
                <input type="hidden" name="usaha_id" value="{{ $currentUsaha->id }}">
            @endif

            <select name="tipe" onchange="this.form.submit()" class="appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer min-w-[160px]">
                <option value="">Semua Tipe</option>
                <option value="hexa" {{ request('tipe') === 'hexa' ? 'selected' : '' }}>Invoice Hexa</option>
                <option value="jatidiri_1" {{ request('tipe') === 'jatidiri_1' ? 'selected' : '' }}>Jatidiri - Tipe 1</option>
                <option value="jatidiri_2" {{ request('tipe') === 'jatidiri_2' ? 'selected' : '' }}>Jatidiri - Tipe 2</option>
            </select>

            <select name="status" onchange="this.form.submit()" class="appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer min-w-[140px]">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
            </select>

            <div class="flex-1 relative">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-[#64748B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor invoice atau klien..." class="w-full bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl pl-11 pr-4 py-2.5 placeholder-[#94A3B8] text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all">
            </div>

            <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white rounded-xl text-[13px] font-semibold transition-colors">
                Cari
            </button>

            <a href="{{ route('admin.invoices.index', ['usaha_id' => $currentUsaha?->id]) }}" class="px-5 py-2.5 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] rounded-xl text-[13px] font-semibold transition-colors border border-[#EEF2F6] flex items-center justify-center whitespace-nowrap">
                Reset
            </a>
        </div>
    </form>

    @if($invoices->count() > 0)
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#EEF2F6]">
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">No</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Nomor Invoice</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Pelanggan/Supplier</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-right">Total</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F6]">
                    @foreach($invoices as $key => $invoice)
                    <tr class="invoice-row hover:bg-[#F8FAFC] transition-colors">
                        <td class="px-6 py-4 text-[13px] text-[#64748B]">{{ $invoices->firstItem() + $key }}</td>
                        <td class="px-6 py-4 text-[13px] font-bold text-[#0F172A]">{{ $invoice->nomor_invoice }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                                {{ $invoice->tipe_label }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-[13px] text-[#0F172A]">
                            @if($invoice->transaksi)
                                @if($invoice->transaksi->pelanggan)
                                    <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded bg-[#EFF6FF] text-[#3B82F6] uppercase tracking-wide mr-2">Pelanggan</span>
                                @elseif($invoice->transaksi->supplier)
                                    <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded bg-[#FFFBEB] text-[#D97706] uppercase tracking-wide mr-2">Supplier</span>
                                @endif
                            @else
                                <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded bg-[#F1F5F9] text-[#475569] uppercase tracking-wide mr-2">Client</span>
                            @endif
                            {{ $invoice->client_display_name }}
                        </td>
                        <td class="px-6 py-4 text-[13px] font-bold text-[#0F172A] text-right">
                            Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4">
                            @switch($invoice->status_invoice)
                                @case('unpaid')
                                    <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg uppercase tracking-wide bg-[#FFF7ED] text-[#EA580C]">Unpaid</span>
                                    @break
                                @case('pending')
                                    <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg uppercase tracking-wide bg-[#FFFBEB] text-[#D97706]">Pending</span>
                                    @break
                                @case('paid')
                                    <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg uppercase tracking-wide bg-[#ECFDF5] text-[#10B981]">Paid</span>
                                    @break
                                @case('cancelled')
                                    <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg uppercase tracking-wide bg-[#FEF2F2] text-[#E11D48]">Cancelled</span>
                                    @break
                                @case('overdue')
                                    <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-lg uppercase tracking-wide bg-[#F1F5F9] text-[#475569]">Overdue</span>
                                    @break
                            @endswitch
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('admin.invoices.show', $invoice->id) }}" class="px-3 py-1.5 bg-[#EFF6FF] hover:bg-[#DBEAFE] text-[#2563EB] font-semibold rounded-lg transition-colors text-[12px] border border-[#BFDBFE]">
                                    Detail
                                </a>
                                <a href="{{ route('admin.invoices.export', $invoice->id) }}" target="_blank" class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] font-semibold rounded-lg transition-colors text-[12px] border border-[#C7D2FE]">
                                    PDF
                                </a>
                                <a href="{{ route('admin.invoices.edit', $invoice->id) }}" class="px-3 py-1.5 bg-[#FFFBEB] hover:bg-[#FEF3C7] text-[#D97706] font-semibold rounded-lg transition-colors text-[12px] border border-[#FDE68A]">
                                    Edit
                                </a>
                                <form action="{{ route('admin.invoices.destroy', $invoice->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus invoice ini?')">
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

        @if($invoices->hasPages())
        <div class="px-6 py-4 border-t border-[#EEF2F6] bg-[#F8FAFC]">
            {{ $invoices->links() }}
        </div>
        @endif
    </div>
    @else
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-12 text-center shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <svg class="w-16 h-16 text-[#94A3B8] mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <p class="text-[15px] text-[#0F172A] font-bold mb-2">Tidak ada invoice</p>
        <p class="text-[13px] text-[#64748B] mb-6">Mulai dengan membuat invoice baru.</p>
        <a href="{{ route('admin.invoices.create', ['usaha_id' => $currentUsaha?->id]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold rounded-xl transition-colors duration-200 text-[13px]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Invoice
        </a>
    </div>
    @endif
</div>
@endsection
