/* Portal Informasi Dinamis (landing.php): carousel controls, WITA clock & login dialog */
(function () {
    'use strict';

    // 1. Login Dialog
    const dialog = document.getElementById('loginDialog');
    const btnOpen = document.getElementById('btnOpenLogin');
    const btnClose = document.getElementById('btnCloseLogin');
    const userInput = document.getElementById('login_username');
    const passInput = document.getElementById('login_password');
    const btnTogglePass = document.getElementById('btnTogglePassword');
    const eyeShow = document.getElementById('eyeIconShow');
    const eyeHide = document.getElementById('eyeIconHide');

    function openModal() {
        if (!dialog || dialog.open) return;
        dialog.showModal();
        stopAutoRotate();
        window.setTimeout(function () {
            if (userInput) userInput.focus();
        }, 60);
    }

    function closeModal() {
        if (dialog && dialog.open) dialog.close();
    }

    if (btnOpen) btnOpen.addEventListener('click', openModal);
    if (btnClose) btnClose.addEventListener('click', closeModal);
    if (dialog) {
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) closeModal();
        });
        dialog.addEventListener('close', function () {
            scheduleAutoRotate();
            if (btnOpen && document.contains(btnOpen)) {
                btnOpen.focus();
            }
        });
    }

    if (btnTogglePass && passInput) {
        btnTogglePass.addEventListener('click', function () {
            const isPwd = passInput.type === 'password';
            passInput.type = isPwd ? 'text' : 'password';
            btnTogglePass.setAttribute('aria-label', isPwd ? 'Sembunyikan password' : 'Tampilkan password');
            if (eyeShow) eyeShow.classList.toggle('hidden', isPwd);
            if (eyeHide) eyeHide.classList.toggle('hidden', !isPwd);
        });
    }

    // 2. Live WITA Clock
    const clockEl = document.getElementById('portalWitaClock');
    function updateClock() {
        if (!clockEl || document.hidden) return;
        try {
            const fmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Makassar',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            });
            clockEl.textContent = fmt.format(new Date()).replace('.', ':') + ' WITA';
        } catch (e) {
            // Leave server-rendered timestamp intact
        }
    }
    updateClock();
    const clockTimer = window.setInterval(updateClock, 30000);
    window.addEventListener('beforeunload', function () {
        window.clearInterval(clockTimer);
    });

    // 3. Accessible Auto-Rotating Showcase Carousel
    const section = document.getElementById('portalShowcase');
    const track = document.getElementById('portalTrack');
    const counterEl = document.getElementById('portalSlideCounter');
    const headingEl = document.getElementById('portalSlideHeading');
    const statusEl = document.getElementById('portalSlideStatus');
    const pauseBtn = section ? section.querySelector('[data-portal-pause]') : null;
    const pauseIcon = pauseBtn ? pauseBtn.querySelector('[data-icon-pause]') : null;
    const playIcon = pauseBtn ? pauseBtn.querySelector('[data-icon-play]') : null;
    const pauseLabel = pauseBtn ? pauseBtn.querySelector('[data-pause-label]') : null;
    const progressBar = document.getElementById('portalProgressBar');
    const prevBtn = section ? section.querySelector('[data-direction="previous"]') : null;
    const nextBtn = section ? section.querySelector('[data-direction="next"]') : null;
    const markers = Array.from(document.querySelectorAll('.portal-marker[data-slide-target]'));
    const jumpCards = Array.from(document.querySelectorAll('[data-slide-jump]'));
    const slides = track ? Array.from(track.querySelectorAll('.portal-slide')) : [];

    const ROTATE_MS = 8000;
    const reduceMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    let userPaused = false;
    let isHovered = false;
    let isFocused = false;
    let autoTimer = null;
    let rafId = 0;
    let settleFallbackTimer = 0;
    let activeIndex = 0;
    let settledIndex = 0;
    let pendingTarget = null;
    let userInitiatedNav = false;
    let isProgrammaticScroll = false;

    function prefersReduced() {
        return !!(reduceMotionQuery && reduceMotionQuery.matches);
    }

    function canAutoRotate() {
        if (!track || slides.length < 2) return false;
        if (userPaused || isHovered || isFocused || document.hidden) return false;
        if (dialog && dialog.open) return false;
        if (prefersReduced()) return false;
        return true;
    }

    function resetProgressBar() {
        if (!progressBar) return;
        progressBar.classList.remove('is-running');
        void progressBar.offsetWidth;
        if (canAutoRotate()) {
            progressBar.style.setProperty('--portal-rotate-ms', ROTATE_MS + 'ms');
            progressBar.classList.add('is-running');
        }
    }

    function stopAutoRotate() {
        if (autoTimer) {
            window.clearTimeout(autoTimer);
            autoTimer = null;
        }
        if (progressBar) {
            progressBar.classList.remove('is-running');
        }
    }

    function scheduleAutoRotate() {
        stopAutoRotate();
        if (!canAutoRotate()) return;
        resetProgressBar();
        autoTimer = window.setTimeout(function () {
            autoTimer = null;
            if (!canAutoRotate()) return;
            userInitiatedNav = false;
            goToSlide((activeIndex + 1) % slides.length, false);
        }, ROTATE_MS);
    }

    function syncIndicators(idx) {
        const total = slides.length;
        if (counterEl) {
            counterEl.textContent = (idx + 1) + ' / ' + total;
        }
        if (headingEl && slides[idx]) {
            headingEl.textContent = slides[idx].getAttribute('data-slide-title') || '';
        }
        markers.forEach(function (btn, mIdx) {
            if (mIdx === idx) {
                btn.setAttribute('aria-current', 'true');
            } else {
                btn.removeAttribute('aria-current');
            }
        });
        jumpCards.forEach(function (card) {
            const start = parseInt(card.getAttribute('data-slide-jump') || '0', 10);
            const endRaw = card.getAttribute('data-slide-jump-end');
            const end = endRaw !== null ? parseInt(endRaw, 10) : start;
            if (!Number.isNaN(start) && idx >= start && idx <= end) {
                card.setAttribute('aria-current', 'true');
            } else {
                card.removeAttribute('aria-current');
            }
        });
    }

    function computeNearestIndex() {
        if (!track || slides.length === 0) return 0;
        const center = track.scrollLeft + track.clientWidth / 2;
        let bestIdx = 0;
        let bestDist = Infinity;
        slides.forEach(function (slide, i) {
            const sCenter = slide.offsetLeft + slide.offsetWidth / 2;
            const d = Math.abs(sCenter - center);
            if (d < bestDist) {
                bestDist = d;
                bestIdx = i;
            }
        });
        return bestIdx;
    }

    function goToSlide(targetIdx, announce) {
        if (!track || slides.length === 0) return;
        const total = slides.length;
        const wrapped = ((targetIdx % total) + total) % total;
        const slide = slides[wrapped];
        if (!slide) return;

        pendingTarget = wrapped;
        userInitiatedNav = !!announce;
        isProgrammaticScroll = true;
        activeIndex = wrapped;
        syncIndicators(wrapped);

        track.scrollTo({
            left: slide.offsetLeft,
            behavior: prefersReduced() ? 'auto' : 'smooth',
        });

        // If reduced motion or instant jump, settle synchronously on next frame
        if (prefersReduced()) {
            window.setTimeout(handleSettled, 20);
        } else {
            window.clearTimeout(settleFallbackTimer);
            settleFallbackTimer = window.setTimeout(handleSettled, 650);
        }
        scheduleAutoRotate();
    }

    function handleSettled() {
        window.clearTimeout(settleFallbackTimer);
        if (!track || slides.length === 0) return;
        const idx = pendingTarget !== null ? computeNearestIndex() : computeNearestIndex();
        const prevSettled = settledIndex;
        settledIndex = idx;
        activeIndex = idx;
        pendingTarget = null;
        isProgrammaticScroll = false;
        syncIndicators(idx);

        if (userInitiatedNav && idx !== prevSettled && statusEl && slides[idx]) {
            const title = slides[idx].getAttribute('data-slide-title') || '';
            statusEl.textContent = 'Slide ' + (idx + 1) + ' dari ' + slides.length + ': ' + title;
        }
        userInitiatedNav = false;
        scheduleAutoRotate();
    }

    function updatePauseUi() {
        if (!pauseBtn) return;
        pauseBtn.setAttribute('aria-label', userPaused ? 'Lanjutkan rotasi otomatis' : 'Jeda rotasi otomatis');
        if (pauseLabel) pauseLabel.textContent = userPaused ? 'Lanjutkan' : 'Jeda';
        if (pauseIcon) pauseIcon.classList.toggle('hidden', userPaused);
        if (playIcon) playIcon.classList.toggle('hidden', !userPaused);
    }

    if (track && slides.length > 0) {
        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                const base = pendingTarget !== null ? pendingTarget : activeIndex;
                goToSlide(base - 1, true);
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                const base = pendingTarget !== null ? pendingTarget : activeIndex;
                goToSlide(base + 1, true);
            });
        }
        markers.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const idx = parseInt(btn.getAttribute('data-slide-target') || '0', 10);
                if (!Number.isNaN(idx)) goToSlide(idx, true);
            });
        });
        jumpCards.forEach(function (card) {
            card.addEventListener('click', function () {
                const idx = parseInt(card.getAttribute('data-slide-jump') || '0', 10);
                if (!Number.isNaN(idx)) goToSlide(idx, true);
            });
        });

        if (pauseBtn) {
            pauseBtn.addEventListener('click', function () {
                userPaused = !userPaused;
                updatePauseUi();
                if (userPaused) {
                    stopAutoRotate();
                } else {
                    scheduleAutoRotate();
                }
            });
        }

        // Scroll sync (rAF throttled; skip during programmatic smooth scroll to prevent Safari stutter)
        track.addEventListener('scroll', function () {
            if (isProgrammaticScroll) return;
            if (!rafId) {
                rafId = window.requestAnimationFrame(function () {
                    rafId = 0;
                    const idx = computeNearestIndex();
                    if (idx !== activeIndex) {
                        activeIndex = idx;
                        syncIndicators(idx);
                    }
                });
            }
            if (!('onscrollend' in window)) {
                window.clearTimeout(settleFallbackTimer);
                settleFallbackTimer = window.setTimeout(function () {
                    userInitiatedNav = true;
                    handleSettled();
                }, 140);
            }
        }, { passive: true });

        if ('onscrollend' in window) {
            track.addEventListener('scrollend', function () {
                if (!isProgrammaticScroll && activeIndex !== settledIndex) {
                    userInitiatedNav = true;
                }
                handleSettled();
            }, { passive: true });
        }

        // Pause politely on pointer hover or keyboard focus inside the showcase
        if (section) {
            section.addEventListener('mouseenter', function () {
                isHovered = true;
                stopAutoRotate();
            });
            section.addEventListener('mouseleave', function () {
                isHovered = false;
                scheduleAutoRotate();
            });
            section.addEventListener('focusin', function () {
                isFocused = true;
                stopAutoRotate();
            });
            section.addEventListener('focusout', function (e) {
                if (!section.contains(e.relatedTarget)) {
                    isFocused = false;
                    scheduleAutoRotate();
                }
            });
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopAutoRotate();
            } else {
                updateClock();
                scheduleAutoRotate();
            }
        });

        if (reduceMotionQuery && typeof reduceMotionQuery.addEventListener === 'function') {
            reduceMotionQuery.addEventListener('change', function () {
                scheduleAutoRotate();
            });
        }

        // Handle resize cleanly so current slide stays snapped
        window.addEventListener('resize', function () {
            const slide = slides[activeIndex];
            if (slide) {
                track.scrollTo({ left: slide.offsetLeft, behavior: 'instant' });
            }
        }, { passive: true });

        syncIndicators(0);
        updatePauseUi();
    }

    if (dialog && dialog.getAttribute('data-auto-open') === '1') {
        openModal();
    } else {
        scheduleAutoRotate();
    }
})();
