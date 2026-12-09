@props([
    'peminjaman',
])

@php
    use App\Enums\PeranKode;
    use App\Enums\StatusPeminjamanRuangan;

    $user = auth()->user();
    $status = $peminjaman->status instanceof \BackedEnum
        ? $peminjaman->status
        : StatusPeminjamanRuangan::tryFrom((string) $peminjaman->status);

    $dalamTahapPenggunaan = in_array($status, [
        StatusPeminjamanRuangan::Disetujui,
        StatusPeminjamanRuangan::Digunakan,
        StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
    ], true);

    $bisaVerifikasi = $user && $user->can('verifikasiSelesai', $peminjaman) && $dalamTahapPenggunaan;

    $isKalab = $user && $user->punyaPeran(PeranKode::Dosen) && ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin]);
    $prefix = $isKalab ? 'dasbor.dosen.laboratorium' : 'dasbor.admin-fakultas.sarpras';

    $ruteVerifikasiSelesai = route("{$prefix}.ruangan.verifikasi-selesai", $peminjaman);
    $ruteTolakSwafoto = route("{$prefix}.ruangan.tolak-swafoto", $peminjaman);

    $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
    $revisiSelesai = in_array($status, [StatusPeminjamanRuangan::Disetujui, StatusPeminjamanRuangan::Digunakan], true)
        && ($penilaian['selfie_selesai']['status'] ?? null) === 'revisi'
        ? ($penilaian['selfie_selesai']['catatan'] ?? null)
        : null;
@endphp

@if($bisaVerifikasi)
    <div
        id="seksi-verifikasi-penggunaan"
        class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs scroll-mt-24"
        x-data="{
            modalVerifikasi: false,
            modalTolakFoto: false,
            catatanVerifikasi: '',
            catatanTolakFoto: '',
            bukaTolak() {
                this.catatanTolakFoto = '';
                this.modalTolakFoto = true;
            }
        }"
    >
        <div class="border-b border-[#E5E0D8] pb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Verifikasi Penggunaan &amp; Swafoto Ruangan</h4>
                <p class="text-xs text-neutral-500 mt-0.5">
                    @if($status === StatusPeminjamanRuangan::MenungguVerifikasiSelesai)
                        Pemohon telah mengunggah swafoto selesai penggunaan. Periksa bukti foto serta kondisi ruangan, lalu sahkan penyelesaian atau tolak foto untuk perbaikan.
                    @elseif($revisiSelesai)
                        Swafoto selesai penggunaan sebelumnya ditolak. Menunggu pemohon mengunggah ulang swafoto selesai di lokasi ruangan.
                    @else
                        Permohonan telah disetujui dan disposisi terbit. Menunggu pemohon mengunggah swafoto selesai penggunaan setelah kegiatan berakhir.
                    @endif
                </p>
            </div>
            <x-lencana-status :status="$peminjaman->status" />
        </div>

        @if($revisiSelesai)
            <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                <span class="font-bold block">Swafoto Selesai Ditolak — Menunggu Foto Ulang Pemohon:</span>
                <p>{{ $revisiSelesai }}</p>
            </div>
        @endif

        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#E5E0D8] space-y-2 text-xs">
            <span class="font-semibold text-[#191919] block">Swafoto Selesai Penggunaan</span>
            @if($peminjaman->selfie_selesai_berkas_id)
                <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block">
                    <img
                        src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}"
                        alt="Swafoto Selesai Penggunaan"
                        class="max-h-56 w-auto rounded-xl border border-[#C9C5BE] bg-white object-contain"
                    >
                    <span class="mt-1 block text-[11px] text-[#BB080B] font-semibold">Buka foto ukuran penuh</span>
                </a>
                <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
            @else
                <p class="p-3 rounded-xl bg-white border border-dashed border-[#C9C5BE] text-neutral-500">Belum diunggah</p>
            @endif
        </div>

        @if($status !== StatusPeminjamanRuangan::MenungguVerifikasiSelesai)
            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/50 border border-[#E5E0D8] text-xs text-neutral-600">
                Menunggu pemohon mengunggah swafoto selesai penggunaan ruangan. Tombol verifikasi penyelesaian dan penolakan swafoto akan aktif otomatis setelah pemohon mengunggah swafoto.
            </div>
        @else
            <div class="pt-3 border-t border-[#E5E0D8] space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-neutral-700 mb-1">Catatan Pemeriksaan Fisik Ruangan (Opsional)</label>
                    <textarea
                        x-model="catatanVerifikasi"
                        rows="2"
                        maxlength="500"
                        class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs focus:border-[#BB080B] outline-none"
                        placeholder="Contoh: Ruangan bersih, proyektor dan AC dalam kondisi mati dan baik..."
                    ></textarea>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="modalVerifikasi = true"
                        class="min-h-[44px] px-5 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#16522a] text-white text-xs font-bold transition-colors"
                    >
                        Sahkan &amp; Selesaikan
                    </button>

                    @if($peminjaman->selfie_selesai_berkas_id)
                        <button
                            type="button"
                            @click="bukaTolak()"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors"
                        >
                            Tolak Swafoto Selesai (Minta Foto Ulang)
                        </button>
                    @endif
                </div>
            </div>

            <!-- Modal Konfirmasi Verifikasi Selesai -->
            <div x-show="modalVerifikasi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @keydown.escape.window="modalVerifikasi = false">
                <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4" @click.stop>
                    <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Verifikasi Penggunaan Ruangan</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Sahkan penyelesaian peminjaman ruangan <span class="font-mono font-bold text-[#191919]">{{ $peminjaman->nomor_peminjaman }}</span>? Status akan berubah menjadi <strong>Selesai</strong>.
                    </p>
                    <form method="POST" action="{{ $ruteVerifikasiSelesai }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="catatan_admin" :value="catatanVerifikasi">
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="modalVerifikasi = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                            <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold">Ya, Sahkan Selesai</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Tolak Swafoto Selesai (Minta Foto Ulang) -->
            <div x-show="modalTolakFoto" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @keydown.escape.window="modalTolakFoto = false">
                <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4 border border-[#BB080B]/30" @click.stop>
                    <h3 class="text-sm font-bold text-[#BB080B]">Tolak Swafoto Selesai Penggunaan</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Foto swafoto akan ditolak dan pemohon diminta mengambil ulang foto sesuai catatan perbaikan Anda.
                    </p>
                    <form method="POST" action="{{ $ruteTolakSwafoto }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="tahap" value="selesai">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Perbaikan Foto <span class="text-[#BB080B]">*</span></label>
                            <textarea
                                name="catatan_penolakan"
                                x-model="catatanTolakFoto"
                                required
                                minlength="5"
                                maxlength="500"
                                rows="3"
                                class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus:border-[#BB080B] outline-none"
                                placeholder="Contoh: Foto buram dan kondisi ruangan tidak terlihat, mohon ambil ulang di dalam ruangan..."
                            ></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="modalTolakFoto = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Batal</button>
                            <button type="submit" :disabled="catatanTolakFoto.trim().length < 5" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold disabled:opacity-50 disabled:cursor-not-allowed">Kirim Penolakan Foto</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endif
