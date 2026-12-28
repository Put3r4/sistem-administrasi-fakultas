@props([
    'action' => null,
    'tombol' => 'Unggah Swafoto',
    'kelasTombol' => 'bg-[#BB080B] hover:bg-[#990609]',
    'petunjuk' => 'Posisikan wajah Anda dan barang yang dipinjam terlihat jelas dalam satu foto.',
    'nama' => 'foto_selfie',
    'tanpaForm' => false,
    'wajib' => false,
])

<div
    {{ $attributes->class(['space-y-3']) }}
    x-data="{
        stream: null,
        facing: 'user',
        kameraAktif: false,
        adaFoto: false,
        pratinjau: null,
        galat: '',
        lokasiStatus: '',
        sedangCariLokasi: false,
        lokasiDitolak: false,
        lokasiNonHttps: false,
        lat: null,
        lng: null,
        akurasi: null,
        waktuLokal: '',
        pencariLokasi: null,
        init() {
            if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                this.lokasiNonHttps = true;
                this.lokasiStatus = 'Lokasi butuh HTTPS';
                return;
            }
            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({ name: 'geolocation' })
                    .then((res) => {
                        if (res && res.state === 'granted') {
                            this.mintaLokasi(false);
                        } else if (res && res.state === 'denied') {
                            this.lokasiDitolak = true;
                            this.lokasiStatus = 'Izin lokasi diblokir peramban';
                        }
                    })
                    .catch(() => {});
            }
        },
        toast(pesan, tipe = 'info') {
            window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan, tipe } }));
        },
        async bukaKamera() {
            this.galat = '';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.galat = 'Peramban ini tidak mendukung akses kamera. Silakan pilih foto dari berkas.';
                this.toast(this.galat, 'bahaya');
                return;
            }
            try {
                this.hentikan();
                this.toast('Mohon berikan izin kamera dan lokasi pada peramban.', 'info');
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: this.facing } },
                    audio: false
                });
                const trekVideo = this.stream.getVideoTracks()[0];
                const facingAktual = trekVideo && typeof trekVideo.getSettings === 'function'
                    ? trekVideo.getSettings().facingMode
                    : null;
                if (facingAktual === 'user' || facingAktual === 'environment') {
                    this.facing = facingAktual;
                }
                this.kameraAktif = true;
                await this.$nextTick();
                this.$refs.video.srcObject = this.stream;
                if (this.lat === null || this.akurasi === null || Number(this.akurasi) > 30) {
                    this.mintaLokasi(false);
                }
            } catch (e) {
                this.kameraAktif = false;
                const ditolak = e && (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError');
                this.galat = ditolak
                    ? 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan peramban, atau pilih foto dari berkas.'
                    : 'Kamera tidak dapat diakses. Silakan pilih foto dari berkas.';
                this.toast(this.galat, 'bahaya');
            }
        },
        hentikanLokasi() {
            if (this.pencariLokasi && typeof this.pencariLokasi.hentikan === 'function') {
                this.pencariLokasi.hentikan();
            }
            this.pencariLokasi = null;
            this.sedangCariLokasi = false;
        },
        labelKualitas() {
            if (this.akurasi === null || !Number.isFinite(Number(this.akurasi))) {
                return 'Lokasi diperoleh';
            }
            const n = Number(this.akurasi);
            if (n <= 30) { return 'Akurat'; }
            if (n <= 100) { return 'Cukup akurat'; }
            return 'Kurang akurat';
        },
        kelasStatusLokasi() {
            if (this.lat === null) {
                return 'font-semibold text-[#191919]';
            }
            if (this.sedangCariLokasi) {
                return 'font-semibold text-[#945B00]';
            }
            const n = this.akurasi !== null ? Number(this.akurasi) : null;
            if (n === null || !Number.isFinite(n) || n <= 30) {
                return 'font-semibold text-[#1E6B37]';
            }
            if (n <= 100) {
                return 'font-semibold text-[#945B00]';
            }
            return 'font-semibold text-[#BB080B]';
        },
        mintaLokasi(tampilkanToast = false) {
            this.hentikanLokasi();
            if (tampilkanToast) {
                this.toast('Meminta izin lokasi…', 'info');
            }
            if (window.frsLokasiPresisi && typeof window.frsLokasiPresisi.ambil === 'function') {
                this.pencariLokasi = window.frsLokasiPresisi.ambil({
                    targetAkurasi: 25,
                    maksDurasiMs: 12000,
                    timeoutMs: 20000,
                    onMulai: () => {
                        this.sedangCariLokasi = true;
                        this.lokasiDitolak = false;
                        this.lokasiNonHttps = false;
                        this.lokasiStatus = this.lat === null ? 'Mencari lokasi…' : 'Menyempurnakan lokasi…';
                    },
                    onUpdate: (data) => {
                        this.lat = data.lat;
                        this.lng = data.lng;
                        this.akurasi = data.akurasi;
                        this.lokasiStatus = 'Menyempurnakan lokasi…';
                    },
                    onSelesai: (data) => {
                        this.sedangCariLokasi = false;
                        this.pencariLokasi = null;
                        if (data) {
                            this.lat = data.lat;
                            this.lng = data.lng;
                            this.akurasi = data.akurasi;
                        }
                        this.lokasiStatus = this.labelKualitas();
                    },
                    onGagal: (err) => {
                        this.sedangCariLokasi = false;
                        this.pencariLokasi = null;
                        this.lokasiDitolak = Boolean(err && err.ditolak);
                        this.lokasiNonHttps = Boolean(err && err.nonHttps);
                        if (this.lat === null) {
                            this.lokasiStatus = (err && err.pesan) ? err.pesan : 'Lokasi gagal diambil';
                        } else {
                            this.lokasiStatus = this.labelKualitas();
                        }
                    }
                });
                return;
            }
            if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                this.lokasiNonHttps = true;
                this.lokasiDitolak = false;
                this.lokasiStatus = 'Lokasi butuh HTTPS';
                return;
            }
            if (!navigator.geolocation) {
                this.lokasiDitolak = false;
                this.lokasiStatus = 'GPS tidak didukung peramban';
                return;
            }
            this.sedangCariLokasi = true;
            this.lokasiStatus = this.lat === null ? 'Mencari lokasi…' : 'Menyempurnakan lokasi…';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.sedangCariLokasi = false;
                    this.lokasiDitolak = false;
                    this.lokasiNonHttps = false;
                    this.lat = pos.coords.latitude;
                    this.lng = pos.coords.longitude;
                    this.akurasi = pos.coords.accuracy;
                    this.lokasiStatus = this.labelKualitas();
                },
                (err) => {
                    this.sedangCariLokasi = false;
                    const ditolak = Boolean(err && (err.code === 1 || err.code === err.PERMISSION_DENIED));
                    this.lokasiDitolak = ditolak;
                    if (this.lat === null) {
                        this.lokasiStatus = ditolak ? 'Izin lokasi diblokir peramban' : 'Lokasi gagal diambil';
                    } else {
                        this.lokasiStatus = this.labelKualitas();
                    }
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        },
        formatWaktuMakassar() {
            try {
                return new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Makassar',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                }).format(new Date()) + ' WITA';
            } catch (e) {
                return new Date().toISOString();
            }
        },
        teksWatermark() {
            const waktu = this.formatWaktuMakassar();
            this.waktuLokal = waktu;
            let lokasi = 'Lokasi tidak tersedia';
            if (this.lat !== null && this.lng !== null) {
                lokasi = Number(this.lat).toFixed(5) + ', ' + Number(this.lng).toFixed(5);
                if (this.akurasi !== null && Number.isFinite(Number(this.akurasi))) {
                    lokasi += ' (±' + Math.round(Number(this.akurasi)) + ' m)';
                }
            }
            return [waktu, lokasi];
        },
        gambarWatermark(ctx, lebar, tinggi) {
            const baris = this.teksWatermark();
            const padding = 12;
            const ukuranFont = Math.max(14, Math.round(lebar * 0.028));
            ctx.save();
            ctx.font = 'bold ' + ukuranFont + 'px sans-serif';
            ctx.textBaseline = 'bottom';
            const tinggiBlok = (ukuranFont + 4) * baris.length + padding;
            ctx.fillStyle = 'rgba(0,0,0,0.45)';
            ctx.fillRect(0, tinggi - tinggiBlok, lebar, tinggiBlok);
            ctx.fillStyle = '#ffffff';
            baris.forEach((teks, i) => {
                const y = tinggi - padding - ((baris.length - 1 - i) * (ukuranFont + 4));
                ctx.fillText(teks, padding, y);
            });
            ctx.restore();
        },
        async gantiKamera() {
            this.facing = this.facing === 'user' ? 'environment' : 'user';
            await this.bukaKamera();
        },
        ambilFoto() {
            const video = this.$refs.video;
            if (!video || !video.videoWidth) { return; }
            const kanvas = this.$refs.kanvas;
            kanvas.width = video.videoWidth;
            kanvas.height = video.videoHeight;
            const ctx = kanvas.getContext('2d');
            if (this.facing === 'user') {
                ctx.save();
                ctx.translate(kanvas.width, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, kanvas.width, kanvas.height);
                ctx.restore();
            } else {
                ctx.drawImage(video, 0, 0, kanvas.width, kanvas.height);
            }
            this.gambarWatermark(ctx, kanvas.width, kanvas.height);
            this.hentikanLokasi();
            kanvas.toBlob((blob) => {
                if (!blob) { return; }
                const berkas = new File([blob], 'swafoto-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(berkas);
                this.$refs.berkas.files = dt.files;
                this.setPratinjau(berkas);
                this.hentikan();
            }, 'image/jpeg', 0.9);
        },
        setPratinjau(berkas) {
            if (this.pratinjau) { URL.revokeObjectURL(this.pratinjau); }
            this.pratinjau = URL.createObjectURL(berkas);
            this.adaFoto = true;
            this.$dispatch('selfie-berubah', true);
            if (!this.waktuLokal) {
                this.waktuLokal = this.formatWaktuMakassar();
            }
        },
        dariBerkas(event) {
            const berkas = event.target.files[0];
            if (berkas) {
                this.hentikan();
                this.waktuLokal = this.formatWaktuMakassar();
                if (this.lat === null || this.akurasi === null || Number(this.akurasi) > 30) {
                    this.mintaLokasi(false);
                }
                this.setPratinjau(berkas);
            } else {
                this.batalFoto();
            }
        },
        batalFoto() {
            if (this.pratinjau) {
                URL.revokeObjectURL(this.pratinjau);
            }
            this.adaFoto = false;
            this.pratinjau = null;
            if (this.$refs.berkas) {
                this.$refs.berkas.value = '';
            }
            this.$dispatch('selfie-berubah', false);
            this.hentikan();
        },
        ulangi() {
            this.batalFoto();
            this.bukaKamera();
        },
        hentikan() {
            if (this.stream) {
                this.stream.getTracks().forEach((t) => t.stop());
                this.stream = null;
            }
            this.kameraAktif = false;
            this.hentikanLokasi();
        }
    }"
    @beforeunload.window="hentikan()"
>
    @if($tanpaForm)
        @include('components.partials.kamera-swafoto-isi', [
            'nama' => $nama,
            'petunjuk' => $petunjuk,
            'wajib' => $wajib,
            'tanpaForm' => true,
            'tombol' => $tombol,
            'kelasTombol' => $kelasTombol,
        ])
    @else
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @include('components.partials.kamera-swafoto-isi', [
                'nama' => $nama,
                'petunjuk' => $petunjuk,
                'wajib' => $wajib,
                'tanpaForm' => false,
                'tombol' => $tombol,
                'kelasTombol' => $kelasTombol,
            ])
        </form>
    @endif
</div>
