@props([
    'peminjaman',
    'jenis' => 'inventaris', // inventaris|ruangan
])

@php
    use App\Enums\PeranKode;
    use App\Support\PenilaianBerkasPeminjaman;

    $user = auth()->user();
    $isKalab = $user && $user->punyaPeran(PeranKode::Dosen) && ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin]);
    $prefix = $isKalab ? 'dasbor.dosen.laboratorium' : 'dasbor.admin-fakultas.sarpras';
    $bisaPutuskan = $user && $user->can('setujui', $peminjaman);
    $bisaBatalkanPetugas = $user && $user->can('batalkanOlehPetugas', $peminjaman);
    $statusValue = $peminjaman->status instanceof \BackedEnum ? $peminjaman->status->value : (string) $peminjaman->status;
    $sedangDiajukan = $statusValue === 'diajukan';
    $bisaNilai = $bisaPutuskan && $sedangDiajukan;
    $slotsAktif = PenilaianBerkasPeminjaman::slotTersedia($peminjaman);
    $kunciAktif = collect($slotsAktif)->pluck('kunci')->all();
    $slots = PenilaianBerkasPeminjaman::slotUntukTampilan($peminjaman);
    $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
    $bisaSetujui = $jenis !== 'inventaris' || (bool) $peminjaman->selfie_mulai_berkas_id;
    $adaRevisi = PenilaianBerkasPeminjaman::adaYangPerluRevisi($penilaian);
    $ruteNilai = route("{$prefix}.{$jenis}.nilai-berkas", $peminjaman);
    $ruteSetujui = route("{$prefix}.{$jenis}.setujui", $peminjaman);
    $ruteTolak = route("{$prefix}.{$jenis}.tolak", $peminjaman);
    $ruteBatalkan = route("{$prefix}.{$jenis}.batalkan", $peminjaman);
    $tampilkanSeksi = $slots !== [] || $bisaNilai;
    $semuaBerkasSlotIds = collect($slots)
        ->flatMap(function (array $slot) use ($penilaian): array {
            $item = PenilaianBerkasPeminjaman::ambilSlot($penilaian, $slot['kunci']);

            return array_values(array_filter([
                (int) $slot['berkas_id'],
                isset($item['berkas_id']) ? (int) $item['berkas_id'] : null,
            ]));
        })
        ->unique()
        ->values()
        ->all();
    $petaBerkasSlot = $semuaBerkasSlotIds !== []
        ? \App\Models\Berkas::query()->whereIn('id', $semuaBerkasSlotIds)->get()->keyBy('id')
        : collect();
@endphp

