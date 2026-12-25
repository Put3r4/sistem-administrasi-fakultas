@if(filled($petunjuk))
    <p class="text-neutral-600 leading-relaxed text-xs">{{ $petunjuk }}</p>
@endif

<div class="rounded-2xl border border-[#C9C5BE] bg-[#191919] overflow-hidden" x-show="kameraAktif || adaFoto" x-cloak>
    <video
        x-ref="video"
        x-show="kameraAktif"
        autoplay
        playsinline
        muted
        :style="facing === 'user' ? 'transform: scaleX(-1);' : 'transform: none;'"
        class="w-full max-h-72 object-contain bg-black"
    ></video>
    <img x-show="adaFoto && !kameraAktif" :src="pratinjau" alt="Pratinjau swafoto" class="w-full max-h-72 object-contain bg-black">
    <canvas x-ref="kanvas" class="hidden"></canvas>
</div>

<p x-show="galat" x-text="galat" x-cloak class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] text-xs"></p>

<div
    x-show="kameraAktif || adaFoto"
    x-cloak
    class="px-3 py-2 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/50 flex flex-wrap items-center justify-between gap-2 text-[11px]"
>
    <div class="space-y-0.5 min-w-0">
        <div class="text-neutral-600">
            Lokasi:
            <span
                x-text="lokasiStatus || 'Mencari lokasi…'"
                :class="kelasStatusLokasi()"
            ></span>
        </div>
        <div x-show="lat !== null && lng !== null" x-cloak class="font-mono text-[#191919] font-semibold">
            <span x-text="lat !== null && lng !== null ? (Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5)) : ''"></span>
            <span x-show="akurasi !== null" class="text-neutral-500 font-sans font-normal" x-text="akurasi !== null ? (' (±' + Math.round(Number(akurasi)) + ' m)') : ''"></span>
            <span x-show="!sedangCariLokasi && akurasi !== null && Number(akurasi) > 100" x-cloak class="text-[#BB080B] font-sans font-medium">· Disarankan pakai HP</span>
        </div>
    </div>
    <button
        type="button"
        x-show="!sedangCariLokasi && !lokasiNonHttps"
        x-cloak
        @click="mintaLokasi(false)"
        x-text="lat === null ? 'Coba Ulang Lokasi' : 'Perbarui'"
        class="shrink-0 min-h-[32px] px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[11px] font-semibold text-[#191919] transition-colors"
    >
        Coba Ulang Lokasi
    </button>
</div>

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
    <button type="button" x-show="kameraAktif" x-cloak @click="hentikan()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-600 transition-colors">
        Tutup Kamera
    </button>
    <button type="button" x-show="adaFoto" x-cloak @click="ulangi()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors">
        Ulangi Foto
    </button>
    <button type="button" x-show="adaFoto" x-cloak @click="batalFoto()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] hover:bg-[#BB080B] hover:text-white text-xs font-semibold text-[#BB080B] transition-colors">
        Batalkan Foto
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
        accept="image/jpeg,image/png"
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
