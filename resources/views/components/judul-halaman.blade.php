@props([
    'judul' => 'Judul Halaman',
    'deskripsi' => null,
])

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-[#C9C5BE]">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#191919] sm:text-3xl">
            {{ $judul }}
        </h1>
        @if($deskripsi)
            <p class="mt-1 text-sm text-neutral-600 max-w-2xl">
                {{ $deskripsi }}
            </p>
        @endif
    </div>

    @if(isset($aksi) || $slot->isNotEmpty())
        <div class="flex items-center gap-2.5 shrink-0">
            {{ $aksi ?? $slot }}
        </div>
    @endif
</div>
