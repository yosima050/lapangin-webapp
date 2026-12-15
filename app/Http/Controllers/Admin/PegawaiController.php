<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    /**
     * Tampilan Kelola Akun Pegawai & Kasir
     */
    public function index(Request $request): View
    {
        // 1. Ambil daftar pegawai dan kasir POS riil dari database
        $pegawais = Pelanggan::whereIn('role', ['admin', 'kasir'])
            ->orderBy('role')
            ->orderBy('nama')
            ->get();

        $totalKasir = Pelanggan::where('role', 'kasir')->where('is_active', true)->count();
        $totalAdmin = Pelanggan::where('role', 'admin')->count();

        return view('Admin.pegawai.index', compact(
            'pegawais',
            'totalKasir',
            'totalAdmin'
        ));
    }

    /**
     * Simpan Akun Kasir POS Baru ke Database
     */

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:pelanggans,email',
            'password' => 'required|string|min:8',
            'role' => ['nullable', 'in:kasir,admin'],
            'no_hp' => 'nullable|string|max:20',
        ]);

        $pegawai = new Pelanggan();
        $pegawai->nama = $validated['nama'];
        $pegawai->email = $validated['email'];
        $pegawai->password_hash = Hash::make($validated['password']);
        $pegawai->role = $validated['role'] ?? 'kasir';

        if (array_key_exists('no_hp', $validated)) {
            $pegawai->no_hp = $validated['no_hp'] ?: null;
        }

        $pegawai->save();

        $roleLabel = $pegawai->role === 'admin' ? 'admin' : 'kasir';

        return redirect()
            ->route('admin.pegawai.index')
            ->with(
                'success',
                "Akun {$roleLabel} {$pegawai->nama} berhasil dibuat."
            );
    }


    /**
     * Mengubah status aktif akun kasir.
     */
    public function toggleStatus(string $id): RedirectResponse
    {
        $pegawai = Pelanggan::where('id', $id)
            ->where('role', 'kasir')
            ->firstOrFail();

        $pegawai->is_active = ! $pegawai->is_active;

        if (! $pegawai->is_active) {
            $pegawai->setRememberToken(null);
        }

        $pegawai->save();

        if (! $pegawai->is_active && config('session.driver') === 'database') {
            $sessionTable = config('session.table', 'sessions');
            if (Schema::hasTable($sessionTable)) {
                DB::table($sessionTable)
                    ->where('user_id', $pegawai->id)
                    ->delete();
            }
        }

        $status = $pegawai->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.pegawai.index')
            ->with('success', "Akun kasir {$pegawai->nama} berhasil {$status}.");
    }


    /**
     * Mengubah role akun pegawai.
     */
    public function updateRole(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,kasir'],
        ]);

        $pegawai = Pelanggan::whereIn('role', ['admin', 'kasir'])
            ->findOrFail($id);

        // Jangan izinkan admin mengubah role akunnya sendiri.
        if ((string) Auth::id() === (string) $pegawai->id) {
            return redirect()->route('admin.pegawai.index')
                ->with('error', 'Role akun yang sedang digunakan tidak dapat diubah.');
        }

        // Jangan sampai sistem kehilangan seluruh akun admin.
        if (
            $pegawai->role === 'admin'
            && $validated['role'] === 'kasir'
            && Pelanggan::where('role', 'admin')->count() <= 1
        ) {
            return redirect()->route('admin.pegawai.index')
                ->with('error', 'Role admin terakhir tidak dapat diubah.');
        }

        $pegawai->role = $validated['role'];
        $pegawai->save();

        return redirect()->route('admin.pegawai.index')
            ->with('success', 'Role pegawai berhasil diperbarui.');
    }
}
