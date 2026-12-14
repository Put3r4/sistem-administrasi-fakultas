<x-layouts.auth>
    <x-slot:title>Atur Ulang Kata Sandi - Sistem Administrasi Fakultas Rekayasa Sistem UTS</x-slot:title>

    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs space-y-6">
        <div class="space-y-1">
            <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Pemulihan Akun</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">Atur Ulang Kata Sandi</h1>
            <p class="text-xs text-[#403E3B]">
                Buat kata sandi baru untuk akun Anda. Minimal 8 karakter, mengandung huruf besar, huruf kecil, dan angka.
            </p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-2" role="alert">
                <div class="flex items-start gap-3">
                    <div class="w-5 h-5 rounded-full bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                        !
                    </div>
                    <div class="text-xs text-[#BB080B] space-y-1">
                        <span class="font-bold block">Tidak dapat menyimpan:</span>
                        <ul class="list-disc pl-4 space-y-0.5 text-neutral-800">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" data-segar-csrf="true" data-csrf-url="{{ route('sesi.token-csrf') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="space-y-1">
                <label for="email" class="text-xs font-bold text-[#191919] block">
                    Alamat Email <span class="text-[#BB080B]">*</span>
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    autofocus
                    autocomplete="username"
                    class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                >
            </div>

            <div
                x-data="{ tampil: false }"
                class="space-y-1"
            >
                <label for="password" class="text-xs font-bold text-[#191919] block">
                    Kata Sandi Baru <span class="text-[#BB080B]">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password"
                        :type="tampil ? 'text' : 'password'"
                        name="password"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="w-full min-h-[44px] pl-4 pr-12 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                    >
                    <button
                        type="button"
                        @click="tampil = !tampil"
                        class="absolute inset-y-0 right-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-[#66625C] hover:text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-r-xl"
                        :aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    >
                        <svg x-show="!tampil" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg x-show="tampil" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    </button>
                </div>
            </div>

            <div class="space-y-1">
                <label for="password_confirmation" class="text-xs font-bold text-[#191919] block">
                    Konfirmasi Kata Sandi Baru <span class="text-[#BB080B]">*</span>
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                >
            </div>

            <button
                type="submit"
                class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#BB080B] text-white text-xs sm:text-sm font-semibold hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs"
            >
                Simpan Kata Sandi Baru
            </button>
        </form>

        <div class="pt-4 border-t border-[#C9C5BE] text-center text-xs">
            <p class="text-[#403E3B]">
                <a href="{{ route('login') }}" class="font-bold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded px-1">
                    Kembali ke halaman masuk
                </a>
            </p>
        </div>
    </div>
</x-layouts.auth>
