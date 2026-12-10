<x-layouts.app>
    <x-slot:title>Pendaftaran Yudisium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pendaftaran Yudisium']
        ]
    </x-slot:breadcrumbs>

<div class="max-w-5xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-[#191919]">Pendaftaran Yudisium</h1>
        <p class="text-sm text-neutral-600">Unggah berkas, opsional pilih Turnitin, kirim ke Dosen PA (wajib ada relasi PA), lalu ajukan ke Fakultas setelah PA dan Kaprodi menyetujui.</p>
    </div>

    @if(session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc ml-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if(! $pengajuan)
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE]">
            <p class="text-sm">Belum ada pengajuan yudisium. Buat pengajuan pada layanan Pendaftaran Yudisium.</p>
            <a href="{{ route('dasbor.mahasiswa.ajukan.buat', 'yudisium') }}" class="mt-3 inline-block px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-semibold">Buat Pengajuan Yudisium</a>
        </div>
    @else
        @php $tahap = $pengajuan->yudisium?->tahap ?? 'Persiapan'; @endphp
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-2">
            <p class="text-sm">Tahap saat ini: <strong>{{ $tahap }}</strong></p>
            <p class="text-xs text-neutral-600">Keputusan PA: <strong>{{ $pengajuan->yudisium?->status_pa ?? '-' }}</strong> &bull; Keputusan Kaprodi: <strong>{{ $pengajuan->yudisium?->status_kaprodi ?? '-' }}</strong></p>
            @if($pengajuan->yudisium?->dokumenPersetujuan)
                <a href="{{ route('berkas.lihat', $pengajuan->yudisium->dokumenPersetujuan->berkas) ?? '#' }}" class="text-sm underline">Lihat Surat Persetujuan Yudisium (2 TTD)</a>
            @endif
        </div>

        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
            <h2 class="font-bold">Bukti Turnitin (Pilih dari Pengajuan Layanan 13)</h2>
            @if($pengajuan->yudisium?->pengajuan_turnitin_id)
                <p class="text-sm">Terpilih: <strong>{{ $pengajuan->yudisium->pengajuanTurnitin?->nomor_tiket }}</strong></p>
            @endif
            <form method="POST" action="{{ route('dasbor.mahasiswa.yudisium.pilih-turnitin', $pengajuan) }}" class="space-y-2">
                @csrf
                <select name="pengajuan_turnitin_id" required class="w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm">
                    <option value="">— Pilih pengajuan Turnitin Anda —</option>
                    @foreach($daftarTurnitin as $item)
                        <option value="{{ $item['pengajuan']->id }}" @disabled(!$item['layak']) @selected($pengajuan->yudisium?->pengajuan_turnitin_id == $item['pengajuan']->id)>
                            {{ $item['pengajuan']->nomor_tiket }} — {{ $item['judul'] ?: 'Tanpa judul' }} @if(!$item['layak']) ({{ $item['alasan_tidak_layak'] }}) @endif
                        </option>
                    @endforeach
                </select>
                @foreach($daftarTurnitin as $item)
                    @if($item['peringatan_judul'])
                        <p class="text-xs text-amber-700">Peringatan: judul Turnitin berbeda dari judul skripsi yudisium.</p>
                    @endif
                @endforeach
                <button class="px-4 py-2 rounded-lg bg-[#191919] text-white text-sm font-semibold">Pilih Bukti Turnitin Ini</button>
            </form>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-3">
            <h2 class="font-bold">Kirim ke Dosen PA</h2>
            <p class="text-xs text-neutral-600">Pastikan semua berkas sudah diunggah dan Turnitin dipilih. Setelah dikirim, Dosen PA menilai berkas satu per satu.</p>
            <form method="POST" action="{{ route('dasbor.mahasiswa.yudisium.kirim', $pengajuan) }}">
                @csrf
                <button class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-semibold" @disabled($tahap !== 'Persiapan')>Kirim ke Dosen PA</button>
            </form>
        </div>

        @if($tahap === 'SiapDiajukan')
            <div class="bg-emerald-50 p-4 rounded-2xl border border-emerald-200 text-sm">
                Surat Persetujuan Yudisium telah ditandatangani PA dan Kaprodi. Sekarang Anda dapat <strong>Ajukan ke Fakultas</strong> dari halaman buat pengajuan.
            </div>
        @endif

        <a href="{{ route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]) }}" class="text-sm underline">Buka form pengajuan & unggah berkas</a>
    @endif
</div>
</x-layouts.app>
