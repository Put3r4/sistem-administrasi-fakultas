<x-layouts.app>
    <x-slot:title>Verifikasi Yudisium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Yudisium']
        ]
    </x-slot:breadcrumbs>

<div class="max-w-7xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-[#191919]">{{ $adalahKaprodi ? 'Verifikasi Yudisium (Kaprodi)' : 'Verifikasi Yudisium' }}</h1>
    </div>

    <form method="GET" class="bg-white p-4 rounded-2xl border border-[#C9C5BE] grid grid-cols-1 lg:grid-cols-5 gap-3">
        <div class="lg:col-span-2">
            <label class="text-xs font-semibold">Pencarian</label>
            <input name="q" value="{{ $q }}" class="mt-1 w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm" placeholder="Nama, NIM, atau nomor tiket">
        </div>
        <div>
            <label class="text-xs font-semibold">Tahap</label>
            <select name="tahap" class="mt-1 w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm">
                <option value="semua" @selected($tahap==='semua')>Semua</option>
                @foreach(['VerifikasiPa'=>'Menunggu PA','MenungguKaprodi'=>'Menunggu Kaprodi','RevisiMahasiswa'=>'Perlu Revisi','SiapDiajukan'=>'Siap Diajukan','Persiapan'=>'Persiapan'] as $v=>$l)
                    <option value="{{ $v }}" @selected($tahap===$v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-semibold">Program Studi</label>
            <select name="prodi_id" class="mt-1 w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm">
                <option value="">Semua Prodi</option>
                @foreach($prodis as $p)
                    <option value="{{ $p->id }}" @selected((string)$prodiId===(string)$p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <label class="text-xs flex items-center gap-2 py-2">
                <input type="checkbox" name="belum_selesai" value="1" @checked($belumSelesai) class="rounded">
                Belum selesai saja
            </label>
            <button class="px-4 py-2 rounded-lg bg-[#BB080B] text-white text-sm font-semibold">Filter</button>
        </div>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @forelse($daftarPengajuan as $p)
                @php
                    $py = $p->yudisium;
                    $mhs = $p->user;
                    $tahapKartu = $py?->tahap instanceof \App\Enums\TahapYudisium ? $py->tahap->value : (string) ($py?->tahap ?? '');
                    $labelTombol = match ($tahapKartu) {
                        'MenungguKaprodi' => $adalahKaprodi ? 'Verifikasi Kaprodi' : 'Lihat Status Kaprodi',
                        'VerifikasiPa' => $adalahKaprodi ? 'Lihat Data' : 'Buka Checklist PA',
                        default => 'Lihat Data',
                    };
                @endphp
                <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col justify-between gap-3">
                    <div>
                        <p class="font-bold text-sm text-[#191919]">{{ $mhs?->name }}</p>
                        <p class="text-xs text-neutral-600">NIM {{ $mhs?->profilMahasiswa?->nim ?? '-' }}</p>
                        <p class="text-xs text-neutral-600">{{ $mhs?->profilMahasiswa?->prodi?->nama ?? '' }}</p>
                        <p class="text-xs mt-2">Tahap: <span class="font-semibold">{{ $py?->tahap instanceof \App\Enums\TahapYudisium ? $py->tahap->label() : ($py?->tahap ?? '-') }}</span></p>
                        @if($py?->ipk_riil !== null || $py?->sks_riil !== null)
                            <p class="text-xs text-carbon-body tabular-nums mt-1">
                                IPK {{ $py?->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, '.', '') : '-' }} &bull; {{ $py?->sks_riil !== null ? $py->sks_riil.' SKS' : '-' }}
                            </p>
                        @endif
                        <p class="text-xs text-neutral-500">{{ $p->nomor_tiket ?? '' }}</p>
                    </div>
                    <a href="{{ route('dasbor.dosen.tugas.yudisium.verifikasi', $p) }}" class="mt-2 min-h-[40px] inline-flex items-center justify-center px-4 py-2 rounded-lg bg-[#191919] text-white text-xs font-semibold hover:bg-[#BB080B]">{{ $labelTombol }}</a>
                </div>
        @empty
            <p class="text-sm text-neutral-600 col-span-full">Tidak ada pengajuan yudisium yang cocok.</p>
        @endforelse
    </div>

    {{ $daftarPengajuan->links() }}
</div>
</x-layouts.app>
