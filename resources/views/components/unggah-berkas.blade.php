@props([
    'label' => 'Unggah Berkas',
    'id' => null,
    'name' => 'berkas',
    'bantuan' => null,
    'galat' => null,
    'wajib' => false,
    'accept' => null,
    'contohFile' => null, // ['nama' => 'Surat_Izin.pdf', 'ukuran' => '1.4 MB', 'jenis' => 'PDF']
    'berkas' => null,     // Model Berkas
    'persyaratan' => null,// Model PersyaratanLayanan
    'lihatUrl' => null,
    'unduhUrl' => null,
    'hapusUrl' => null,
    'unggahUrl' => null,
    'templateUrl' => null,
    'templateLihatUrl' => null,
    'templateDinamis' => false,
    'templateLihatPostUrl' => null,
    'templateUnduhPostUrl' => null,
    'dapatDiedit' => true,
    'maxMb' => null,
    'tampilkanDeskripsi' => true,
])

@php
    $uploadId = $id ?? ('upload-' . md5(uniqid((string) mt_rand(), true)));

    // Bila instansi PersyaratanLayanan disertakan, ambil nilai dinamis dari basis data
    $deskripsiPersyaratan = null;
    if ($persyaratan) {
        $label = $label === 'Unggah Berkas' ? $persyaratan->nama_persyaratan : $label;
        $wajib = $wajib ?: $persyaratan->wajib;
        $deskripsiPersyaratan = trim((string) ($persyaratan->deskripsi ?? ''));
        $deskripsiPersyaratan = $deskripsiPersyaratan !== '' ? $deskripsiPersyaratan : null;
        $bantuan = $bantuan ?? "Format {$persyaratan->format_diizinkan}. Maksimal {$persyaratan->ukuran_maks_mb} MB.";
        if (! $accept) {
            $formatList = array_map(fn($f) => '.' . strtolower(trim($f)), explode(',', $persyaratan->format_diizinkan));
            if (in_array('.jpg', $formatList, true) && ! in_array('.jpeg', $formatList, true)) {
                $formatList[] = '.jpeg';
            }
            $accept = implode(',', $formatList);
        }
    } else {
        $maksDefaultMb = $maxMb !== null ? (string) (float) $maxMb : '10';
        $bantuan = $bantuan ?? "Format file PDF, JPG, atau PNG. Maks. {$maksDefaultMb} MB";
        $accept = $accept ?? '.pdf,.jpg,.jpeg,.png';
    }

    // Siapkan data awal berkas (dari model Berkas nyata atau contohFile)
    $fileAwal = null;
    if ($berkas) {
        $ext = strtoupper(pathinfo($berkas->nama_asli, PATHINFO_EXTENSION));
        $fileAwal = [
            'id' => $berkas->id,
            'nama' => $berkas->nama_asli,
            'ukuran' => round($berkas->ukuran / 1024 / 1024, 2) . ' MB',
            'jenis' => $ext ?: 'BERKAS',
            'lihat_url' => route('berkas.lihat', $berkas),
            'unduh_url' => route('berkas.unduh', $berkas),
        ];
    } elseif ($contohFile) {
        $fileAwal = $contohFile;
    }
    $batasMbEfektif = $maxMb !== null
        ? (float) $maxMb
        : ($persyaratan?->ukuran_maks_mb !== null ? (float) $persyaratan->ukuran_maks_mb : null);
@endphp

