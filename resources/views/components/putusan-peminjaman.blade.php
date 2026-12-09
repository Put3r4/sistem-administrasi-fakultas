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
                        <div class="space-y-1.5 flex-1">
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
                            <div class="space-y-2 pt-1">
                                @if($adaVersiDikembalikan)
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-600 p-2 rounded-lg bg-[#F0EDE8]/70 border border-[#C9C5BE]">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-700">Dikembalikan</span>
                                        <a href="{{ route('berkas.lihat', $berkasLamaId) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka versi lama ]</a>
                                        <a href="{{ route('berkas.unduh', $berkasLamaId) }}" class="text-neutral-600 hover:underline">Unduh</a>
                                    </div>
                                @elseif($statusSlot === 'tetap' && $berkasLamaId && $berkasLamaId !== $berkasBaruId)
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-600 p-2 rounded-lg bg-[#E8EEF5]/70 border border-[#B7C9DE]">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#1B4D89]/10 text-[#1B4D89]">Versi sebelumnya</span>
                                        <a href="{{ route('berkas.lihat', $berkasLamaId) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka ]</a>
                                        <a href="{{ route('berkas.unduh', $berkasLamaId) }}" class="text-neutral-600 hover:underline">Unduh</a>
                                    </div>
                                @endif
                                <div class="flex items-center gap-3 text-xs text-neutral-600">
                                    @if($direvisiPemohon)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">Unggahan baru</span>
                                    @elseif($statusSlot === 'tetap')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#E8EEF5] text-[#1B4D89] border border-[#B7C9DE]">Tetap dipakai</span>
                                    @endif
                                    <a href="{{ route('berkas.lihat', $berkasBaruId) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka Dokumen ]</a>
                                    <a href="{{ route('berkas.unduh', $berkasBaruId) }}" class="text-neutral-600 hover:underline">Unduh</a>
                                </div>
                            </div>
                            @if(($item['catatan'] ?? null) && in_array($statusSlot, ['revisi', 'dikembalikan'], true))
                                <div class="mt-2 text-xs p-2.5 rounded-lg bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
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
