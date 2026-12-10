<x-layouts.app>
    <x-slot:title>Cuti Akademik - Super Admin FRS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Cuti Akademik']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Cuti Akademik"
            deskripsi="Pencatatan mahasiswa yang cuti mandiri, dicutikan kampus, serta sinkronisasi aktif kuliah kembali agar form dan audit tetap terhubung."
        />

        @if (session('status'))
            <x-alert tipe="sukses" judul="Berhasil">{{ session('status') }}</x-alert>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-kartu-statistik judul="Sedang Cuti" :nilai="(string) $totalBerlangsung" satuan="Mahasiswa" keterangan="Status cuti berlangsung" />
            <x-kartu-statistik judul="Catatan Selesai" :nilai="(string) $totalSelesai" satuan="Entri" keterangan="Termasuk aktif kembali" />
        </div>

        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-[#191919]">Tambah Pencatatan Manual</h2>
            <form method="POST" action="{{ route('dasbor.super-admin.cuti-akademik.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                @csrf
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Mahasiswa <span class="text-[#BB080B]">*</span></label>
                    <select name="user_id" required class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2">
                        <option value="">Pilih mahasiswa...</option>
                        @foreach($mahasiswaOpsi as $mhs)
                            <option value="{{ $mhs->id }}" @selected(old('user_id') == $mhs->id)>
                                {{ $mhs->name }}@if($mhs->profilMahasiswa?->nim) ({{ $mhs->profilMahasiswa->nim }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')<p class="mt-1 text-[#BB080B]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Jenis <span class="text-[#BB080B]">*</span></label>
                    <select name="jenis" required class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2">
                        <option value="cuti_mandiri" @selected(old('jenis') === 'cuti_mandiri')>Cuti Mandiri</option>
                        <option value="dicutikan_kampus" @selected(old('jenis') === 'dicutikan_kampus')>Dicutikan Kampus</option>
                        <option value="aktif_kembali" @selected(old('jenis') === 'aktif_kembali')>Aktif Akademik Kembali</option>
                    </select>
                    @error('jenis')<p class="mt-1 text-[#BB080B]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Semester Mulai</label>
                    <input type="text" name="semester_mulai" value="{{ old('semester_mulai') }}" class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2" placeholder="Ganjil / Genap">
                </div>
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Tahun Akademik Mulai</label>
                    <input type="text" name="tahun_akademik_mulai" value="{{ old('tahun_akademik_mulai') }}" class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2" placeholder="2026/2027">
                </div>
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Durasi (Semester)</label>
                    <input type="number" name="durasi_semester" min="1" max="4" value="{{ old('durasi_semester', 1) }}" class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2">
                </div>
                <div>
                    <label class="font-semibold text-[#191919] block mb-1">Tahun Akademik Aktif Kembali</label>
                    <input type="text" name="tahun_akademik_aktif" value="{{ old('tahun_akademik_aktif') }}" class="w-full min-h-[40px] rounded-xl border border-[#C9C5BE] px-3 py-2" placeholder="2026/2027">
                </div>
                <div class="md:col-span-2">
                    <label class="font-semibold text-[#191919] block mb-1">Alasan</label>
                    <textarea name="alasan" rows="2" class="w-full rounded-xl border border-[#C9C5BE] px-3 py-2">{{ old('alasan') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="font-semibold text-[#191919] block mb-1">Catatan Internal</label>
                    <textarea name="catatan" rows="2" class="w-full rounded-xl border border-[#C9C5BE] px-3 py-2">{{ old('catatan') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="min-h-[40px] px-4 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609]">
                        Simpan Pencatatan
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#C9C5BE] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-[#191919]">Daftar Catatan Cuti ({{ $daftar->total() }})</h2>
                <form method="GET" class="flex flex-wrap gap-2 text-xs">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / NIM / alasan" class="min-h-[36px] rounded-lg border border-[#C9C5BE] px-3">
                    <select name="jenis" class="min-h-[36px] rounded-lg border border-[#C9C5BE] px-2">
                        <option value="">Semua jenis</option>
                        <option value="cuti_mandiri" @selected(request('jenis') === 'cuti_mandiri')>Cuti Mandiri</option>
                        <option value="dicutikan_kampus" @selected(request('jenis') === 'dicutikan_kampus')>Dicutikan Kampus</option>
                        <option value="aktif_kembali" @selected(request('jenis') === 'aktif_kembali')>Aktif Kembali</option>
                    </select>
                    <select name="status" class="min-h-[36px] rounded-lg border border-[#C9C5BE] px-2">
                        <option value="">Semua status</option>
                        <option value="berlangsung" @selected(request('status') === 'berlangsung')>Berlangsung</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    </select>
                    <button class="min-h-[36px] px-3 rounded-lg bg-[#191919] text-white font-semibold">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-[#F0EDE8] text-left">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Periode</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Sumber</th>
                            <th class="px-4 py-3">Dicatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8E5DF]">
                        @forelse($daftar as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#191919]">{{ $item->user?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-neutral-500">{{ $item->user?->profilMahasiswa?->nim ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $item->labelJenis() }}</td>
                                <td class="px-4 py-3">
                                    {{ $item->semester_mulai ?: '-' }}
                                    @if($item->tahun_akademik_mulai) / {{ $item->tahun_akademik_mulai }} @endif
                                    <div class="text-[11px] text-neutral-500">{{ $item->durasi_semester }} semester</div>
                                </td>
                                <td class="px-4 py-3">{{ $item->labelStatus() }}</td>
                                <td class="px-4 py-3">
                                    @if($item->pengajuan)
                                        <a href="{{ route('dasbor.admin-fakultas.antrean.show', $item->pengajuan_id) }}" class="text-[#1B4D89] font-semibold hover:underline">
                                            {{ $item->pengajuan->nomor_tiket }}
                                        </a>
                                    @else
                                        Manual
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $item->dimulai_pada?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') ?? '-' }}
                                    <div class="text-[11px] text-neutral-500">{{ $item->dicatatOleh?->name ?? 'Sistem' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-neutral-500">Belum ada pencatatan cuti akademik.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($daftar->hasPages())
                <div class="px-4 py-3 border-t border-[#C9C5BE]">{{ $daftar->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
