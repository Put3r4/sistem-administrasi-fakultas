<p class="text-neutral-600 leading-relaxed text-xs">{{ $petunjuk }}</p>

<div class="rounded-2xl border border-[#C9C5BE] bg-[#191919] overflow-hidden" x-show="kameraAktif || adaFoto" x-cloak>
    <video
        x-ref="video"
        x-show="kameraAktif"
        autoplay
        playsinline
        muted
        style="transform: none;"
        class="w-full max-h-72 object-contain bg-black"
    ></video>
    <img x-show="adaFoto && !kameraAktif" :src="pratinjau" alt="Pratinjau swafoto" class="w-full max-h-72 object-contain bg-black">
    <canvas x-ref="kanvas" class="hidden"></canvas>
</div>

<p x-show="galat" x-text="galat" x-cloak class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] text-xs"></p>
<p class="text-[11px] text-neutral-500">
    Saat membuka kamera, peramban akan menampilkan dialog izin kamera (dan lokasi untuk watermark).
</p>
<p x-show="lokasiStatus" x-cloak class="text-[11px] text-neutral-500">
    Status lokasi: <span x-text="lokasiStatus" class="font-semibold text-[#191919]"></span>
</p>

<input type="hidden" name="selfie_lat" :value="lat ?? ''">
<input type="hidden" name="selfie_lng" :value="lng ?? ''">
<input type="hidden" name="selfie_akurasi" :value="akurasi ?? ''">
<input type="hidden" name="selfie_waktu_lokal" :value="waktuLokal">

<div class="flex flex-wrap items-center gap-2">
    <button type="button" x-show="!kameraAktif && !adaFoto" @click="bukaKamera()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors">
        Buka Kamera
    </button>
    <button type="button" x-show="kameraAktif" x-cloak @click="ambilFoto()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold transition-colors">
        Ambil Foto
    </button>
    <button type="button" x-show="kameraAktif" x-cloak @click="gantiKamera()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors">
        Ganti Kamera
    </button>
    <button type="button" x-show="adaFoto" x-cloak @click="ulangi()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors">
        Ulangi Foto
    </button>
</div>

<div>
    <label class="block font-semibold text-[#191919] mb-1 text-xs">
        Atau pilih foto dari berkas
        @if($wajib)<span class="text-[#BB080B]">*</span>@endif
    </label>
    <input
        x-ref="berkas"
        type="file"
        name="{{ $nama }}"
        accept="image/*"
        @if($wajib) required @endif
        @change="dariBerkas($event)"
        class="w-full p-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-xs text-[#191919]"
    >
</div>

@if(! $tanpaForm)
    <button
        type="submit"
        :disabled="!adaFoto"
        class="min-h-[44px] px-4 py-2.5 rounded-xl {{ $kelasTombol }} text-white text-xs font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
    >
        {{ $tombol }}
    </button>
@endif
