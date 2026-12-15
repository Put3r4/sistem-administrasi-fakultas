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
    $statusValue = $peminjaman->status instanceof \BackedEnum ? $peminjaman->status->value : (string) $peminjaman->status;
    $sedangDiajukan = $statusValue === 'diajukan';
    $slots = PenilaianBerkasPeminjaman::slotTersedia($peminjaman);
    $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
    $bisaSetujui = $jenis !== 'inventaris' || (bool) $peminjaman->selfie_mulai_berkas_id;
    $adaRevisi = PenilaianBerkasPeminjaman::adaYangPerluRevisi($penilaian);
    $ruteNilai = route("{$prefix}.{$jenis}.nilai-berkas", $peminjaman);
    $ruteSetujui = route("{$prefix}.{$jenis}.setujui", $peminjaman);
    $ruteTolak = route("{$prefix}.{$jenis}.tolak", $peminjaman);
@endphp

@if($bisaPutuskan && $sedangDiajukan)
    <div id="seksi-penilaian-berkas" class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs scroll-mt-24">
        <div class="border-b border-[#E5E0D8] pb-3">
            <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Penilaian Berkas</h4>
            <p class="text-xs text-neutral-500 mt-0.5">
                Periksa berkas. Tandai <strong>Revisi Berkas</strong> hanya pada butir yang bermasalah (catatan wajib). Keputusan akhir lewat <strong>Setujui</strong> atau <strong>Kembalikan untuk Revisi</strong>.
            </p>
        </div>

        @if(session('status_berkas'))
            <x-alert tipe="sukses" :pesan="session('status_berkas')" bisa-ditutup />
        @endif

        @if($slots === [])
            <p class="text-xs text-neutral-500 italic">Tidak ada berkas yang diunggah pada permohonan ini. Anda dapat langsung menyetujui atau mengembalikan ke pemohon dengan catatan umum.</p>
        @else
            <div class="space-y-3">
                @foreach($slots as $slot)
                    @php
                        $item = PenilaianBerkasPeminjaman::ambilSlot($penilaian, $slot['kunci']);
                        $statusSlot = $item['status'] ?? null;
                    @endphp
                    <div class="p-4 rounded-xl border border-[#C9C5BE] bg-white flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="space-y-1.5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <strong class="text-xs text-[#191919]">{{ $slot['label'] }}</strong>
                                @if($statusSlot === 'revisi')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">Perlu Revisi</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F0EDE8] text-neutral-600 border border-[#C9C5BE]">Belum Ditandai</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-xs text-neutral-600">
                                <a href="{{ route('berkas.lihat', $slot['berkas_id']) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka Dokumen ]</a>
                                <a href="{{ route('berkas.unduh', $slot['berkas_id']) }}" class="text-neutral-600 hover:underline">Unduh</a>
                            </div>
                            @if(($item['catatan'] ?? null) && $statusSlot === 'revisi')
                                <div class="mt-2 text-xs p-2.5 rounded-lg bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                    <strong>Catatan Revisi:</strong> {{ $item['catatan'] }}
                                </div>
                            @endif
                        </div>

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
                    </div>
                @endforeach
            </div>
        @endif

        <div class="pt-3 border-t border-[#E5E0D8] space-y-3">
            <p class="text-xs text-neutral-600">
                @if(! $bisaSetujui)
                    Catatan: swafoto pemohon wajib ada sebelum verifikasi peminjaman dapat disetujui.
                @elseif($adaRevisi)
                    Terdapat berkas bertanda Perlu Revisi. Gunakan <strong>Kembalikan untuk Revisi</strong> agar pemohon memperbaiki sesuai catatan.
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
                                    Wajib menandai minimal satu berkas sebagai Revisi Berkas. Catatan per berkas digabung otomatis bila kolom ini dikosongkan.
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
            </div>
        </div>
    </div>
@endif
