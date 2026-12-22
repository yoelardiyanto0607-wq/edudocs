/* ============================================================
   EduDocs - Interaksi Antarmuka (JavaScript murni, tanpa library)
   ============================================================ */
(function () {
    "use strict";

    var MAKS_UKURAN = 5 * 1024 * 1024; // 5 MB, selaras validasi server
    var EKSTENSI_DIIZINKAN = ["pdf", "jpg", "jpeg", "png", "doc", "docx", "xls", "xlsx", "ppt", "pptx"];

    function formatUkuran(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2).replace(".", ",") + " MB";
        if (bytes >= 1024) return (bytes / 1024).toFixed(1).replace(".", ",") + " KB";
        return bytes + " B";
    }

    /* ---------- Sidebar responsif ---------- */
    function initSidebar() {
        var sidebar = document.getElementById("sidebar");
        var overlay = document.getElementById("sidebarOverlay");
        var toggle = document.getElementById("sidebarToggle");
        var closeBtn = document.querySelector(".sidebar-close");
        if (!sidebar) return;

        function setOpen(open) {
            sidebar.classList.toggle("is-open", open);
            if (overlay) overlay.classList.toggle("is-open", open);
            document.body.style.overflow = open && window.innerWidth <= 991 ? "hidden" : "";
            if (toggle) toggle.setAttribute("aria-expanded", open ? "true" : "false");
            document.querySelectorAll("[data-sidebar-close]").forEach(function (el) {
                if (el === overlay) return;
                if (el.tagName === "BUTTON") el.setAttribute("tabindex", open ? "0" : "-1");
            });
        }

        if (toggle) toggle.addEventListener("click", function () {
            setOpen(!sidebar.classList.contains("is-open"));
        });
        document.querySelectorAll("[data-sidebar-close]").forEach(function (el) {
            el.addEventListener("click", function () { setOpen(false); });
        });
        document.addEventListener("keydown", function (ev) {
            if (ev.key === "Escape" && sidebar.classList.contains("is-open")) setOpen(false);
        });
        window.addEventListener("resize", function () {
            if (window.innerWidth > 991 && sidebar.classList.contains("is-open")) setOpen(false);
        });
        setOpen(false);
    }

    /* ---------- Flash message ---------- */
    function initAlerts() {
        document.querySelectorAll("[data-alert]").forEach(function (alert) {
            var close = alert.querySelector("[data-alert-close]");
            function dismiss() {
                alert.classList.add("is-hiding");
                window.setTimeout(function () { alert.remove(); }, 220);
            }
            if (close) close.addEventListener("click", dismiss);
            if (alert.classList.contains("alert--success") || alert.classList.contains("alert--info")) {
                window.setTimeout(function () {
                    if (document.body.contains(alert)) dismiss();
                }, 7000);
            }
        });
    }

    /* ---------- Tampilkan / sembunyikan password ---------- */
    function initPasswordToggles() {
        document.querySelectorAll("[data-password-toggle]").forEach(function (btn) {
            var target = document.querySelector(btn.getAttribute("data-password-toggle"));
            if (!target) return;
            btn.addEventListener("click", function () {
                var show = target.type === "password";
                target.type = show ? "text" : "password";
                btn.classList.toggle("is-visible", show);
                btn.setAttribute("aria-label", show ? "Sembunyikan password" : "Tampilkan password");
                btn.setAttribute("aria-pressed", show ? "true" : "false");
            });
        });
    }

    /* ---------- Pratinjau file sebelum diunggah ---------- */
    function initFileInputs() {
        document.querySelectorAll("[data-file-input]").forEach(function (input) {
            var preview = document.querySelector(input.getAttribute("data-file-input"));
            if (!preview) return;
            var pesan = preview.querySelector("[data-file-message]");
            var bawaan = pesan ? pesan.textContent : "";

            input.addEventListener("change", function () {
                var file = input.files && input.files[0];
                preview.classList.remove("is-error");
                if (!file) {
                    if (pesan) pesan.textContent = bawaan;
                    preview.classList.remove("is-show");
                    input.setCustomValidity("");
                    return;
                }
                preview.classList.add("is-show");
                var ext = (file.name.split(".").pop() || "").toLowerCase();
                var teks = file.name + " (" + formatUkuran(file.size) + ")";
                var galat = "";
                if (EKSTENSI_DIIZINKAN.indexOf(ext) === -1) {
                    galat = "Format ." + ext + " tidak didukung. Gunakan PDF, JPG, PNG, DOC/DOCX, XLS/XLSX, atau PPT/PPTX.";
                } else if (file.size > MAKS_UKURAN) {
                    galat = "Ukuran file " + formatUkuran(file.size) + " melebihi batas 5 MB.";
                } else if (file.size === 0) {
                    galat = "File kosong (0 byte) tidak dapat diunggah.";
                }
                if (galat) {
                    preview.classList.add("is-error");
                    if (pesan) pesan.textContent = galat;
                    input.setCustomValidity(galat);
                } else {
                    if (pesan) pesan.textContent = teks;
                    input.setCustomValidity("");
                }
            });
        });
    }

    /* ---------- Dialog konfirmasi (pengganti confirm bawaan) ---------- */
    function initConfirmForms() {
        var modal = document.createElement("div");
        modal.className = "modal-confirm";
        modal.setAttribute("aria-hidden", "true");
        modal.innerHTML =
            '<div class="modal-confirm__box" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmDesc">' +
                '<div class="modal-confirm__icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg></div>' +
                '<h3 id="confirmTitle">Konfirmasi</h3>' +
                '<p id="confirmDesc"></p>' +
                '<div class="modal-confirm__actions">' +
                    '<button type="button" class="btn btn--outline" data-confirm-cancel>Batal</button>' +
                    '<button type="button" class="btn btn--danger" data-confirm-ok>Ya, Lanjutkan</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(modal);

        var titleEl = modal.querySelector("#confirmTitle");
        var descEl = modal.querySelector("#confirmDesc");
        var okBtn = modal.querySelector("[data-confirm-ok]");
        var cancelBtn = modal.querySelector("[data-confirm-cancel]");
        var formAktif = null;
        var tombolAsal = null;

        function tutup() {
            modal.classList.remove("is-open");
            modal.setAttribute("aria-hidden", "true");
            formAktif = null;
            if (tombolAsal) { tombolAsal.focus(); tombolAsal = null; }
        }

        function buka(form, tombol) {
            formAktif = form;
            tombolAsal = tombol || null;
            titleEl.textContent = form.getAttribute("data-confirm-title") || "Konfirmasi";
            descEl.textContent = form.getAttribute("data-confirm") || "Apakah Anda yakin ingin melanjutkan?";
            var labelOk = form.getAttribute("data-confirm-ok");
            okBtn.textContent = labelOk || "Ya, Lanjutkan";
            modal.classList.add("is-open");
            modal.setAttribute("aria-hidden", "false");
            window.setTimeout(function () { okBtn.focus(); }, 30);
        }

        document.addEventListener("submit", function (ev) {
            var form = ev.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (!form.hasAttribute("data-confirm") || form.dataset.dikonfirmasi === "1") return;
            ev.preventDefault();
            buka(form, ev.submitter || document.activeElement);
        }, true);

        okBtn.addEventListener("click", function () {
            var form = formAktif;
            tutup();
            if (form) {
                form.dataset.dikonfirmasi = "1";
                if (typeof form.requestSubmit === "function") form.requestSubmit(); else form.submit();
            }
        });
        cancelBtn.addEventListener("click", tutup);
        modal.addEventListener("click", function (ev) { if (ev.target === modal) tutup(); });
        document.addEventListener("keydown", function (ev) {
            if (ev.key === "Escape" && modal.classList.contains("is-open")) tutup();
        });
    }

    /* ---------- Segarkan gambar CAPTCHA ---------- */
    function initCaptchaRefresh() {
        document.querySelectorAll("[data-captcha-refresh]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var img = document.querySelector(btn.getAttribute("data-captcha-refresh"));
                if (!img) return;
                var baseUrl = img.getAttribute("data-src") || img.src.split("?")[0];
                img.src = baseUrl + "?t=" + Date.now();
            });
        });
    }

    /* ---------- Form edit cepat (kategori & pengguna): isi form dari data-* ---------- */
    function initQuickEdit() {
        document.querySelectorAll("[data-quick-edit]").forEach(function (container) {
            var form = container.getAttribute("data-quick-edit")
                ? document.querySelector(container.getAttribute("data-quick-edit"))
                : container;
            if (!form) return;
            var defaultTitle = form.getAttribute("data-form-title") || "";
            var titleEl = form.querySelector("[data-form-heading]");
            var submitEl = form.querySelector('[type="submit"]');
            var submitLabel = submitEl ? (submitEl.querySelector("[data-submit-label]") || submitEl) : null;
            var defaultButton = form.getAttribute("data-form-button") || (submitLabel ? submitLabel.textContent.trim() : "");
            var cancelEl = form.querySelector("[data-form-cancel]");
            var aksiEl = form.querySelector('input[name="aksi"]');
            var idEl = form.querySelector('input[name="id"]');

            function resetForm() {
                form.reset();
                if (aksiEl) aksiEl.value = "tambah";
                if (idEl) idEl.value = "";
                if (titleEl) titleEl.textContent = defaultTitle;
                if (submitLabel) submitLabel.textContent = defaultButton;
                if (cancelEl) cancelEl.hidden = true;
                form.dataset.mode = "tambah";
            }

            form.addEventListener("reset", function () {
                window.setTimeout(resetForm, 0);
            });

            document.querySelectorAll('[data-quick-edit-trigger="' + container.getAttribute("data-quick-edit-group") + '"]').forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var data = JSON.parse(btn.getAttribute("data-record") || "{}");
                    resetForm();
                    Object.keys(data).forEach(function (key) {
                        var field = form.querySelector('[name="' + key + '"]');
                        if (field) field.value = data[key] == null ? "" : data[key];
                    });
                    if (aksiEl) aksiEl.value = "ubah";
                    if (idEl) idEl.value = data.id || "";
                    if (titleEl) titleEl.textContent = btn.getAttribute("data-title") || "Ubah Data";
                    if (submitLabel) submitLabel.textContent = btn.getAttribute("data-button") || "Simpan Perubahan";
                    if (cancelEl) cancelEl.hidden = false;
                    form.dataset.mode = "ubah";
                    if (titleEl) {
                        form.scrollIntoView({ behavior: "smooth", block: "center" });
                    }
                    var first = form.querySelector('[name="' + (btn.getAttribute("data-focus") || "nama") + '"]');
                    if (first) window.setTimeout(function () { first.focus(); }, 250);
                });
            });

            if (cancelEl) cancelEl.addEventListener("click", function (ev) {
                ev.preventDefault();
                resetForm();
                if (typeof window.resetPasswordForm === "function") window.resetPasswordForm(form);
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initSidebar();
        initAlerts();
        initPasswordToggles();
        initFileInputs();
        initConfirmForms();
        initCaptchaRefresh();
        initQuickEdit();
    });
})();
