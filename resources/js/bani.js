/**
 * Bani Group — Progressive Enhancement UI Scripts (banigroup.vn)
 * Everything works without JavaScript (standard HTML forms, readable spec blocks,
 * server-rendered errors). JS enhances variant spec switching, mobile nav,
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

        // Close drawer by default when JS is active
        drawer.hidden = true;
        toggle.setAttribute("aria-expanded", "false");

        toggle.addEventListener("click", function () {
            var isOpen = toggle.getAttribute("aria-expanded") === "true";
            toggle.setAttribute("aria-expanded", isOpen ? "false" : "true");
            drawer.hidden = isOpen;
        });

        drawer.addEventListener("click", function (event) {
            if (event.target.closest('a[href^="#"]')) {
                drawer.hidden = true;
                toggle.setAttribute("aria-expanded", "false");
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !drawer.hidden) {
                drawer.hidden = true;
                toggle.setAttribute("aria-expanded", "false");
                toggle.focus();
            }
        });
    }

    /* 2. Variant Spec Switcher (Product Detail & Quote Form) */
    function initVariantSpecSwitcher() {
        var selectors = document.querySelectorAll("[data-variant-select]");
        selectors.forEach(function (selectEl) {
            var scopeSelector = selectEl.getAttribute("data-variant-scope") || "document";
            var root = scopeSelector === "document"
                ? document
                : (selectEl.closest(scopeSelector) || document);

            var blocks = root.querySelectorAll("[data-variant-spec-block]");
            var unitDisplay = root.querySelector("[data-effective-unit]");
            var defaultUnit = unitDisplay ? unitDisplay.getAttribute("data-default-unit") || "" : "";
            var hintEl = root.querySelector("[data-variant-spec-hint]");

            function sync() {
                var selectedId = selectEl.value;
                var matchedBlock = null;

                blocks.forEach(function (block) {
                    var blockId = block.getAttribute("data-variant-spec-block");
                    if (!selectedId) {
                        // Show all public variants when nothing is selected yet
                        block.hidden = false;
                        block.classList.remove("variant-spec-block--active");
                    } else if (blockId === selectedId) {
                        block.hidden = false;
                        block.classList.add("variant-spec-block--active");
                        matchedBlock = block;
                    } else {
                        block.hidden = true;
                        block.classList.remove("variant-spec-block--active");
                    }
                });

                if (unitDisplay) {
                    var nextUnit = matchedBlock
                        ? (matchedBlock.getAttribute("data-variant-unit") || defaultUnit)
                        : defaultUnit;
                    if (nextUnit) {
                        unitDisplay.textContent = "Đơn vị: " + nextUnit;
                        unitDisplay.hidden = false;
                    } else {
                        unitDisplay.hidden = true;
                    }
                }

                if (hintEl) {
                    if (selectedId && matchedBlock) {
                        var label = matchedBlock.getAttribute("data-variant-label") || "";
                        hintEl.textContent = "Đang hiển thị thông số cho quy cách: " + label;
                    } else {
                        hintEl.textContent = "Chọn một quy cách phía trên để lọc nhanh bảng thông số tương ứng.";
                    }
                }
            }

            selectEl.addEventListener("change", sync);
            sync();
        });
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

    document.addEventListener("DOMContentLoaded", function () {
        initMobileNav();
        initVariantSpecSwitcher();
        initErrorSummaryFocus();
        initSubmitLock();
        initConfirmForms();
    });
})();
