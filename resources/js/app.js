import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

// Daftarkan lokal Bahasa Indonesia sebagai bawaan flatpickr
flatpickr.localize(Indonesian);

window.Alpine = Alpine;
window.flatpickr = flatpickr;

const FRS_KEY_AKTIVITAS_SESI = 'frs_aktivitas_terakhir';
const FRS_KEY_SINYAL_LOGOUT = 'frs_sinyal_logout_sesi';
const FRS_KEY_USER_SESI = 'frs_sesi_user_id';

// Reset posisi gulir & status sub-menu sidebar saat proses login atau logout
window.resetFrsSidebarNav = () => {
    if (window.FrsSidebarNav && typeof window.FrsSidebarNav.reset === 'function') {
        window.FrsSidebarNav.reset();
        return;
    }

    try {
        window.sessionStorage.removeItem('frs_sidebar_scroll');
        window.sessionStorage.removeItem('frs_sidebar_scroll_session');
        window.sessionStorage.removeItem('frs_sidebar_submenus');
    } catch (_) {}
};

window.bersihkanPenandaSesiTamu = () => {
    try {
        window.localStorage.removeItem(FRS_KEY_SINYAL_LOGOUT);
        window.localStorage.removeItem(FRS_KEY_AKTIVITAS_SESI);
        window.localStorage.removeItem(FRS_KEY_USER_SESI);
    } catch (_) {}
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const action = form.getAttribute('action') || '';
    const isLogoutForm = /\/logout(?:[/?#]|$)/i.test(action);
    const isLoginBoundary = /\/(login|two-factor-challenge|register)(?:[/?#]|$)/i.test(action);
    const isAuthBoundary = form.dataset.resetSidebarNav === 'true' || isLogoutForm || isLoginBoundary;

    if (isAuthBoundary) {
        window.resetFrsSidebarNav();
    }

    try {
        if (isLogoutForm) {
            window.localStorage.setItem(FRS_KEY_SINYAL_LOGOUT, JSON.stringify({
                alasan: 'manual',
                waktu: Date.now(),
            }));
            window.localStorage.removeItem(FRS_KEY_AKTIVITAS_SESI);
        } else if (isLoginBoundary) {
            window.localStorage.removeItem(FRS_KEY_SINYAL_LOGOUT);
            window.localStorage.setItem(FRS_KEY_AKTIVITAS_SESI, String(Date.now()));
        }
    } catch (_) {}
}, true);

// Komponen Alpine.js Pemantau Batas Waktu Sesi Tidak Aktif (Idle Timeout & Sinkronisasi Multi-Tab)
Alpine.data('frsBatasSesi', (konfigAwal = {}) => ({
    ingatSaya: Boolean(konfigAwal.ingatSaya),
    batasMenit: Number(konfigAwal.batasMenit || 5),
    totalIdleDetik: Number(konfigAwal.totalIdleDetik || 300),
    ambangHeningDetik: Number(konfigAwal.ambangHeningDetik || 240),
    peringatanDetik: Number(konfigAwal.peringatanDetik || 60),
    heartbeatAktifDetik: Number(konfigAwal.heartbeatAktifDetik || 60),
    heartbeatIngatSayaDetik: Number(konfigAwal.heartbeatIngatSayaDetik || 120),
    urlTetapAktif: konfigAwal.urlTetapAktif || '/sesi/tetap-aktif',
    urlLogoutTimeout: konfigAwal.urlLogoutTimeout || '/logout?reason=timeout',
    urlLogin: konfigAwal.urlLogin || '/login',
    urlLoginTimeout: konfigAwal.urlLoginTimeout || '/login?alasan=sesi-berakhir',
    userId: konfigAwal.userId ? String(konfigAwal.userId) : '',

    tampilModal: false,
    sisaDetik: Number(konfigAwal.peringatanDetik || 60),
    sedangKeluar: false,
    sedangMemperpanjang: false,
    pengumumanPembacaLayar: '',

    intervalId: null,
    terakhirCatatAktivitasMs: 0,
    terakhirHeartbeatMs: Date.now(),
    fokusSebelumnya: null,
    handlerAktivitas: null,
    handlerStorage: null,
    handlerVisibilitas: null,
    handlerFokus: null,

    init() {
        const sekarang = Date.now();
        this.terakhirHeartbeatMs = sekarang;

        try {
            const sinyalLama = window.localStorage.getItem(FRS_KEY_SINYAL_LOGOUT);
            if (sinyalLama) {
                window.localStorage.removeItem(FRS_KEY_SINYAL_LOGOUT);
            }

            if (this.userId) {
                window.localStorage.setItem(FRS_KEY_USER_SESI, this.userId);
            }

            this.simpanAktivitasLokal(sekarang);
        } catch (_) {}

        this.handlerAktivitas = () => this.catatInteraksiPengguna();
        const daftarEventAktivitas = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel'];
        daftarEventAktivitas.forEach((namaEvent) => {
            window.addEventListener(namaEvent, this.handlerAktivitas, { passive: true });
        });

        this.handlerStorage = (event) => this.tanganiPerubahanStorage(event);
        window.addEventListener('storage', this.handlerStorage);

        if (!this.ingatSaya) {
            this.handlerVisibilitas = () => {
                if (document.visibilityState === 'visible') {
                    this.evaluasiSesi();
                }
            };
            this.handlerFokus = () => this.evaluasiSesi();

            document.addEventListener('visibilitychange', this.handlerVisibilitas);
            window.addEventListener('focus', this.handlerFokus);

            this.intervalId = window.setInterval(() => {
                this.evaluasiSesi();
            }, 1000);
        }
    },

    destroy() {
        if (this.intervalId) {
            window.clearInterval(this.intervalId);
            this.intervalId = null;
        }

        if (this.handlerAktivitas) {
            ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel'].forEach((namaEvent) => {
                window.removeEventListener(namaEvent, this.handlerAktivitas);
            });
        }

        if (this.handlerStorage) {
            window.removeEventListener('storage', this.handlerStorage);
        }

        if (this.handlerVisibilitas) {
            document.removeEventListener('visibilitychange', this.handlerVisibilitas);
        }

        if (this.handlerFokus) {
            window.removeEventListener('focus', this.handlerFokus);
        }
    },

    ambilCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    },

    bacaAktivitasLokal() {
        try {
            const nilai = Number(window.localStorage.getItem(FRS_KEY_AKTIVITAS_SESI));
            if (Number.isFinite(nilai) && nilai > 0) {
                return nilai;
            }
        } catch (_) {}

        return this.terakhirCatatAktivitasMs || Date.now();
    },

    simpanAktivitasLokal(waktuMs) {
        this.terakhirCatatAktivitasMs = waktuMs;
        try {
            window.localStorage.setItem(FRS_KEY_AKTIVITAS_SESI, String(waktuMs));
        } catch (_) {}
    },

    catatInteraksiPengguna() {
        if (this.sedangKeluar) {
            return;
        }

        const sekarang = Date.now();
        if ((sekarang - this.terakhirCatatAktivitasMs) < 1000) {
            return;
        }

        if (this.ingatSaya) {
            this.simpanAktivitasLokal(sekarang);
            if ((sekarang - this.terakhirHeartbeatMs) >= (this.heartbeatIngatSayaDetik * 1000)) {
                this.kirimHeartbeat();
            }
            return;
        }

        // Saat modal peringatan sudah muncul, pengguna wajib menekan tombol secara eksplisit
        if (this.tampilModal) {
            return;
        }

        this.simpanAktivitasLokal(sekarang);
    },

    evaluasiSesi() {
        if (this.ingatSaya || this.sedangKeluar) {
            return;
        }

        const sekarang = Date.now();
        const aktivitasTerakhir = this.bacaAktivitasLokal();
        const idleDetik = Math.max(0, Math.floor((sekarang - aktivitasTerakhir) / 1000));

        if (idleDetik < this.ambangHeningDetik) {
            if (this.tampilModal) {
                this.sembunyikanModal();
            }

            const selisihHeartbeatDetik = (sekarang - this.terakhirHeartbeatMs) / 1000;
            if (
                selisihHeartbeatDetik >= this.heartbeatAktifDetik
                && aktivitasTerakhir > this.terakhirHeartbeatMs
            ) {
                this.kirimHeartbeat();
            }

            return;
        }

        const sisa = this.peringatanDetik - (idleDetik - this.ambangHeningDetik);
        if (sisa <= 0) {
            this.sisaDetik = 0;
            this.lakukanLogoutOtomatis();
            return;
        }

        this.sisaDetik = sisa;

        if (!this.tampilModal) {
            this.bukaModalPeringatan();
        } else if (sisa === 30 || sisa === 10) {
            this.pengumumanPembacaLayar = `Sesi akan berakhir dalam ${sisa} detik. Tekan Tetap Masuk untuk memperpanjang sesi.`;
        }
    },

    bukaModalPeringatan() {
        this.fokusSebelumnya = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.tampilModal = true;
        this.pengumumanPembacaLayar = `Peringatan batas waktu sesi. Sesi Anda akan berakhir dalam ${this.sisaDetik} detik karena tidak ada aktivitas.`;

        this.$nextTick(() => {
            this.$refs.tombolTetapMasuk?.focus();
        });
    },

    sembunyikanModal() {
        this.tampilModal = false;
        this.sisaDetik = this.peringatanDetik;
        this.pengumumanPembacaLayar = '';

        if (this.fokusSebelumnya && typeof this.fokusSebelumnya.focus === 'function') {
            this.$nextTick(() => {
                this.fokusSebelumnya?.focus();
                this.fokusSebelumnya = null;
            });
        }
    },

    async tetapMasuk() {
        if (this.sedangKeluar || this.sedangMemperpanjang) {
            return;
        }

        this.sedangMemperpanjang = true;
        const sekarang = Date.now();
        this.simpanAktivitasLokal(sekarang);
        this.sembunyikanModal();

        await this.kirimHeartbeat();
        this.sedangMemperpanjang = false;
    },

    keluarSekarang() {
        this.lakukanLogoutOtomatis();
    },

    async kirimHeartbeat() {
        this.terakhirHeartbeatMs = Date.now();

        try {
            const respons = await window.fetch(this.urlTetapAktif, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (respons.status === 401 || respons.status === 419) {
                window.resetFrsSidebarNav?.();
                window.location.replace(this.urlLoginTimeout);
                return;
            }

            if (respons.ok) {
                const data = await respons.json();
                if (data && Number.isFinite(Number(data.batas_idle_menit))) {
                    const menitBaru = Number(data.batas_idle_menit);
                    if (menitBaru > 0 && menitBaru !== this.batasMenit) {
                        this.batasMenit = menitBaru;
                        this.totalIdleDetik = menitBaru * 60;
                        this.ambangHeningDetik = Math.max(10, this.totalIdleDetik - this.peringatanDetik);
                    }
                }
            }
        } catch (_) {
            // Abaikan gangguan jaringan sementara; penegakan akhir tetap dijaga server
        }
    },

    async lakukanLogoutOtomatis() {
        if (this.sedangKeluar) {
            return;
        }

        this.sedangKeluar = true;
        if (this.intervalId) {
            window.clearInterval(this.intervalId);
            this.intervalId = null;
        }

        window.resetFrsSidebarNav?.();

        let tujuanRedirect = this.urlLoginTimeout;

        try {
            const urlTarget = new URL(this.urlLogoutTimeout, window.location.origin);
            urlTarget.searchParams.set('batas_menit', String(this.batasMenit));

            const respons = await window.fetch(urlTarget.toString(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': this.ambilCsrfToken(),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    reason: 'timeout',
                    batas_menit: this.batasMenit,
                }),
            });

            if (respons.ok) {
                const data = await respons.json().catch(() => null);
                if (data && typeof data.redirect === 'string') {
                    tujuanRedirect = data.redirect;
                } else {
                    tujuanRedirect = this.urlLogin;
                }
            } else if (respons.status === 419) {
                const data419 = await respons.json().catch(() => null);
                if (data419 && typeof data419.redirect === 'string') {
                    tujuanRedirect = data419.redirect;
                }
            }
        } catch (_) {
            // Jika jaringan terputus atau sesi telah kedaluwarsa, tetap arahkan ke halaman login dengan penanda timeout
        } finally {
            // Siarkan sinyal logout ke tab lain SETELAH server selesai memutus sesi agar tab lain
            // memuat halaman login dengan token CSRF baru yang sah (tidak terbalap invalidasi sesi).
            try {
                window.localStorage.setItem(FRS_KEY_SINYAL_LOGOUT, JSON.stringify({
                    alasan: 'timeout',
                    batasMenit: this.batasMenit,
                    waktu: Date.now(),
                }));
                window.localStorage.removeItem(FRS_KEY_AKTIVITAS_SESI);
            } catch (_) {}
        }

        window.location.replace(tujuanRedirect);
    },

    tanganiPerubahanStorage(event) {
        if (event.key === FRS_KEY_SINYAL_LOGOUT && event.newValue) {
            if (this.sedangKeluar) {
                return;
            }

            this.sedangKeluar = true;
            if (this.intervalId) {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
            }

            window.resetFrsSidebarNav?.();

            let arahkanKe = this.urlLogin;
            try {
                const info = JSON.parse(event.newValue);
                if (info && info.alasan === 'timeout') {
                    arahkanKe = this.urlLoginTimeout;
                }
            } catch (_) {}

            window.location.replace(arahkanKe);
            return;
        }

        if (event.key === FRS_KEY_AKTIVITAS_SESI && event.newValue && !this.ingatSaya) {
            this.evaluasiSesi();
        }
    },

    formatHitungMundur() {
        const detik = Math.max(0, Math.ceil(this.sisaDetik));
        const mnt = String(Math.floor(detik / 60)).padStart(2, '0');
        const dtk = String(detik % 60).padStart(2, '0');
        return `${mnt}:${dtk}`;
    },

    persentaseSisa() {
        if (this.peringatanDetik <= 0) {
            return 0;
        }
        return Math.max(0, Math.min(100, Math.round((this.sisaDetik / this.peringatanDetik) * 100)));
    },

    jebakFokus(event) {
        if (!this.tampilModal) {
            return;
        }

        const fokusBisa = Array.from(
            this.$el.querySelectorAll('button:not([disabled]), [href], [tabindex]:not([tabindex="-1"])')
        );
        if (fokusBisa.length === 0) {
            return;
        }

        const pertama = fokusBisa[0];
        const terakhir = fokusBisa[fokusBisa.length - 1];

        if (event.shiftKey && document.activeElement === pertama) {
            terakhir.focus();
            event.preventDefault();
        } else if (!event.shiftKey && document.activeElement === terakhir) {
            pertama.focus();
            event.preventDefault();
        }
    },
}));

