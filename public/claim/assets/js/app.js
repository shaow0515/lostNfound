/*
 * TULFMS — Ownership Claim Verification and Handover Management
 * Progressive enhancements: navigation, flash messages, confirmations and
 * client-side upload hints. Server-side validation remains authoritative.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */
(function () {
    "use strict";

    /* ---------------------------------------------------------------------
     * Mobile sidebar
     * ------------------------------------------------------------------ */
    const body = document.body;
    const sidebar = document.getElementById("sidebar");
    const backdrop = document.getElementById("sidebarBackdrop");
    const toggle = document.getElementById("menuToggle");

    function setSidebar(open) {
        body.classList.toggle("sidebar-open", open);

        if (toggle) {
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        }
    }

    if (toggle && sidebar) {
        toggle.addEventListener("click", function () {
            setSidebar(!body.classList.contains("sidebar-open"));
        });
    }

    if (backdrop) {
        backdrop.addEventListener("click", function () {
            setSidebar(false);
        });
    }

    if (sidebar) {
        sidebar.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () {
                if (window.matchMedia("(max-width: 900px)").matches) {
                    setSidebar(false);
                }
            });
        });
    }

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            setSidebar(false);
        }
    });

    /* ---------------------------------------------------------------------
     * Flash messages
     * ------------------------------------------------------------------ */
    document.querySelectorAll("[data-dismiss]").forEach(function (button) {
        button.addEventListener("click", function () {
            const alert = button.closest("[data-flash]");
            if (alert) {
                alert.remove();
            }
        });
    });

    document.querySelectorAll("[data-flash]").forEach(function (alert) {
        if (alert.classList.contains("alert-error")) {
            return;
        }

        window.setTimeout(function () {
            alert.style.transition = "opacity 0.35s ease, transform 0.35s ease";
            alert.style.opacity = "0";
            alert.style.transform = "translateY(-4px)";
            window.setTimeout(function () {
                alert.remove();
            }, 380);
        }, 8000);
    });

    /* ---------------------------------------------------------------------
     * Confirmation prompts
     * ------------------------------------------------------------------ */
    const dialog = document.getElementById("claim-confirmation");
    if (dialog) {
        const messageText = dialog.querySelector("#claim-confirmation-message");
        const confirmButton = dialog.querySelector('[value="confirm"]');
        let pendingSubmission = null;
        let confirmedForm = null;

        document.addEventListener("submit", function (event) {
            const form = event.target;
            if (event.defaultPrevented || form === confirmedForm) return;

            const submitter = event.submitter;
            const message = submitter?.dataset.confirm || form.dataset.confirm
                || (form.hasAttribute("data-confirm-form") ? "Please confirm this action." : null);
            if (!message) return;

            event.preventDefault();
            if (dialog.open) return;

            pendingSubmission = { form, submitter };
            messageText.textContent = message;
            confirmButton.textContent = submitter?.textContent.trim() || "Confirm";
            confirmButton.classList.toggle("claim-confirm-danger", submitter?.classList.contains("btn-danger") ?? false);
            dialog.showModal();
        });

        function cancelConfirmation() {
            const submitter = pendingSubmission?.submitter;
            pendingSubmission = null;
            dialog.close();
            submitter?.focus();
        }

        dialog.addEventListener("cancel", function (event) {
            event.preventDefault();
            cancelConfirmation();
        });

        dialog.querySelector("form").addEventListener("submit", function (event) {
            event.preventDefault();
            if (event.submitter !== confirmButton) {
                cancelConfirmation();
                return;
            }

            const submission = pendingSubmission;
            pendingSubmission = null;
            dialog.close();
            if (!submission || !submission.form.isConnected) return;

            confirmedForm = submission.form;
            try {
                submission.form.requestSubmit(submission.submitter || undefined);
            } finally {
                confirmedForm = null;
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Evidence file hints
     * ------------------------------------------------------------------ */
    const upload = document.querySelector("[data-upload]");
    const fileList = document.getElementById("fileList");

    if (upload && fileList) {
        const maxFiles = parseInt(upload.getAttribute("data-max-files") || "3", 10);
        const maxBytes = parseInt(upload.getAttribute("data-max-bytes") || "5242880", 10);

        upload.addEventListener("change", function () {
            fileList.innerHTML = "";

            const files = Array.prototype.slice.call(upload.files || []);
            let problem = "";

            if (files.length > maxFiles) {
                problem = "Select no more than " + maxFiles + " files.";
            }

            files.forEach(function (file, fileIndex) {
                const row = document.createElement("span");
                const size = file.size >= 1048576
                    ? (file.size / 1048576).toFixed(1) + " MB"
                    : Math.max(1, Math.round(file.size / 1024)) + " KB";

                row.textContent = file.name + " · " + size;

                if (file.size > maxBytes) {
                    row.classList.add("tulfms-file-error");
                    row.textContent += " — too large (maximum 5 MB)";
                    problem = problem || "One or more files exceed the 5 MB limit.";
                }

                if (typeof DataTransfer === 'function') {
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'tulfms-upload-remove tulfms-file-remove';
                    remove.setAttribute('aria-label', 'Remove selected file ' + file.name);
                    remove.textContent = '×';
                    remove.addEventListener('click', function () {
                        const remaining = new DataTransfer();
                        Array.from(upload.files).forEach(function (selected, index) {
                            if (index !== fileIndex) remaining.items.add(selected);
                        });
                        upload.files = remaining.files;
                        const change = new Event('change', { bubbles: true });
                        change.tulfmsRemove = true;
                        upload.dispatchEvent(change);
                    });
                    row.appendChild(remove);
                }
                fileList.appendChild(row);
            });

            if (problem) {
                const warning = document.createElement("span");
                warning.classList.add("tulfms-file-error");
                warning.style.fontWeight = "600";
                warning.textContent = problem;
                fileList.appendChild(warning);
            }
        });
    }
})();
