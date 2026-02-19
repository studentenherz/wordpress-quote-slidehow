/* Quote Slideshow – vanilla JS, no dependencies */
(function () {
    'use strict';

    function initSlideshow(wrap) {
        var slides   = Array.from(wrap.querySelectorAll('.qs-slide'));
        var dots     = Array.from(wrap.querySelectorAll('.qs-dot'));
        var prevBtn  = wrap.querySelector('.qs-prev');
        var nextBtn  = wrap.querySelector('.qs-next');
        var counter  = wrap.querySelector('.qs-counter');
        var track    = wrap.querySelector('.qs-track');
        var total    = slides.length;
        var autoplay = parseInt(wrap.dataset.autoplay, 10) || 0;
        var current  = 0;
        var timer    = null;

        /* ── Layout-shift fix ──────────────────────────────────────
         * All slides are position:absolute, so the track has no
         * natural height. We measure every slide at its true rendered
         * height and lock the track to the tallest one.
         * We re-measure on window resize in case the font or layout
         * changes (e.g. viewport width affects clamp() font-size).
         * ─────────────────────────────────────────────────────── */
        function setTrackHeight() {
            // Temporarily make every slide visible (but still transparent
            // to avoid a flash) so we can measure its scrollHeight.
            slides.forEach(function (s) {
                s.style.visibility = 'hidden';
                s.style.opacity    = '1';
                s.style.transform  = 'none';
                s.style.pointerEvents = 'none';
            });

            var maxH = 0;
            slides.forEach(function (s) {
                maxH = Math.max(maxH, s.scrollHeight);
            });

            // Restore visibility state — CSS transitions handle the rest.
            slides.forEach(function (s) {
                s.style.visibility = '';
                s.style.opacity    = '';
                s.style.transform  = '';
            });

            track.style.setProperty('--qs-track-h', maxH + 'px');
        }

        setTrackHeight();

        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(setTrackHeight, 120);
        });

        /* ── Navigation ─────────────────────────────────────────── */
        function goTo(index) {
            slides[current].classList.remove('qs-active');
            slides[current].setAttribute('aria-hidden', 'true');
            dots[current].classList.remove('qs-dot-active');

            current = (index + total) % total;

            slides[current].classList.add('qs-active');
            slides[current].setAttribute('aria-hidden', 'false');
            dots[current].classList.add('qs-dot-active');
            counter.textContent = (current + 1) + ' / ' + total;
        }

        function startTimer() {
            if (autoplay > 0) {
                timer = setInterval(function () { goTo(current + 1); }, autoplay);
            }
        }

        function resetTimer() {
            clearInterval(timer);
            startTimer();
        }

        counter.textContent = '1 / ' + total;

        prevBtn.addEventListener('click', function () { goTo(current - 1); resetTimer(); });
        nextBtn.addEventListener('click', function () { goTo(current + 1); resetTimer(); });

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { goTo(i); resetTimer(); });
        });

        // Keyboard navigation when the slideshow contains focus
        wrap.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft')  { goTo(current - 1); resetTimer(); }
            if (e.key === 'ArrowRight') { goTo(current + 1); resetTimer(); }
        });

        // Touch / swipe
        var touchStartX = 0;
        wrap.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].clientX;
        }, { passive: true });
        wrap.addEventListener('touchend', function (e) {
            var dx = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(dx) > 40) {
                dx < 0 ? goTo(current + 1) : goTo(current - 1);
                resetTimer();
            }
        }, { passive: true });

        // Pause autoplay on hover
        wrap.addEventListener('mouseenter', function () { clearInterval(timer); });
        wrap.addEventListener('mouseleave', startTimer);

        startTimer();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.qs-slideshow').forEach(initSlideshow);
    });
})();
