@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Buat Invoice Baru</h1>
            <p class="text-[14px] text-[#64748B] mt-1">Pilih jenis &amp; tipe invoice (Hexa, Jatidiri Tipe 1, atau Jatidiri Tipe 2) beserta live preview</p>
        </div>
        @if($usahas->count() > 1)
            <select id="usahaSelect" class="appearance-none bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium focus:outline-none focus:border-[#C7D2FE] focus:ring-2 focus:ring-[#E0E7FF] focus:bg-white transition-all cursor-pointer min-w-[180px]" onchange="changeUsaha()">
                @foreach($usahas as $usahaItem)
                    <option value="{{ $usahaItem->id }}" {{ $currentUsaha && $currentUsaha->id == $usahaItem->id ? 'selected' : '' }}>{{ $usahaItem->nama }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @include('admin.invoices._form', [
        'formAction' => route('admin.invoices.store', ['usaha_id' => $currentUsaha?->id]),
    ])
</div>

<script>
function changeUsaha() {
    const usahaId = document.getElementById('usahaSelect').value;
    window.location.href = '{{ route("admin.invoices.create") }}?usaha_id=' + usahaId;
}
</script>
@endsection
