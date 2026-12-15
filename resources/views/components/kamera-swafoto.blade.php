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
        lat: null,
        lng: null,
        akurasi: null,
        waktuLokal: '',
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
                this.toast('Peramban akan meminta izin kamera. Izinkan akses untuk mengambil swafoto.', 'info');
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: this.facing } },
                    audio: false
                });
                this.kameraAktif = true;
                await this.$nextTick();
                this.$refs.video.srcObject = this.stream;
                this.mintaLokasi();
            } catch (e) {
                this.kameraAktif = false;
                const ditolak = e && (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError');
                this.galat = ditolak
                    ? 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan peramban, atau pilih foto dari berkas.'
                    : 'Kamera tidak dapat diakses. Silakan pilih foto dari berkas.';
                this.toast(this.galat, 'bahaya');
            }
        },
        mintaLokasi() {
            this.lokasiStatus = 'Meminta izin lokasi…';
            if (!navigator.geolocation) {
                this.lokasiStatus = 'Lokasi tidak tersedia di peramban ini';
                return;
            }
            this.toast('Peramban akan meminta izin lokasi untuk watermark swafoto.', 'info');
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lat = pos.coords.latitude;
                    this.lng = pos.coords.longitude;
                    this.akurasi = pos.coords.accuracy;
                    this.lokasiStatus = 'Lokasi diperoleh';
                },
                (err) => {
                    this.lat = null;
                    this.lng = null;
                    this.akurasi = null;
                    const ditolak = err && (err.code === 1 || err.code === err.PERMISSION_DENIED);
                    this.lokasiStatus = ditolak
                        ? 'Izin lokasi ditolak — watermark tanpa koordinat'
                        : 'Lokasi tidak tersedia';
                },
                { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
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
            const lokasi = (this.lat !== null && this.lng !== null)
                ? (Number(this.lat).toFixed(5) + ', ' + Number(this.lng).toFixed(5))
                : 'Lokasi tidak tersedia';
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
            ctx.drawImage(video, 0, 0, kanvas.width, kanvas.height);
            this.gambarWatermark(ctx, kanvas.width, kanvas.height);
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
                this.mintaLokasi();
                this.setPratinjau(berkas);
            } else {
                this.adaFoto = false;
                this.pratinjau = null;
                this.$dispatch('selfie-berubah', false);
            }
        },
        ulangi() {
            this.adaFoto = false;
            this.pratinjau = null;
            this.$refs.berkas.value = '';
            this.$dispatch('selfie-berubah', false);
            this.bukaKamera();
        },
        hentikan() {
            if (this.stream) {
                this.stream.getTracks().forEach((t) => t.stop());
                this.stream = null;
            }
            this.kameraAktif = false;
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