// Utilitas global inisialisasi flatpickr untuk Alpine.js
window.initDatePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        dateFormat: 'd/m/Y',
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initTimePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        enableTime: true,
        noCalendar: true,
        dateFormat: 'H:i',
        time_24hr: true,
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initDateRangePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        mode: 'range',
        dateFormat: 'd/m/Y',
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initDateTimePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        enableTime: true,
        dateFormat: 'd/m/Y H:i',
        time_24hr: true,
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

// Tanggal berformat Indonesia dd/mm/yyyy; nilai yang diserahkan tetap YYYY-MM-DD.
// Jangan pakai Alpine x-model pada elemen yang sama: altInput membuat Alpine menimpa nilai tersembunyi.
window.initTanggalIndonesia = (element, options = {}) => {
    const { onChange: userOnChange, ...rest } = options;

    return flatpickr(element, {
        locale: Indonesian,
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd/m/Y',
        allowInput: true,
        disableMobile: true,
        ...rest,
        onChange: (selectedDates, dateStr, instance) => {
            if (typeof userOnChange === 'function') {
                userOnChange(selectedDates, dateStr, instance);
            } else if (Array.isArray(userOnChange)) {
                userOnChange.forEach((fn) => {
                    if (typeof fn === 'function') {
                        fn(selectedDates, dateStr, instance);
                    }
                });
            }
        },
    });
};

