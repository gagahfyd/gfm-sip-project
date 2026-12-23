<?php

namespace App\Http\Controllers\Administrasi;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\ResetPasswordPenggunaRequest;
use App\Http\Requests\Administrasi\StorePenggunaRequest;
use App\Http\Requests\Administrasi\UpdatePenggunaRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));
        $status = $request->query('status', '');

        $pengguna = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, array_column(UserRole::cases(), 'value'), true), function ($query) use ($role) {
                $query->where('role', $role);
            })
            ->when($status === '1' || $status === '0', function ($query) use ($status) {
                $query->where('status', $status === '1');
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('administrasi.pengguna.index', [
            'pengguna' => $pengguna,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        return view('administrasi.pengguna.create', [
            'pengguna' => new User(['status' => true]),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StorePenggunaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pengguna = User::create([
            'nama' => $data['nama'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'status' => (bool) $data['status'],
        ]);

        return redirect()
            ->route('administrasi.pengguna.show', $pengguna)
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function show(User $pengguna): View
    {
        return view('administrasi.pengguna.show', [
            'pengguna' => $pengguna,
        ]);
    }

    public function edit(User $pengguna): View
    {
        return view('administrasi.pengguna.edit', [
            'pengguna' => $pengguna,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $data = $request->validated();
        $isSelf = $request->user()->id_pengguna === $pengguna->id_pengguna;

        if ($isSelf && ($data['role'] !== $pengguna->role->value || (bool) $data['status'] !== (bool) $pengguna->status)) {
            abort(403, 'Anda tidak dapat mengubah role atau status akun Anda sendiri.');
        }

        $pengguna->update([
            'nama' => $data['nama'],
            'username' => $data['username'],
            'role' => $data['role'],
            'status' => (bool) $data['status'],
        ]);

        return redirect()
            ->route('administrasi.pengguna.show', $pengguna)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $pengguna): RedirectResponse
    {
        if ($request->user()->id_pengguna === $pengguna->id_pengguna) {
            abort(403, 'Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        $pengguna->status = ! $pengguna->status;
        $pengguna->save();

        $label = $pengguna->status ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('administrasi.pengguna.show', $pengguna)
            ->with('success', "Akun pengguna berhasil {$label}.");
    }

    public function resetPassword(ResetPasswordPenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $pengguna->password = Hash::make($request->validated('password'));
        $pengguna->save();

        return redirect()
            ->route('administrasi.pengguna.show', $pengguna)
            ->with('success', 'Password pengguna berhasil direset.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($request->user()->id_pengguna === $pengguna->id_pengguna) {
            abort(403, 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($pengguna->hasOperationalRelations()) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki relasi pada transaksi atau dokumen pengadaan.');
        }

        try {
            $pengguna->delete();
        } catch (QueryException) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih direferensikan oleh data lain.');
        }

        return redirect()
            ->route('administrasi.pengguna.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
