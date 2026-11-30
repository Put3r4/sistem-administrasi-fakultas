<x-layouts.auth>
    <x-slot:title>Autentikasi Dua Langkah - FRS UTS</x-slot:title>

    <div 
        x-data="{ modePemulihan: false }" 
        class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs space-y-6"
    >
        <!-- Judul Formulir -->
        <div class="space-y-1">
            <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Keamanan Tambahan</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">Verifikasi Dua Langkah</h1>
            <p class="text-xs text-[#403E3B] leading-relaxed" x-show="!modePemulihan">
                Masukkan kode autentikasi 6-digit yang dihasilkan oleh aplikasi autentikator di perangkat Anda.
            </p>
            <p class="text-xs text-[#403E3B] leading-relaxed" x-show="modePemulihan" style="display: none;">
                Masukkan salah satu kode pemulihan darurat sekali pakai yang Anda simpan saat mengaktifkan dua langkah.
            </p>
        </div>

        <!-- Alert Pesan Galat -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1" role="alert">
                <div class="flex items-start gap-3">
                    <div class="w-5 h-5 rounded-full bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                        !
                    </div>
                    <div class="text-xs text-[#BB080B] space-y-1">
                        <span class="font-bold block">Verifikasi Gagal:</span>
                        <ul class="list-disc pl-4 space-y-0.5 text-neutral-800">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Formulir Verifikasi 2FA -->
        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-5">
            @csrf

            <!-- Mode 1: Kode TOTP 6-Digit -->
            <div class="space-y-1.5" x-show="!modePemulihan">
                <label for="code" class="text-xs font-bold text-[#191919] block">
                    Kode Autentikator (6 Digit) <span class="text-[#BB080B]">*</span>
                </label>
                <div class="relative">
                    <input 
                        id="code" 
                        type="text" 
                        inputmode="numeric" 
                        name="code" 
                        autofocus 
                        autocomplete="one-time-code"
                        placeholder="Contoh: 123456" 
                        maxlength="7"
                        class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-center font-mono text-xl tracking-widest text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                    >
                </div>
                <p class="text-[11px] text-[#66625C]">Buka aplikasi Google Authenticator, Aegis, atau sejenisnya.</p>
            </div>

            <!-- Mode 2: Kode Pemulihan Darurat -->
            <div class="space-y-1.5" x-show="modePemulihan" style="display: none;">
                <label for="recovery_code" class="text-xs font-bold text-[#191919] block">
                    Kode Pemulihan Darurat <span class="text-[#BB080B]">*</span>
                </label>
                <input 
                    id="recovery_code" 
                    type="text" 
                    name="recovery_code" 
                    placeholder="Contoh: ab12-cd34-ef56" 
                    class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                >
                <p class="text-[11px] text-[#66625C]">Setiap kode pemulihan hanya dapat digunakan satu kali.</p>
            </div>

            <!-- Tombol Beralih Mode -->
            <div class="pt-1">
                <button 
                    type="button" 
                    @click="modePemulihan = !modePemulihan" 
                    class="min-h-[44px] text-xs font-semibold text-[#BB080B] hover:underline inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-lg px-2"
                >
                    <span x-text="modePemulihan ? '← Gunakan kode autentikator 6-digit' : 'Gunakan kode pemulihan darurat →'"></span>
                </button>
            </div>

            <!-- Tombol Submit & Navigasi -->
            <div class="pt-2 space-y-3">
                <button 
                    type="submit" 
                    class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs sm:text-sm font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Verifikasi dan Masuk</span>
                </button>

                <a 
                    href="{{ route('login') }}" 
                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#403E3B] text-xs font-semibold transition-all flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </form>
    </div>
</x-layouts.auth>
