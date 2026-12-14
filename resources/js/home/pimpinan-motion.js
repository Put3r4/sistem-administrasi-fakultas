/**
 * Pimpinan Motion - Efek Animasi & Transisi Berperforma Tinggi
 * Fakultas Rekayasa Sistem, Universitas Teknologi Sumbawa
 * 
 * Modul ini hanya dimuat pada beranda publik.
 * Memanfaatkan GSAP + ScrollTrigger untuk:
 * - Efek kedalaman (depth effect) teks raksasa di belakang foto hero
 * - Reveal sequence saat halaman dimuat (timeline)
 * - Section pimpinan sticky dengan transisi scroll
 * - Parallax dan tilt kursor (desktop only)
 * - Dukungan penuh prefers-reduced-motion dan tata letak seluler adaptif
 */

import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const heroSection = document.getElementById('hero-section');
    if (!heroSection) return;

    const mm = gsap.matchMedia();

    // =========================================================================
    // SPRINT WORDMARK — kinetic letters + tagline words + soft idle motion
    // =========================================================================
    const sprintWordmark = document.getElementById('sprint-wordmark');
    if (sprintWordmark) {
        const letters = sprintWordmark.querySelectorAll('[data-sprint-letter]');
        const underline = document.getElementById('sprint-underline');
        const glow = document.getElementById('sprint-glow');
        const tagline = document.getElementById('sprint-tagline');
        const words = tagline ? tagline.querySelectorAll('[data-sprint-word]') : [];
        const accents = tagline ? tagline.querySelectorAll('[data-sprint-accent]') : [];
        const actions = document.getElementById('sprint-actions');
        const heroBlock = document.getElementById('sprint-hero-block');
        const trail = document.getElementById('sprint-trail');

        mm.add('(prefers-reduced-motion: reduce)', () => {
            gsap.set(letters, { opacity: 1, y: 0, rotateX: 0, scale: 1, filter: 'none' });
            gsap.set(underline, { scaleX: 1, opacity: 1 });
            gsap.set(glow, { opacity: 0.35 });
            gsap.set(words, { opacity: 1, y: 0 });
            gsap.set(actions, { opacity: 1, y: 0 });
            if (trail) {
                gsap.set(trail, { opacity: 0, visibility: 'hidden' });
            }
        });

        mm.add('(prefers-reduced-motion: no-preference)', () => {
            gsap.set(letters, {
                opacity: 0,
                y: 28,
                rotateX: -55,
                scale: 0.86,
                filter: 'blur(8px)',
                transformOrigin: '50% 100%',
            });
            gsap.set(underline, { scaleX: 0, opacity: 0, transformOrigin: 'left center' });
            gsap.set(glow, { opacity: 0, scale: 0.6 });
            gsap.set(words, { opacity: 0, y: 14 });
            gsap.set(actions, { opacity: 0, y: 16 });
            if (trail) {
                gsap.set(trail, { opacity: 0, x: 0 });
            }

            const sprintTl = gsap.timeline({ defaults: { ease: 'expo.out' } });
            const durasiSapuan = 1.65;
            const jarakSapuan = () => {
                const lebarGaris = underline ? underline.offsetWidth : sprintWordmark.offsetWidth;
                const lebarJejak = trail ? trail.offsetWidth : lebarGaris * 0.42;

                return Math.max(lebarGaris - lebarJejak, 0);
            };

            sprintTl
                .to(glow, { opacity: 0.55, scale: 1, duration: 0.7, ease: 'power2.out' })
                .to(
                    letters,
                    {
                        opacity: 1,
                        y: 0,
                        rotateX: 0,
                        scale: 1,
                        filter: 'blur(0px)',
                        duration: 0.75,
                        stagger: 0.055,
                    },
                    '-=0.45',
                );

            // Setelah huruf selesai: jejak menyapu di jalur underline, garis tertinggal di belakang kepala
            if (trail && underline) {
                const shimmer = trail.querySelector('[data-sprint-shimmer]');

                sprintTl
                    .addLabel('sprintDash')
                    .set(trail, { opacity: 1, x: () => -trail.offsetWidth }, 'sprintDash')
                    .to(
                        underline,
                        {
                            scaleX: 1,
                            opacity: 1,
                            duration: durasiSapuan,
                            ease: 'power1.inOut',
                        },
                        'sprintDash',
                    )
                    .to(
                        trail,
                        {
                            x: jarakSapuan,
                            duration: durasiSapuan,
                            ease: 'power1.inOut',
                        },
                        'sprintDash',
                    )
                    .to(
                        trail,
                        {
                            opacity: 0,
                            duration: 0.35,
                            ease: 'power1.in',
                        },
                        `sprintDash+=${durasiSapuan - 0.28}`,
                    );

                if (shimmer) {
                    sprintTl.fromTo(
                        shimmer,
                        { opacity: 0.35, xPercent: -20 },
                        {
                            opacity: 1,
                            xPercent: 20,
                            duration: durasiSapuan,
                            ease: 'sine.inOut',
                        },
                        'sprintDash',
                    );
                }
            }

            if (!trail) {
                sprintTl.to(
                    underline,
                    {
                        scaleX: 1,
                        opacity: 1,
                        duration: 0.85,
                        ease: 'power2.out',
                    },
                    '-=0.35',
                );
            }

            sprintTl
                .to(
                    words,
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.4,
                        stagger: 0.045,
                        ease: 'power2.out',
                    },
                    trail ? 'sprintDash+=0.85' : '-=0.2',
                )
                .to(
                    accents,
                    {
                        color: '#BB080B',
                        duration: 0.35,
                        stagger: 0.08,
                        ease: 'power1.out',
                    },
                    '-=0.25',
                )
                .to(
                    actions,
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.55,
                        ease: 'power2.out',
                    },
                    '-=0.15',
                );

            // Soft idle: glow breathe + subtle wordmark float
            sprintTl.add(() => {
                gsap.to(glow, {
                    opacity: 0.35,
                    scale: 1.08,
                    duration: 2.4,
                    yoyo: true,
                    repeat: -1,
                    ease: 'sine.inOut',
                });

                if (heroBlock) {
                    gsap.to(heroBlock, {
                        y: -4,
                        duration: 2.8,
                        yoyo: true,
                        repeat: -1,
                        ease: 'sine.inOut',
                    });
                }

                gsap.fromTo(
                    underline,
                    {
                        boxShadow: '0 0 6px rgba(187, 8, 11, 0.25), 0 0 0 rgba(255, 255, 255, 0)',
                    },
                    {
                        boxShadow: '0 0 16px rgba(187, 8, 11, 0.55), 0 0 28px rgba(255, 180, 180, 0.35)',
                        duration: 2.6,
                        yoyo: true,
                        repeat: -1,
                        ease: 'sine.inOut',
                    },
                );
            });
        });
    }

    // =========================================================================
    // KONDISI 1: PREFERS-REDUCED-MOTION (AKSESIBILITAS)
    // =========================================================================
    mm.add('(prefers-reduced-motion: reduce)', () => {
        // Tampilkan semua elemen statis langsung tanpa animasi rumit
        gsap.set('.hero-pimpinan-photo', { opacity: 1, y: 0, clipPath: 'none' });
        gsap.set('.hero-red-block', { scaleY: 1, opacity: 1 });
        gsap.set('.hero-accent-line', { scaleX: 1, opacity: 1 });
        gsap.set('.hero-pimpinan-label', { opacity: 1, y: 0 });
        gsap.set('#hero-marquee-container', { opacity: 0.35 });
        gsap.set('#hero-content-text', { opacity: 1, y: 0 });

        // Tampilkan kedua kartu pimpinan pada section sticky secara statis
        gsap.set('#stage-dekan-card', { opacity: 1, xPercent: 0, clipPath: 'none', position: 'relative' });
        gsap.set('#stage-wadek-card', { opacity: 1, xPercent: 0, clipPath: 'none', position: 'relative' });
        
        const stickyStage = document.getElementById('sticky-pimpinan-stage');
        if (stickyStage) {
            stickyStage.style.position = 'relative';
            stickyStage.style.height = 'auto';
            stickyStage.style.minHeight = 'auto';
        }
        const stickySection = document.getElementById('section-pimpinan-sticky');
        if (stickySection) {
            stickySection.style.minHeight = 'auto';
            stickySection.style.height = 'auto';
        }
    });

    // =========================================================================
    // KONDISI 2: DESKTOP BESAR (LEBAR >= 1024px)
    // =========================================================================
    mm.add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', () => {
        // --- 1. EFEK REVEAL SAAT HALAMAN DIMUAT (GSAP TIMELINE) ---
        const revealTl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        // Step 1: Blok Milano Red naik dari bawah di belakang foto
        revealTl.fromTo('.hero-red-block', 
            { scaleY: 0, transformOrigin: 'bottom' }, 
            { scaleY: 1, duration: 0.7, stagger: 0.15 }
        )
        // Step 2: Teks raksasa di belakang memudar masuk bersamaan
        .fromTo('#hero-marquee-container', 
            { opacity: 0 }, 
            { opacity: 0.45, duration: 0.8 }, 
            '<0.1'
        )
        // Step 3: Foto pimpinan muncul dari bawah lewat clip-path dan translasi Y
        .fromTo('.hero-pimpinan-photo',
            { clipPath: 'inset(100% 0 0 0)', y: 60, opacity: 0 },
            { clipPath: 'inset(0% 0 0 0)', y: 0, opacity: 1, duration: 0.9, stagger: 0.15 },
            '-=0.4'
        )
        // Step 4: Garis kecil Milano Red memanjang (scaleX 0 -> 1)
        .fromTo('.hero-accent-line',
            { scaleX: 0, transformOrigin: 'left' },
            { scaleX: 1, duration: 0.4, stagger: 0.1 },
            '-=0.3'
        )
        // Step 5: Label "Dekan" dan "Wakil Dekan" muncul bergantian
        .fromTo('.hero-pimpinan-label',
            { y: 16, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.5, stagger: 0.1 },
            '-=0.2'
        )
        // Step 6: Teks sambutan & tombol aksi
        .fromTo('#hero-content-text',
            { y: 24, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.6 },
            '-=0.3'
        );

        // --- 2. MARQUEE BERGERAK HORIZONTAL & PARALLAX SCROLL ---
        const marqueeTrack = document.getElementById('hero-marquee-track');
        let marqueeAnim = null;
        if (marqueeTrack) {
            marqueeAnim = gsap.to(marqueeTrack, {
                xPercent: -50,
                repeat: -1,
                duration: 48,
                ease: 'none'
            });
        }

        // Parallax ringan saat scroll (berlawanan arah & kedalaman berlapis)
        gsap.to('#hero-marquee-container', {
            yPercent: 12,
            ease: 'none',
            scrollTrigger: {
                trigger: '#hero-section',
                start: 'top top',
                end: 'bottom top',
                scrub: true,
            }
        });

        gsap.to('#hero-photos-wrap', {
            yPercent: 6,
            ease: 'none',
            scrollTrigger: {
                trigger: '#hero-section',
                start: 'top top',
                end: 'bottom top',
                scrub: true,
            }
        });

        // --- 3. TILT MENGIKUTI POSISI KURSOR (DESKTOP POINTER HALUS) ---
        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            const xToPhoto = gsap.quickTo('#hero-photos-wrap', 'x', { duration: 0.6, ease: 'power2.out' });
            const yToPhoto = gsap.quickTo('#hero-photos-wrap', 'y', { duration: 0.6, ease: 'power2.out' });
            const rotToPhoto = gsap.quickTo('#hero-photos-wrap', 'rotation', { duration: 0.6, ease: 'power2.out' });

            const xToText = gsap.quickTo('#hero-marquee-container', 'x', { duration: 0.8, ease: 'power2.out' });
            const yToText = gsap.quickTo('#hero-marquee-container', 'y', { duration: 0.8, ease: 'power2.out' });

            let mouseActive = true;

            const onMouseMove = (e) => {
                if (!mouseActive) return;
                const rect = heroSection.getBoundingClientRect();
                // Hentikan jika pengguna menggulir jauh dari hero
                if (rect.bottom < 0 || rect.top > window.innerHeight) return;

                const relX = (e.clientX - rect.left) / rect.width - 0.5;
                const relY = (e.clientY - rect.top) / rect.height - 0.5;

                xToPhoto(relX * 12);
                yToPhoto(relY * 12);
                rotToPhoto(relX * 2);

                xToText(-relX * 18);
                yToText(-relY * 18);
            };

            const onVisibilityChange = () => {
                mouseActive = !document.hidden;
            };

            window.addEventListener('mousemove', onMouseMove, { passive: true });
            document.addEventListener('visibilitychange', onVisibilityChange);

            // Bersihkan listener saat matchMedia revert
            return () => {
                window.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('visibilitychange', onVisibilityChange);
            };
        }

        // --- 4. SECTION PIMPINAN FAKULTAS STICKY (PERGANTIAN SAAT SCROLL) ---
        const stickySection = document.getElementById('section-pimpinan-sticky');
        const stickyStage = document.getElementById('sticky-pimpinan-stage');

        if (stickySection && stickyStage) {
            const stickyTl = gsap.timeline({
                scrollTrigger: {
                    trigger: '#section-pimpinan-sticky',
                    start: 'top top',
                    end: 'bottom bottom',
                    pin: '#sticky-pimpinan-stage',
                    scrub: 0.6,
                    anticipatePin: 1,
                }
            });

            // Tahap 1: Dekan tampil awal (progress 0)
            // Scroll 0.1 -> 0.45: Dekan bergeser ke kiri memudar (x, opacity, clip-path)
            stickyTl.to('#stage-dekan-card', {
                xPercent: -35,
                opacity: 0,
                clipPath: 'inset(0% 100% 0% 0%)',
                ease: 'power2.inOut',
                duration: 1
            }, 0.2)
            // Transisi halus latar panggung Carrara (#F0EDE8) -> Chalk (#E8E5DF)
            .to('#sticky-pimpinan-stage', {
                backgroundColor: '#E8E5DF',
                ease: 'none',
                duration: 1
            }, 0.2)
            // Indikator progres berpindah
            .to('#indicator-dot-dekan', { scale: 0.75, opacity: 0.4, duration: 0.5 }, 0.25)
            .to('#indicator-text-dekan', { opacity: 0.4, duration: 0.5 }, 0.25)
            .to('#indicator-dot-wadek', { scale: 1.25, opacity: 1, duration: 0.5 }, 0.5)
            .to('#indicator-text-wadek', { opacity: 1, fontWeight: '700', duration: 0.5 }, 0.5)
            // Tahap 2: Wakil Dekan masuk dari kanan
            .fromTo('#stage-wadek-card', {
                xPercent: 35,
                opacity: 0,
                clipPath: 'inset(0% 0% 0% 100%)'
            }, {
                xPercent: 0,
                opacity: 1,
                clipPath: 'inset(0% 0% 0% 0%)',
                ease: 'power2.out',
                duration: 1
            }, 0.55);

            // Interaksi Navigasi Indikator Progres Klik
            const btnScrollDekan = document.getElementById('btn-scroll-dekan');
            const btnScrollWadek = document.getElementById('btn-scroll-wadek');

            if (btnScrollDekan) {
                btnScrollDekan.addEventListener('click', () => {
                    const topPos = stickySection.offsetTop;
                    window.scrollTo({ top: topPos, behavior: 'smooth' });
                });
            }

            if (btnScrollWadek) {
                btnScrollWadek.addEventListener('click', () => {
                    const topPos = stickySection.offsetTop + (stickySection.offsetHeight * 0.55);
                    window.scrollTo({ top: topPos, behavior: 'smooth' });
                });
            }
        }
    });

    // =========================================================================
    // KONDISI 3: TABLET (LEBAR 768px - 1023px)
    // =========================================================================
    mm.add('(min-width: 768px) and (max-width: 1023px) and (prefers-reduced-motion: no-preference)', () => {
        // Reveal sederhana tanpa tilt dan parallax diminimalisir
        gsap.fromTo('.hero-red-block', 
            { scaleY: 0, transformOrigin: 'bottom' }, 
            { scaleY: 1, duration: 0.6, stagger: 0.1 }
        );
        gsap.fromTo('.hero-pimpinan-photo',
            { clipPath: 'inset(100% 0 0 0)', y: 40, opacity: 0 },
            { clipPath: 'inset(0% 0 0 0)', y: 0, opacity: 1, duration: 0.8, stagger: 0.15 }
        );
        gsap.fromTo('#hero-content-text',
            { opacity: 0, y: 15 },
            { opacity: 1, y: 0, duration: 0.6, delay: 0.2 }
        );

        // Section pimpinan sticky dengan scrub ringan
        const stickySection = document.getElementById('section-pimpinan-sticky');
        if (stickySection) {
            gsap.timeline({
                scrollTrigger: {
                    trigger: '#section-pimpinan-sticky',
                    start: 'top top',
                    end: 'bottom bottom',
                    pin: '#sticky-pimpinan-stage',
                    scrub: 0.5,
                }
            })
            .to('#stage-dekan-card', { opacity: 0, xPercent: -20, duration: 1 })
            .fromTo('#stage-wadek-card', { opacity: 0, xPercent: 20 }, { opacity: 1, xPercent: 0, duration: 1 }, 0.5);
        }
    });

    // =========================================================================
    // KONDISI 4: SELULER / MOBILE (LEBAR < 768px)
    // =========================================================================
    mm.add('(max-width: 767px)', () => {
        // Animasi reveal ringan viewport tanpa pin, tanpa tilt, tanpa marquee berat
        gsap.fromTo('.hero-pimpinan-photo',
            { opacity: 0, y: 30 },
            { opacity: 1, y: 0, duration: 0.7, stagger: 0.12, ease: 'power2.out' }
        );
        gsap.fromTo('#hero-content-text',
            { opacity: 0, y: 15 },
            { opacity: 1, y: 0, duration: 0.5, delay: 0.1 }
        );

        // Pada mobile, sticky section diganti dua kartu vertikal dengan scroll reveal alami
        const mobileCards = document.querySelectorAll('.mobile-pimpinan-card');
        mobileCards.forEach((card) => {
            gsap.fromTo(card,
                { opacity: 0, y: 30 },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.7,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: card,
                        start: 'top 85%',
                        toggleActions: 'play none none none'
                    }
                }
            );
        });
    });
});
