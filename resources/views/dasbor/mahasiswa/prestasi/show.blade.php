<x-layouts.app>
    <x-slot:title>Detail Prestasi Mahasiswa - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa', 'url' => route('dasbor')],
            ['label' => 'Prestasi Mahasiswa', 'url' => route('dasbor.mahasiswa.prestasi')],
            ['label' => 'Detail Prestasi']
        ]
    </x-slot:breadcrumbs>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Informasi Portofolio</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">{{ $prestasi->nama_kompetisi }}</h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                    Capaian: <span class="font-bold text-[#BB080B]">{{ $prestasi->capaian }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-block px-3 py-1.5 rounded-full text-xs font-bold border {{ $prestasi->status?->badgeClass() }}">
                    {{ $prestasi->status?->label() }}
                </span>
                @if($prestasi->status === \App\Enums\StatusPrestasi::Ditolak && auth()->id() === $prestasi->user_id)
                    <a 
                        href="{{ route('dasbor.mahasiswa.prestasi.edit', $prestasi->id) }}"
                        class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                    >
                        Perbaiki Sekarang
                    </a>
                @endif
            </div>
        </div>

        @php
            $riwayatPenolakanPrestasi = $prestasi->riwayat
                ->filter(fn ($r) => in_array($r->aksi, ['ditolak', 'dibatalkan'], true))
                ->sortByDesc('id')
                ->values();
        @endphp

        @if($riwayatPenolakanPrestasi->isNotEmpty())
            @php
                $penolakanTerbaru = $riwayatPenolakanPrestasi->first();
            @endphp
            <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold text-sm text-[#BB080B]">Catatan Penolakan / Evaluasi Verifikator</p>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-[#BB080B]">
                        {{ $riwayatPenolakanPrestasi->count() }} Catatan
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-white border border-rose-200 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                        <span class="font-bold text-[#BB080B]">
                            {{ ucfirst($penolakanTerbaru->aksi) }} Terbaru &middot; {{ $penolakanTerbaru->aktor?->nama ?? $penolakanTerbaru->aktor?->name ?? 'Verifikator' }}
                        </span>
                        <span class="font-mono tabular-nums">
                            {{ $penolakanTerbaru->waktu?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                        </span>
                    </div>
                    <p class="text-[#191919] font-medium leading-relaxed">{{ $penolakanTerbaru->catatan ?: '-' }}</p>
                </div>

                @if($riwayatPenolakanPrestasi->count() > 1)
                    <div class="space-y-1.5 pt-1 border-t border-rose-200/80">
                        <p class="font-bold text-[11px] uppercase tracking-wider text-rose-900">Riwayat Penolakan Sebelumnya:</p>
                        @foreach($riwayatPenolakanPrestasi->slice(1) as $idx => $itemTolak)
                            <div class="p-3 rounded-xl bg-white/80 border border-rose-200 space-y-0.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                                    <span class="font-semibold text-rose-900">
                                        {{ ucfirst($itemTolak->aksi) }} #{{ $riwayatPenolakanPrestasi->count() - ($idx) }}
                                        &middot; {{ $itemTolak->aktor?->nama ?? $itemTolak->aktor?->name ?? 'Verifikator' }}
                                    </span>
                                    <span class="font-mono tabular-nums">
                                        {{ $itemTolak->waktu?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                    </span>
                                </div>
                                <p class="text-[#191919]">{{ $itemTolak->catatan ?: '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- Rincian Data Prestasi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-6">
            <h2 class="text-sm font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-3">
                Rincian Kompetisi & Partisipasi
            </h2>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 text-xs">
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Nama Mahasiswa / Pemohon</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->user?->name }} (NIM: {{ $prestasi->user?->profilMahasiswa?->nim ?? '-' }})</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Program Studi</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->prodi?->nama }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tingkat Kejuaraan</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tingkat_prestasi?->label() }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Bidang / Jenis</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->jenis_prestasi?->label() }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Nama / Judul Kegiatan</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->nama_kegiatan }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tanggal Kompetisi</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tanggal_kompetisi?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tempat Pelaksanaan</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tempat ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Dosen Pembimbing</dt>
                    <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->nama_pembimbing ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-[#66625C] uppercase tracking-wider">Website / Laman Kegiatan</dt>
                    <dd class="font-medium text-[#191919] mt-0.5 truncate">
                        @if($prestasi->url_kegiatan)
                            <a href="{{ $prestasi->url_kegiatan }}" target="_blank" class="text-[#BB080B] hover:underline">{{ $prestasi->url_kegiatan }}</a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
            </dl>

            <!-- Berkas Bukti -->
            <div class="border-t border-[#C9C5BE] pt-4 space-y-3">
                <h3 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Berkas Bukti Pendukung</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex items-center justify-between gap-3">
                        <div class="truncate">
                            <span class="text-[10px] uppercase font-bold text-[#66625C]">Sertifikat / Piagam (Wajib)</span>
                            <p class="text-xs font-bold text-[#191919] truncate">{{ $prestasi->sertifikat?->nama_asli ?? 'Berkas Sertifikat' }}</p>
                        </div>
                        @if($prestasi->berkas_sertifikat_id)
                            <a 
                                href="{{ route('berkas.lihat', $prestasi->berkas_sertifikat_id) }}" 
                                target="_blank"
                                class="min-h-[44px] px-3 py-2 rounded-lg bg-white border border-[#C9C5BE] text-xs font-bold hover:bg-[#E8E5DF] transition-colors shrink-0 inline-flex items-center"
                            >
                                Buka
                            </a>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex items-center justify-between gap-3">
                        <div class="truncate">
                            <span class="text-[10px] uppercase font-bold text-[#66625C]">Foto Dokumentasi</span>
                            <p class="text-xs font-bold text-[#191919] truncate">{{ $prestasi->dokumentasi?->nama_asli ?? 'Tidak ada dokumentasi' }}</p>
                        </div>
                        @if($prestasi->berkas_dokumentasi_id)
                            <a 
                                href="{{ route('berkas.lihat', $prestasi->berkas_dokumentasi_id) }}" 
                                target="_blank"
                                class="min-h-[44px] px-3 py-2 rounded-lg bg-white border border-[#C9C5BE] text-xs font-bold hover:bg-[#E8E5DF] transition-colors shrink-0 inline-flex items-center"
                            >
                                Buka
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Linimasa Riwayat Verifikasi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-3">
                Linimasa Riwayat Validasi
            </h2>

            <ol class="relative border-l border-[#C9C5BE] ml-3 space-y-6">
                @forelse($prestasi->riwayat as $item)
                    <li class="ml-6">
                        <span class="absolute -left-2.5 flex items-center justify-center w-5 h-5 rounded-full bg-white border-2 border-[#BB080B]"></span>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <span class="text-xs font-bold text-[#191919] uppercase tracking-wider">
                                Aksi: {{ ucfirst($item->aksi) }}
                            </span>
                            <span class="text-[11px] text-[#66625C] tabular-nums font-mono">
                                {{ $item->waktu?->format('d/m/Y H:i:s') }}
                            </span>
                        </div>
                        <p class="text-xs text-[#403E3B] mt-1">{{ $item->catatan ?: '-' }}</p>
                        <p class="text-[10px] text-[#66625C] mt-0.5">Oleh: {{ $item->aktor?->name ?? 'Sistem' }}</p>
                    </li>
                @empty
                    <li class="ml-6 text-xs text-[#66625C]">Belum ada riwayat aktivitas.</li>
                @endforelse
            </ol>
        </div>
    </div>
</x-layouts.app>
