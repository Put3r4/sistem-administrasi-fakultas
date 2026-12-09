@php
    use App\Enums\StatusPeminjamanInventaris as StatusInv;

    $adalahPemilik = (int) $peminjaman->user_id === (int) auth()->id();
    $bisaAjukanPengembalian = $adalahPemilik && in_array($peminjaman->status, [StatusInv::Dipinjam, StatusInv::Terlambat], true);
    $menungguVerifikasiKembali = in_array($peminjaman->status, [StatusInv::Dikembalikan, StatusInv::MenungguKonfirmasi], true);
    $tampilkanBukti = $peminjaman->selfie_mulai_berkas_id || $peminjaman->selfie_selesai_berkas_id;
@endphp

@if($errors->any())
    <x-alert tipe="bahaya" judul="Swafoto belum dapat diproses:">
        <ul class="list-disc pl-5 space-y-1 text-xs">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif

@if($bisaAjukanPengembalian)
    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4 text-xs">
        <div class="border-b border-[#C9C5BE] pb-3">
            <h2 class="text-base font-bold text-[#191919]">Pengembalian Barang</h2>
            <p class="text-xs text-neutral-500 mt-0.5">
                Kirim permintaan pengembalian beserta swafoto barang dan kelengkapan. Petugas akan memverifikasi kelengkapan.
            </p>
        </div>

        <x-kamera-swafoto
            :action="route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.selfie-selesai' : 'dasbor.dosen.peminjaman-inventaris.selfie-selesai', $peminjaman->id)"
            tombol="Kirim Pengembalian + Swafoto"
            petunjuk="Ambil swafoto bersama barang dan kelengkapannya."
        />
    </div>
@elseif($menungguVerifikasiKembali && $adalahPemilik)
    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs text-xs">
        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00]">
            Permintaan pengembalian dan swafoto sudah dikirim. Menunggu petugas memeriksa barang dan mengesahkan pengembalian.
        </div>
    </div>
@endif

@if($tampilkanBukti)
    <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-3 text-xs">
        <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Swafoto Terunggah</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach([['Swafoto Pengajuan', $peminjaman->selfie_mulai_berkas_id, $peminjaman->selfieMulai], ['Swafoto Pengembalian', $peminjaman->selfie_selesai_berkas_id, $peminjaman->selfieSelesai]] as [$labelFoto, $idFoto, $berkasFoto])
                <div class="space-y-1.5">
                    <span class="font-semibold text-[#191919] block">{{ $labelFoto }}</span>
                    @if($idFoto)
                        <a href="{{ route('berkas.lihat', $idFoto) }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ route('berkas.lihat', $idFoto) }}" alt="{{ $labelFoto }}" class="max-h-48 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain">
                        </a>
                        <x-meta-swafoto :berkas="$berkasFoto" />
                    @else
                        <p class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-dashed border-[#C9C5BE] text-neutral-500">Belum diunggah</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
