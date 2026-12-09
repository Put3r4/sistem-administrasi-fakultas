@props([
    'nilai' => '',
    'hanyaAngka' => false,
    'label' => 'Salin',
    'labelDisalin' => 'Disalin',
    'ariaLabel' => 'Salin ke papan klip',
    'ukuran' => 'sm',
])

@php
    $nilaiSalin = $hanyaAngka
        ? (preg_replace('/\D+/', '', (string) $nilai) ?? '')
        : trim((string) $nilai);

    $kelasUkuran = $ukuran === 'xs'
        ? 'px-2 py-1 text-[11px] min-h-[28px]'
        : 'px-2.5 py-1.5 text-xs min-h-[32px]';
@endphp

<span
    x-data="{
        nilai: @js($nilaiSalin),
        tersalin: false,
        timer: null,
        async salin() {
            if (! this.nilai) {
                return;
            }
            let berhasil = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(this.nilai);
                    berhasil = true;
                } catch (e) {
                    berhasil = false;
                }
            }
            if (! berhasil) {
                const ta = document.createElement('textarea');
                ta.value = this.nilai;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                try {
                    berhasil = document.execCommand('copy');
                } catch (e) {
                    berhasil = false;
                }
                document.body.removeChild(ta);
            }
            if (berhasil) {
                this.tersalin = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.tersalin = false; }, 2000);
            }
        }
    }"
    class="inline-flex items-center"
>
    <button
        type="button"
        @click="salin()"
        data-nilai-salin="{{ $nilaiSalin }}"
        aria-label="{{ $ariaLabel }}"
        :class="tersalin
            ? 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]'
            : 'bg-white text-[#191919] border-[#C9C5BE] hover:bg-[#F0EDE8]'"
        {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-lg border font-semibold transition-colors cursor-pointer {$kelasUkuran}"]) }}
    >
        <svg x-show="!tersalin" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
        </svg>
        <svg x-show="tersalin" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
        </svg>
        <span x-text="tersalin ? @js($labelDisalin) : @js($label)">{{ $label }}</span>
    </button>
    <span class="sr-only" aria-live="polite" x-text="tersalin ? @js($labelDisalin) : ''"></span>
</span>
