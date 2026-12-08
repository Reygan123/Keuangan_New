@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <!-- Top Greeting & Usaha Switcher -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Dashboard Sekretaris</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF2FF] text-[#3B41E3] border border-[#C7D2FE]">
                    Dokumen &amp; Surat
                </span>
            </div>
            <p class="text-[13.5px] text-[#64748B] mt-1">
                Selamat datang, <strong class="text-[#0F172A]">{{ $user->name }}</strong>
                @if($currentUsaha)
                    &bull; Unit Usaha: <strong class="text-[#0F172A]">{{ $currentUsaha->nama }}</strong>
                @endif
            </p>
        </div>

        @if($usahas->count() > 1)
        <form method="GET" action="{{ route('admin.sekretaris.dashboard') }}">
            <select name="usaha_id" onchange="this.form.submit()" class="bg-white border border-[#E2E8F0] text-[#0F172A] rounded-xl px-4 py-2 text-[13px] font-semibold focus:outline-none focus:border-[#3B41E3] shadow-xs">
                @foreach($usahas as $u)
                    <option value="{{ $u->id }}" {{ $currentUsaha && $currentUsaha->id === $u->id ? 'selected' : '' }}>{{ $u->nama }}</option>
                @endforeach
            </select>
        </form>
        @endif
    </div>

    @if(!$currentUsaha)
    <div class="p-5 bg-[#FFFBEB] border border-[#FDE68A] text-[#92400E] rounded-[20px] text-[13px] font-medium">
        Akun Anda belum terhubung ke unit usaha mana pun. Hubungi Administrator untuk mengaitkan akses unit usaha.
    </div>
    @else
    <!-- Quick Actions Bar -->
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] p-5 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] mb-3">Buat Cepat</p>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('admin.penawaran.create', ['usaha_id' => $currentUsaha->id]) }}" class="px-4 py-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[12.5px] font-semibold rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Surat Penawaran (AI)
            </a>
            <a href="{{ route('admin.surat-audiensi.create') }}" class="px-4 py-2 bg-[#4F4FF0] hover:bg-[#0E0E82] text-white text-[12.5px] font-semibold rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Surat Audiensi (AI)
            </a>
            <a href="{{ route('admin.invoices.create') }}" class="px-3.5 py-2 bg-[#EFF6FF] hover:bg-[#DBEAFE] text-[#1D4ED8] text-[12.5px] font-semibold rounded-xl border border-[#BFDBFE] transition-colors">
                + Invoice
            </a>
            <a href="{{ route('admin.faktur.create') }}" class="px-3.5 py-2 bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#047857] text-[12.5px] font-semibold rounded-xl border border-[#A7F3D0] transition-colors">
                + Faktur
            </a>
            <a href="{{ route('admin.kuitansi.create') }}" class="px-3.5 py-2 bg-[#FFFBEB] hover:bg-[#FEF3C7] text-[#B45309] text-[12.5px] font-semibold rounded-xl border border-[#FDE68A] transition-colors">
                + Kuitansi
            </a>
            <a href="{{ route('admin.surat-penyerahan.create') }}" class="px-3.5 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[12.5px] font-semibold rounded-xl border border-[#E2E8F0] transition-colors">
                + Surat Penyerahan
            </a>
            <a href="{{ route('admin.surat-pemberitahuan.create') }}" class="px-3.5 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[12.5px] font-semibold rounded-xl border border-[#E2E8F0] transition-colors">
                + Surat Pemberitahuan
            </a>
            <a href="{{ route('admin.surat-pernyataan.create') }}" class="px-3.5 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[12.5px] font-semibold rounded-xl border border-[#E2E8F0] transition-colors">
                + Surat Pernyataan
            </a>
            <a href="{{ route('admin.berita-acara.create') }}" class="px-3.5 py-2 bg-[#F8FAFC] hover:bg-[#EEF2F6] text-[#0F172A] text-[12.5px] font-semibold rounded-xl border border-[#E2E8F0] transition-colors">
                + Berita Acara
            </a>
        </div>
    </div>

    <!-- Stats Section 1: Dokumen -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-[13px] font-bold uppercase tracking-wider text-[#64748B]">Ringkasan Dokumen</h2>
            <a href="{{ route('admin.dokumen.index') }}" class="text-[12px] font-semibold text-[#3B41E3] hover:underline">Lihat Pusat Dokumen &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            @php
                $docCards = [
                    ['label' => 'Surat Penawaran', 'count' => $statsDokumen['penawarans'], 'route' => route('admin.penawaran.index', ['usaha_id' => $currentUsaha->id]), 'accent' => 'text-[#3B41E3]'],
                    ['label' => 'Invoice', 'count' => $statsDokumen['invoices'], 'route' => route('admin.invoices.index'), 'accent' => 'text-[#2563EB]'],
                    ['label' => 'Faktur', 'count' => $statsDokumen['fakturs'], 'route' => route('admin.faktur.index'), 'accent' => 'text-[#059669]'],
                    ['label' => 'Kuitansi', 'count' => $statsDokumen['kuitansis'], 'route' => route('admin.kuitansi.index'), 'accent' => 'text-[#D97706]'],
                    ['label' => 'Receipt', 'count' => $statsDokumen['receipts'], 'route' => route('admin.receipts.index'), 'accent' => 'text-[#0F172A]'],
                    ['label' => 'Nota', 'count' => $statsDokumen['notas'], 'route' => route('admin.nota.index'), 'accent' => 'text-[#0F172A]'],
                ];
            @endphp
            @foreach($docCards as $card)
                <a href="{{ $card['route'] }}" class="bg-white rounded-[18px] border border-[#EEF2F6] p-4 hover:border-[#C7D2FE] hover:shadow-sm transition-all block">
                    <div class="text-[11.5px] font-semibold text-[#64748B]">{{ $card['label'] }}</div>
                    <div class="text-[24px] font-bold mt-1 {{ $card['accent'] }}">{{ $card['count'] }}</div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Stats Section 2: Surat & Arsip -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-[13px] font-bold uppercase tracking-wider text-[#64748B]">Ringkasan Surat &amp; Arsip</h2>
            <a href="{{ route('admin.surat.index') }}" class="text-[12px] font-semibold text-[#3B41E3] hover:underline">Buka Arsip Surat &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            @php
                $suratCards = [
                    ['label' => 'Surat Audiensi', 'count' => $statsSurat['audiensi'], 'route' => route('admin.surat-audiensi.index')],
                    ['label' => 'Surat Penyerahan', 'count' => $statsSurat['penyerahan'], 'route' => route('admin.surat-penyerahan.index')],
                    ['label' => 'Surat Pemberitahuan', 'count' => $statsSurat['pemberitahuan'], 'route' => route('admin.surat-pemberitahuan.index')],
                    ['label' => 'Surat Pernyataan', 'count' => $statsSurat['pernyataan'], 'route' => route('admin.surat-pernyataan.index')],
                    ['label' => 'Berita Acara', 'count' => $statsSurat['berita_acara'], 'route' => route('admin.berita-acara.index')],
                    ['label' => 'Arsip Surat Keluar', 'count' => $statsSurat['arsip_surat'], 'route' => route('admin.surat.index')],
                ];
            @endphp
            @foreach($suratCards as $card)
                <a href="{{ $card['route'] }}" class="bg-white rounded-[18px] border border-[#EEF2F6] p-4 hover:border-[#C7D2FE] hover:shadow-sm transition-all block">
                    <div class="text-[11.5px] font-semibold text-[#64748B]">{{ $card['label'] }}</div>
                    <div class="text-[24px] font-bold text-[#0F172A] mt-1">{{ $card['count'] }}</div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Recent Activity Grids -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Dokumen Terbaru -->
        <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#EEF2F6] flex items-center justify-between">
                <h3 class="text-[14px] font-bold text-[#0F172A]">Dokumen Terbaru</h3>
                <span class="text-[11px] text-[#64748B]">6 terakhir</span>
            </div>
            @if($recentDokumens->count() > 0)
                <div class="divide-y divide-[#EEF2F6]">
                    @foreach($recentDokumens as $doc)
                        <a href="{{ $doc['url'] }}" class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#F8FAFC] transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $doc['badge'] }}">{{ $doc['jenis'] }}</span>
                                    <span class="text-[12.5px] font-bold text-[#0F172A] truncate">{{ $doc['nomor'] }}</span>
                                </div>
                                <div class="text-[11.5px] text-[#64748B] truncate mt-0.5">{{ $doc['keterangan'] }}</div>
                            </div>
                            <span class="text-[11px] font-semibold text-[#3B41E3] whitespace-nowrap">Buka &rarr;</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-[13px] text-[#64748B]">Belum ada dokumen pada unit usaha ini.</div>
            @endif
        </div>

        <!-- Surat Terbaru -->
        <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#EEF2F6] flex items-center justify-between">
                <h3 class="text-[14px] font-bold text-[#0F172A]">Surat Terbaru</h3>
                <span class="text-[11px] text-[#64748B]">6 terakhir</span>
            </div>
            @if($recentSurats->count() > 0)
                <div class="divide-y divide-[#EEF2F6]">
                    @foreach($recentSurats as $srt)
                        <a href="{{ $srt['url'] }}" class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#F8FAFC] transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $srt['jenis'] }}</span>
                                    <span class="text-[12.5px] font-bold text-[#0F172A] truncate">{{ $srt['nomor'] }}</span>
                                </div>
                                <div class="text-[11.5px] text-[#64748B] truncate mt-0.5">{{ $srt['keterangan'] }}</div>
                            </div>
                            <span class="text-[11px] font-semibold text-[#3B41E3] whitespace-nowrap">Buka &rarr;</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-[13px] text-[#64748B]">Belum ada surat resmi pada unit usaha ini.</div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
