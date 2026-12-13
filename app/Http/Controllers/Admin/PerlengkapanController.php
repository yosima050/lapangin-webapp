<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Perlengkapan;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class PerlengkapanController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}
    public function index()
    {
        $perlengkapans = Perlengkapan::with('lapangans')->orderBy('nama')->paginate(10);

        return view('Admin.perlengkapan.index', compact('perlengkapans'));
    }

    public function create()
    {
        $lapangans = Lapangan::orderBy('nama')->get();

        return view('Admin.perlengkapan.create', compact('lapangans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|integer|min:1|max:9999999999',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active' => 'nullable|boolean',
            'lapangan_ids' => 'nullable|array',
            'lapangan_ids.*' => 'uuid|exists:lapangans,id',
        ], [
            'nama.required' => 'Nama perlengkapan wajib diisi.',
            'nama.max' => 'Nama perlengkapan maksimal 100 karakter.',
            'harga.required' => 'Harga sewa perlengkapan wajib diisi.',
            'harga.integer' => 'Harga sewa harus berupa bilangan bulat tanpa desimal.',
            'harga.min' => 'Harga sewa harus lebih dari Rp 0.',
            'harga.max' => 'Harga sewa melebihi batas maksimum.',
        ]);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->imageUploadService->storeAsWebp(
                $request->file('gambar'),
                'perlengkapan',
                maxWidth: 800,
                quality: 82
            );
        }

        $validated['is_active'] = $request->boolean('is_active');

        $perlengkapan = Perlengkapan::create($validated);

        if ($request->has('lapangan_ids')) {
            $perlengkapan->lapangans()->sync($request->input('lapangan_ids', []));
        }

        return redirect()
            ->route('admin.perlengkapan.index')
            ->with('success', 'Perlengkapan berhasil ditambahkan.');
    }

    public function edit(Perlengkapan $perlengkapan)
    {
        $perlengkapan->load('lapangans');
        $lapangans = Lapangan::orderBy('nama')->get();

        return view('Admin.perlengkapan.edit', compact('perlengkapan', 'lapangans'));
    }

    public function update(Request $request, Perlengkapan $perlengkapan)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|integer|min:1|max:9999999999',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active' => 'nullable|boolean',
            'lapangan_ids' => 'nullable|array',
            'lapangan_ids.*' => 'uuid|exists:lapangans,id',
        ], [
            'nama.required' => 'Nama perlengkapan wajib diisi.',
            'nama.max' => 'Nama perlengkapan maksimal 100 karakter.',
            'harga.required' => 'Harga sewa perlengkapan wajib diisi.',
            'harga.integer' => 'Harga sewa harus berupa bilangan bulat tanpa desimal.',
            'harga.min' => 'Harga sewa harus lebih dari Rp 0.',
            'harga.max' => 'Harga sewa melebihi batas maksimum.',
        ]);

        if ($request->hasFile('gambar')) {
            $this->imageUploadService->delete($perlengkapan->gambar);

            $validated['gambar'] = $this->imageUploadService->storeAsWebp(
                $request->file('gambar'),
                'perlengkapan',
                maxWidth: 800,
                quality: 82
            );
        }

        $validated['is_active'] = $request->boolean('is_active');

        $perlengkapan->update($validated);

        // Sinkronisasi pilihan lapangan
        $perlengkapan->lapangans()->sync($request->input('lapangan_ids', []));

        return redirect()
            ->route('admin.perlengkapan.index')
            ->with('success', 'Perlengkapan berhasil diperbarui.');
    }

    public function destroy(Perlengkapan $perlengkapan)
    {
        $this->imageUploadService->delete($perlengkapan->gambar);

        $perlengkapan->lapangans()->detach();
        $perlengkapan->delete();

        return redirect()
            ->route('admin.perlengkapan.index')
            ->with('success', 'Perlengkapan berhasil dihapus.');
    }
}
