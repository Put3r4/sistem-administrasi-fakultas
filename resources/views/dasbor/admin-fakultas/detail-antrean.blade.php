<x-layouts.app>
    <x-slot:title>Verifikasi Tiket {{ $pengajuan->nomor_tiket }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas', 'url' => route('dasbor')],
            ['label' => 'Antrean Verifikasi', 'url' => route('dasbor.admin-fakultas.antrean.index')],
            ['label' => $pengajuan->nomor_tiket]
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
            'tahun_akademik' => 'Ganjil 2026/2027',
        ];
        $formData = $snapshot['data_form'] ?? [];
        
        $semuaSyaratWajibSesuai = true;
        foreach($layanan->persyaratan->where('wajib', true) as $syarat) {
            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
            if (!$statusItem || $statusItem->status->value !== 'Sesuai') {
                $semuaSyaratWajibSesuai = false;
                break;
            }
        }

        $linimasaData = $pengajuan->linimasa->map(function($l) {
            return [
                'status' => $l->status_ke ?? 'Proses',
                'judul' => $l->aksi,
                'waktu' => $l->created_at ? $l->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H:i').' WITA' : '-',
                'aktor' => $l->pelaku?->name ?? 'Sistem FRS',
                'catatan' => $l->catatan,
            ];
        })->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        <!-- Header Pengajuan & Status Penguncian -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket }}
                    </span>
                    <x-badge :status="$pengajuan->status->value" />
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] mt-2">
                    {{ $layanan->nama }}
                </h1>
                <p class="text-xs text-neutral-500">
                    Pemohon: <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? $pengajuan->user?->name }}</strong>
                    &bull; NIM: <span class="font-mono text-[#191919]">{{ $pemohonData['nim'] ?? '-' }}</span>
                    &bull; Masuk: <span class="font-medium text-[#191919]">{{ $pengajuan->created_at ? $pengajuan->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="text-xs text-neutral-500">
                    Diproses oleh: <strong class="text-[#191919]">{{ $pengajuan->diprosesOleh?->name ?? Auth::user()->name }}</strong>
                </span>
                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.lepas-kunci', $pengajuan->id) }}">
                    @csrf
                    <button 
                        type="submit" 
                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Lepas Kunci
                    </button>
                </form>
            </div>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                <div class="font-bold">Perhatian:</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ================= SEKSI 1: RINGKASAN FORMULIR & DATA SNAPSHOT ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Ringkasan Biodata & Permohonan Pemohon</h2>
                    <p class="text-xs text-neutral-500">Snapshot data akademik saat permohonan diserahkan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Nama Mahasiswa:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">NIM:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['nim'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Program Studi:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['prodi'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Semester Berjalan:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['semester'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Tahun Akademik:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['tahun_akademik'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Nomor WhatsApp:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['kontak_cetak'] ?? $pemohonData['whatsapp_cetak'] ?? '-' }}</strong>
                </div>
            </div>

            <!-- Isian Form Spesifik -->
            @if(!empty($formData))
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Rincian Isian Formulir</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach($formData as $k => $v)
                            @if(!in_array($k, ['nama', 'nim', 'prodi', 'semester', 'tahun_akademik', 'anggota_kelompok', 'kontak_simpan', 'kontak_cetak', 'whatsapp_simpan', 'whatsapp_cetak']) && !is_array($v))
                                <div class="p-3 rounded-xl bg-white border border-[#C9C5BE] {{ in_array($k, ['keperluan', 'alasan', 'judul']) ? 'md:col-span-2' : '' }}">
                                    <span class="text-neutral-500 block capitalize text-[11px]">{{ str_replace('_', ' ', $k) }}:</span>
                                    <span class="font-semibold text-[#191919] mt-0.5 block leading-relaxed">{{ $v }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Anggota Kelompok jika ada -->
            @if($pengajuan->anggotaKelompok->count() > 0)
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Anggota Kelompok ({{ $pengajuan->anggotaKelompok->count() }} Orang)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                        @foreach($pengajuan->anggotaKelompok as $ang)
                            <div class="p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30">
                                <div class="flex items-center justify-between">
                                    <strong class="text-[#191919]">{{ $ang->nama }}</strong>
                                    @if($ang->is_ketua)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#BB080B] text-white">Ketua</span>
                                    @endif
                                </div>
                                <span class="text-neutral-500 font-mono block mt-1">NIM: {{ $ang->nim }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- ================= SEKSI 2: PENILAIAN BERKAS PERSYARATAN ================= -->
        @if($layanan->persyaratan->count() > 0)
            <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Penilaian Berkas Persyaratan</h2>
                    <p class="text-xs text-neutral-500">Periksa dokumen fisik dan beri penilaian 'Sesuai' atau 'Tolak' untuk tiap butir.</p>
                </div>

                <div class="space-y-4">
                    @foreach($layanan->persyaratan as $syarat)
                        @php
                            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                            $berkasItem = $berkasAktif[$syarat->id] ?? null;
                            $currentStatus = $statusItem?->status?->value ?? 'Menunggu';
                        @endphp
                        <div class="p-4 rounded-xl border border-[#C9C5BE] bg-white flex flex-col md:flex-row md:items-start justify-between gap-4">
                            <div class="space-y-1.5 flex-1">
                                <div class="flex items-center gap-2">
                                    <strong class="text-xs text-[#191919]">{{ $syarat->nama_persyaratan }}</strong>
                                    @if($syarat->wajib)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-neutral-200 text-neutral-700">Wajib</span>
                                    @endif
                                    <x-badge :status="$currentStatus" ukuran="sm" />
                                </div>

                                @if($berkasItem)
                                    <div class="flex items-center gap-3 text-xs text-neutral-600 pt-1">
                                        <span class="font-medium text-[#191919]">{{ $berkasItem->nama_asli }}</span>
                                        <span class="font-mono text-neutral-500">({{ number_format($berkasItem->ukuran_kb / 1024, 2) }} MB)</span>
                                        <a href="{{ route('berkas.lihat', $berkasItem->id) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">
                                            [ Buka Dokumen ]
                                        </a>
                                        <a href="{{ route('berkas.unduh', $berkasItem->id) }}" class="text-neutral-600 hover:underline">
                                            Unduh
                                        </a>
                                    </div>
                                @else
                                    <span class="text-xs text-red-600 italic block">Pemohon belum mengunggah berkas pada slot ini.</span>
                                @endif

                                @if($statusItem && $statusItem->catatan_revisi)
                                    <div class="mt-2 text-xs p-2.5 rounded-lg bg-red-50 text-red-700 border border-red-200">
                                        <strong>Catatan Penolakan:</strong> {{ $statusItem->catatan_revisi }}
                                    </div>
                                @endif
                            </div>

                            <!-- Tombol Penilaian -->
                            <div class="flex items-center gap-2 shrink-0 pt-2 md:pt-0">
                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="Sesuai">
                                    <button 
                                        type="submit" 
                                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold {{ $currentStatus === 'Sesuai' ? 'bg-[#1E6B37] text-white' : 'border border-[#1E6B37] text-[#1E6B37] hover:bg-green-50' }} transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                    >
                                        &check; Sesuai
                                    </button>
                                </form>

                                <!-- Form Penolakan Berkas -->
                                <div x-data="{ bukaModal: false }">
                                    <button 
                                        type="button" 
                                        @click="bukaModal = true"
                                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold {{ $currentStatus === 'Ditolak' ? 'bg-[#BB080B] text-white' : 'border border-[#BB080B] text-[#BB080B] hover:bg-red-50' }} transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        &times; Tolak Butir
                                    </button>

                                    <!-- Modal Catatan Penolakan Butir -->
                                    <div 
                                        x-show="bukaModal" 
                                        x-cloak 
                                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs"
                                    >
                                        <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                            <h3 class="text-sm font-bold text-[#191919]">Alasan Penolakan Berkas</h3>
                                            <p class="text-xs text-neutral-500">Jelaskan mengapa berkas {{ $syarat->nama_persyaratan }} tidak memenuhi syarat:</p>
                                            
                                            <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]) }}" class="space-y-4">
                                                @csrf
                                                <input type="hidden" name="status" value="Ditolak">
                                                <textarea 
                                                    name="catatan_revisi" 
                                                    rows="3" 
                                                    required 
                                                    placeholder="Contoh: Pindaian dokumen buram dan tidak terbaca, silakan unggah ulang scan warna..." 
                                                    class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                >{{ $statusItem?->catatan_revisi ?? '' }}</textarea>

                                                <div class="flex items-center justify-end gap-2">
                                                    <button type="button" @click="bukaModal = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                                        Batal
                                                    </button>
                                                    <button type="submit" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl bg-[#BB080B] text-white font-semibold hover:bg-[#990609] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                                        Simpan Penolakan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($pengajuan->layanan?->kode === '13')
            @php
                $hasilTurnitin = $pengajuan->snapshot_data['hasil_turnitin'] ?? null;
            @endphp
            <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Hasil Uji Kemiripan (Turnitin)</h2>
                        <p class="text-xs text-neutral-500">Pencatatan persentase kesamaan naskah skripsi yang telah diuji di luar sistem oleh Admin FRS.</p>
                    </div>
                    @if($hasilTurnitin)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ ($hasilTurnitin['status_kelolosan'] ?? 'LOLOS') === 'LOLOS' ? 'bg-[#EBF7EE] text-[#1E7E34] border border-[#28A745]' : 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' }}">
                            {{ $hasilTurnitin['status_kelolosan'] ?? 'LOLOS' }} ({{ $hasilTurnitin['persentase_similaritas'] }}%)
                        </span>
                    @endif
                </div>

                @if($hasilTurnitin)
                    <div class="p-4 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Indeks Kesamaan:</span>
                            <span class="text-lg font-bold text-[#191919]">{{ $hasilTurnitin['persentase_similaritas'] }}%</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Kategori & Rekomendasi:</span>
                            <span class="font-bold text-[#191919]">{{ $hasilTurnitin['kategori'] ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Tanggal Pemeriksaan:</span>
                            <span class="font-medium text-[#191919]">{{ $hasilTurnitin['tanggal_pemeriksaan'] ?? '-' }}</span>
                        </div>
                        <div class="col-span-1 md:col-span-3 text-neutral-700">
                            <strong>Anjuran:</strong> {{ $hasilTurnitin['keterangan_anjuran'] ?? '-' }}
                        </div>
                    </div>
                @endif

                <!-- Form Catat / Koreksi Hasil Turnitin -->
                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id) }}" enctype="multipart/form-data" class="space-y-4 pt-2">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">
                                Persentase Kemiripan (Similarity %) <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="number" 
                                name="persentase_similaritas" 
                                step="0.1" 
                                min="0" 
                                max="100" 
                                required
                                value="{{ old('persentase_similaritas', $hasilTurnitin['persentase_similaritas'] ?? '') }}"
                                placeholder="Contoh: 21.5"
                                class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">
                                Tanggal Uji Turnitin <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="date" 
                                name="tanggal_pemeriksaan" 
                                required
                                value="{{ old('tanggal_pemeriksaan', now()->format('Y-m-d')) }}"
                                class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#191919] mb-1">
                            Unggah Laporan Hasil Asli Turnitin (PDF, Maks 10 MB, Opsional)
                        </label>
                        <input 
                            type="file" 
                            name="laporan_turnitin" 
                            accept="application/pdf"
                            class="w-full text-xs text-neutral-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#1B4D89] file:text-white hover:file:bg-[#153D6D]"
                        >
                    </div>

                    @if($hasilTurnitin)
                        <div>
                            <label class="block text-xs font-bold text-[#BB080B] mb-1">
                                Alasan Koreksi Persentase Turnitin <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="alasan_koreksi" 
                                required
                                placeholder="Wajib dicatat untuk jejak audit, misal: Koreksi salah ketik digit desimal..."
                                class="w-full px-3 py-2 rounded-xl border border-red-300 text-xs text-[#191919]"
                            >
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-[#191919] mb-1">Catatan Tambahan (Opsional)</label>
                        <input 
                            type="text" 
                            name="catatan" 
                            value="{{ old('catatan', $hasilTurnitin['catatan'] ?? '') }}"
                            placeholder="Catatan khusus untuk lembar hasil..."
                            class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                        >
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]">
                            {{ $hasilTurnitin ? 'Koreksi Hasil Turnitin' : 'Simpan & Tetapkan Hasil Turnitin' }}
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- ================= SEKSI 3: CATATAN INTERNAL FAKULTAS ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Catatan Internal Fakultas</h2>
                    <p class="text-xs text-neutral-500">Catatan khusus antar-staf Tata Usaha & Pimpinan. Tidak dapat dilihat oleh pemohon.</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-600">Privat</span>
            </div>

            <!-- Riwayat Catatan Internal -->
            <div class="space-y-2.5">
                @forelse($pengajuan->catatanInternal as $cat)
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 text-xs">
                        <div class="flex items-center justify-between text-[11px] text-neutral-500 mb-1">
                            <strong>{{ $cat->user?->name ?? 'Staf' }}</strong>
                            <span>{{ $cat->created_at ? $cat->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</span>
                        </div>
                        <p class="text-neutral-800 leading-relaxed">{{ $cat->catatan }}</p>
                    </div>
                @empty
                    <p class="text-xs text-neutral-400 italic">Belum ada catatan internal.</p>
                @endforelse
            </div>

            <!-- Form Tambah Catatan Internal -->
            <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.catatan', $pengajuan->id) }}" class="flex gap-2 pt-2">
                @csrf
                <input 
                    type="text" 
                    name="catatan" 
                    required 
                    placeholder="Tulis catatan internal baru..." 
                    class="flex-1 min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <button 
                    type="submit" 
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] shrink-0 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                >
                    Tambah Catatan
                </button>
            </form>
        </div>

        <!-- ================= SEKSI 4: KEPUTUSAN & TINDAKAN VERIFIKASI ================= -->
        @if($pengajuan->status->value === 'Diterbitkan')
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">DOKUMEN TELAH DITERBITKAN</span>
                        <h2 class="text-base font-bold text-[#191919]">Dokumen Resmi Terbit</h2>
                        <p class="text-xs text-neutral-500">Dokumen telah sah bertanda tangan digital QR Code dan tersimpan di repositori privat.</p>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-neutral-400 block">Nomor Surat Dinas:</span>
                        <span class="text-sm font-bold font-mono text-[#191919]">{{ $pengajuan->dokumenSah?->nomor_dokumen ?? '-' }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-green-50/60 border border-green-200 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-neutral-500 block">Tanggal Diterbitkan:</span>
                        <strong class="text-[#191919]">{{ $pengajuan->dokumenSah?->tanggal_terbit ? $pengajuan->dokumenSah->tanggal_terbit->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</strong>
                    </div>
                    <div>
                        <span class="text-neutral-500 block">Token Verifikasi Publik:</span>
                        <strong class="font-mono text-[#1B4D89]">{{ $pengajuan->dokumenSah?->token_verifikasi ?? '-' }}</strong>
                    </div>
                    <div>
                        <span class="text-neutral-500 block">Integritas Hash (SHA-256):</span>
                        <span class="font-mono text-[10px] text-neutral-600 truncate block" title="{{ $pengajuan->dokumenSah?->hash_sha256 }}">{{ substr($pengajuan->dokumenSah?->hash_sha256 ?? '', 0, 16) }}...</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @if($pengajuan->dokumenSah?->berkas_id)
                        <a 
                            href="{{ route('berkas.lihat', $pengajuan->dokumenSah->berkas_id) }}" 
                            target="_blank"
                            class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-bold hover:bg-[#153D6D] transition-all flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Buka Dokumen PDF</span>
                        </a>

                        <a 
                            href="{{ route('berkas.unduh', $pengajuan->dokumenSah->berkas_id) }}" 
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-neutral-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh PDF</span>
                        </a>
                    @endif

                    @if($pengajuan->dokumenSah?->token_verifikasi)
                        <a 
                            href="{{ url('/verifikasi/' . $pengajuan->dokumenSah->token_verifikasi) }}" 
                            target="_blank"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1E6B37] text-[#1E6B37] text-xs font-semibold hover:bg-green-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Laman Verifikasi Publik</span>
                        </a>
                    @endif
                </div>
            </div>
        @elseif($pengajuan->status->value === 'Disetujui')
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">
                            {{ $pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen' ? 'PERMOHONAN DISETUJUI' : 'SIAP DITERBITKAN' }}
                        </span>
                        <h2 class="text-base font-bold text-[#191919]">
                            {{ $pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen' ? 'Penyelesaian Berkas Permohonan' : 'Penerbitan Dokumen Resmi' }}
                        </h2>
                        <p class="text-xs text-neutral-500">
                            {{ $pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen' 
                                ? 'Permohonan telah disetujui. Layanan ini bertipe input-only (pendataan internal tanpa penerbitan dokumen dinas fisik / nomor surat).'
                                : 'Permohonan telah disetujui. Admin Fakultas dapat memeriksa pratinjau atau langsung menerbitkan dokumen dinas resmi.' }}
                        </p>
                    </div>
                </div>

                @if($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen')
                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 text-xs text-emerald-900 leading-relaxed flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <strong>Layanan Input-Only Berhasil Diproses:</strong> Seluruh berkas persyaratan telah diverifikasi sah dan diarsipkan pada sistem tata usaha fakultas. Tidak ada dokumen PDF resmi yang diterbitkan untuk layanan ini.
                        </div>
                    </div>
                @else
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a 
                            href="{{ route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id) }}" 
                            target="_blank"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#1B4D89] text-[#1B4D89] text-xs font-bold hover:bg-blue-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Lihat Pratinjau PDF (Watermark)</span>
                        </a>

                        <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menerbitkan dokumen resmi ini? Nomor surat dinas akan dialokasikan secara permanen.');">
                            @csrf
                            <button 
                                type="submit" 
                                class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-all shadow-xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Terbitkan Dokumen Resmi Sekarang</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @else
            <div class="bg-white p-6 rounded-2xl border-2 border-[#BB080B] shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Keputusan Verifikasi Permohonan</h2>
                        <p class="text-xs text-neutral-500">Tentukan status akhir verifikasi berkas permohonan pemohon.</p>
                    </div>

                    @if($pengajuan->layanan?->kerangka_pdf !== 'tanpa_dokumen')
                    <a 
                        href="{{ route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id) }}" 
                        target="_blank"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#1B4D89] text-[#1B4D89] text-xs font-semibold hover:bg-blue-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Pratinjau Dokumen</span>
                    </a>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <!-- Aksi Setujui Permohonan -->
                    <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id) }}">
                        @csrf
                        <button 
                            type="submit" 
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-all shadow-xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Setujui Permohonan</span>
                        </button>
                    </form>

                    <!-- Aksi Minta Revisi -->
                    <div x-data="{ bukaRevisi: false }">
                        <button 
                            type="button" 
                            @click="bukaRevisi = true"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#945B00] text-[#945B00] text-xs font-semibold hover:bg-amber-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]"
                        >
                            Minta Revisi ke Pemohon
                        </button>

                        <div x-show="bukaRevisi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">Permintaan Revisi Pengajuan</h3>
                                <p class="text-xs text-neutral-500">Tuliskan instruksi perbaikan yang harus dilakukan pemohon:</p>

                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id) }}" class="space-y-4">
                                    @csrf
                                    <textarea name="alasan_revisi" rows="3" required placeholder="Jelaskan butir berkas mana saja yang harus diperbaiki..." class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"></textarea>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="bukaRevisi = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Batal</button>
                                        <button type="submit" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl bg-[#945B00] text-white font-semibold hover:bg-[#7a4b00] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]">Kirim Permintaan Revisi</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Aksi Tolak Permohonan Definitif -->
                    <div x-data="{ bukaTolak: false }">
                        <button 
                            type="button" 
                            @click="bukaTolak = true"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-red-300 text-red-600 text-xs font-semibold hover:bg-red-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600"
                        >
                            Tolak Permohonan
                        </button>

                        <div x-show="bukaTolak" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-red-600">Tolak Permohonan Secara Permanen</h3>
                                <p class="text-xs text-neutral-500">Tindakan ini tidak dapat dibatalkan. Tuliskan alasan penolakan definitif:</p>

                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id) }}" class="space-y-4">
                                    @csrf
                                    <textarea name="alasan_penolakan" rows="3" required placeholder="Jelaskan alasan penolakan..." class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"></textarea>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="bukaTolak = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Batal</button>
                                        <button type="submit" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">Tolak Pengajuan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- ================= SEKSI 5: LINIMASA PENGAJUAN ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3">
                <h2 class="text-base font-bold text-[#191919]">Linimasa Jejak Audit Pengajuan</h2>
                <p class="text-xs text-neutral-500">Rekaman seluruh perpindahan status dan aksi verifikator (Waktu WITA).</p>
            </div>

            <x-linimasa :items="$linimasaData" />
        </div>
    </div>
</x-layouts.app>
