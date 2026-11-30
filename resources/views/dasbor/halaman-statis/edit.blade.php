<x-layouts.app>
    <x-slot:title>Sunting Halaman Statis: {{ $halaman->judul }}</x-slot:title>

    <div class="max-w-4xl space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
            <div>
                <a href="{{ route($routePrefix . '.index') }}" class="text-xs text-[#66625C] hover:text-[#BB080B] inline-flex items-center gap-1 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke Daftar Halaman Statis</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-[#191919] tracking-tight">
                    Sunting Halaman Statis ({{ $halaman->slug }})
                </h1>
            </div>
            <a 
                href="{{ $halaman->slug === 'kontak' ? route('kontak') : route('tentang', ['tab' => $halaman->slug === 'struktur-organisasi' ? 'struktur' : 'visi-misi']) }}" 
                target="_blank"
                class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#1B4D89] hover:bg-[#EBF3FB] transition-all"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Lihat Tampilan Publik</span>
            </a>
        </div>

        <!-- Formulir -->
        <form method="POST" action="{{ route($routePrefix . '.update', $halaman) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                <!-- Judul -->
                <div>
                    <label for="judul" class="block text-xs font-bold text-[#191919] mb-1.5">
                        Judul Halaman <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="judul" 
                        name="judul" 
                        value="{{ old('judul', $halaman->judul) }}" 
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                    @error('judul')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Gambar Ilustrasi / Bagan -->
                <div>
                    <label class="block text-xs font-bold text-[#191919] mb-1.5">
                        Gambar Pendukung / Bagan (Opsional)
                    </label>
                    @if($halaman->gambar)
                        <div class="mb-3 flex items-center gap-4 p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40">
                            <img src="{{ $halaman->gambar_url }}" alt="Bagan" class="w-24 h-16 object-cover rounded-lg border border-[#C9C5BE]">
                            <div class="space-y-1">
                                <span class="text-xs font-medium text-[#191919] block">Gambar terpasang</span>
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#BB080B] cursor-pointer">
                                    <input type="checkbox" name="hapus_gambar" value="1" class="rounded text-[#BB080B]">
                                    <span>Centang untuk menghapus gambar ini</span>
                                </label>
                            </div>
                        </div>
                    @endif
                    <input 
                        type="file" 
                        id="gambar" 
                        name="gambar" 
                        accept="image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-[#66625C] file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#F0EDE8] file:text-[#191919] hover:file:bg-[#E8E5DF] file:cursor-pointer border border-[#C9C5BE] rounded-xl bg-white"
                    >
                    <p class="text-[11px] text-[#66625C] mt-1">Format: JPG, PNG, WEBP max 2 MB.</p>
                    @error('gambar')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Isi Artikel (Markdown) -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="isi" class="block text-xs font-bold text-[#191919]">
                            Isi Halaman (Format Markdown) <span class="text-[#BB080B]">*</span>
                        </label>
                        <span class="text-[11px] text-[#66625C]">Gunakan sintaks Markdown murni</span>
                    </div>
                    <textarea 
                        id="isi" 
                        name="isi" 
                        rows="15" 
                        required 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >{{ old('isi', $halaman->isi) }}</textarea>
                    @error('isi')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a 
                    href="{{ route($routePrefix . '.index') }}" 
                    class="min-h-[44px] px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
                >
                    Batal
                </a>
                <button 
                    type="submit" 
                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
