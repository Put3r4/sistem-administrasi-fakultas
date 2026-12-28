@props([
    'judul' => 'Judul Halaman',
    'deskripsi' => null, // diterima untuk kompatibilitas; tidak dirender
])

@php
    $judulTampil = html_entity_decode((string) $judul, ENT_QUOTES | ENT_HTML5, 'UTF-8');
@endphp

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-[#C9C5BE]">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#191919] sm:text-3xl">
            {{ $judulTampil }}
        </h1>
    </div>

    @if(isset($aksi) || $slot->isNotEmpty())
        <div class="flex items-center gap-2.5 shrink-0">
            {{ $aksi ?? $slot }}
        </div>
    @endif
</div>
