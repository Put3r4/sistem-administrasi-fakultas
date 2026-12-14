<x-layouts.auth>
    <x-slot:title>Masuk - Sistem Administrasi Fakultas Rekayasa Sistem UTS</x-slot:title>

    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs space-y-6">
        <!-- Judul Formulir -->
        <div class="space-y-1">
            <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Autentikasi Akun</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">Masuk ke Akun Anda</h1>
            <p class="text-xs text-[#403E3B]">
                Mahasiswa dapat masuk menggunakan NIM atau alamat email yang didaftarkan; Dosen/Staf menggunakan alamat surel terdaftar.
            </p>
        </div>

        <!-- Alert Notifikasi / Pesan Galat Status Akun & Kredensial -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-2" role="alert">
                <div class="flex items-start gap-3">
                    <div class="w-5 h-5 rounded-full bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                        !
                    </div>
                    <div class="text-xs text-[#BB080B] space-y-1">
                        <span class="font-bold block">Gagal Masuk:</span>
                        <ul class="list-disc pl-4 space-y-0.5 text-neutral-800">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Tautan Bantuan Khusus Jika Terkait Status Akun --}}
                @if(str_contains(implode(' ', $errors->all()), 'Menunggu Verifikasi'))
                    <div class="pt-2 border-t border-[#F8B4B4]/60 text-[11px] text-[#BB080B] flex items-center justify-between">
                        <span>Ingin melihat pratinjau alur verifikasi?</span>
                        <a href="{{ route('status-akun', ['contoh' => 'menunggu']) }}" class="font-semibold underline hover:text-[#990609]">Lihat Status Simulasi</a>
                    </div>
                @elseif(str_contains(implode(' ', $errors->all()), 'Ditolak'))
                    <div class="pt-2 border-t border-[#F8B4B4]/60 text-[11px] text-[#BB080B] flex items-center justify-between">
                        <span>Pendaftaran ditolak?</span>
                        <a href="{{ route('status-akun', ['contoh' => 'ditolak']) }}" class="font-semibold underline hover:text-[#990609]">Lihat Detail Penolakan</a>
                    </div>
                @elseif(str_contains(implode(' ', $errors->all()), 'Nonaktif'))
                    <div class="pt-2 border-t border-[#F8B4B4]/60 text-[11px] text-[#BB080B] flex items-center justify-between">
                        <span>Akun tidak aktif?</span>
                        <a href="{{ route('status-akun', ['contoh' => 'nonaktif']) }}" class="font-semibold underline hover:text-[#990609]">Pelajari Status Akun</a>
                    </div>
                @endif
            </div>
        @endif

        @php
            $pesanPeringatanSesi = session('peringatan_sesi');
            if (! $pesanPeringatanSesi && request()->query('alasan') === 'sesi-berakhir') {
                $menitQuery = (int) request()->query('menit', 0);
                $pesanPeringatanSesi = in_array($menitQuery, [5, 10], true)
                    ? \App\Support\SesiKeamananHelper::pesanTimeout($menitQuery)
                    : 'Sesi keamanan Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali untuk melanjutkan.';
            }
        @endphp

        @if ($pesanPeringatanSesi)
            <x-alert tipe="peringatan" judul="Sesi Telah Berakhir">
                {{ $pesanPeringatanSesi }}
            </x-alert>
        @endif

        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-[#1E6B37]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Formulir Masuk -->
        <form method="POST" action="{{ route('login') }}" data-segar-csrf="true" data-csrf-url="{{ route('sesi.token-csrf') }}" class="space-y-4">
            @csrf

            <!-- Kolom Email atau NIM -->
            <div class="space-y-1">
                <label for="email" class="text-xs font-bold text-[#191919] block">
                    Alamat Email / NIM <span class="text-[#BB080B]">*</span>
                </label>
                <input 
                    id="email" 
                    type="text" 
                    name="email" 
                    value="{{ old('email') }}" 
                    required 
                    autofocus 
                    autocomplete="username"
                    placeholder="Masukkan email terdaftar" 
                    class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                >
            </div>

            <!-- Kolom Kata Sandi dengan Tombol Tampil/Sembunyikan -->
            <div 
                x-data="{ tampil: false }"
                class="space-y-1"
            >
                <div class="flex items-center justify-between">
                    <label for="password" class="text-xs font-bold text-[#191919] block">
                        Kata Sandi <span class="text-[#BB080B]">*</span>
                    </label>
                </div>
                <div class="relative">
                    <input 
                        id="password" 
                        :type="tampil ? 'text' : 'password'" 
                        name="password" 
                        required 
                        placeholder="Masukkan kata sandi akun Anda" 
                        class="w-full min-h-[44px] pl-4 pr-12 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                    >
                    <button 
                        type="button" 
                        @click="tampil = !tampil"
                        class="absolute inset-y-0 right-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-[#66625C] hover:text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-r-xl"
                        :aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    >
                        <!-- Ikon Mata Terbuka -->
                        <svg x-show="!tampil" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <!-- Ikon Mata Tertutup -->
                        <svg x-show="tampil" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    </button>
                </div>
            </div>

            <!-- Ingat Saya & Teks Bantuan Statis -->
            <div class="space-y-1.5 pt-1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between text-xs gap-2">
                    <label class="min-h-[44px] flex items-center gap-2 cursor-pointer select-none">
                        <input 
                            type="checkbox" 
                            name="remember" 
                            value="1"
                            @checked(old('remember'))
                            class="w-4 h-4 rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]"
                        >
                        <span class="text-[#403E3B] font-medium">Ingat saya (7 hari)</span>
                    </label>

                    <a
                        href="{{ route('password.request') }}"
                        class="text-[#66625C] font-medium hover:text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded min-h-[44px] inline-flex items-center"
                    >
                        Lupa kata sandi?
                    </a>
                </div>
                <p class="text-[11px] text-[#66625C] leading-snug">
                    Jangan aktifkan <span class="font-semibold text-[#403E3B]">Ingat saya</span> jika menggunakan komputer umum atau laboratorium kampus.
                    Tidak dapat mengakses email terdaftar? Hubungi Super Admin.
                </p>
            </div>

            <!-- Tombol Masuk Utama -->
            <button 
                type="submit" 
                class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#BB080B] text-white text-xs sm:text-sm font-semibold hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs"
            >
                Masuk ke Sistem
            </button>
        </form>

        <!-- Tautan Register -->
        <div class="pt-4 border-t border-[#C9C5BE] text-center text-xs">
            <p class="text-[#403E3B]">
                Belum memiliki akun terdaftar? 
                <a href="{{ route('register') }}" class="font-bold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded px-1">
                    Daftar Akun Baru (Register)
                </a>
            </p>
        </div>
    </div>
</x-layouts.auth>
