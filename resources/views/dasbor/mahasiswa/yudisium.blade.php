<x-layouts.app>
    <x-slot:title>Pendaftaran Yudisium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pendaftaran Yudisium']
        ]
    </x-slot:breadcrumbs>

@php
    $tahap = $tahapEnum->value;
    $py = $pengajuan?->yudisium;
    $bolehEdit = ! $pengajuan || $bolehKirimPa;
    $nilaiIsian = $nilaiIsian ?? [];
    $kolomIsian = $kolomIsian ?? collect();
    $menungguPa = $tahap === 'VerifikasiPa';
    $labelStatus = static function (?string $status): string {
        if ($status === null || $status === '' || $status === 'Menunggu') {
            return 'Belum ada';
        }

        return $status;
    };
    $prodiIdPemohon = auth()->user()?->profilMahasiswa?->prodi_id;
    $ringkasanIsian = [
        'Judul (ID)' => $py?->judul_skripsi_id,
        'Judul (EN)' => $py?->judul_skripsi_en,
        'Nilai TA' => $py?->nilai_ta,
        'Ukuran toga' => $py?->ukuran_toga,
        'Pembimbing' => $py?->pembimbing_nama,
        'Penguji 1' => $py?->penguji_1_nama,
        'Penguji 2' => $py?->penguji_2_nama,
    ];
@endphp

