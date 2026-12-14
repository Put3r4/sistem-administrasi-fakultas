<x-layouts.auth>
    <x-slot:title>Lupa Kata Sandi - Sistem Administrasi Fakultas Rekayasa Sistem UTS</x-slot:title>

    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs space-y-6">
        <div class="space-y-1">
            <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Pemulihan Akun</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">Lupa Kata Sandi</h1>
            <p class="text-xs text-[#403E3B]">
                Masukkan alamat email yang terdaftar pada akun Anda. Jika email tersebut ada di sistem, kami akan mengirim tautan untuk mengatur ulang kata sandi.
            </p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-2" role="alert">
                <div class="flex items-start gap-3">
                    <div class="w-5 h-5 rounded-full bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                        !
                    </div>
                    <div class="text-xs text-[#BB080B] space-y-1">
                        <span class="font-bold block">Tidak dapat memproses:</span>
                        <ul class="list-disc pl-4 space-y-0.5 text-neutral-800">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-start gap-2">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" data-segar-csrf="true" data-csrf-url="{{ route('sesi.token-csrf') }}" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label for="email" class="text-xs font-bold text-[#191919] block">
                    Alamat Email <span class="text-[#BB080B]">*</span>
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Masukkan email terdaftar"
                    class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-xs sm:text-sm text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all"
                >
            </div>

            <button
                type="submit"
                class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#BB080B] text-white text-xs sm:text-sm font-semibold hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs"
            >
                Kirim Tautan Reset
            </button>
        </form>

        <div class="pt-4 border-t border-[#C9C5BE] text-center text-xs space-y-2">
            <p class="text-[#403E3B]">
                <a href="{{ route('login') }}" class="font-bold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded px-1">
                    Kembali ke halaman masuk
                </a>
            </p>
            <p class="text-[11px] text-[#66625C] leading-snug">
                Tidak dapat mengakses email terdaftar? Hubungi Super Admin untuk bantuan pemulihan akun.
            </p>
        </div>
    </div>
</x-layouts.auth>
