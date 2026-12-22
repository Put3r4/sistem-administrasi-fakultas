<x-layouts.app>
    <x-slot:title>Tinjau Pengajuan {{ $pengajuan->nomor_tiket ?? '' }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan', 'url' => route('dasbor.dosen.tugas-jabatan')],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail Pengajuan']
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
        ];
        $formData = $snapshot['data_form'] ?? [];
        $rincianForm = $rincianForm ?? $pengajuan->rincianFormUntukTampilan(['kontak_simpan', 'whatsapp_simpan']);
        $linimasaData = $pengajuan->linimasa
            ->map(fn ($l) => $pengajuan->formatEntriLinimasa($l))
            ->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket ?? 'TANPA TIKET' }}
                    </span>
                    <x-badge :status="$pengajuan->status->value" />
                </div>
                <h1 class="text-xl font-extrabold text-[#191919] mt-2">{{ $layanan->nama }}</h1>
                <p class="text-xs text-neutral-500">
                    Pemohon: <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                    ({{ $pemohonData['nim'] ?? '-' }} &bull; {{ $pemohonData['prodi'] ?? '-' }})
                </p>
            </div>
            <a
                href="{{ route('dasbor.dosen.tugas-jabatan') }}"
                class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] shrink-0"
            >
                &larr; Kembali ke Tugas Jabatan
            </a>
        </div>

        <!-- Panel Verifikasi Yudisium (Khusus Dosen PA) -->
        @if(($bisaVerifikasiYudisium ?? false) && $pengajuan->yudisium)
            @php
                $yud = $pengajuan->yudisium;
            @endphp
            <div class="bg-white p-6 rounded-2xl border-2 border-[#BB080B]/40 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#C9C5BE] pb-3">
                    <div>
                        <h2 class="text-base font-extrabold text-[#191919]">Verifikasi Yudisium (Dosen PA)</h2>
                        <p class="text-xs text-neutral-500">Isi checklist Surat Persetujuan Yudisium agar mahasiswa dapat mencetak dokumen untuk TTD basah.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $yud->status_pa === 'Disetujui' ? 'bg-[#EAF5EA] text-[#1E6B37]' : ($yud->status_pa === 'Ditolak' ? 'bg-[#FDE8E8] text-[#BB080B]' : 'bg-[#FEF7E8] text-[#945B00]') }}">
                        Status PA: {{ $yud->status_pa }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-neutral-600">
                        Checklist lengkap tersedia di halaman Verifikasi Yudisium (IPK/SKS riil, kurikulum, dan keputusan PA).
                    </p>
                    <a
                        href="{{ route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan) }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors inline-flex items-center justify-center"
                    >
                        Buka Checklist PA
                    </a>
                </div>
            </div>
        @endif

        <!-- Rincian Formulir & Berkas -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Rincian Isian Permohonan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        @foreach($rincianForm as $item)
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                                <span class="text-neutral-500 block {{ $item['gunakan_capitalize'] ? 'capitalize' : '' }} text-[11px]">{{ $item['label'] }}</span>
                                <strong class="text-[#191919] mt-0.5 block">{{ $item['nilai'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                @php
                    $persyaratanPemohon = $layanan->persyaratan->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin);
                @endphp
                @if($persyaratanPemohon->count() > 0)
                    <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                        <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Berkas Persyaratan</h2>
                        <div class="space-y-3 text-xs">
                            @foreach($persyaratanPemohon as $syarat)
                                @php
                                    $berkasItem = $berkasAktif[$syarat->id] ?? null;
                                    $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                                @endphp
                                <div class="p-3.5 rounded-xl border border-slate-warm bg-surface flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="font-bold text-carbon">{{ $syarat->nama_persyaratan }}</div>
                                        <div class="text-[11px] text-carbon-muted">
                                            Status: {{ $statusItem?->status?->value ?? 'Menunggu' }}
                                        </div>
                                        @if($berkasItem)
                                            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 text-[11px] text-carbon-muted pt-0.5">
                                                <span class="font-medium text-carbon break-all">{{ $berkasItem->nama_asli }}</span>
                                                <span class="font-mono tabular-nums">({{ $berkasItem->ukuranTerformat() }})</span>
                                            </div>
                                        @endif
                                    </div>
                                    @if($berkasItem)
                                        <x-aksi-berkas
                                            :lihat-url="route('berkas.lihat', $berkasItem->id)"
                                            :unduh-url="route('berkas.unduh', $berkasItem->id)"
                                            label-lihat="Lihat Berkas"
                                            class="shrink-0"
                                        />
                                    @else
                                        <span class="text-carbon-muted italic shrink-0">Belum diunggah</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 space-y-6">
                <!-- Catatan Internal Pejabat Prodi / Pembimbing -->
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Catatan Internal &amp; Rekomendasi</h2>

                    @if($pengajuan->status === \App\Enums\StatusPengajuan::Draf)
                        <p class="text-xs text-neutral-500">
                            Catatan internal untuk Admin Fakultas dapat ditambahkan setelah pengajuan diajukan ke fakultas.
                        </p>
                    @else
                        <form action="{{ route('dasbor.dosen.tugas.pengajuan.catatan', $pengajuan->id) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <textarea
                                name="catatan"
                                rows="3"
                                required
                                minlength="3"
                                placeholder="Tambahkan catatan rekomendasi/tindak lanjut internal untuk Admin Fakultas..."
                                class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            ></textarea>
                            <button
                                type="submit"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-[#BB080B] text-white font-semibold transition-colors"
                            >
                                Simpan Catatan Internal
                            </button>
                        </form>
                    @endif

                    @if($pengajuan->catatanInternal->isNotEmpty())
                        <div class="space-y-2 pt-2 border-t border-[#C9C5BE]/60">
                            @foreach($pengajuan->catatanInternal as $cat)
                                <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 text-xs space-y-1">
                                    <div class="flex items-center justify-between text-[11px] text-neutral-500">
                                        <strong class="text-[#191919]">{{ $cat->user?->nama ?? 'Dosen/Admin' }}</strong>
                                        <span class="font-mono">{{ $cat->created_at?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <p class="text-neutral-800">{{ $cat->catatan }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Linimasa -->
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Linimasa Pengajuan</h2>
                    <x-linimasa :items="$linimasaData" />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
