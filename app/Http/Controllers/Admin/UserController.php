<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('usahas')->orderBy('name');

        if ($request->filled('search')) {
            $s = $request->get('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->get('role'));
        }

        $users = $query->paginate(15)->withQueryString();
        $usahas = Usaha::orderBy('nama')->get();
        $roles = User::ROLE_LABELS;

        return view('admin.users.index', compact('users', 'usahas', 'roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|max:100',
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SEKRETARIS, User::ROLE_USER])],
            'usaha_ids' => 'nullable|array',
            'usaha_ids.*' => 'exists:usahas,id',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            $this->syncUserUsahas($user, $validated['usaha_ids'] ?? [], $validated['role']);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6|max:100',
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SEKRETARIS, User::ROLE_USER])],
            'usaha_ids' => 'nullable|array',
            'usaha_ids.*' => 'exists:usahas,id',
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== User::ROLE_ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri yang sedang aktif.');
        }

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];
            if (!empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }
            $user->update($payload);

            $this->syncUserUsahas($user, $validated['usaha_ids'] ?? [], $validated['role']);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        DB::transaction(function () use ($user) {
            $user->usahas()->detach();
            $user->delete();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    private function syncUserUsahas(User $user, array $usahaIds, string $role): void
    {
        $pivotRole = $role === User::ROLE_ADMIN ? 'admin' : 'member';
        $syncData = [];
        foreach ($usahaIds as $uid) {
            $syncData[(int) $uid] = ['role' => $pivotRole];
        }
        $user->usahas()->sync($syncData);
    }
}
