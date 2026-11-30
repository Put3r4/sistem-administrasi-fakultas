<x-layouts.app>
    <x-slot:title>Buat Pengumuman Baru - FRS UTS</x-slot:title>

    <div class="w-full space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
            <div>
                <a href="{{ route($routePrefix . '.index', ['tampilan' => 'kelola']) }}" class="text-xs text-[#66625C] hover:text-[#BB080B] inline-flex items-center gap-1 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke Daftar Pengumuman</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-[#191919] tracking-tight">
                    Buat Pengumuman Resmi Baru
                </h1>
                <p class="text-xs text-[#66625C] mt-0.5">
                    Pilih peran penerima notifikasi, atur rentang waktu tayang format WITA, lampirkan berkas jika perlu, atau simpan sebagai draf terlebih dahulu.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route($routePrefix . '.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="kategori" value="pengumuman">
            <input type="hidden" name="status" value="draf">

            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                <!-- Judul -->
                <div>
                    <label for="judul" class="block text-xs font-bold text-[#191919] mb-1.5">
                        Judul Pengumuman <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="judul" 
                        name="judul" 
                        value="{{ old('judul') }}" 
                        required 
                        placeholder="Contoh: Jadwal Pendaftaran Yudisium Periode Genap 2026/2027"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                    @error('judul')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Target Peran Penerima Notifikasi -->
                <div class="space-y-2" x-data="{ pilihSemua(checked) { document.querySelectorAll('.chk-target-peran').forEach(el => el.checked = checked); } }">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-[#191919]">
                            Target Peran Penerima Notifikasi <span class="text-[#BB080B]">*</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#BB080B] cursor-pointer">
                            <input type="checkbox" @change="pilihSemua($event.target.checked)" class="rounded border-[#C9C5BE] text-[#BB080B]">
                            <span>Pilih Semua Peran</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($daftarPeranOpsi as $kodePeran => $namaPeran)
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 cursor-pointer hover:border-[#BB080B]">
                                <input 
                                    type="checkbox" 
                                    name="target_peran[]" 
                                    value="{{ $kodePeran }}"
                                    class="chk-target-peran rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]"
                                    {{ in_array($kodePeran, old('target_peran', ['mahasiswa', 'dosen']), true) ? 'checked' : '' }}
                                >
                                <span class="text-xs font-semibold text-[#191919]">{{ $namaPeran }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('target_peran')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Rentang Waktu Pengumuman (WITA, Format Indonesia) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]">
                    <div>
                        <label for="mulai_tayang" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Mulai Diberitakan (WITA / Format Indonesia)
                        </label>
                        <input 
                            type="text" 
                            id="mulai_tayang" 
                            name="mulai_tayang" 
                            value="{{ old('mulai_tayang', now('Asia/Makassar')->format('d/m/Y H:i')) }}" 
                            x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
                            placeholder="dd/mm/yyyy HH:mm"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Contoh: 25/11/2026 08:00 (WITA GMT+8).</p>
                        @error('mulai_tayang')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="selesai_tayang" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Berakhir Diberitakan (WITA / Format Indonesia)
                        </label>
                        <input 
                            type="text" 
                            id="selesai_tayang" 
                            name="selesai_tayang" 
                            value="{{ old('selesai_tayang', now('Asia/Makassar')->addDays(7)->format('d/m/Y 17:00')) }}" 
                            x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
                            placeholder="dd/mm/yyyy HH:mm (kosongkan jika tanpa batas)"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Kosongkan bila pengumuman berlaku sampai dicabut.</p>
                        @error('selesai_tayang')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Lampiran File Pengumuman -->
                <div>
                    <label for="lampiran" class="block text-xs font-bold text-[#191919] mb-1.5">
                        Lampiran Berkas Pengumuman (Opsional)
                    </label>
                    <input 
                        type="file" 
                        id="lampiran" 
                        name="lampiran" 
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                        class="w-full text-xs text-[#66625C] file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#F0EDE8] file:text-[#191919] hover:file:bg-[#E8E5DF] file:cursor-pointer border border-[#C9C5BE] rounded-xl bg-white"
                    >
                    <p class="text-[11px] text-[#66625C] mt-1">Mendukung PDF, Word, Excel, JPG, atau PNG (maksimal 5 MB).</p>
                    @error('lampiran')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Ringkasan -->
                <div>
                    <label for="ringkasan" class="block text-xs font-bold text-[#191919] mb-1.5">
                        Ringkasan Pengumuman <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea 
                        id="ringkasan" 
                        name="ringkasan" 
                        rows="3" 
                        required 
                        placeholder="Tulis 1-2 kalimat ringkasan inti pengumuman (tampil juga di notifikasi)..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >{{ old('ringkasan') }}</textarea>
                    @error('ringkasan')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Isi Pengumuman -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="isi" class="block text-xs font-bold text-[#191919]">
                            Isi Pengumuman Lengkap <span class="text-[#BB080B]">*</span>
                        </label>
                        <span class="text-[11px] text-[#66625C]">Mendukung pemformatan Markdown standar</span>
                    </div>
                    <textarea 
                        id="isi" 
                        name="isi" 
                        rows="10" 
                        required 
                        placeholder="Tuliskan rincian isi pengumuman fakultas secara lengkap..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >{{ old('isi') }}</textarea>
                    @error('isi')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a 
                    href="{{ route($routePrefix . '.index', ['tampilan' => 'kelola']) }}" 
                    class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
                >
                    Batal
                </a>
                <button 
                    type="submit" 
                    name="aksi_simpan"
                    value="draf"
                    class="min-h-[44px] px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] text-xs font-bold text-[#191919] hover:bg-[#E8E5DF] transition-all"
                >
                    Simpan sebagai Draf
                </button>
                <button 
                    type="submit" 
                    name="aksi_simpan"
                    value="terbitkan"
                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                >
                    Terbitkan &amp; Kirim Notifikasi
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
