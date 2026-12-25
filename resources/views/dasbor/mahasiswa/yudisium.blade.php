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
    $menungguKaprodi = $tahap === 'MenungguKaprodi';
    $kaprodiBelumDitetapkan = $kaprodiBelumDitetapkan ?? false;
    $dokumenSkl = $dokumenSkl ?? $pengajuan?->dokumenSah;
    $sudahDiajukanFakultas = $sudahDiajukanFakultas ?? false;
    $labelStatus = static function (?string $status): string {
        if ($status === null || $status === '' || $status === 'Menunggu') {
            return 'Belum ada';
        }

        return $status;
    };
    $prodiIdPemohon = auth()->user()?->profilMahasiswa?->prodi_id;
    $opsiNilaiTa = \App\Models\PendaftaranYudisium::opsiDropdownNilaiTa();
    $sumberPraisi = $sumberPraisi ?? [];
    $ringkasanIsian = [
        'Judul (ID)' => $py?->judul_skripsi_id,
        'Judul (EN)' => $py?->judul_skripsi_en,
        'Nilai TA' => filled($py?->nilai_ta) ? \App\Models\PendaftaranYudisium::labelNilaiTa($py->nilai_ta) : null,
        'Ukuran toga' => $py?->ukuran_toga,
        'Pembimbing' => $py?->pembimbing_nama,
        'Penguji 1' => $py?->penguji_1_nama,
        'Penguji 2' => $py?->penguji_2_nama,
    ];
    if ($py?->ipk_riil !== null) {
        $ringkasanIsian['IPK Riil (Transkrip)'] = number_format((float) $py->ipk_riil, 2, '.', '').' (sudah termasuk TA)';
    }
    if ($py?->sks_riil !== null) {
        $ringkasanIsian['SKS Riil (Transkrip)'] = $py->sks_riil.' SKS (syarat minimal 144 SKS)';
    }
@endphp