<div 
    class="w-full"
    @if($persyaratan)
        data-slot="{{ $persyaratan->kode_slot }}"
    @endif
    @pengajuan-tersimpan.window="sematkanPengajuan($event.detail)"
    @reset-berkas-lokal.window="if (!unggahUrl && $event.detail && Array.isArray($event.detail.names) && $event.detail.names.includes(namaInput)) { resetBerkasLokal(true); }"
    x-data="{
        dragOver: false,
        file: @js($fileAwal),
        progress: {{ $fileAwal ? '100' : '0' }},
        uploading: false,
        deleting: false,
        lihatUrl: @js($lihatUrl),
        hapusUrl: @js($hapusUrl),
        unggahUrl: @js($unggahUrl),
        csrf: @js(csrf_token()),
        namaInput: @js($name),
        slot: @js($persyaratan?->kode_slot),
        maxMb: @js($batasMbEfektif),
        timerSimulasi: null,
        galatUnggah: '',
        dapatDiedit: {{ $dapatDiedit ? 'true' : 'false' }},
        tokenCsrf() {
            return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || this.csrf || '';
        },
        pilihBerkas() {
            if (!this.dapatDiedit || this.uploading || this.deleting) {
                return;
            }
            this.bersihkanInputBerkas();
            this.$refs.fileInput?.click();
        },
        init() {
            this.$watch('file', (nilai) => {
                if (!this.slot) {
                    return;
                }
                this.$dispatch('berkas-berubah', {
                    slot: this.slot,
                    terisi: this.unggahUrl ? !!(nilai && nilai.id) : !!nilai,
                });
            });
        },
        sematkanPengajuan(detail) {
            if (!detail || !detail.pengajuan_id || !this.unggahUrl) {
                return;
            }
            const id = String(detail.pengajuan_id);
            if (this.unggahUrl.endsWith('/' + id)) {
                return;
            }
            this.unggahUrl = this.unggahUrl.replace(/\/$/, '') + '/' + id;
        },
        previewLokalUrl: null,
        pratinjauTampil: false,
        handleDrop(e) {
            if (!this.dapatDiedit) return;
            this.dragOver = false;
            const droppedFiles = e.dataTransfer.files;
            if (droppedFiles.length > 0) {
                this.$refs.fileInput.files = droppedFiles;
                this.terimaBerkas(droppedFiles[0]);
            }
        },
        bersihkanPreviewLokal() {
            if (this.previewLokalUrl) {
                URL.revokeObjectURL(this.previewLokalUrl);
                this.previewLokalUrl = null;
            }
        },
        urlPratinjau() {
            if (this.file && this.file.lihat_url) return this.file.lihat_url;
            if (this.lihatUrl) return this.lihatUrl;
            return this.previewLokalUrl;
        },
        urlUnduh() {
            if (this.file && this.file.unduh_url) return this.file.unduh_url;
            return null;
        },
        adalahGambar() {
            const jenis = this.file && this.file.jenis ? String(this.file.jenis).toUpperCase() : '';
            return ['JPG', 'JPEG', 'PNG', 'GIF', 'WEBP'].includes(jenis);
        },
        adalahPdf() {
            const jenis = this.file && this.file.jenis ? String(this.file.jenis).toUpperCase() : '';
            return jenis === 'PDF';
        },
        handleSelect(e) {
            if (!this.dapatDiedit) return;
            const selectedFiles = e.target.files;
            if (selectedFiles.length > 0) {
                this.terimaBerkas(selectedFiles[0]);
            }
        },
        terimaBerkas(f) {
            if (this.uploading) {
                return;
            }
            if (this.maxMb && f.size > this.maxMb * 1024 * 1024) {
                this.galatUnggah = 'Ukuran berkas maksimal ' + this.maxMb + ' MB.';
                if (!this.unggahUrl) {
                    this.resetBerkasLokal(false);
                } else {
                    this.bersihkanInputBerkas();
                }
                return;
            }
            this.galatUnggah = '';
            if (this.unggahUrl) {
                this.unggahKeServer(f);
                return;
            }
            this.simulateUpload(f);
        },
        unggahKeServer(f) {
            const berkasSebelumnya = this.file && this.file.id ? { ...this.file } : null;
            const sizeInMb = (f.size / (1024 * 1024)).toFixed(1);
            const ext = f.name.split('.').pop().toUpperCase();
            this.bersihkanPreviewLokal();
            this.previewLokalUrl = URL.createObjectURL(f);
            this.uploading = true;
            this.progress = 0;
            this.galatUnggah = '';
            this.file = {
                nama: f.name,
                ukuran: sizeInMb + ' MB',
                jenis: ext,
                lihat_url: null,
                unduh_url: null
            };
            const data = new FormData();
            data.append('berkas', f);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', this.unggahUrl);
            xhr.setRequestHeader('X-CSRF-TOKEN', this.tokenCsrf());
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.upload.onprogress = (event) => {
                if (event.lengthComputable) {
                    this.progress = Math.round((event.loaded / event.total) * 90);
                }
            };
            xhr.onload = () => {
                let hasil = {};
                try {
                    hasil = JSON.parse(xhr.responseText || '{}');
                } catch (error) {
                    hasil = {};
                }
                if (xhr.status < 200 || xhr.status >= 300 || !hasil.sukses) {
                    const pesanBerkas = hasil.errors && hasil.errors.berkas ? hasil.errors.berkas[0] : '';
                    this.galatUnggah = xhr.status === 419
                        ? 'Sesi Anda berakhir. Muat ulang halaman lalu unggah ulang berkas.'
                        : (pesanBerkas || hasil.pesan || hasil.message || 'Berkas gagal diunggah. Silakan coba lagi.');
                    this.file = berkasSebelumnya;
                    this.progress = berkasSebelumnya ? 100 : 0;
                    this.uploading = false;
                    if (!berkasSebelumnya) {
                        this.pratinjauTampil = false;
                    }
                    this.bersihkanPreviewLokal();
                    this.bersihkanInputBerkas();
                    return;
                }
                this.file = {
                    id: hasil.berkas.id,
                    nama: hasil.berkas.nama_asli,
                    ukuran: hasil.berkas.ukuran,
                    jenis: ext,
                    lihat_url: hasil.berkas.lihat_url,
                    unduh_url: hasil.berkas.unduh_url || null
                };
                this.hapusUrl = hasil.berkas.hapus_url || this.hapusUrl;
                this.progress = 100;
                this.uploading = false;
                this.bersihkanInputBerkas();
                this.$dispatch('pengajuan-tersimpan', {
                    pengajuan_id: hasil.pengajuan_id,
                    kirim_url: hasil.kirim_url,
                    draf_url: hasil.draf_url,
                    edit_url: hasil.edit_url
                });
            };
            xhr.onerror = () => {
                this.galatUnggah = 'Berkas gagal diunggah. Periksa koneksi lalu coba lagi.';
                this.file = berkasSebelumnya;
                this.progress = berkasSebelumnya ? 100 : 0;
                this.uploading = false;
                this.bersihkanPreviewLokal();
                this.bersihkanInputBerkas();
            };
            xhr.send(data);
        },
        simulateUpload(f) {
            const sizeInMb = (f.size / (1024 * 1024)).toFixed(1);
            const ext = f.name.split('.').pop().toUpperCase();
            this.bersihkanPreviewLokal();
            this.previewLokalUrl = URL.createObjectURL(f);
            this.uploading = true;
            this.progress = 20;
            this.file = {
                nama: f.name,
                ukuran: sizeInMb + ' MB',
                jenis: ext,
                lihat_url: null,
                unduh_url: null
            };
            if (this.timerSimulasi) {
                clearInterval(this.timerSimulasi);
            }
            this.timerSimulasi = setInterval(() => {
                if (this.progress < 100) {
                    this.progress += 20;
                } else {
                    clearInterval(this.timerSimulasi);
                    this.timerSimulasi = null;
                    this.uploading = false;
                }
            }, 100);
        },
        bukaPratinjau() {
            this.pratinjauTampil = !this.pratinjauTampil;
        },
        bukaTabBaru() {
            const url = this.urlPratinjau();
            if (url) {
                window.open(url, '_blank', 'noopener');
            }
        },
        unduhBerkas() {
            const url = this.urlUnduh() || this.urlPratinjau();
            if (!url) {
                return;
            }
            window.location.href = url;
        },
        bersihkanInputBerkas() {
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
        resetBerkasLokal(hapusGalat = false) {
            if (this.timerSimulasi) {
                clearInterval(this.timerSimulasi);
                this.timerSimulasi = null;
            }
            this.file = null;
            this.progress = 0;
            this.uploading = false;
            this.pratinjauTampil = false;
            if (hapusGalat) {
                this.galatUnggah = '';
            }
            this.bersihkanPreviewLokal();
            this.bersihkanInputBerkas();
        },
        removeFile() {
            if (!this.dapatDiedit || this.uploading || this.deleting) return;
            if (this.hapusUrl) {
                if (!confirm('Apakah Anda yakin ingin menghapus berkas ini?')) return;
                this.deleting = true;
                this.galatUnggah = '';
                fetch(this.hapusUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': this.tokenCsrf(),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.pesan || data.message || 'Gagal menghapus berkas.');
                    }
                    return data;
                }).then(() => {
                    this.file = null;
                    this.progress = 0;
                    this.pratinjauTampil = false;
                    this.hapusUrl = null;
                    this.bersihkanPreviewLokal();
                    this.bersihkanInputBerkas();
                }).catch((err) => {
                    this.galatUnggah = (err && err.message) ? err.message : 'Gagal menghapus berkas. Silakan coba lagi.';
                }).finally(() => {
                    this.deleting = false;
                });
                return;
            }
            this.resetBerkasLokal(true);
        }
    }"