<div class="max-w-5xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-[#191919]">Pendaftaran Yudisium</h1>
        <p class="mt-1 text-sm text-neutral-600">
            @if($bolehEdit)
                Isi data yudisium di sini, kirim ke Dosen PA, lalu unggah Daftar Persyaratan ke Fakultas setelah disetujui.
            @elseif($menungguPa)
                Data sudah dikirim. Menunggu checklist Surat Persetujuan Yudisium oleh Dosen PA — isian terkunci sampai ada putusan.
            @elseif($siapFakultas)
                Surat Persetujuan Yudisium siap. Cetak untuk TTD basah, lalu unggah Daftar Persyaratan dan ajukan ke Fakultas.
            @else
                Pantau status proses yudisium Anda di halaman ini.
            @endif
        </p>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE]">
        <ol class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            @foreach([
                ['Persiapan', 'Isi Data'],
                ['VerifikasiPa', 'Verifikasi oleh Dosen PA'],
                ['SiapDiajukan', 'Cetak & Ajukan'],
                ['Fakultas', 'Unggah Berkas'],
            ] as [$kode, $label])
                @php
                    $aktif = match ($kode) {
                        'Persiapan' => in_array($tahap, ['Persiapan', 'RevisiMahasiswa'], true) || ! $pengajuan,
                        'VerifikasiPa' => $tahap === 'VerifikasiPa',
                        'SiapDiajukan' => $tahap === 'SiapDiajukan' && ! ($pengajuan?->status?->value === 'Diajukan'),
                        'Fakultas' => $tahap === 'SiapDiajukan',
                        default => false,
                    };
                @endphp
                <li class="flex items-center justify-center p-3 rounded-xl border text-center {{ $aktif ? 'border-[#BB080B] bg-[#FDE8E8]/40' : 'border-[#C9C5BE]' }}">
                    <p class="font-bold text-[#191919]">{{ $label }}</p>
                </li>
            @endforeach
        </ol>
    </div>

    @php
        $dosenPaAktif = $dosenPaAktif ?? null;
        $relasiPaMenunggu = $relasiPaMenunggu ?? null;
        $persyaratanTranskrip = $persyaratanTranskrip ?? null;
        $berkasTranskrip = $berkasTranskrip ?? null;
        $kunciBerkasTranskrip = 'berkas_'.\App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA;
        $galatUmum = collect($errors->messages())->except([
            'judul_skripsi', 'judul_skripsi_en', 'nilai_ta', 'ukuran_toga', 'pesan_kesan',
            'pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama', 'dosen_pa_id', $kunciBerkasTranskrip,
        ])->flatten();
        $galatRelasiPa = $errors->first('dosen_pa_id');
        $galatBerkasTranskrip = $errors->first($kunciBerkasTranskrip);
    @endphp
    @if(session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('status') }}</div>
    @endif
    @if($galatUmum->isNotEmpty())
        <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#BB080B]/30 text-[#BB080B] text-sm">
            <ul class="list-disc ml-5">@foreach($galatUmum as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @if($bolehEdit && (! $dosenPaAktif || $galatRelasiPa))
        <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#BB080B]/30 text-sm text-[#BB080B] space-y-2" role="alert">
            <p class="font-semibold">{{ $galatRelasiPa ?: ($relasiPaMenunggu ? 'Permintaan relasi Dosen PA masih menunggu konfirmasi.' : 'Relasi Dosen PA belum dikonfirmasi.') }}</p>
            <p class="text-xs text-[#403E3B] leading-relaxed">
                @if($relasiPaMenunggu && ! $dosenPaAktif)
                    Permintaan ke <strong class="text-[#191919]">{{ $relasiPaMenunggu->dosen?->name ?? 'dosen yang dituju' }}</strong> masih menunggu konfirmasi.
                    Setelah dikonfirmasi, Anda dapat mengirim data yudisium.
                @else
                    Ajukan relasi ke dosen yang dituju terlebih dahulu, lalu tunggu konfirmasi dosen sebelum menekan
                    <strong class="text-[#191919]">Kirim ke Dosen PA</strong>.
                @endif
                <a href="{{ route('dasbor.mahasiswa.ajukan-relasi') }}" class="font-semibold underline hover:text-[#990609]">Ajukan relasi Dosen PA</a>.
            </p>
        </div>
    @elseif($bolehEdit && $dosenPaAktif)
        <div class="p-3 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37]">
            Dosen PA aktif: <strong class="text-[#191919]">{{ $dosenPaAktif->name }}</strong>
        </div>
    @endif

    @if($bolehEdit)
        <div
            class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4"
            x-data="{ berkasTranskripTerisi: {{ $berkasTranskrip ? 'true' : 'false' }} }"
            @berkas-berubah="if ($event.detail.slot === '{{ \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA }}') { berkasTranskripTerisi = $event.detail.terisi; if ($event.detail.terisi) { const g = $el.querySelector('[data-galat=berkas_transkrip]'); if (g) { g.textContent = ''; g.classList.add('hidden'); } } }"
        >
            <h2 class="font-bold">Isian formulir</h2>
            <form method="POST" action="{{ route('dasbor.mahasiswa.yudisium.kirim') }}" class="space-y-4" data-form-yudisium novalidate>
                @csrf

                @foreach($kolomIsian as $kolom)
                    @php
                        $namaKolom = $kolom->nama_kolom;
                        $nilai = $nilaiIsian[$namaKolom] ?? '';
                        $tipe = $kolom->tipe_kolom->value;
                        $adaGalat = $errors->has($namaKolom);
                    @endphp

                    @if($tipe === 'pilih_dosen')
                        <div data-dosen-slot="{{ $namaKolom }}">
                            <x-pemilih-dosen
                                :name="$namaKolom"
                                :label="$kolom->label"
                                :wajib="$kolom->wajib"
                                :selected="$nilai"
                                :prodi-id="$prodiIdPemohon"
                                :galat="$errors->first($namaKolom)"
                            />
                            <p id="galat-{{ $namaKolom }}" data-galat="{{ $namaKolom }}" class="mt-1 text-xs text-[#BB080B] {{ $adaGalat ? '' : 'hidden' }}">{{ $errors->first($namaKolom) }}</p>
                        </div>
                    @elseif($tipe === 'pilihan')
                        <div>
                            <label class="text-xs font-semibold" for="{{ $namaKolom }}">
                                {{ $kolom->label }}
                                @if($kolom->wajib) <span class="text-[#BB080B]">*</span> @endif
                            </label>
                            <select
                                id="{{ $namaKolom }}"
                                name="{{ $namaKolom }}"
                                aria-describedby="galat-{{ $namaKolom }}"
                                class="mt-1 w-full rounded-lg border px-3 py-2 text-sm bg-white {{ $adaGalat ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }}"
                            >
                                <option value="">Pilih {{ strtolower($kolom->label) }}</option>
                                @foreach($kolom->opsiPilihan() as $opsi)
                                    <option value="{{ $opsi }}" @selected($nilai === $opsi)>{{ $opsi }}</option>
                                @endforeach
                            </select>
                            <p id="galat-{{ $namaKolom }}" data-galat="{{ $namaKolom }}" class="mt-1 text-xs text-[#BB080B] {{ $adaGalat ? '' : 'hidden' }}">{{ $errors->first($namaKolom) }}</p>
                        </div>
                    @elseif($tipe === 'area_teks')
                        <div>
                            <label class="text-xs font-semibold" for="{{ $namaKolom }}">
                                {{ $kolom->label }}
                                @if($kolom->wajib) <span class="text-[#BB080B]">*</span> @endif
                            </label>
                            <textarea
                                id="{{ $namaKolom }}"
                                name="{{ $namaKolom }}"
                                rows="{{ $namaKolom === 'pesan_kesan' ? 3 : 2 }}"
                                maxlength="{{ $namaKolom === 'pesan_kesan' ? 1000 : 500 }}"
                                aria-describedby="galat-{{ $namaKolom }}"
                                class="mt-1 w-full rounded-lg border px-3 py-2 text-sm {{ $adaGalat ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }}"
                            >{{ $nilai }}</textarea>
                            <p id="galat-{{ $namaKolom }}" data-galat="{{ $namaKolom }}" class="mt-1 text-xs text-[#BB080B] {{ $adaGalat ? '' : 'hidden' }}">{{ $errors->first($namaKolom) }}</p>
                        </div>
                    @else
                        <div>
                            <label class="text-xs font-semibold" for="{{ $namaKolom }}">
                                {{ $kolom->label }}
                                @if($kolom->wajib) <span class="text-[#BB080B]">*</span> @endif
                            </label>
                            <input
                                id="{{ $namaKolom }}"
                                name="{{ $namaKolom }}"
                                type="text"
                                @if($namaKolom === 'nilai_ta')
                                    inputmode="decimal"
                                    maxlength="4"
                                    placeholder="Contoh: 3.75"
                                @else
                                    maxlength="500"
                                @endif
                                value="{{ $nilai }}"
                                autocomplete="off"
                                aria-describedby="galat-{{ $namaKolom }}"
                                class="mt-1 w-full rounded-lg border px-3 py-2 text-sm {{ $adaGalat ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }}"
                            >
                            <p id="galat-{{ $namaKolom }}" data-galat="{{ $namaKolom }}" class="mt-1 text-xs text-[#BB080B] {{ $adaGalat ? '' : 'hidden' }}">{{ $errors->first($namaKolom) }}</p>
                        </div>
                    @endif
                @endforeach

                @if($persyaratanTranskrip)
                    <div class="pt-2 border-t border-[#C9C5BE]/60 space-y-2" data-field-berkas-transkrip>
                        <x-unggah-berkas
                            :persyaratan="$persyaratanTranskrip"
                            :berkas="$berkasTranskrip"
                            :dapat-diedit="true"
                            :unggah-url="route('berkas.unggah', array_filter([
                                'persyaratan' => $persyaratanTranskrip->id,
                                'pengajuan' => $pengajuan?->id,
                            ]))"
                            :hapus-url="$berkasTranskrip ? route('berkas.hapus', $berkasTranskrip) : null"
                        />
                        <p
                            id="galat-berkas-transkrip"
                            data-galat="berkas_transkrip"
                            class="text-xs text-[#BB080B] {{ $galatBerkasTranskrip ? '' : 'hidden' }}"
                        >{{ $galatBerkasTranskrip }}</p>
                    </div>
                @endif

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-semibold">
                    {{ $tahap === 'RevisiMahasiswa' ? 'Kirim Ulang ke Dosen PA' : 'Kirim ke Dosen PA' }}
                </button>
            </form>
        </div>
        <script>
            document.querySelector('[data-form-yudisium]')?.addEventListener('submit', (event) => {
                const form = event.currentTarget;
                const pesanJudul = (nilai, wajib, label) => {
                    const teks = nilai.trim();
                    if (teks === '') {
                        return wajib ? `${label} wajib diisi, minimal 10 karakter.` : '';
                    }
                    if (teks.length < 10) {
                        return `${label} minimal 10 karakter.`;
                    }
                    if (teks.length > 500) {
                        return `${label} maksimal 500 karakter.`;
                    }
                    return '';
                };
                const pesanNilai = (nilai) => {
                    const teks = nilai.trim();
                    if (teks === '') {
                        return 'Nilai Tugas Akhir wajib diisi.';
                    }
                    if (!/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/.test(teks)) {
                        return 'Nilai Tugas Akhir hanya boleh berisi angka dengan pemisah titik (.) maksimal 2 desimal tanpa nol di depan, contoh 3.75.';
                    }
                    const angka = Number(teks);
                    if (angka < 2 || angka > 4) {
                        return 'Nilai Tugas Akhir harus bernilai antara 2.00 sampai 4.00.';
                    }
                    return '';
                };
                const pesanWajib = (nilai, label) => nilai.trim() === '' ? `${label} wajib diisi.` : '';
                const ukuranSah = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL'];
                const nilai = (nama) => form.querySelector(`[name="${nama}"]`)?.value ?? '';
                const alpineRoot = form.closest('[x-data]');
                const berkasTranskripTerisi = alpineRoot && window.Alpine
                    ? Boolean(window.Alpine.$data(alpineRoot)?.berkasTranskripTerisi)
                    : {{ $berkasTranskrip ? 'true' : 'false' }};
                const galat = {
                    judul_skripsi: pesanJudul(nilai('judul_skripsi'), true, 'Judul skripsi'),
                    judul_skripsi_en: pesanJudul(nilai('judul_skripsi_en'), true, 'Judul skripsi (EN)'),
                    nilai_ta: pesanNilai(nilai('nilai_ta')),
                    ukuran_toga: nilai('ukuran_toga') === ''
                        ? 'Ukuran toga wajib dipilih.'
                        : (!ukuranSah.includes(nilai('ukuran_toga')) ? 'Pilih ukuran toga yang tersedia.' : ''),
                    pembimbing_nama: pesanWajib(nilai('pembimbing_nama'), 'Dosen Pembimbing Skripsi'),
                    penguji_1_nama: pesanWajib(nilai('penguji_1_nama'), 'Dosen Penguji 1'),
                    penguji_2_nama: pesanWajib(nilai('penguji_2_nama'), 'Dosen Penguji 2'),
                    berkas_transkrip: berkasTranskripTerisi ? '' : "Persyaratan berkas 'Transkrip Nilai' wajib diunggah sebelum mengirim ke Dosen PA.",
                };
                const slotDosen = {
                    pembimbing_nama: 'Dosen Pembimbing',
                    penguji_1_nama: 'Dosen Penguji 1',
                    penguji_2_nama: 'Dosen Penguji 2',
                };
                const terpakai = {};
                Object.entries(slotDosen).forEach(([kunci, label]) => {
                    const id = nilai(kunci).trim();
                    if (id === '' || galat[kunci]) {
                        return;
                    }
                    if (terpakai[id]) {
                        galat[kunci] = `${label} tidak boleh sama dengan ${terpakai[id]} pada formulir yang sama.`;
                    } else {
                        terpakai[id] = label;
                    }
                });
                let adaGalat = false;
                Object.entries(galat).forEach(([nama, pesan]) => {
                    const teks = form.querySelector(`[data-galat="${nama}"]`);
                    if (!teks) {
                        return;
                    }
                    teks.textContent = pesan;
                    teks.classList.toggle('hidden', pesan === '');
                    const input = form.querySelector(`[name="${nama}"]`);
                    if (input) {
                        input.classList.toggle('border-[#BB080B]', pesan !== '');
                        input.classList.toggle('bg-[#FDE8E8]/20', pesan !== '');
                        input.classList.toggle('border-[#C9C5BE]', pesan === '');
                    }
                    if (pesan !== '') {
                        adaGalat = true;
                    }
                });
                if (adaGalat) {
                    event.preventDefault();
                    window.frsBukaKunciSubmitForm?.(form);
                    form.querySelector('[data-galat]:not(.hidden)')?.scrollIntoView({ block: 'nearest' });
                }
            });
        </script>
    @elseif($pengajuan)
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
            <h2 class="font-bold">Ringkasan data terkirim</h2>
            <dl class="grid sm:grid-cols-2 gap-3 text-sm">
                @foreach($ringkasanIsian as $label => $nilai)
                    <div>
                        <dt class="text-xs text-neutral-500">{{ $label }}</dt>
                        <dd class="font-medium text-[#191919]">{{ filled($nilai) ? $nilai : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            @if($berkasTranskrip)
                <div class="pt-3 border-t border-[#C9C5BE]/60" data-ringkasan-berkas-transkrip>
                    <x-unggah-berkas
                        :persyaratan="$persyaratanTranskrip"
                        :berkas="$berkasTranskrip"
                        :label="$persyaratanTranskrip?->nama_persyaratan ?? 'Transkrip Nilai'"
                        :dapat-diedit="false"
                    />
                </div>
            @endif
        </div>
    @endif

    @if($pengajuan)
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-3">
            <div class="space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Tahap saat ini</p>
                <p class="text-sm font-semibold text-[#191919]">{{ $tahapEnum->label() }}</p>
            </div>
            <dl class="text-sm">
                <div class="space-y-0.5">
                    <dt class="text-xs text-neutral-500">Keputusan PA</dt>
                    <dd class="font-semibold text-[#191919]">{{ $labelStatus($py?->status_pa) }}</dd>
                </div>
            </dl>
            @if($menungguPa)
                <p class="text-xs text-[#945B00] bg-[#FEF7E8] border border-[#F7DCB0] rounded-xl p-3">
                    Isian dan unggah berkas dikunci sementara Dosen PA memverifikasi. Jika dikembalikan untuk revisi, form akan terbuka lagi di halaman ini.
                </p>
            @endif
            @if($py?->catatan_pa && $tahap === 'RevisiMahasiswa')
                <p class="text-xs text-[#945B00] bg-[#FEF7E8] border border-[#F7DCB0] rounded-xl p-3">Catatan PA: {{ $py->catatan_pa }}</p>
            @endif
        </div>

        @if($siapFakultas)
            <div class="bg-emerald-50 p-5 rounded-2xl border border-emerald-200 space-y-3 text-sm">
                <h2 class="font-bold text-emerald-900">Cetak Surat Persetujuan Yudisium (TTD basah)</h2>
                <p class="text-emerald-900/80">
                    Unduh surat, cetak, minta TTD basah Dosen PA dan Kaprodi, lalu scan untuk diunggah bersama Daftar Persyaratan Yudisium.
                </p>
                <a href="{{ route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan) }}" class="inline-flex px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-semibold">
                    Unduh Surat Persetujuan Yudisium untuk TTD basah
                </a>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-3">
                <h2 class="font-bold">Unggah berkas fakultas &amp; ajukan</h2>
                <p class="text-xs text-neutral-600">Unggah item Daftar Persyaratan Yudisium (termasuk scan Surat Persetujuan Yudisium bertanda tangan), lalu ajukan ke Admin FRS.</p>
                <a href="{{ route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]) }}" class="inline-flex px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-sm font-semibold hover:bg-[#F0EDE8] hover:border-[#BB080B]">
                    Buka unggah berkas &amp; ajukan ke Fakultas
                </a>
            </div>
        @elseif(! $bolehEdit)
            <div class="p-4 rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/50 text-xs text-neutral-700">
                Unggah Daftar Persyaratan dan Ajukan ke Fakultas terkunci sampai Dosen PA menyetujui Surat Persetujuan Yudisium.
            </div>
        @endif
    @endif

    @php
        $jejak = $logTrail ?? ['items' => [], 'total' => 0, 'dipotong' => false];
    @endphp
    <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
        <div class="border-b border-[#C9C5BE]/60 pb-3">
            <h2 class="text-base font-bold text-[#191919]">Jejak Kegiatan</h2>
            <p class="text-xs text-neutral-500">
                @if($jejak['dipotong'] ?? false)
                    Menampilkan 5 kegiatan terakhir dari {{ $jejak['total'] }} kegiatan (waktu WITA).
                @else
                    Riwayat proses pengajuan yudisium (waktu WITA).
                @endif
            </p>
        </div>
        <x-linimasa :items="$jejak['items'] ?? []" />
    </div>
</div>
</x-layouts.app>
