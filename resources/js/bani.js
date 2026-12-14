import { initProjectEditor } from "./project-editor.js";

/**
 * Bani Group — Progressive Enhancement UI Scripts (banigroup.vn)
 * Everything works without JavaScript (standard HTML forms, readable spec blocks,
 * server-rendered errors). JS enhances the quote summary, mobile nav,
 * submit locking, focus management, and completion confirmation.
 */
(function () {
    "use strict";

    // Mark document as JS-enabled so progressive styles apply cleanly
    document.documentElement.classList.remove("no-js");
    document.documentElement.classList.add("js-enabled");

    /* 1. Public navigation */
    function initPublicNavigation() {
        const toggle = document.querySelector("[data-nav-toggle]");
        const drawer = document.getElementById("mobile-nav-drawer");
        if (!toggle || !drawer) return;

        const header = toggle.closest(".site-header");
        const searchToggle = header.querySelector("[data-header-search-toggle]");
        const searchForm = document.getElementById(searchToggle.getAttribute("aria-controls"));
        const searchInput = searchForm.querySelector('input[type="search"]');
        let openMenu = null;

        function setDrawerOpen(open) {
            drawer.hidden = !open;
            toggle.setAttribute("aria-expanded", String(open));
        }

        function selectMenu(menu) {
            if (menu === openMenu) return;
            if (openMenu) {
                openMenu.button.setAttribute("aria-expanded", "false");
                openMenu.panel.hidden = true;
                openMenu.panel.style.removeProperty("inset-inline-start");
            }

            openMenu = menu;
            if (!menu) return;
            menu.button.setAttribute("aria-expanded", "true");
            menu.panel.hidden = false;
            if (menu.desktop) {
                const excess = menu.panel.getBoundingClientRect().right - document.documentElement.clientWidth + 8;
                if (excess > 0) menu.panel.style.insetInlineStart = -excess + "px";
            }
        }

        function setSearchOpen(open, restoreFocus = false) {
            if (open) {
                selectMenu(null);
                setDrawerOpen(false);
            }

            searchForm.hidden = !open;
            header.toggleAttribute("data-search-open", open);
            searchToggle.setAttribute("aria-expanded", String(open));
            if (open) searchInput.focus();
            if (restoreFocus) searchToggle.focus();
        }

        setDrawerOpen(false);
        searchToggle.hidden = false;
        searchToggle.addEventListener("click", () => setSearchOpen(searchForm.hidden, !searchForm.hidden));
        toggle.addEventListener("click", () => {
            setSearchOpen(false);
            setDrawerOpen(drawer.hidden);
        });

        for (const group of document.querySelectorAll("[data-public-nav-group]")) {
            const button = group.querySelector("[data-public-nav-toggle]");
            const panel = document.getElementById(button.getAttribute("aria-controls"));
            const menu = { group, button, panel, desktop: Boolean(group.closest(".site-nav")) };
            let closeTimer;

            button.addEventListener("click", () => {
                window.clearTimeout(closeTimer);
                selectMenu(openMenu === menu ? null : menu);
            });
            group.addEventListener("keydown", event => {
                if (event.key !== "Escape" || openMenu !== menu) return;
                event.preventDefault();
                event.stopPropagation();
                selectMenu(null);
                button.focus();
            });
            if (!menu.desktop) continue;

            group.addEventListener("pointerenter", event => {
                if (event.pointerType !== "mouse") return;
                window.clearTimeout(closeTimer);
                selectMenu(menu);
            });
            group.addEventListener("pointerleave", event => {
                if (event.pointerType !== "mouse") return;
                window.clearTimeout(closeTimer);
                // Let the pointer cross diagonally into the dropdown.
                closeTimer = window.setTimeout(() => {
                    if (openMenu === menu && !panel.querySelector(":focus-visible")) selectMenu(null);
                }, 150);
            });
            group.addEventListener("focusout", event => {
                if (openMenu === menu && !group.contains(event.relatedTarget)) selectMenu(null);
            });
        }

        document.addEventListener("click", event => {
            const target = event.target;
            if (!searchForm.hidden && !searchForm.contains(target) && !searchToggle.contains(target)) {
                setSearchOpen(false);
            }

            const inDrawer = drawer.contains(target);
            const followingLink = inDrawer && Boolean(target.closest("a[href]"));
            if (!drawer.hidden && !toggle.contains(target) && (!inDrawer || followingLink)) {
                setDrawerOpen(false);
            }
            if (openMenu && (followingLink || !openMenu.group.contains(target))) selectMenu(null);
        });

        document.addEventListener("keydown", event => {
            if (event.key !== "Escape") return;
            if (!searchForm.hidden) {
                event.preventDefault();
                setSearchOpen(false, true);
                return;
            }
            if (!drawer.hidden) {
                setDrawerOpen(false);
                toggle.focus();
            }
            if (openMenu?.desktop) selectMenu(null);
        });
    }

    /* 2. Keep the quote summary in sync with the selected variant. */
    function initQuoteSummary() {
        var root = document.querySelector("[data-quote-form-root]");
        if (!root) return;
        var select = root.querySelector("[data-variant-select]");
        var label = root.querySelector("[data-quote-variant-summary]");
        if (!select || !label) return;

        var unit = root.querySelector("[data-quote-unit]");
        var unitRow = root.querySelector("[data-quote-unit-row]");
        var specs = root.querySelectorAll("[data-quote-variant-specs]");
        var emptyLabel = select.options[0].textContent.trim();

        function sync() {
            var option = select.selectedOptions[0];
            var nextLabel = option.dataset.variantLabel || emptyLabel;
            var nextUnit = option.dataset.variantUnit || unit.dataset.defaultUnit;
            if (label.textContent !== nextLabel) label.textContent = nextLabel;
            unit.textContent = nextUnit;
            unitRow.hidden = !nextUnit;
            specs.forEach(function (block) {
                block.hidden = block.dataset.quoteVariantSpecs !== select.value;
            });
        }

        select.addEventListener("change", sync);
        sync();
    }

    /* 3. Focus Validation Error Summary on Page Load */
    function initErrorSummaryFocus() {
        var summary = document.querySelector("[data-error-summary]");
        if (summary && typeof summary.focus === "function") {
            summary.focus();
        }
    }

    /* 4. Submit Button Lock ("Đang gửi…") for POST Forms */
    function initSubmitLock() {
        var forms = document.querySelectorAll("form[data-lock-on-submit]");
        forms.forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (event.defaultPrevented) return;
                var btn = form.querySelector('button[type="submit"][data-loading-text]');
                if (!btn) return;
                if (btn.disabled) {
                    event.preventDefault();
                    return;
                }
                btn.setAttribute("data-original-text", btn.textContent.trim());
                btn.textContent = btn.getAttribute("data-loading-text") || "Đang gửi…";
                btn.disabled = true;
                btn.setAttribute("aria-disabled", "true");
            });
        });

        // Restore button state on bfcache navigation
        window.addEventListener("pageshow", function () {
            document.querySelectorAll("button[data-original-text]").forEach(function (btn) {
                btn.textContent = btn.getAttribute("data-original-text");
                btn.disabled = false;
                btn.removeAttribute("aria-disabled");
            });
        });
    }

    /* 5. Accessible confirmation dialog for staff forms */
    function initConfirmForms() {
        var forms = document.querySelectorAll("form[data-confirm-message]");
        if (!forms.length) return;

        var dialog = document.getElementById("bani-confirm-dialog");
        var messageEl = dialog ? dialog.querySelector("[data-confirm-text]") : null;
        var okBtn = dialog ? dialog.querySelector("[data-confirm-ok]") : null;
        var cancelBtn = dialog ? dialog.querySelector("[data-confirm-cancel]") : null;
        var pendingForm = null;
        var defaultConfirmLabel = okBtn?.textContent;

        if (dialog && typeof dialog.showModal === "function" && messageEl && okBtn && cancelBtn) {
            cancelBtn.addEventListener("click", function () {
                pendingForm = null;
                dialog.close();
            });
            okBtn.addEventListener("click", function () {
                if (pendingForm) {
                    var target = pendingForm;
                    pendingForm = null;
                    dialog.close();
                    target.setAttribute("data-confirmed", "1");
                    target.submit();
                }
            });
        }

        forms.forEach(function (form) {
            var label = form.dataset.confirmLabel;
            if (label) form.hidden = false;
            form.addEventListener("submit", function (event) {
                if (form.getAttribute("data-confirmed") === "1") return;
                var msg = form.getAttribute("data-confirm-message") || "Xác nhận thực hiện thao tác này?";
                event.preventDefault();

                if (dialog && typeof dialog.showModal === "function" && messageEl) {
                    pendingForm = form;
                    messageEl.textContent = msg;
                    if (okBtn) {
                        okBtn.textContent = label || defaultConfirmLabel;
                        okBtn.classList.toggle("btn--danger", Boolean(label));
                        okBtn.classList.toggle("btn--success", !label);
                    }
                    dialog.showModal();
                    if (cancelBtn) cancelBtn.focus();
                } else if (window.confirm(msg)) {
                    form.setAttribute("data-confirmed", "1");
                    form.submit();
                }
            });
        });
    }

    function initContactDock() {
        const dock = document.querySelector("[data-floating-controls]");
        if (!dock) return;

        const backToTop = dock.querySelector("[data-back-to-top]");
        const header = document.querySelector(".site-header");
        const homeLink = header.querySelector(".brand-mark");
        const mobile = window.matchMedia("(max-width: 1023px)");
        const protectedElements = document.querySelectorAll(
            ".site-header, [data-contact-dock-avoid], main [role=alert]"
        );
        let frame = 0;

        function placeDock() {
            frame = 0;
            const scrollRange = document.documentElement.scrollHeight - window.innerHeight;
            backToTop.hidden = window.scrollY <= Math.min(240, scrollRange / 3);

            if (mobile.matches) return;

            const gap = 12;
            const dockRect = dock.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const inLane = rect => rect.width && rect.height && rect.top < viewportHeight && rect.bottom > 0
                && rect.left < dockRect.right && rect.right > dockRect.left;
            const obstacles = Array.from(protectedElements, element => element.getBoundingClientRect()).filter(inLane);
            obstacles.sort((first, second) => second.bottom - first.bottom);

            let bottom = viewportHeight - gap;
            for (const rect of obstacles) {
                if (rect.top < bottom && rect.bottom > bottom - dockRect.height) {
                    bottom = rect.top - gap;
                }
            }

            const fits = bottom - dockRect.height >= gap;
            dock.style.setProperty("--contact-dock-offset", (fits ? viewportHeight - gap - bottom : 0) + "px");
        }

        function schedulePlacement() {
            if (!frame) frame = window.requestAnimationFrame(placeDock);
        }

        backToTop.addEventListener("click", function () {
            const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? "instant" : "smooth" });
            homeLink.focus({ preventScroll: true });
        });

        window.addEventListener("scroll", schedulePlacement, { passive: true });
        window.addEventListener("resize", schedulePlacement);
        document.fonts.ready.then(schedulePlacement);
        new ResizeObserver(schedulePlacement).observe(header);
        schedulePlacement();
    }

    function initAdminNav() {
        var nav = document.querySelector("[data-admin-nav]");
        if (!nav) return;

        document.addEventListener("click", function (event) {
            if (!nav.contains(event.target)) nav.querySelector("details[open]")?.removeAttribute("open");
        });
        nav.addEventListener("keydown", function (event) {
            var group = nav.querySelector("details[open]");
            if (event.key !== "Escape" || !group) return;
            group.removeAttribute("open");
            group.querySelector("summary").focus();
        });
    }

    function initAboutMediaForm() {
        var form = document.querySelector("[data-home-about-form]");
        if (!form) return;

        var mode = form.querySelector("[data-home-about-mode]");
        var options = form.querySelectorAll("[data-home-about-option]");
        function update() {
            options.forEach(function (option) {
                option.hidden = option.dataset.homeAboutOption !== mode.value;
            });
        }
        mode.addEventListener("change", update);
        update();
    }

    function initHomeHero() {
        const hero = document.querySelector("[data-home-hero]");
        if (!hero) return;
        const slides = Array.from(hero.querySelectorAll("[data-hero-slide]"));
        if (slides.length < 2) return;

        const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
        let active = 0;
        let leaving;
        let timer;

        function setActive(slide, isActive) {
            slide.toggleAttribute("data-hero-active", isActive);
            if (isActive) {
                slide.removeAttribute("aria-hidden");
            } else {
                slide.setAttribute("aria-hidden", "true");
            }
            slide.inert = !isActive;
        }

        function schedule() {
            window.clearTimeout(timer);
            if (!motion.matches && !document.hidden) {
                timer = window.setTimeout(advance, 5000);
            }
        }

        function advance() {
            leaving?.removeAttribute("data-hero-leaving");
            leaving = slides[active];
            setActive(leaving, false);
            leaving.setAttribute("data-hero-leaving", "");

            active = (active + 1) % slides.length;
            setActive(slides[active], true);
            schedule();
        }

        motion.addEventListener("change", function () {
            if (motion.matches) {
                leaving?.removeAttribute("data-hero-leaving");
                leaving = undefined;
                if (active !== 0) {
                    setActive(slides[active], false);
                    active = 0;
                    setActive(slides[active], true);
                }
            }
            schedule();
        });
        document.addEventListener("visibilitychange", schedule);
        schedule();
    }

    function initHomeBlocks() {
        const list = document.querySelector('[data-home-blocks]');
        if (!list) return;
        const blocks = Array.from(list.querySelectorAll('[data-home-block]'), block => ({
            block,
            button: block.querySelector('[data-home-block-toggle]'),
            panel: block.querySelector('[data-home-block-panel]'),
        }));
        let selected;

        function select(block) {
            selected = block;
            for (const entry of blocks) {
                const open = entry.block === selected;
                entry.block.toggleAttribute('data-home-block-collapsed', !open);
                entry.button.setAttribute('aria-expanded', String(open));
                entry.panel.inert = !open;
            }
        }

        function openLinkedBlock() {
            const target = document.getElementById(location.hash.slice(1));
            const block = target?.closest('[data-home-block]');
            if (!block || !list.contains(block)) return false;
            select(block);
            requestAnimationFrame(() => target.scrollIntoView({ block: 'start' }));
            return true;
        }

        const invalidBlock = list.querySelector('[aria-invalid="true"]')?.closest('[data-home-block]');
        if (invalidBlock) select(invalidBlock);
        else if (!openLinkedBlock()) select(list.querySelector('.form-error')?.closest('[data-home-block]'));
        for (const { block, button } of blocks) {
            button.disabled = false;
            button.addEventListener('click', () => select(selected === block ? null : block));
        }
        requestAnimationFrame(() => list.setAttribute('data-home-blocks-ready', ''));
        window.addEventListener('hashchange', openLinkedBlock);
    }

    function initHomeOrderForms() {
        document.querySelectorAll("[data-banner-form], [data-benefit-form]").forEach(function (form) {
            const kind = form.hasAttribute("data-banner-form") ? "banner" : "benefit";
            const attribute = name => "data-" + kind + "-" + name;
            const selector = name => "[" + attribute(name) + "]";
            const list = form.querySelector(selector(kind === "banner" ? "slides" : "cards"));
            const announcement = form.querySelector(selector("announcement"));

            function updatePositions() {
                const entries = Array.from(list.children);
                entries.forEach(function (entry, index) {
                    entry.querySelector(selector("position")).textContent = index + 1;
                    entry.querySelector("[" + attribute("move") + "='up']").disabled = index === 0;
                    entry.querySelector("[" + attribute("move") + "='down']").disabled = index === entries.length - 1;
                });
                return entries;
            }

            updatePositions();
            form.querySelectorAll(selector("controls")).forEach(controls => { controls.hidden = false; });

            list.addEventListener("click", function (event) {
                const button = event.target.closest(selector("move"));
                if (!button || button.disabled) return;

                const entry = button.closest(selector(kind === "banner" ? "slide" : "card"));
                if (button.getAttribute(attribute("move")) === "up") {
                    list.insertBefore(entry, entry.previousElementSibling);
                } else {
                    list.insertBefore(entry.nextElementSibling, entry);
                }

                const entries = updatePositions();
                const focus = button.disabled ? entry.querySelector(selector("move") + ":not(:disabled)") : button;
                focus.focus();
                const label = kind === "banner" ? "Slide" : "Thẻ lợi ích";
                announcement.textContent = label + " đã chuyển tới vị trí " + (entries.indexOf(entry) + 1) + ".";
            });
        });
    }

    function initHomeFeaturedForms() {
        document.querySelectorAll("[data-home-featured]").forEach(function (form) {
            var slots = form.querySelectorAll("[data-home-featured-slot]");
            form.querySelectorAll("[data-home-featured-up]").forEach(function (button) {
                var position = Number(button.dataset.homeFeaturedUp);
                button.hidden = false;
                button.addEventListener("click", function () {
                    var current = slots[position];
                    var previous = slots[position - 1];
                    var value = current.value;
                    current.value = previous.value;
                    previous.value = value;
                    previous.focus();
                });
            });
        });
    }

    function initMaps() {
        var panels = document.querySelectorAll("[data-map-embed]");
        if (!panels.length) return;

        function mount(panel) {
            var embed = panel.querySelector("template");
            embed.replaceWith(embed.content.cloneNode(true));
        }

        if (!("IntersectionObserver" in window)) {
            panels.forEach(mount);
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                observer.unobserve(entry.target);
                mount(entry.target);
            });
        });
        panels.forEach(function (panel) {
            observer.observe(panel);
        });
    }

    function initProductGallery() {
        const gallery = document.querySelector("[data-product-gallery]");
        const choices = gallery?.querySelectorAll("[data-gallery-image]");
        if (!choices?.length) return;

        const main = gallery.querySelector(".product-detail__cover img");
        const source = main.closest("picture").querySelector("source");
        const status = gallery.querySelector("[data-gallery-status]");
        let selected = choices[0];

        for (const choice of choices) {
            choice.addEventListener("click", event => {
                if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
                event.preventDefault();
                if (choice === selected) return;

                selected.removeAttribute("aria-current");
                choice.setAttribute("aria-current", "true");
                selected = choice;
                main.alt = choice.querySelector("img").alt;
                main.src = choice.href;
                if (source) {
                    const srcset = choice.dataset.gallerySrcset;
                    if (srcset) source.setAttribute("srcset", srcset);
                    else source.removeAttribute("srcset");
                }
                status.textContent = choice.getAttribute("aria-label");
            });
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        initPublicNavigation();
        initProductGallery();
        initAdminNav();
        initAboutMediaForm();
        initHomeHero();
        initHomeBlocks();
        initHomeOrderForms();
        initHomeFeaturedForms();
        const article = document.querySelector("[data-editor-captions]");
        if (article) {
            import("./article-editor.js").then(({ initArticleEditor }) => initArticleEditor(article));
        } else {
            initProjectEditor();
        }
        const imageLibrary = document.querySelector("[data-image-library]:not(dialog [data-image-library])");
        if (imageLibrary) {
            import("./image-library.js").then(({ initImageLibrary }) => initImageLibrary(imageLibrary).load());
        }
        initQuoteSummary();
        initErrorSummaryFocus();
        initSubmitLock();
        initConfirmForms();
        initContactDock();
        initMaps();
    });
})();
