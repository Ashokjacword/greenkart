(function () {
    "use strict";

    var shell = document.querySelector(".ap-shell");
    var toggle = document.querySelector("[data-nav-toggle]");
    var backdrop = document.querySelector(".ap-backdrop");

    function closeNav() {
        if (shell) {
            shell.classList.remove("is-open");
        }
        if (toggle) {
            toggle.setAttribute("aria-expanded", "false");
        }
    }

    if (toggle && shell) {
        toggle.addEventListener("click", function () {
            var open = shell.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }
    if (backdrop) {
        backdrop.addEventListener("click", closeNav);
    }

    document.querySelectorAll("[data-preview]").forEach(function (input) {
        input.addEventListener("change", function () {
            var img = document.querySelector('[data-preview-target="' + input.getAttribute("data-preview") + '"]');
            if (!img || !input.files || !input.files[0]) {
                return;
            }
            img.src = URL.createObjectURL(input.files[0]);
            img.hidden = false;
        });
    });

    var modal = document.getElementById("ap-delete");
    var nameNode = document.getElementById("ap-delete-name");
    var form = document.getElementById("ap-delete-form");
    var idNode = document.getElementById("ap-delete-id");

    function closeModal() {
        if (modal) {
            modal.hidden = true;
        }
        document.body.classList.remove("ap-lock");
    }

    document.querySelectorAll("[data-delete]").forEach(function (button) {
        button.addEventListener("click", function () {
            if (!modal || !form || !idNode || !nameNode) {
                return;
            }
            form.action = button.getAttribute("data-action") || "";
            idNode.value = button.getAttribute("data-id") || "";
            nameNode.textContent = button.getAttribute("data-name") || "this record";
            modal.hidden = false;
            document.body.classList.add("ap-lock");
        });
    });

    document.querySelectorAll("[data-close-modal]").forEach(function (button) {
        button.addEventListener("click", closeModal);
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal();
            closeNav();
        }
    });

    var flash = document.querySelector(".ap-flash");
    if (flash) {
        window.setTimeout(function () {
            flash.classList.add("is-hide");
        }, 4200);
    }
})();
