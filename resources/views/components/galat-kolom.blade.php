@props(['nama'])

{{-- Pesan galat satu isian pada formulir yang memakai fungsi galat() milik komponen Alpine induk --}}
<p
    x-show="galat(@js($nama))"
    x-text="galat(@js($nama))"
    class="mt-1 text-[11px] font-medium text-[#BB080B]"
    x-cloak
></p>
