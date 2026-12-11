/* ==========================================================================
   BRSAFRICA · Vitrine publique
   Interactions du module Website
   --------------------------------------------------------------------------
   - En-tête collant (état au scroll)
   - Menu mobile accessible
   - Menus déroulants
   - Révélations au scroll (IntersectionObserver)
   - Compteurs animés
   - Accordéons accessibles
   - Filtre du blog
   - Bouton retour en haut
   - Année du pied de page
   - État d'envoi du formulaire de contact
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
        initHeader();
        initMobileMenu();
        initDropdowns();
        initReveals();
        initCounters();
        initAccordions();
        initBlogFilter();
        initBackToTop();
        initYear();
        initContactForm();
    });

    /* ----------------------------------------------------------------------
       En-tête collant
       ---------------------------------------------------------------------- */
    function initHeader() {
        var header = document.querySelector('[data-header]');
        if (!header) return;

        var update = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        };

        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    /* ----------------------------------------------------------------------
       Menu mobile
       ---------------------------------------------------------------------- */
    function initMobileMenu() {
        var burger = document.querySelector('[data-burger]');
        var menu = document.querySelector('[data-mobile-menu]');
        if (!burger || !menu) return;

        var close = function (restoreFocus) {
            burger.setAttribute('aria-expanded', 'false');
            burger.setAttribute('aria-label', 'Ouvrir le menu');
            menu.hidden = true;
            document.body.classList.remove('nav-open');
            if (restoreFocus) burger.focus();
        };

        var open = function () {
            burger.setAttribute('aria-expanded', 'true');
            burger.setAttribute('aria-label', 'Fermer le menu');
            menu.hidden = false;
            document.body.classList.add('nav-open');
        };

        burger.addEventListener('click', function () {
            if (burger.getAttribute('aria-expanded') === 'true') {
                close(false);
            } else {
                open();
            }
        });

        menu.addEventListener('click', function (event) {
            if (event.target.closest('a')) close(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && burger.getAttribute('aria-expanded') === 'true') {
                close(true);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 1080 && burger.getAttribute('aria-expanded') === 'true') {
                close(false);
            }
        });
    }

    /* ----------------------------------------------------------------------
       Menus déroulants (details/summary)
       ---------------------------------------------------------------------- */
    function initDropdowns() {
        var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-dropdown]'));
        if (!dropdowns.length) return;

        dropdowns.forEach(function (details) {
            var summary = details.querySelector('summary');
            if (!summary) return;

            if (finePointer) {
                details.addEventListener('mouseenter', function () { details.open = true; });
                details.addEventListener('mouseleave', function () { details.open = false; });
            }

            details.addEventListener('toggle', function () {
                if (!details.open) return;
                dropdowns.forEach(function (other) {
                    if (other !== details) other.open = false;
                });
            });

            details.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    details.open = false;
                    summary.focus();
                }
            });
        });

        document.addEventListener('click', function (event) {
            dropdowns.forEach(function (details) {
                if (details.open && !details.contains(event.target)) details.open = false;
            });
        });
    }

    /* ----------------------------------------------------------------------
       Révélations au scroll
       ---------------------------------------------------------------------- */
    function initReveals() {
        var items = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
        if (!items.length) return;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            items.forEach(function (item) { item.classList.add('is-visible'); });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        items.forEach(function (item) {
            item.classList.add('reveal-pending');
            observer.observe(item);
        });
    }

    /* ----------------------------------------------------------------------
       Compteurs animés
       ---------------------------------------------------------------------- */
    function initCounters() {
        var counters = Array.prototype.slice.call(document.querySelectorAll('[data-counter]'));
        if (!counters.length) return;

        var render = function (el, value) {
            var suffix = el.getAttribute('data-suffix') || '';
            el.textContent = Math.round(value).toString() + suffix;
        };

        var animate = function (el) {
            var target = parseFloat(el.getAttribute('data-target') || '0');
            if (isNaN(target)) return;

            if (reduceMotion) {
                render(el, target);
                return;
            }

            var duration = 1500;
            var start = null;

            var frame = function (now) {
                if (start === null) start = now;
                var progress = Math.min((now - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                render(el, target * eased);
                if (progress < 1) window.requestAnimationFrame(frame);
            };

            window.requestAnimationFrame(frame);
        };

        if (!('IntersectionObserver' in window)) {
            counters.forEach(function (el) {
                render(el, parseFloat(el.getAttribute('data-target') || '0'));
            });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                animate(entry.target);
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.4 });

        counters.forEach(function (el) {
            render(el, 0);
            observer.observe(el);
        });
    }

    /* ----------------------------------------------------------------------
       Accordéons accessibles
       ---------------------------------------------------------------------- */
    function initAccordions() {
        var accordions = Array.prototype.slice.call(document.querySelectorAll('[data-accordion]'));
        var transitionMs = reduceMotion ? 0 : 340;

        accordions.forEach(function (accordion) {
            var triggers = Array.prototype.slice.call(accordion.querySelectorAll('.accordion-trigger'));

            triggers.forEach(function (trigger) {
                var panel = document.getElementById(trigger.getAttribute('aria-controls'));
                if (!panel) return;

                trigger.addEventListener('click', function () {
                    var expanded = trigger.getAttribute('aria-expanded') === 'true';

                    if (!expanded) {
                        triggers.forEach(function (other) {
                            if (other !== trigger && other.getAttribute('aria-expanded') === 'true') {
                                collapse(other);
                            }
                        });
                    }

                    if (expanded) {
                        collapse(trigger);
                    } else {
                        expand(trigger);
                    }
                });
            });

            function expand(trigger) {
                var panel = document.getElementById(trigger.getAttribute('aria-controls'));
                if (!panel) return;

                trigger.setAttribute('aria-expanded', 'true');
                panel.hidden = false;
                panel.style.height = '0px';

                // Lecture forcée du layout : la hauteur cible est fiable même
                // si le panneau vient d'être affiché.
                var target = panel.scrollHeight;
                void panel.offsetHeight;
                panel.style.height = target + 'px';

                window.clearTimeout(panel._accordionTimer);
                panel._accordionTimer = window.setTimeout(function () {
                    if (trigger.getAttribute('aria-expanded') === 'true') {
                        panel.style.height = 'auto';
                    }
                }, transitionMs);
            }

            function collapse(trigger) {
                var panel = document.getElementById(trigger.getAttribute('aria-controls'));
                if (!panel) return;

                trigger.setAttribute('aria-expanded', 'false');
                panel.style.height = panel.scrollHeight + 'px';
                void panel.offsetHeight;
                panel.style.height = '0px';

                window.clearTimeout(panel._accordionTimer);
                panel._accordionTimer = window.setTimeout(function () {
                    if (trigger.getAttribute('aria-expanded') === 'false') {
                        panel.hidden = true;
                        panel.style.height = '';
                    }
                }, transitionMs);
            }
        });
    }

    /* ----------------------------------------------------------------------
       Filtre du blog
       ---------------------------------------------------------------------- */
    function initBlogFilter() {
        var toolbar = document.querySelector('[data-blog-filter]');
        if (!toolbar) return;

        var buttons = Array.prototype.slice.call(toolbar.querySelectorAll('[data-filter]'));
        var items = Array.prototype.slice.call(document.querySelectorAll('.blog-item'));
        var empty = document.querySelector('[data-blog-empty]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var filter = button.getAttribute('data-filter');

                buttons.forEach(function (other) {
                    var active = other === button;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                var visible = 0;
                items.forEach(function (item) {
                    var show = filter === 'all' || item.getAttribute('data-category') === filter;
                    item.hidden = !show;
                    if (show) visible++;
                });

                if (empty) empty.hidden = visible > 0;
            });
        });
    }

    /* ----------------------------------------------------------------------
       Retour en haut
       ---------------------------------------------------------------------- */
    function initBackToTop() {
        var button = document.querySelector('[data-back-to-top]');
        if (!button) return;

        var update = function () {
            button.hidden = window.scrollY < 600;
        };

        update();
        window.addEventListener('scroll', update, { passive: true });

        button.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    /* ----------------------------------------------------------------------
       Année du pied de page
       ---------------------------------------------------------------------- */
    function initYear() {
        var year = new Date().getFullYear().toString();
        Array.prototype.forEach.call(document.querySelectorAll('[data-year]'), function (el) {
            el.textContent = year;
        });
    }

    /* ----------------------------------------------------------------------
       Formulaire de contact : éviter le double envoi
       ---------------------------------------------------------------------- */
    function initContactForm() {
        var form = document.querySelector('[data-contact-form]');
        if (!form) return;

        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                if (typeof form.reportValidity === 'function') form.reportValidity();
                return;
            }

            var button = form.querySelector('[data-submit]');
            var label = form.querySelector('[data-submit-label]');
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
            }
            if (label) label.textContent = 'Envoi en cours…';
        });
    }
})();
