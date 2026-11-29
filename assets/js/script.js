(function () {
    "use strict";

    var flash = document.querySelector(".gk-flash");
    if (flash) {
        var close = flash.querySelector(".flash-close");
        if (close) {
            close.addEventListener("click", function () {
                flash.classList.add("is-hide");
            });
        }
        window.setTimeout(function () {
            flash.classList.add("is-hide");
        }, 3200);
    }

    document.querySelectorAll("[data-qty]").forEach(function (button) {
        button.addEventListener("click", function () {
            var input = document.getElementById(button.getAttribute("data-target") || "qty");
            if (!input) {
                return;
            }
            var next = parseInt(input.value, 10) + parseInt(button.getAttribute("data-qty"), 10);
            if (isNaN(next) || next < 1) {
                next = 1;
            }
            if (next > 10) {
                next = 10;
            }
            input.value = String(next);
        });
    });
})();
