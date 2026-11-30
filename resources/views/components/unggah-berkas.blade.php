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
    'dapatDiedit' => true,
])

@php
    $uploadId = $id ?? ('upload-' . md5(uniqid((string) mt_rand(), true)));

    // Bila instansi PersyaratanLayanan disertakan, ambil nilai dinamis dari basis data
    if ($persyaratan) {
        $label = $label === 'Unggah Berkas' ? $persyaratan->nama_persyaratan : $label;
        $wajib = $wajib ?: $persyaratan->wajib;
        $bantuan = $bantuan ?? "Format {$persyaratan->format_diizinkan}. Maksimal {$persyaratan->ukuran_maks_mb} MB.";
        if (! $accept) {
            $formatList = array_map(fn($f) => '.' . strtolower(trim($f)), explode(',', $persyaratan->format_diizinkan));
            $accept = implode(',', $formatList);
        }
    } else {
        $bantuan = $bantuan ?? 'Format file PDF, JPG, atau PNG. Maks. 10 MB';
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
@endphp

<div 
    class="w-full"
    x-data="{
        dragOver: false,
        file: {{ $fileAwal ? json_encode($fileAwal) : 'null' }},
        progress: {{ $fileAwal ? '100' : '0' }},
        uploading: false,
        lihatUrl: '{{ $lihatUrl }}',
        hapusUrl: '{{ $hapusUrl }}',
        dapatDiedit: {{ $dapatDiedit ? 'true' : 'false' }},
        handleDrop(e) {
            if (!this.dapatDiedit) return;
            this.dragOver = false;
            const droppedFiles = e.dataTransfer.files;
            if (droppedFiles.length > 0) {
                this.simulateUpload(droppedFiles[0]);
            }
        },
        handleSelect(e) {
            if (!this.dapatDiedit) return;
            const selectedFiles = e.target.files;
            if (selectedFiles.length > 0) {
                this.simulateUpload(selectedFiles[0]);
            }
        },
        simulateUpload(f) {
            const sizeInMb = (f.size / (1024 * 1024)).toFixed(1);
            const ext = f.name.split('.').pop().toUpperCase();
            this.uploading = true;
            this.progress = 20;
            this.file = {
                nama: f.name,
                ukuran: sizeInMb + ' MB',
                jenis: ext,
                lihat_url: null
            };
            const timer = setInterval(() => {
                if (this.progress < 100) {
                    this.progress += 20;
                } else {
                    clearInterval(timer);
                    this.uploading = false;
                }
            }, 100);
        },
        bukaPratinjau() {
            if (this.file && this.file.lihat_url) {
                window.open(this.file.lihat_url, '_blank');
            } else if (this.lihatUrl) {
                window.open(this.lihatUrl, '_blank');
            } else if (this.file) {
                alert('Pratinjau berkas: ' + this.file.nama);
            }
        },
        removeFile() {
            if (!this.dapatDiedit) return;
            if (this.hapusUrl) {
                if (!confirm('Apakah Anda yakin ingin menghapus berkas ini?')) return;
                fetch(this.hapusUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).then(res => res.json()).then(data => {
                    this.file = null;
                    this.progress = 0;
                    if ($refs.fileInput) $refs.fileInput.value = '';
                }).catch(() => {
                    alert('Gagal menghapus berkas.');
                });
                return;
            }
            this.file = null;
            this.progress = 0;
            this.uploading = false;
            if ($refs.fileInput) {
                $refs.fileInput.value = '';
            }
        }
    }"
>
    @if($label)
        <label class="block text-sm font-medium text-[#191919] mb-1.5">
            {{ $label }}
            @if($wajib)
                <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input 
        x-ref="fileInput"
        id="{{ $uploadId }}"
        name="{{ $name }}"
        type="file"
        class="hidden"
        accept="{{ $accept }}"
        @change="handleSelect($event)"
    />

    <!-- Area Dropzone saat belum ada file -->
    <div
        x-show="!file"
        @dragover.prevent="dragOver = true"
        @dragleave.prevent="dragOver = false"
        @drop.prevent="handleDrop($event)"
        @click="dapatDiedit && $refs.fileInput.click()"
        :class="dragOver ? 'border-[#BB080B] bg-[#E8E5DF]/70' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
        class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition-all duration-150 flex flex-col items-center justify-center gap-2"
    >
        <div class="w-12 h-12 rounded-xl bg-[#E8E5DF] flex items-center justify-center text-[#BB080B]">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-[#191919]">
                <span class="text-[#BB080B] font-semibold hover:underline">Klik untuk pilih berkas</span> atau seret dan lepas ke sini
            </p>
            <p class="text-xs text-neutral-500 mt-1">{{ $bantuan }}</p>
        </div>
    </div>

    <!-- Tampilan Berkas Terpilih -->
    <div 
        x-show="file" 
        x-cloak
        class="rounded-2xl border border-[#C9C5BE] bg-white p-4 shadow-xs"
    >
        <div class="flex items-center justify-between gap-3">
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
                        <span x-show="!uploading && progress === 100" class="text-emerald-700 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Siap diverifikasi
                        </span>
                    </div>
                </div>
            </div>

            <!-- Aksi File: Lihat, Ganti, Hapus -->
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="bukaPratinjau()"
                    class="px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-[#E8E5DF] hover:bg-[#C9C5BE] rounded-lg transition-colors cursor-pointer"
                >
                    Lihat
                </button>
                <template x-if="dapatDiedit">
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="$refs.fileInput.click()"
                            class="px-2.5 py-1.5 text-xs font-medium text-[#191919] bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] rounded-lg transition-colors cursor-pointer"
                        >
                            Ganti
                        </button>
                        <button
                            type="button"
                            @click="removeFile()"
                            class="p-1.5 text-neutral-500 hover:text-[#BB080B] rounded-lg hover:bg-red-50 transition-colors cursor-pointer"
                            aria-label="Hapus Berkas"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Progress Bar -->
        <div x-show="uploading" class="w-full bg-[#E8E5DF] rounded-full h-1.5 mt-3 overflow-hidden">
            <div class="bg-[#BB080B] h-1.5 rounded-full transition-all duration-200" :style="'width: ' + progress + '%'"></div>
        </div>
    </div>

    @if($galat)
        <p class="mt-1.5 text-xs text-[#BB080B] flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            {{ $galat }}
        </p>
    @endif
</div>
