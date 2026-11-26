@extends('layouts.admin.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-[24px] font-bold text-[#0F172A] leading-tight">Manajemen Pengguna &amp; Role</h1>
            <p class="text-[14px] text-[#64748B] mt-1">Kelola akun Admin maupun Sekretaris serta unit usaha yang boleh diakses</p>
        </div>
        <button type="button" onclick="openUserModal()" class="w-full md:w-auto bg-[#3B41E3] hover:bg-[#343AC7] text-white font-semibold px-4 py-2.5 rounded-xl transition-colors duration-200 shadow-sm flex items-center justify-center gap-2 text-[13px]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Tambah Pengguna</span>
        </button>
    </div>

    @if(session('success'))
    <div class="p-4 bg-[#ECFDF5] border border-[#10B981]/20 text-[#10B981] rounded-[16px] text-[13px] font-medium">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] text-[13px] font-medium">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 bg-[#FEF2F2] border border-[#F43F5E]/20 text-[#F43F5E] rounded-[16px] text-[13px] space-y-1">
        <p class="font-bold">Periksa kembali input berikut:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Filter -->
    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white rounded-[20px] border border-[#EEF2F6] p-4 shadow-[0_4px_16px_rgba(15,23,42,0.02)]">
        <div class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..." class="flex-1 bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] focus:outline-none focus:border-[#C7D2FE] focus:bg-white">
            <select name="role" class="bg-[#F8FAFC] border border-[#EEF2F6] text-[#0F172A] rounded-xl px-4 py-2.5 text-[13px] font-medium">
                <option value="">Semua Role</option>
                @foreach($roles as $rKey => $rLabel)
                    <option value="{{ $rKey }}" {{ request('role') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-5 py-2.5 bg-[#3B41E3] hover:bg-[#343AC7] text-white rounded-xl text-[13px] font-semibold">Filter</button>
            <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] rounded-xl text-[13px] font-semibold text-center">Reset</a>
        </div>
    </form>

    <!-- Table -->
    <div class="bg-white rounded-[20px] border border-[#EEF2F6] shadow-[0_4px_16px_rgba(15,23,42,0.02)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#EEF2F6]">
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Pengguna</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Role</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider">Akses Unit Usaha</th>
                        <th class="px-6 py-4 text-[12px] font-bold text-[#64748B] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F6]">
                    @foreach($users as $u)
                        @php
                            $roleColors = [
                                'admin' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'sekretaris' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'user' => 'bg-slate-100 text-slate-600 border-slate-200',
                            ];
                            $uPayload = [
                                'id' => $u->id,
                                'name' => $u->name,
                                'email' => $u->email,
                                'role' => $u->role,
                                'usaha_ids' => $u->usahas->pluck('id')->values()->toArray(),
                            ];
                        @endphp
                        <tr class="hover:bg-[#F8FAFC] transition-colors">
                            <td class="px-6 py-4">
                                <div class="text-[13.5px] font-bold text-[#0F172A]">
                                    {{ $u->name }}
                                    @if($u->id === Auth::id())
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 ml-1">Anda</span>
                                    @endif
                                </div>
                                <div class="text-[12px] text-[#64748B]">{{ $u->email }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $roleColors[$u->role] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ strtoupper($u->role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($u->usahas as $usahaItem)
                                        <span class="px-2 py-0.5 text-[11px] font-medium rounded-lg bg-[#F1F5F9] text-[#334155]">{{ $usahaItem->nama }}</span>
                                    @empty
                                        <span class="text-[11.5px] text-[#94A3B8] italic">Belum ada usaha terhubung</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" onclick='openUserModal(@json($uPayload))' class="px-3 py-1.5 bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#3B41E3] font-semibold rounded-lg text-[12px] border border-[#C7D2FE]">
                                        Edit
                                    </button>
                                    @if($u->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $u->name }}?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#E11D48] font-semibold rounded-lg text-[12px] border border-[#FECDD3]">
                                            Hapus
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-[#EEF2F6]">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal Tambah / Edit User -->
<div id="userModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
    <div class="bg-white rounded-[24px] border border-[#EEF2F6] w-full max-w-lg shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EEF2F6] flex items-center justify-between">
            <h3 id="userModalTitle" class="text-[16px] font-bold text-[#0F172A]">Tambah Pengguna</h3>
            <button type="button" onclick="closeUserModal()" class="text-[#64748B] hover:text-[#0F172A] text-[18px] font-bold">&times;</button>
        </div>

        <form id="userForm" method="POST" action="{{ route('admin.users.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="userFormMethod" value="POST">

            <div>
                <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Nama Lengkap <span class="text-[#E11D48]">*</span></label>
                <input type="text" name="name" id="u_name" class="w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl px-3.5 py-2 text-[13px]" required>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Email <span class="text-[#E11D48]">*</span></label>
                <input type="email" name="email" id="u_email" class="w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl px-3.5 py-2 text-[13px]" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-semibold text-[#0F172A] mb-1">Role <span class="text-[#E11D48]">*</span></label>
                    <select name="role" id="u_role" class="w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl px-3.5 py-2 text-[13px] font-medium" required>
                        @foreach($roles as $rKey => $rLabel)
                            <option value="{{ $rKey }}">{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label id="u_pwd_label" class="block text-[12px] font-semibold text-[#0F172A] mb-1">Password <span class="text-[#E11D48]">*</span></label>
                    <input type="password" name="password" id="u_password" minlength="6" class="w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl px-3.5 py-2 text-[13px]" placeholder="Minimal 6 karakter">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-semibold text-[#0F172A] mb-2">Akses Unit Usaha</label>
                <div class="max-h-40 overflow-y-auto space-y-2 p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                    @foreach($usahas as $usahaItem)
                        <label class="flex items-center gap-2.5 cursor-pointer text-[12.5px] text-[#0F172A]">
                            <input type="checkbox" name="usaha_ids[]" value="{{ $usahaItem->id }}" class="u-usaha-chk w-4 h-4 rounded border-[#CBD5E1] text-[#3B41E3]">
                            <span>{{ $usahaItem->nama }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-[11px] text-[#64748B] mt-1">Sekretaris hanya akan melihat dokumen &amp; surat milik usaha yang dicentang.</p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeUserModal()" class="px-4 py-2 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] text-[13px] font-semibold rounded-xl">Batal</button>
                <button type="submit" class="px-5 py-2 bg-[#3B41E3] hover:bg-[#343AC7] text-white text-[13px] font-semibold rounded-xl shadow-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
const STORE_URL = @json(route('admin.users.store'));
const UPDATE_URL_BASE = @json(url('admin/users'));

function openUserModal(userData = null) {
    const modal = document.getElementById('userModal');
    const title = document.getElementById('userModalTitle');
    const form = document.getElementById('userForm');
    const method = document.getElementById('userFormMethod');
    const pwd = document.getElementById('u_password');
    const pwdLbl = document.getElementById('u_pwd_label');

    document.querySelectorAll('.u-usaha-chk').forEach(chk => chk.checked = false);

    if (userData) {
        title.textContent = 'Edit Pengguna: ' + userData.name;
        form.action = `${UPDATE_URL_BASE}/${userData.id}`;
        method.value = 'PUT';
        document.getElementById('u_name').value = userData.name || '';
        document.getElementById('u_email').value = userData.email || '';
        document.getElementById('u_role').value = userData.role || 'sekretaris';
        pwd.value = '';
        pwd.required = false;
        pwd.placeholder = 'Kosongkan jika tidak diganti';
        pwdLbl.innerHTML = 'Password Baru <span class="text-[#64748B] font-normal">(opsional)</span>';

        const ids = (userData.usaha_ids || []).map(Number);
        document.querySelectorAll('.u-usaha-chk').forEach(chk => {
            if (ids.includes(Number(chk.value))) chk.checked = true;
        });
    } else {
        title.textContent = 'Tambah Pengguna Baru';
        form.action = STORE_URL;
        method.value = 'POST';
        document.getElementById('u_name').value = '';
        document.getElementById('u_email').value = '';
        document.getElementById('u_role').value = 'sekretaris';
        pwd.value = '';
        pwd.required = true;
        pwd.placeholder = 'Minimal 6 karakter';
        pwdLbl.innerHTML = 'Password <span class="text-[#E11D48]">*</span>';
    }

    modal.classList.remove('hidden');
}

function closeUserModal() {
    document.getElementById('userModal').classList.add('hidden');
}
</script>
@endsection