<div class="max-w-5xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-carbon">Pendaftaran Yudisium</h1>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE]">
        <ol class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            @foreach([
                ['Persiapan', 'Isi Data'],
                ['VerifikasiPa', 'Verifikasi oleh Dosen PA'],
                ['MenungguKaprodi', 'Verifikasi Kaprodi'],
                ['SiapDiajukan', 'Unggah Berkas & Ajukan'],
            ] as [$kode, $label])
                @php
                    $aktif = match ($kode) {
                        'Persiapan' => in_array($tahap, ['Persiapan', 'RevisiMahasiswa'], true) || ! $pengajuan,
                        'VerifikasiPa' => $tahap === 'VerifikasiPa',
                        'MenungguKaprodi' => $tahap === 'MenungguKaprodi',
                        'SiapDiajukan' => $tahap === 'SiapDiajukan',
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
    @if($kaprodiBelumDitetapkan && ! $siapFakultas)
        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]" role="alert">
            <strong class="font-bold">Peringatan:</strong> Kaprodi belum ditetapkan untuk program studi ini. Pengesahan yudisium belum dapat diproses sampai jabatan Kaprodi ditetapkan.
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
            class="bg-surface p-5 rounded-2xl border border-slate-warm space-y-4"
            x-data="{ berkasTranskripTerisi: {{ $berkasTranskrip ? 'true' : 'false' }} }"
            @berkas-berubah="if ($event.detail.slot === '{{ \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA }}') { berkasTranskripTerisi = $event.detail.terisi; if ($event.detail.terisi) { const g = $el.querySelector('[data-galat=berkas_transkrip]'); if (g) { g.textContent = ''; g.classList.add('hidden'); } } }"
        >
            <h2 class="font-bold text-carbon">Isian formulir</h2>
            @if(! empty($sumberPraisi))
                <div class="p-3.5 rounded-xl bg-status-info-bg border border-status-info-border text-xs text-status-info space-y-1">
                    <p class="font-semibold">Data terisi otomatis dari SPRINT</p>
                    <p class="text-carbon-body leading-relaxed">
                        Kolom {{ implode(' dan ', $sumberPraisi) }} telah diisi otomatis. Periksa kembali atau ubah bila diperlukan sebelum mengirim ke Dosen PA.
                    </p>
                </div>
            @endif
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
                            <label class="text-xs font-semibold text-carbon" for="{{ $namaKolom }}">
                                {{ $kolom->label }}
                                @if($kolom->wajib) <span class="text-milano">*</span> @endif
                            </label>
                            <select
                                id="{{ $namaKolom }}"
                                name="{{ $namaKolom }}"
                                aria-describedby="galat-{{ $namaKolom }}"
                                class="mt-1 w-full min-h-[44px] rounded-xl border px-3 py-2 text-sm bg-surface text-carbon {{ $adaGalat ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm' }}"
                            >
                                <option value="">Pilih {{ strtolower($kolom->label) }}</option>
                                @if($namaKolom === 'nilai_ta')
                                    @foreach($opsiNilaiTa as $kodeNilai => $labelNilai)
                                        <option value="{{ $kodeNilai }}" @selected($nilai === $kodeNilai)>{{ $labelNilai }}</option>
                                    @endforeach
                                @else
                                    @foreach($kolom->opsiPilihan() as $opsi)
                                        <option value="{{ $opsi }}" @selected($nilai === $opsi)>{{ $opsi }}</option>
                                    @endforeach
                                @endif
                            </select>
                            @if($namaKolom === 'nilai_ta')
                                <p class="mt-1 text-xs text-carbon-muted">Hanya nilai mutu minimal B (70–100) sesuai ketentuan yudisium yang dapat dipilih.</p>
                            @endif
                            <p id="galat-{{ $namaKolom }}" data-galat="{{ $namaKolom }}" class="mt-1 text-xs text-status-danger {{ $adaGalat ? '' : 'hidden' }}">{{ $errors->first($namaKolom) }}</p>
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
            (() => {
                const form = document.querySelector('[data-form-yudisium]');
                if (!form) {
                    return;
                }

                const slotDosen = ['pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama'];
                let sinkronRaf = null;

                const sinkronEksklusifDosen = () => {
                    const terpakai = {};
                    const nilaiTerpakai = new Set();

                    slotDosen.forEach((nama) => {
                        const select = form.querySelector(`[data-dosen-slot="${nama}"] select`);
                        if (!select) {
                            return;
                        }
                        const nilai = String(select.value ?? '').trim();
                        if (nilai === '') {
                            return;
                        }
                        if (nilaiTerpakai.has(nilai)) {
                            select.value = '';
                            return;
                        }
                        terpakai[nama] = nilai;
                        nilaiTerpakai.add(nilai);
                    });

                    slotDosen.forEach((nama) => {
                        const select = form.querySelector(`[data-dosen-slot="${nama}"] select`);
                        if (!select) {
                            return;
                        }
                        const nilaiSaya = String(terpakai[nama] ?? '');
                        Array.from(select.options).forEach((opt) => {
                            if (!opt.value) {
                                opt.disabled = false;
                                return;
                            }
                            const id = String(opt.value);
                            opt.disabled = nilaiTerpakai.has(id) && id !== nilaiSaya;
                        });
                    });
                };

                const jadwalkanSinkronDosen = () => {
                    if (sinkronRaf !== null) {
                        return;
                    }
                    sinkronRaf = requestAnimationFrame(() => {
                        sinkronRaf = null;
                        sinkronEksklusifDosen();
                    });
                };

                form.addEventListener('change', (event) => {
                    if (event.target.closest('[data-dosen-slot]')) {
                        jadwalkanSinkronDosen();
                    }
                });
                form.addEventListener('input', (event) => {
                    if (event.target.closest('[data-dosen-slot]')) {
                        jadwalkanSinkronDosen();
                    }
                });
                form.addEventListener('dosen-opsi-digambar', jadwalkanSinkronDosen);
                document.addEventListener('alpine:initialized', jadwalkanSinkronDosen);
                jadwalkanSinkronDosen();

                form.addEventListener('submit', (event) => {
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
                    const nilaiTaSah = ['A', 'A-', 'B+', 'B'];
                    const pesanNilai = (nilai) => {
                        const teks = nilai.trim().toUpperCase();
                        if (teks === '') {
                            return 'Nilai Tugas Akhir wajib dipilih.';
                        }
                        if (!nilaiTaSah.includes(teks)) {
                            return 'Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).';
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
            })();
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
        @if($dokumenSkl)
            <div class="bg-status-success-bg p-5 sm:p-6 rounded-2xl border border-status-success-border space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-surface text-status-success border border-status-success-border">
                            SKL Resmi Diterbitkan
                        </span>
                        <h2 class="text-base font-bold text-carbon">Surat Keterangan Lulus (SKL)</h2>
                    </div>
                    <div class="sm:text-right">
                        <span class="block text-xs text-carbon-muted">Nomor Surat</span>
                        <span class="font-mono text-sm font-bold text-carbon">{{ $dokumenSkl->nomor_surat }}</span>
                    </div>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-surface border border-status-success-border">
                        <dt class="text-carbon-muted">IPK Kumulatif</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">
                            {{ $py?->ipk_kumulatif !== null ? number_format((float) $py->ipk_kumulatif, 2, '.', '') : '-' }}
                        </dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface border border-status-success-border">
                        <dt class="text-carbon-muted">Total SKS Lulus</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $py?->total_sks_lulus ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface border border-status-success-border">
                        <dt class="text-carbon-muted">Tanggal Lulus</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $py?->tanggal_lulus?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface border border-status-success-border">
                        <dt class="text-carbon-muted">Tanggal Terbit</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">
                            {{ $dokumenSkl->diterbitkan_pada ? $dokumenSkl->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA' : '-' }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if($dokumenSkl->punyaBerkasFisik())
                        <a
                            href="{{ route('dokumen.lihat', $dokumenSkl->id) }}"
                            target="_blank"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-status-success text-white text-sm font-semibold hover:bg-status-success/90 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success focus-visible:ring-offset-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Lihat SKL (PDF)</span>
                        </a>
                        <a
                            href="{{ route('dokumen.unduh', $dokumenSkl->id) }}"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-warm bg-surface text-carbon text-sm font-semibold hover:bg-carrara transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh PDF</span>
                        </a>
                    @endif
                    @if($dokumenSkl->token_qr)
                        <a
                            href="{{ url('/verifikasi/'.$dokumenSkl->token_qr) }}"
                            target="_blank"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-status-success bg-surface text-status-success text-sm font-semibold hover:bg-status-success-bg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Laman Verifikasi Publik</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-3">
            <div class="space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Tahap saat ini</p>
                <p class="text-sm font-semibold text-[#191919]">{{ $dokumenSkl ? 'SKL Diterbitkan' : $tahapEnum->label() }}</p>
            </div>
            <dl class="grid sm:grid-cols-2 gap-3 text-sm">
                <div class="space-y-0.5">
                    <dt class="text-xs text-neutral-500">Keputusan PA</dt>
                    <dd class="font-semibold text-[#191919]">{{ $labelStatus($py?->status_pa) }}</dd>
                </div>
                <div class="space-y-0.5">
                    <dt class="text-xs text-neutral-500">Keputusan Kaprodi</dt>
                    <dd class="font-semibold text-[#191919]">{{ $labelStatus($py?->status_kaprodi) }}</dd>
                </div>
            </dl>
            @if($menungguPa)
                <p class="text-xs text-[#945B00] bg-[#FEF7E8] border border-[#F7DCB0] rounded-xl p-3">
                    Isian dan unggah berkas dikunci sementara Dosen PA memverifikasi. Jika dikembalikan untuk revisi, form akan terbuka lagi di halaman ini.
                </p>
            @elseif($menungguKaprodi)
                <p class="text-xs text-[#945B00] bg-[#FEF7E8] border border-[#F7DCB0] rounded-xl p-3">
                    Isian dan unggah berkas dikunci sementara Ketua Program Studi memverifikasi dan menerbitkan pengesahan digital. Jika dikembalikan untuk revisi, form akan terbuka lagi di halaman ini.
                </p>
            @endif
            @if($py?->catatan_pa && $tahap === 'RevisiMahasiswa')
                <p class="text-xs text-status-warning bg-status-warning-bg border border-status-warning-border rounded-xl p-3">Catatan PA: {{ $py->catatan_pa }}</p>
            @endif
            @if(filled($py?->catatan_kaprodi) && $tahap === 'RevisiMahasiswa')
                <p class="text-xs text-status-warning bg-status-warning-bg border border-status-warning-border rounded-xl p-3">Catatan Kaprodi: {{ $py->catatan_kaprodi }}</p>
            @elseif(filled($py?->catatan_kaprodi) && $py?->status_kaprodi === 'Disetujui')
                <p class="text-xs text-status-success bg-status-success-bg border border-status-success-border rounded-xl p-3">Keterangan Hasil Pemeriksaan Kaprodi: {{ $py->catatan_kaprodi }}</p>
            @endif
        </div>

        @if($siapFakultas)
            <div class="{{ $dokumenSkl ? 'bg-surface border-slate-warm' : 'bg-[#EAF5ED] border-[#B6DFCA]' }} p-5 rounded-2xl border space-y-3 text-sm">
                <h2 class="font-bold {{ $dokumenSkl ? 'text-carbon' : 'text-[#1E6B37]' }}">Surat Persetujuan Yudisium telah terbit otomatis</h2>
                <p class="{{ $dokumenSkl ? 'text-carbon-body' : 'text-[#1E6B37]/90' }}">
                    Surat Persetujuan Yudisium telah ditandatangani digital dengan dua kode QR terpisah (Dosen PA dan Kaprodi) dan otomatis masuk ke berkas persyaratan Anda.
                </p>
                <a href="{{ route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan) }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl {{ $dokumenSkl ? 'border border-slate-warm bg-surface text-carbon hover:bg-carrara' : 'bg-[#BB080B] text-white hover:bg-[#990609]' }} text-sm font-semibold transition-colors">
                    Unduh Surat Persetujuan Yudisium
                </a>
            </div>

            @if(! $dokumenSkl)
                @if($sudahDiajukanFakultas)
                    <div class="bg-surface p-5 rounded-2xl border border-slate-warm space-y-3">
                        <h2 class="font-bold text-carbon">Pengajuan dalam proses verifikasi Fakultas</h2>
                        <p class="text-xs text-carbon-muted">Permohonan yudisium Anda sedang diproses oleh Admin Fakultas ({{ $pengajuan->status->value }}). SKL resmi akan tampil di halaman ini setelah diterbitkan.</p>
                        <a href="{{ route('dasbor.mahasiswa.pengajuan.show', $pengajuan) }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl border border-slate-warm bg-surface text-carbon text-sm font-semibold hover:bg-carrara hover:border-milano transition-colors">
                            Lihat Detail Pengajuan
                        </a>
                    </div>
                @else
                    <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-3">
                        <h2 class="font-bold">Unggah berkas fakultas &amp; ajukan</h2>
                        <p class="text-xs text-neutral-600">Lengkapi sisa item Daftar Persyaratan Yudisium (Surat Persetujuan Yudisium sudah terisi otomatis), lalu ajukan ke Admin FRS.</p>
                        <a href="{{ route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]) }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-sm font-semibold hover:bg-[#F0EDE8] hover:border-[#BB080B]">
                            Buka unggah berkas &amp; ajukan ke Fakultas
                        </a>
                    </div>
                @endif
            @endif
        @elseif(! $bolehEdit)
            <div class="p-4 rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/50 text-xs text-neutral-700">
                Unggah Daftar Persyaratan dan Ajukan ke Fakultas terkunci sampai Dosen PA dan Ketua Program Studi menyetujui Surat Persetujuan Yudisium.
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