@if($tampilkanSeksi)
    <div id="seksi-penilaian-berkas" class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs scroll-mt-24">
        <div class="border-b border-[#E5E0D8] pb-3">
            <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Penilaian Berkas</h4>
            @unless($bisaNilai)
                <p class="text-xs text-neutral-500 mt-0.5">
                    Riwayat penilaian berkas (termasuk yang tidak direvisi dan yang dikembalikan) ditampilkan lengkap di bawah.
                </p>
            @endunless
        </div>

        @if(session('status_berkas'))
            <x-alert tipe="sukses" :pesan="session('status_berkas')" bisa-ditutup />
        @endif

        @if($slots === [])
            <p class="text-xs text-neutral-500 italic">Tidak ada berkas yang diunggah pada permohonan ini.@if($bisaNilai) Anda dapat langsung menyetujui atau mengembalikan ke pemohon dengan catatan umum.@endif</p>
        @else
            <div class="space-y-3">
                @foreach($slots as $slot)
                    @php
                        $item = PenilaianBerkasPeminjaman::ambilSlot($penilaian, $slot['kunci']);
                        $statusSlot = $item['status'] ?? null;
                        $berkasLamaId = isset($item['berkas_id']) ? (int) $item['berkas_id'] : null;
                        $berkasBaruId = (int) $slot['berkas_id'];
                        $adaArsipDikembalikan = $statusSlot === PenilaianBerkasPeminjaman::STATUS_DIKEMBALIKAN && $berkasLamaId;
                        $adaVersiDikembalikan = $adaArsipDikembalikan && $berkasLamaId !== $berkasBaruId;
                        $direvisiPemohon = $berkasLamaId
                            && $berkasLamaId !== $berkasBaruId
                            && $statusSlot !== PenilaianBerkasPeminjaman::STATUS_REVISI;
                        $adalahTetap = $statusSlot === PenilaianBerkasPeminjaman::STATUS_TETAP
                            || ($statusSlot === PenilaianBerkasPeminjaman::STATUS_DIKEMBALIKAN && ! $direvisiPemohon && $berkasLamaId === $berkasBaruId);
                    @endphp
                    <div class="p-4 rounded-xl border border-[#C9C5BE] bg-white flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <strong class="text-xs text-[#191919]">{{ $slot['label'] }}</strong>
                                @if($statusSlot === 'revisi')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">Perlu Revisi</span>
                                @elseif($direvisiPemohon)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">Direvisi pemohon</span>
                                @elseif($adalahTetap)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E8EEF5] text-[#1B4D89] border border-[#B7C9DE]">Tidak direvisi</span>
                                @elseif($statusSlot === 'dikembalikan')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F0EDE8] text-neutral-700 border border-[#C9C5BE]">Dikembalikan</span>
                                @elseif($statusSlot === 'sesuai')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">Sesuai</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F0EDE8] text-neutral-600 border border-[#C9C5BE]">Belum Ditandai</span>
                                @endif
                            </div>
                            <div class="space-y-2.5 pt-1">
                                @php
                                    $berkasLamaModel = $berkasLamaId ? ($petaBerkasSlot[$berkasLamaId] ?? null) : null;
                                    $berkasBaruModel = $petaBerkasSlot[$berkasBaruId] ?? null;
                                @endphp
                                @if($adaVersiDikembalikan)
                                    <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/70 p-3 text-xs text-carbon-muted">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-carbon-body">
                                                @if($berkasLamaModel)
                                                    Versi {{ $berkasLamaModel->versi }} · Dikembalikan
                                                @else
                                                    Dikembalikan
                                                @endif
                                            </span>
                                        </div>
                                        @if($berkasLamaModel)
                                            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                                <span class="font-medium text-carbon break-all">{{ $berkasLamaModel->nama_asli }}</span>
                                                <span class="font-mono text-carbon-muted tabular-nums">({{ number_format(((int) $berkasLamaModel->ukuran) / 1024 / 1024, 2) }} MB)</span>
                                            </div>
                                        @endif
                                        <x-aksi-berkas
                                            :lihat-url="route('berkas.lihat', $berkasLamaId)"
                                            :unduh-url="route('berkas.unduh', $berkasLamaId)"
                                            label-lihat="Buka Versi Lama"
                                            sekunder
                                        />
                                    </div>
                                @elseif($statusSlot === 'tetap' && $berkasLamaId && $berkasLamaId !== $berkasBaruId)
                                    <div class="space-y-2 rounded-md border border-status-info-border bg-status-info-bg/70 p-3 text-xs text-carbon-muted">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="rounded-sm border border-status-info-border bg-status-info-bg px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-status-info">
                                                @if($berkasLamaModel)
                                                    Versi {{ $berkasLamaModel->versi }} · Versi sebelumnya
                                                @else
                                                    Versi sebelumnya
                                                @endif
                                            </span>
                                        </div>
                                        @if($berkasLamaModel)
                                            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                                <span class="font-medium text-carbon break-all">{{ $berkasLamaModel->nama_asli }}</span>
                                                <span class="font-mono text-carbon-muted tabular-nums">({{ number_format(((int) $berkasLamaModel->ukuran) / 1024 / 1024, 2) }} MB)</span>
                                            </div>
                                        @endif
                                        <x-aksi-berkas
                                            :lihat-url="route('berkas.lihat', $berkasLamaId)"
                                            :unduh-url="route('berkas.unduh', $berkasLamaId)"
                                            label-lihat="Buka"
                                            sekunder
                                        />
                                    </div>
                                @endif
                                <div class="space-y-2 rounded-md border {{ $direvisiPemohon ? 'border-status-success-border bg-status-success-bg/30' : 'border-slate-subtle bg-surface' }} p-3 text-xs text-carbon-muted">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        @if($direvisiPemohon)
                                            <span class="rounded-sm border border-status-success-border bg-status-success-bg px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-status-success">
                                                @if($berkasBaruModel)
                                                    Versi {{ $berkasBaruModel->versi }} · Unggahan baru
                                                @else
                                                    Unggahan baru
                                                @endif
                                            </span>
                                        @elseif($statusSlot === 'tetap')
                                            <span class="rounded-sm border border-status-info-border bg-status-info-bg px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-status-info">
                                                Tetap dipakai
                                            </span>
                                        @elseif($berkasBaruModel)
                                            <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-carbon-muted">
                                                Versi {{ $berkasBaruModel->versi }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($berkasBaruModel)
                                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <span class="font-medium text-carbon break-all">{{ $berkasBaruModel->nama_asli }}</span>
                                            <span class="font-mono text-carbon-muted tabular-nums">({{ number_format(((int) $berkasBaruModel->ukuran) / 1024 / 1024, 2) }} MB)</span>
                                        </div>
                                    @endif
                                    <x-aksi-berkas
                                        :lihat-url="route('berkas.lihat', $berkasBaruId)"
                                        :unduh-url="route('berkas.unduh', $berkasBaruId)"
                                    />
                                </div>
                            </div>
                            @if(($item['catatan'] ?? null) && in_array($statusSlot, ['revisi', 'dikembalikan'], true))
                                <div class="rounded-md border border-status-warning-border bg-status-warning-bg p-3 text-xs text-status-warning">
                                    <strong>Catatan Revisi:</strong> {{ $item['catatan'] }}
                                </div>
                            @endif
                        </div>

                        @if($bisaNilai && in_array($slot['kunci'], $kunciAktif, true))
                            <div class="flex items-center gap-2 shrink-0">
                                <div x-data="{ bukaModal: false }">
                                    <button type="button" @click="bukaModal = true" class="min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold {{ $statusSlot === 'revisi' ? 'bg-[#945B00] text-white' : 'border border-[#945B00] text-[#945B00] hover:bg-amber-50' }} transition-colors">
                                        Revisi Berkas
                                    </button>
                                    <div x-show="bukaModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                                        <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                            <h3 class="text-sm font-bold text-[#191919]">Catatan Revisi Berkas</h3>
                                            <p class="text-xs text-neutral-500">Jelaskan bagian yang perlu diperbaiki pada {{ $slot['label'] }}:</p>
                                            <form method="POST" action="{{ $ruteNilai }}" class="space-y-4">
                                                @csrf
                                                <input type="hidden" name="kunci" value="{{ $slot['kunci'] }}">
                                                <input type="hidden" name="status" value="revisi">
                                                <textarea name="catatan_revisi" rows="3" required minlength="5" class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]" placeholder="Contoh: Scan surat buram, unggah ulang versi berwarna...">{{ $item['catatan'] ?? '' }}</textarea>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="bukaModal = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-[#C9C5BE]">Batal</button>
                                                    <button type="submit" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl bg-[#945B00] text-white font-semibold">Simpan Catatan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                @if($statusSlot === 'revisi')
                                    <form method="POST" action="{{ $ruteNilai }}">
                                        @csrf
                                        <input type="hidden" name="kunci" value="{{ $slot['kunci'] }}">
                                        <input type="hidden" name="status" value="batal">
                                        <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors">
                                            Batalkan Tanda
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($bisaNilai)
            <div class="pt-3 border-t border-[#E5E0D8] space-y-3">
                <p class="text-xs text-neutral-600">
                    @if(! $bisaSetujui)
                        Catatan: swafoto pemohon wajib ada sebelum verifikasi peminjaman dapat disetujui.
                    @elseif($adaRevisi)
                        Terdapat berkas bertanda Perlu Revisi. Gunakan <strong>Kembalikan untuk Revisi</strong> agar pemohon memperbaiki sesuai catatan. Berkas bertanda Tidak direvisi tetap dipakai.
                    @elseif($jenis === 'inventaris')
                        <strong>Setujui</strong> akan menandai semua berkas Sesuai dan langsung ke status <strong>Dipinjam</strong>. Atau kembalikan ke pemohon jika ada yang perlu diperbaiki.
                    @else
                        <strong>Setujui</strong> akan menandai semua berkas Sesuai sekaligus. Atau kembalikan ke pemohon jika ada yang perlu diperbaiki.
                    @endif
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <div x-data="{ buka: false }">
                        <button
                            type="button"
                            @click="buka = true"
                            @if(! $bisaSetujui) disabled @endif
                            class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#16522a] text-white text-xs font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Setujui
                        </button>
                        <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Persetujuan</h3>
                                <p class="text-xs text-neutral-600">
                                    Setujui permohonan {{ $peminjaman->nomor_peminjaman }}? Semua berkas akan otomatis ditandai Sesuai.
                                </p>
                                <form method="POST" action="{{ $ruteSetujui }}" class="flex justify-end gap-2">
                                    @csrf
                                    <button type="button" @click="buka = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                                    <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold">Ya</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div x-data="{ buka: false }">
                        <button type="button" @click="buka = true" class="min-h-[40px] px-4 py-2 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors">
                            Kembalikan untuk Revisi
                        </button>
                        <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Kembalikan untuk Revisi</h3>
                                <p class="text-xs text-neutral-600">
                                    Kembalikan permohonan {{ $peminjaman->nomor_peminjaman }} ke pemohon?
                                    @if($slots !== [])
                                        Wajib menandai minimal satu berkas sebagai Revisi Berkas. Berkas lain otomatis ditandai Tidak direvisi dan tetap dipakai.
                                    @else
                                        Isi catatan perbaikan untuk pemohon (wajib karena tidak ada berkas terunggah).
                                    @endif
                                </p>
                                <form method="POST" action="{{ $ruteTolak }}" class="space-y-3">
                                    @csrf
                                    <textarea name="alasan_penolakan" rows="3" @if($slots === []) required minlength="5" @endif class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs" placeholder="Catatan perbaikan untuk pemohon..."></textarea>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="buka = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                                        <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold">Ya</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    @if($bisaBatalkanPetugas)
                        <div x-data="{ buka: false }">
                            <button type="button" @click="buka = true" class="min-h-[40px] px-4 py-2 rounded-xl border border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] hover:bg-[#BB080B] hover:text-white text-xs font-bold transition-colors">
                                Batalkan Permohonan
                            </button>
                            <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                                <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4 border-2 border-[#BB080B]">
                                    <h3 class="text-sm font-bold text-[#BB080B]">Batalkan Permohonan Permanen</h3>
                                    <p class="text-xs text-neutral-600 leading-relaxed">
                                        Permohonan {{ $peminjaman->nomor_peminjaman }} akan berstatus <strong>Dibatalkan</strong>.
                                        @if($peminjaman->dokumen_id)
                                            Lembar disposisi ber-QR (jika ada) ikut dicabut permanen.
                                        @endif
                                        Tindakan ini tidak dapat dibatalkan.
                                    </p>
                                    <form method="POST" action="{{ $ruteBatalkan }}" class="space-y-3">
                                        @csrf
                                        <textarea name="alasan_pembatalan" rows="3" required minlength="5" maxlength="1000" class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]" placeholder="Alasan pembatalan (wajib, min. 5 karakter)..."></textarea>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="buka = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                                            <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold">Ya, Batalkan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endif
