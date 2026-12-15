/**
 * Orbit Fakultas - Motion scrub keluar/masuk + ayunan putar kiri-kanan.
 * GSAP + ScrollTrigger, hormati prefers-reduced-motion.
 */

import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('orbit-fakultas');
    if (!section) {
        return;
    }

    const stage = section.querySelector('[data-orbit-stage]');
    const ring = section.querySelector('[data-orbit-ring]');
    const core = section.querySelector('.orbit-core');
    const glow = section.querySelector('.orbit-core-glow');
    const nodes = Array.from(section.querySelectorAll('.orbit-prodi-node'));
    const labels = section.querySelectorAll('.orbit-prodi-label');
    const rings = section.querySelectorAll('.orbit-ring-outer, .orbit-ring-inner');
    const stats = section.querySelectorAll('.orbit-stat');
    const counters = section.querySelectorAll('.orbit-count');

    const degToRad = (deg) => (deg * Math.PI) / 180;

    const orbitOffset = (el, radiusPercent) => {
        const angle = Number(el.dataset.orbitAngle || 0);
        const stageSize = stage?.clientWidth || 400;
        const radiusPx = (radiusPercent / 100) * stageSize;
        const rad = degToRad(angle);

        return {
            x: Math.cos(rad) * radiusPx,
            y: Math.sin(rad) * radiusPx,
        };
    };

    const applyOrbitRadius = (elements, factor) => {
        elements.forEach((el) => {
            const baseRadius = Number(el.dataset.orbitRadius || 0);
            const { x, y } = orbitOffset(el, baseRadius * factor);
            const half = el.offsetWidth / 2;
            gsap.set(el, {
                x: x - half,
                y: y - half,
            });
        });
    };

    const applyRingRotation = (angle) => {
        if (!ring) {
            return;
        }

        ring.style.transform = `rotate(${angle}deg)`;
        labels.forEach((label) => {
            label.style.transform = `rotate(${-angle}deg)`;
        });
    };

    const setExpandedState = () => {
        gsap.set([core, glow, ...rings, ...stats], { opacity: 1, scale: 1, y: 0 });
        gsap.set(nodes, { opacity: 1, scale: 1 });
        applyOrbitRadius(nodes, 1);
        applyRingRotation(0);

        counters.forEach((el) => {
            el.textContent = String(Number(el.dataset.target || 0));
        });
    };

    const jalankanCountUp = () => {
        counters.forEach((el) => {
            if (el.dataset.counted === '1') {
                return;
            }
            el.dataset.counted = '1';

            const target = Number(el.dataset.target || 0);
            const state = { value: 0 };

            gsap.to(state, {
                value: target,
                duration: 1,
                ease: 'power2.out',
                onUpdate: () => {
                    el.textContent = String(Math.round(state.value));
                },
            });
        });
    };

    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        setExpandedState();
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        gsap.set(core, { opacity: 0.85, scale: 0.82 });
        gsap.set(glow, { opacity: 0.2, scale: 0.6 });
        gsap.set(rings, { opacity: 0, scale: 0.55 });
        gsap.set(stats, { opacity: 0, y: 18 });
        gsap.set(nodes, { opacity: 0.35, scale: 0.55 });
        applyOrbitRadius(nodes, 0);
        applyRingRotation(0);
        counters.forEach((el) => {
            el.textContent = '0';
            delete el.dataset.counted;
        });

        const bloom = { factor: 0 };

        const tl = gsap.timeline({
            scrollTrigger: {
                trigger: section,
                start: 'top 85%',
                end: 'bottom 25%',
                scrub: 0.65,
                onUpdate: (self) => {
                    if (self.progress > 0.28) {
                        jalankanCountUp();
                    }
                },
                invalidateOnRefresh: true,
            },
            defaults: { ease: 'none' },
        });

        // Fase 1: menyatu → pecah ke luar
        tl.to(bloom, {
            factor: 1,
            duration: 0.55,
            onUpdate: () => {
                applyOrbitRadius(nodes, bloom.factor);
            },
        }, 0)
            .to(nodes, {
                opacity: 1,
                scale: 1,
                duration: 0.45,
                stagger: 0.03,
            }, 0)
            .to(rings, {
                opacity: 1,
                scale: 1,
                duration: 0.5,
                stagger: 0.04,
            }, 0)
            .to(core, {
                opacity: 1,
                scale: 1,
                duration: 0.4,
            }, 0)
            .to(glow, {
                opacity: 0.85,
                scale: 1.15,
                duration: 0.5,
            }, 0)
            .to(stats, {
                opacity: 1,
                y: 0,
                duration: 0.4,
                stagger: 0.05,
            }, 0.05);

        // Fase 2: menyatu kembali saat scroll terus ke bawah
        tl.to(bloom, {
            factor: 0.08,
            duration: 0.45,
            onUpdate: () => {
                applyOrbitRadius(nodes, bloom.factor);
            },
        }, 0.55)
            .to(nodes, {
                opacity: 0.4,
                scale: 0.7,
                duration: 0.4,
            }, 0.55)
            .to(rings, {
                opacity: 0.25,
                scale: 0.72,
                duration: 0.4,
            }, 0.55)
            .to(glow, {
                opacity: 0.35,
                scale: 0.75,
                duration: 0.4,
            }, 0.55)
            .to(core, {
                scale: 0.92,
                duration: 0.35,
            }, 0.55);

        // Ayunan putar kiri ↔ kanan (aktif saat orbit terbuka)
        const orbitState = { angle: 0 };
        const swing = gsap.to(orbitState, {
            angle: 38,
            duration: 4.5,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
            paused: true,
            onUpdate: () => {
                applyRingRotation(orbitState.angle);
            },
        });

        // Mulai dari kiri dulu agar terasa bolak-balik
        orbitState.angle = -38;
        applyRingRotation(orbitState.angle);

        ScrollTrigger.create({
            trigger: section,
            start: 'top 80%',
            end: 'bottom 30%',
            onEnter: () => swing.play(),
            onEnterBack: () => swing.play(),
            onLeave: () => swing.pause(),
            onLeaveBack: () => swing.pause(),
        });

        const pauseSwing = () => swing.pause();
        const resumeSwing = () => swing.play();
        section.addEventListener('mouseenter', pauseSwing);
        section.addEventListener('mouseleave', resumeSwing);

        // Pulse halo inti
        const glowPulse = gsap.to(glow, {
            opacity: 0.55,
            duration: 1.8,
            yoyo: true,
            repeat: -1,
            ease: 'sine.inOut',
            paused: true,
        });

        ScrollTrigger.create({
            trigger: section,
            start: 'top 80%',
            end: 'bottom 30%',
            onEnter: () => glowPulse.play(),
            onEnterBack: () => glowPulse.play(),
            onLeave: () => glowPulse.pause(),
            onLeaveBack: () => glowPulse.pause(),
        });

        const onResize = () => {
            applyOrbitRadius(nodes, bloom.factor);
            applyRingRotation(orbitState.angle);
            ScrollTrigger.refresh();
        };

        window.addEventListener('resize', onResize);

        return () => {
            window.removeEventListener('resize', onResize);
            section.removeEventListener('mouseenter', pauseSwing);
            section.removeEventListener('mouseleave', resumeSwing);
            swing.kill();
            glowPulse.kill();
            applyRingRotation(0);
        };
    });
});