// Penyegar otomatis token CSRF pada formulir autentikasi tamu (login/registrasi)
// agar halaman yang dibiarkan terbuka melampaui SESSION_LIFETIME tetap berhasil masuk pada percobaan pertama.
const inisialisasiPenyegarCsrfTamu = () => {
    const daftarForm = Array.from(document.querySelectorAll('form[data-segar-csrf="true"]'));
    if (daftarForm.length === 0) {
        return;
    }

    const urlToken = daftarForm[0].dataset.csrfUrl || '/sesi/token-csrf';
    const AMBANG_SEGARKAN_MS = 60 * 1000;
    let waktuTokenSegarMs = Date.now();
    let janjiPenyegaran = null;

    const terapkanTokenKeDokumen = (tokenBaru) => {
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf) {
            metaCsrf.setAttribute('content', tokenBaru);
        }

        document.querySelectorAll('input[name="_token"]').forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.value = tokenBaru;
            }
        });
    };

    const segarkanTokenCsrf = (paksa = false) => {
        if (!paksa && (Date.now() - waktuTokenSegarMs) < AMBANG_SEGARKAN_MS) {
            return Promise.resolve(true);
        }

        if (janjiPenyegaran) {
            return janjiPenyegaran;
        }

        janjiPenyegaran = window.fetch(urlToken, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(async (respons) => {
                if (!respons.ok) {
                    return false;
                }

                const data = await respons.json().catch(() => null);
                if (data && typeof data.token === 'string' && data.token.length > 0) {
                    terapkanTokenKeDokumen(data.token);
                    waktuTokenSegarMs = Date.now();
                    return true;
                }

                return false;
            })
            .catch(() => false)
            .finally(() => {
                janjiPenyegaran = null;
            });

        return janjiPenyegaran;
    };

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            waktuTokenSegarMs = 0;
            segarkanTokenCsrf(true);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            segarkanTokenCsrf(false);
        }
    });

    window.addEventListener('focus', () => {
        segarkanTokenCsrf(false);
    });

    window.addEventListener('storage', (event) => {
        if (event.key === FRS_KEY_SINYAL_LOGOUT && event.newValue) {
            waktuTokenSegarMs = 0;
            segarkanTokenCsrf(true);
        }
    });

    daftarForm.forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        let sedangKirimLangsung = false;
        let sedangMenungguToken = false;

        form.addEventListener('focusin', () => {
            segarkanTokenCsrf(false);
        });

        form.addEventListener('submit', async (event) => {
            if (sedangKirimLangsung) {
                sedangKirimLangsung = false;
                return;
            }

            if (sedangMenungguToken) {
                event.preventDefault();
                return;
            }

            const perluSegarkan = janjiPenyegaran !== null || (Date.now() - waktuTokenSegarMs) >= AMBANG_SEGARKAN_MS;
            if (!perluSegarkan) {
                return;
            }

            event.preventDefault();
            sedangMenungguToken = true;
            const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;

            try {
                await segarkanTokenCsrf(true);
            } finally {
                sedangMenungguToken = false;
                sedangKirimLangsung = true;

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter);
                } else {
                    form.submit();
                }
            }
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inisialisasiPenyegarCsrfTamu, { once: true });
} else {
    inisialisasiPenyegarCsrfTamu();
}

