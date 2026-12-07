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

    /* 1. Mobile Navigation Drawer Toggle */
    function initMobileNav() {
        var toggle = document.querySelector("[data-nav-toggle]");
        var drawer = document.getElementById("mobile-nav-drawer");
        if (!toggle || !drawer) return;

        function setOpen(open) {
            drawer.hidden = !open;
            toggle.setAttribute("aria-expanded", String(open));
        }

        setOpen(false);
        toggle.addEventListener("click", function () {
            setOpen(drawer.hidden);
        });

        document.addEventListener("click", function (event) {
            if (drawer.hidden || toggle.contains(event.target)) return;
            if (!drawer.contains(event.target) || event.target.closest("a[href]")) {
                setOpen(false);
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !drawer.hidden) {
                setOpen(false);
                toggle.focus();
            }
        });
    }

    function initPublicSubmenus() {
        var groups = Array.from(document.querySelectorAll("[data-public-nav-group]"));

        function setExpanded(group, expanded) {
            var button = group.querySelector("[data-public-nav-toggle]");
            var panel = document.getElementById(button.getAttribute("aria-controls"));
            button.setAttribute("aria-expanded", String(expanded));
            panel.hidden = !expanded;
            panel.style.removeProperty("inset-inline-start");
            if (expanded && group.closest(".site-nav")) {
                var excess = panel.getBoundingClientRect().right - document.documentElement.clientWidth + 8;
                if (excess > 0) panel.style.insetInlineStart = -excess + "px";
            }
        }

        function openGroup(group) {
            groups.forEach(function (item) { setExpanded(item, item === group); });
        }

        groups.forEach(function (group) {
            var button = group.querySelector("[data-public-nav-toggle]");
            var closeTimer;
            button.addEventListener("click", function () {
                window.clearTimeout(closeTimer);
                openGroup(button.getAttribute("aria-expanded") === "false" ? group : null);
            });
            group.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && button.getAttribute("aria-expanded") === "true") {
                    event.preventDefault();
                    event.stopPropagation();
                    setExpanded(group, false);
                    button.focus();
                }
            });
            if (group.closest(".site-nav")) {
                group.addEventListener("pointerenter", function (event) {
                    if (event.pointerType !== "mouse") return;
                    window.clearTimeout(closeTimer);
                    openGroup(group);
                });
                group.addEventListener("pointerleave", function (event) {
                    if (event.pointerType !== "mouse") return;
                    // Give the pointer time to cross diagonally into the wider submenu.
                    closeTimer = window.setTimeout(function () {
                        if (!group.querySelector(".public-nav-group__links :focus-visible")) {
                            setExpanded(group, false);
                        }
                    }, 150);
                });
                group.addEventListener("focusout", function (event) {
                    if (!group.contains(event.relatedTarget)) setExpanded(group, false);
                });
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key !== "Escape") return;
            var hoveredButton = document.querySelector('.site-nav [data-public-nav-toggle][aria-expanded="true"]');
            if (hoveredButton) setExpanded(hoveredButton.closest("[data-public-nav-group]"), false);
        });

        document.addEventListener("click", function (event) {
            var mobileLink = event.target.closest(".mobile-nav a[href]");
            groups.forEach(function (group) {
                if (mobileLink || !group.contains(event.target)) setExpanded(group, false);
            });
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

    /* 5. Accessible Confirmation Dialog for Staff "Đánh dấu hoàn tất" */
    function initConfirmForms() {
        var forms = document.querySelectorAll("form[data-confirm-message]");
        if (!forms.length) return;

        var dialog = document.getElementById("bani-confirm-dialog");
        var messageEl = dialog ? dialog.querySelector("[data-confirm-text]") : null;
        var okBtn = dialog ? dialog.querySelector("[data-confirm-ok]") : null;
        var cancelBtn = dialog ? dialog.querySelector("[data-confirm-cancel]") : null;
        var pendingForm = null;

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
            form.addEventListener("submit", function (event) {
                if (form.getAttribute("data-confirmed") === "1") return;
                var msg = form.getAttribute("data-confirm-message") || "Xác nhận thực hiện thao tác này?";
                event.preventDefault();

                if (dialog && typeof dialog.showModal === "function" && messageEl) {
                    pendingForm = form;
                    messageEl.textContent = msg;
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
        var dock = document.querySelector("[data-floating-controls]");
        if (!dock) return;

        var backToTop = dock.querySelector("[data-back-to-top]");
        var homeLink = document.querySelector(".site-header .brand-mark");
        var protectedElements = document.querySelectorAll(
            ".site-header, [data-contact-dock-avoid], main [role=alert]"
        );
        var frame = 0;

        function placeDock() {
            frame = 0;
            var scrollRange = document.documentElement.scrollHeight - window.innerHeight;
            backToTop.hidden = window.scrollY <= Math.min(240, scrollRange / 3);
            var gap = 12;
            var dockRect = dock.getBoundingClientRect();
            var viewportHeight = window.innerHeight;
            var bottom = viewportHeight - gap;
            var obstacles = Array.from(protectedElements, function (element) {
                return element.getBoundingClientRect();
            }).filter(function (rect) {
                return rect.height && rect.top < viewportHeight && rect.bottom > 0
                    && rect.left < dockRect.right && rect.right > dockRect.left;
            }).sort(function (first, second) {
                return second.bottom - first.bottom;
            });

            obstacles.forEach(function (rect) {
                if (rect.top < bottom && rect.bottom > bottom - dockRect.height) {
                    bottom = rect.top - gap;
                }
            });

            // Keep the controls on screen when there is no space above an obstacle.
            var offset = bottom - dockRect.height >= gap ? viewportHeight - gap - bottom : 0;
            dock.style.setProperty("--contact-dock-offset", offset + "px");
        }

        function schedulePlacement() {
            if (!frame) frame = window.requestAnimationFrame(placeDock);
        }

        backToTop.addEventListener("click", function () {
            var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? "instant" : "smooth" });
            homeLink.focus({ preventScroll: true });
        });

        window.addEventListener("scroll", schedulePlacement, { passive: true });
        window.addEventListener("resize", schedulePlacement);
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

    function initFooterMap() {
        var panel = document.getElementById("footer-map");
        if (!panel) return;
        var embed = panel.querySelector("template");

        function mount() {
            embed.replaceWith(embed.content.cloneNode(true));
        }

        if (!("IntersectionObserver" in window)) {
            mount();
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            if (!entries[0].isIntersecting) return;
            observer.disconnect();
            mount();
        });
        observer.observe(panel);
    }

    document.addEventListener("DOMContentLoaded", function () {
        initMobileNav();
        initPublicSubmenus();
        initAdminNav();
        initAboutMediaForm();
        initHomeFeaturedForms();
        initQuoteSummary();
        initErrorSummaryFocus();
        initSubmitLock();
        initConfirmForms();
        initContactDock();
        initFooterMap();
    });
})();