>
    <div class="flex flex-wrap items-start justify-between gap-2 mb-1.5">
        <div class="min-w-0 space-y-0.5">
            @if($label)
                <label class="block text-sm font-medium text-[#191919]">
                    {{ $label }}
                    @if($wajib)
                        <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
                    @elseif($persyaratan && ! str_contains(strtolower((string) $label), 'opsional'))
                        <span class="ml-1 text-[11px] font-medium text-neutral-500">(Opsional)</span>
                    @endif
                </label>
            @endif
            @if($tampilkanDeskripsi && $deskripsiPersyaratan)
                <p class="text-xs text-neutral-500 leading-relaxed">{{ $deskripsiPersyaratan }}</p>
            @endif
        </div>
        @if($templateLihatUrl || $templateUrl)
            <div class="flex items-center gap-1.5 shrink-0">
                @if($templateLihatUrl)
                    <a
                        href="{{ $templateLihatUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        @if($templateDinamis)
                            data-template-dinamis="lihat"
                            @click.prevent="$dispatch('buka-template-dinamis', { mode: 'lihat', url: @js($templateLihatPostUrl ?? $templateLihatUrl) })"
                        @endif
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#F0EDE8] hover:border-[#191919]/40 transition-colors"
                        title="Lihat pratinjau template dokumen"
                    >
                        <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <span>Lihat</span>
                    </a>
                @endif
                @if($templateUrl)
                    <a
                        href="{{ $templateUrl }}"
                        @if($templateDinamis)
                            data-template-dinamis="unduh"
                            @click.prevent="$dispatch('buka-template-dinamis', { mode: 'unduh', url: @js($templateUnduhPostUrl ?? $templateUrl) })"
                        @endif
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#C9C5BE] bg-[#F0EDE8] text-[#191919] hover:bg-white hover:border-[#BB080B] transition-colors"
                        title="Unduh template dokumen"
                    >
                        <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Unduh</span>
                    </a>
                @endif
            </div>
        @endif
    </div>

    <input 
        x-ref="fileInput"
        id="{{ $uploadId }}"
        @unless($unggahUrl) name="{{ $name }}" @endunless
        type="file"
        class="hidden"
        accept="{{ $accept }}"
        @change="handleSelect($event)"
    />

    <!-- Area Dropzone saat belum ada file -->
    <div
        x-show="!file"
        role="button"
        tabindex="0"
        @dragover.prevent="dragOver = true"
        @dragleave.prevent="dragOver = false"
        @drop.prevent="handleDrop($event)"
        @click="pilihBerkas()"
        @keydown.enter.prevent="pilihBerkas()"
        @keydown.space.prevent="pilihBerkas()"
        :class="dragOver ? 'border-[#BB080B] bg-[#E8E5DF]/70' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
        class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition-all duration-150 flex flex-col items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
    >
        <div class="w-12 h-12 rounded-xl bg-[#E8E5DF] flex items-center justify-center text-[#BB080B]">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-[#191919]">
                <span class="text-[#BB080B] font-semibold hover:underline">Klik untuk pilih berkas</span> atau seret dan lepas ke sini
            </p>
            <p class="text-xs text-neutral-500 mt-1">{{ $bantuan }}</p>
        </div>
        @if($dapatDiedit)
            <span class="mt-1 inline-flex min-h-[36px] items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-[#BB080B]/30 bg-[#FDE8E8]/50 text-xs font-semibold text-[#BB080B]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                </svg>
                <span>Pilih Berkas</span>
            </span>
        @endif
    </div>

    <!-- Tampilan Berkas Terpilih -->
    <div 
        x-show="file" 
        x-cloak
        class="rounded-2xl border border-[#C9C5BE] bg-white p-4 shadow-xs"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] flex items-center justify-center text-[#191919] font-bold text-xs uppercase shrink-0">
                    <span x-text="file ? file.jenis : 'FILE'"></span>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#191919] truncate" x-text="file ? file.nama : ''"></p>
                    <div class="flex items-center gap-2 text-xs text-neutral-500">
                        <span x-text="file ? file.ukuran : ''"></span>
                        <span>•</span>
                        <span x-show="uploading" class="text-amber-700 font-medium">Mengunggah (<span x-text="progress"></span>%)...</span>
                        <span x-show="!uploading && progress === 100 && (!unggahUrl || (file && file.id))" class="text-emerald-700 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Siap diverifikasi
                        </span>
                    </div>
                </div>
            </div>

            <!-- Aksi File: Lihat, Tab Baru, Unduh, Ganti, Hapus -->
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="bukaPratinjau()"
                    :aria-expanded="pratinjauTampil.toString()"
                    class="min-h-[36px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-[#E8E5DF] hover:bg-[#C9C5BE] rounded-lg transition-colors cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span x-text="pratinjauTampil ? 'Tutup' : 'Lihat'"></span>
                </button>
                <button
                    type="button"
                    @click="bukaTabBaru()"
                    x-show="urlPratinjau()"
                    class="min-h-[36px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] rounded-lg transition-colors cursor-pointer"
                    title="Buka berkas di tab baru"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    <span>Tab Baru</span>
                </button>
                <button
                    type="button"
                    @click="unduhBerkas()"
                    x-show="urlUnduh() || urlPratinjau()"
                    class="min-h-[36px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] rounded-lg transition-colors cursor-pointer"
                    title="Unduh berkas"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span>Unduh</span>
                </button>
                <template x-if="dapatDiedit">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            @click="pilihBerkas()"
                            :disabled="uploading || deleting"
                            class="min-h-[36px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] rounded-lg transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                            </svg>
                            <span>Ganti</span>
                        </button>
                        <button
                            type="button"
                            @click="removeFile()"
                            :disabled="uploading || deleting"
                            class="min-h-[36px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-[#BB080B] bg-white border border-[#F8B4B4] hover:bg-[#FDE8E8] rounded-lg transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            aria-label="Hapus Berkas"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            <span x-text="deleting ? 'Menghapus...' : 'Hapus'"></span>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Pratinjau Berkas Langsung di Dalam Card -->
        <div
            x-show="pratinjauTampil"
            x-cloak
            x-transition.opacity
            class="mt-3 pt-3 border-t border-[#C9C5BE]"
        >
            <template x-if="pratinjauTampil && urlPratinjau() && adalahGambar()">
                <div class="rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 p-2 flex items-center justify-center">
                    <img
                        :src="urlPratinjau()"
                        :alt="'Pratinjau ' + (file ? file.nama : 'berkas')"
                        class="max-h-96 w-auto max-w-full rounded-lg object-contain"
                    >
                </div>
            </template>
            <template x-if="pratinjauTampil && urlPratinjau() && adalahPdf()">
                <iframe
                    :src="urlPratinjau()"
                    :title="'Pratinjau ' + (file ? file.nama : 'berkas')"
                    class="w-full h-96 rounded-xl border border-[#C9C5BE] bg-white"
                ></iframe>
            </template>
            <p
                x-show="!urlPratinjau() || (!adalahGambar() && !adalahPdf())"
                class="rounded-xl border border-dashed border-[#C9C5BE] bg-[#F0EDE8]/40 px-4 py-6 text-center text-xs text-neutral-500"
            >
                Pratinjau tidak tersedia untuk berkas ini.
            </p>
        </div>

        <!-- Progress Bar -->
        <div x-show="uploading" class="w-full bg-[#E8E5DF] rounded-full h-1.5 mt-3 overflow-hidden">
            <div class="bg-[#BB080B] h-1.5 rounded-full transition-all duration-200" :style="'width: ' + progress + '%'"></div>
        </div>
    </div>

    <p x-show="galatUnggah" x-cloak class="mt-1.5 text-xs text-[#BB080B] font-medium" x-text="galatUnggah"></p>
    @if($galat)
        <p class="mt-1.5 text-xs text-[#BB080B] flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            {{ $galat }}
        </p>
    @endif
</div>