// Utilitas pengambilan koordinat GPS presisi tinggi dengan watchPosition & seleksi akurasi terbaik
window.frsLokasiPresisi = {
    konteksAman() {
        return Boolean(
            window.isSecureContext ||
            ['localhost', '127.0.0.1'].includes(window.location.hostname)
        );
    },
    kualitasAkurasi(akurasi) {
        if (akurasi === null || akurasi === undefined || akurasi === '') {
            return null;
        }
        const nilai = Number(akurasi);
        if (!Number.isFinite(nilai) || nilai < 0) {
            return null;
        }
        if (nilai <= 30) {
            return { tingkat: 'akurat', label: 'Akurat' };
        }
        if (nilai <= 100) {
            return { tingkat: 'cukup', label: 'Cukup akurat' };
        }
        return { tingkat: 'rendah', label: 'Kurang akurat' };
    },
    formatJarak(meter) {
        if (meter === null || meter === undefined || meter === '') {
            return '';
        }
        const nilai = Number(meter);
        if (!Number.isFinite(nilai) || nilai < 0) {
            return '';
        }
        if (nilai < 1000) {
            return `${Math.round(nilai)} m`;
        }
        return `${(nilai / 1000).toFixed(1).replace('.', ',')} km`;
    },
    ambil(opsi = {}) {
        const targetAkurasi = Number(opsi.targetAkurasi ?? 25);
        const maksDurasiMs = Number(opsi.maksDurasiMs ?? 12000);
        const timeoutMs = Number(opsi.timeoutMs ?? 20000);
        const { onMulai, onUpdate, onSelesai, onGagal } = opsi;

        if (!this.konteksAman()) {
            onGagal?.({ nonHttps: true, ditolak: false, pesan: 'Lokasi butuh HTTPS' });
            return { hentikan() {} };
        }

        if (!navigator.geolocation) {
            onGagal?.({ nonHttps: false, ditolak: false, pesan: 'GPS tidak didukung peramban' });
            return { hentikan() {} };
        }

        onMulai?.();

        let watchId = null;
        let timerId = null;
        let selesai = false;
        let terbaik = null;

        const bersihkan = () => {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            if (timerId !== null) {
                window.clearTimeout(timerId);
                timerId = null;
            }
        };

        const hentikan = () => {
            if (selesai) {
                return;
            }
            selesai = true;
            bersihkan();
        };

        const selesaikanDengan = (data) => {
            if (selesai) {
                return;
            }
            selesai = true;
            bersihkan();
            onSelesai?.(data);
        };

        const gagalkanDengan = (err) => {
            if (selesai) {
                return;
            }
            selesai = true;
            bersihkan();
            onGagal?.(err);
        };

        const fallbackRendah = () => {
            bersihkan();
            if (selesai) {
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (selesai || !pos || !pos.coords) {
                        return;
                    }
                    const akurasiRaw = Number(pos.coords.accuracy);
                    selesaikanDengan({
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        akurasi: Number.isFinite(akurasiRaw) ? akurasiRaw : null,
                    });
                },
                (err) => {
                    const ditolak = Boolean(err && (err.code === 1 || err.code === err.PERMISSION_DENIED));
                    gagalkanDengan({
                        nonHttps: false,
                        ditolak,
                        pesan: ditolak ? 'Izin lokasi diblokir peramban' : 'Lokasi gagal diambil',
                    });
                },
                { enableHighAccuracy: false, timeout: 6000, maximumAge: 0 }
            );
        };

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (selesai || !pos || !pos.coords) {
                    return;
                }
                const akurasiRaw = Number(pos.coords.accuracy);
                const data = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    akurasi: Number.isFinite(akurasiRaw) ? akurasiRaw : null,
                };
                const akurasiBaru = data.akurasi ?? Number.POSITIVE_INFINITY;
                const akurasiTerbaik = terbaik?.akurasi ?? Number.POSITIVE_INFINITY;
                const diterima =
                    terbaik === null ||
                    akurasiBaru < akurasiTerbaik ||
                    (akurasiBaru <= akurasiTerbaik + 5 && akurasiBaru <= 50);

                if (diterima) {
                    terbaik = data;
                    onUpdate?.(terbaik);
                }

                if (terbaik.akurasi !== null && terbaik.akurasi <= targetAkurasi) {
                    selesaikanDengan(terbaik);
                }
            },
            (err) => {
                if (selesai) {
                    return;
                }
                const ditolak = Boolean(err && (err.code === 1 || err.code === err.PERMISSION_DENIED));
                if (ditolak) {
                    gagalkanDengan({
                        nonHttps: false,
                        ditolak: true,
                        pesan: 'Izin lokasi diblokir peramban',
                    });
                    return;
                }
                if (terbaik !== null) {
                    selesaikanDengan(terbaik);
                    return;
                }
                fallbackRendah();
            },
            { enableHighAccuracy: true, timeout: timeoutMs, maximumAge: 0 }
        );

        timerId = window.setTimeout(() => {
            if (selesai) {
                return;
            }
            if (terbaik !== null) {
                selesaikanDengan(terbaik);
            } else {
                fallbackRendah();
            }
        }, maksDurasiMs);

        return { hentikan };
    },
};

