/* ==========================================================================
   BRSAFRICA · Page d'accueil (style Framer)
   - Onglets BTP / Transit du hero (rotation automatique douce)
   - Inclinaison 3D légère de la maquette produit (pointeur fin uniquement)
   - Parallaxe subtile des halos du hero
   - Déclenchement des barres de progression
   Sans dépendance externe. Respecte prefers-reduced-motion.
   ========================================================================== */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(pointer: fine)').matches;

    function onReady(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn, { once: true });
        } else {
            fn();
        }
    }

    onReady(function () {
        initTabs();
        initTilt();
        initParallax();
        initBars();
    });

    /* ------------------------------------------------------------------ */
    /* Onglets BTP / Transit                                              */
    /* ------------------------------------------------------------------ */
    function initTabs() {
        var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-fh-tab]'));
        var panels = Array.prototype.slice.call(document.querySelectorAll('[data-fh-panel]'));
        var label = document.querySelector('[data-fh-window-label]');
        var showcase = document.querySelector('.fh-showcase');
        if (!tabs.length || !panels.length) return;

        var labels = { btp: 'Chantiers', transit: 'Dossiers douaniers' };
        var timer = null;
        var paused = false;

        function activate(key, focusTab) {
            tabs.forEach(function (tab) {
                var active = tab.getAttribute('data-fh-tab') === key;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = active ? 0 : -1;
                if (active && focusTab) tab.focus();
            });
            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-fh-panel') === key;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
            if (label && labels[key]) label.textContent = labels[key];
            armBars();
        }

        function next() {
            var idx = tabs.findIndex(function (tab) { return tab.classList.contains('is-active'); });
            var nextTab = tabs[(idx + 1) % tabs.length];
            if (nextTab) activate(nextTab.getAttribute('data-fh-tab'), false);
        }

        function startAuto() {
            if (reduceMotion || timer) return;
            timer = window.setInterval(function () { if (!paused) next(); }, 6000);
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { activate(tab.getAttribute('data-fh-tab'), false); });
            tab.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
                event.preventDefault();
                var dir = event.key === 'ArrowRight' ? 1 : -1;
                var target = tabs[(i + dir + tabs.length) % tabs.length];
                activate(target.getAttribute('data-fh-tab'), true);
            });
        });

        if (showcase) {
            showcase.addEventListener('mouseenter', function () { paused = true; });
            showcase.addEventListener('mouseleave', function () { paused = false; });
            showcase.addEventListener('focusin', function () { paused = true; });
            showcase.addEventListener('focusout', function () { paused = false; });
        }

        activate('btp', false);
        startAuto();
    }

    /* ------------------------------------------------------------------ */
    /* Inclinaison 3D de la maquette                                       */
    /* ------------------------------------------------------------------ */
    function initTilt() {
        if (reduceMotion || !finePointer) return;
        var el = document.querySelector('[data-fh-tilt]');
        if (!el) return;

        el.addEventListener('pointermove', function (event) {
            var rect = el.getBoundingClientRect();
            var x = (event.clientX - rect.left) / rect.width - 0.5;
            var y = (event.clientY - rect.top) / rect.height - 0.5;
            el.style.setProperty('--fh-ry', (x * 5).toFixed(2) + 'deg');
            el.style.setProperty('--fh-rx', (-y * 5).toFixed(2) + 'deg');
        });
        el.addEventListener('pointerleave', function () {
            el.style.setProperty('--fh-rx', '0deg');
            el.style.setProperty('--fh-ry', '0deg');
        });
    }

    /* ------------------------------------------------------------------ */
    /* Parallaxe des halos                                                 */
    /* ------------------------------------------------------------------ */
    function initParallax() {
        if (reduceMotion) return;
        var items = Array.prototype.slice.call(document.querySelectorAll('[data-parallax]'));
        if (!items.length) return;

        var ticking = false;
        function update() {
            var y = window.scrollY;
            items.forEach(function (el) {
                var speed = parseFloat(el.getAttribute('data-parallax') || '0');
                el.style.translate = '0 ' + (y * speed).toFixed(1) + 'px';
            });
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
        }, { passive: true });
        update();
    }

    /* ------------------------------------------------------------------ */
    /* Barres de progression du panneau visible                            */
    /* ------------------------------------------------------------------ */
    function armBars() {
        document.querySelectorAll('.fh-panel.is-active .fh-bar').forEach(function (bar) {
            bar.classList.remove('is-inview');
            // Laisse le panneau se dessiner avant d'animer la largeur.
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () { bar.classList.add('is-inview'); });
            });
        });
    }

    function initBars() {
        if (reduceMotion) {
            document.querySelectorAll('.fh-bar').forEach(function (bar) { bar.classList.add('is-inview'); });
            return;
        }
        if (!('IntersectionObserver' in window)) { armBars(); return; }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-inview');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });

        document.querySelectorAll('.fh-bar').forEach(function (bar) { observer.observe(bar); });
    }
})();