/**
 * Kunci submit ganda: disable tombol submit + tampilkan spinner saat form dikirim.
 * Dipasang di fase bubble agar validasi klien (preventDefault di elemen form)
 * sempat membatalkan kirim sebelum spinner muncul.
 * Lewati form GET (filter/navigasi query), data-skip-submit-lock, aksi ringan
 * pratinjau/draf, serta submit yang sudah dicegah (defaultPrevented).
 */
const bukaKunciSubmitForm = (form) => {
    if (! (form instanceof HTMLFormElement)) {
        return;
    }
    delete form.dataset.frsSubmitting;
    form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach((el) => {
        if (! (el instanceof HTMLButtonElement || el instanceof HTMLInputElement)) {
            return;
        }
        el.disabled = false;
        el.removeAttribute('aria-busy');
        el.querySelectorAll('[data-frs-spinner]').forEach((spinner) => spinner.remove());
    });
};

window.frsBukaKunciSubmitForm = bukaKunciSubmitForm;

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (! (form instanceof HTMLFormElement)) {
        return;
    }
    if (event.defaultPrevented) {
        bukaKunciSubmitForm(form);
        return;
    }
    if (form.dataset.skipSubmitLock === 'true') {
        return;
    }
    if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') {
        return;
    }

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    const formaction = submitter?.getAttribute?.('formaction') || '';
    const aksiRingan = Boolean(
        submitter?.dataset?.pratinjau === 'true'
        || submitter?.dataset?.draf === 'true'
        || formaction.includes('/pratinjau')
        || formaction.includes('/draf')
        || formaction.includes('simpan-draf')
    );
    if (aksiRingan) {
        return;
    }

    if (form.dataset.frsSubmitting === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.frsSubmitting = '1';

    const tombol = form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])');
    tombol.forEach((el) => {
        if (el instanceof HTMLButtonElement || el instanceof HTMLInputElement) {
            el.disabled = true;
            el.setAttribute('aria-busy', 'true');
            if (el instanceof HTMLButtonElement && ! el.querySelector('[data-frs-spinner]')) {
                const spinner = document.createElement('span');
                spinner.dataset.frsSpinner = '1';
                spinner.className = 'inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin mr-1.5 align-middle';
                spinner.setAttribute('aria-hidden', 'true');
                el.prepend(spinner);
            }
        }
    });
});

Alpine.start();
