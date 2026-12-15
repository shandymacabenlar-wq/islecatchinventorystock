/* ============================================================
   Squid System — shared interactions
   ============================================================ */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    /* ---- Mobile sidebar ---- */
    var sidebar = document.getElementById("sidebar");
    var toggle = document.getElementById("menuToggle");
    var overlay = document.getElementById("sidebarOverlay");

    function closeSidebar() {
      if (sidebar) sidebar.classList.remove("open");
      if (overlay) overlay.classList.remove("show");
    }

    if (toggle) {
      toggle.addEventListener("click", function () {
        sidebar.classList.toggle("open");
        overlay.classList.toggle("show", sidebar.classList.contains("open"));
      });
    }
    if (overlay) overlay.addEventListener("click", closeSidebar);
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") closeSidebar();
    });

    /* ---- Confirm dialogs: <form data-confirm="..."> or <button data-confirm="..."> ---- */
    document.querySelectorAll("[data-confirm]").forEach(function (el) {
      el.addEventListener("submit", function (e) {
        if (!window.confirm(el.getAttribute("data-confirm"))) e.preventDefault();
      });
      el.addEventListener("click", function (e) {
        if (el.tagName === "BUTTON" || el.tagName === "A") {
          if (!window.confirm(el.getAttribute("data-confirm"))) e.preventDefault();
        }
      });
    });

    /* ---- Auto-dismiss flash messages ---- */
    document.querySelectorAll(".flash").forEach(function (flash, index) {
      var timer = setTimeout(function () { dismiss(flash); }, 5200 + index * 400);
      var close = flash.querySelector(".flash-close");
      if (close) {
        close.addEventListener("click", function () {
          clearTimeout(timer);
          dismiss(flash);
        });
      }
    });

    function dismiss(el) {
      el.style.transition = "opacity .25s ease, transform .25s ease";
      el.style.opacity = "0";
      el.style.transform = "translateY(-6px)";
      setTimeout(function () { el.remove(); }, 260);
    }

    /* ---- Live line totals for stock forms ---- */
    document.querySelectorAll("[data-calc-total]").forEach(function (scope) {
      var qty = scope.querySelector("[data-qty]");
      var price = scope.querySelector("[data-price]");
      var out = scope.querySelector("[data-total-out]");
      if (!qty || !price || !out) return;

      function update() {
        var total = (parseFloat(qty.value) || 0) * (parseFloat(price.value) || 0);
        out.textContent = "₱" + total.toLocaleString(undefined, {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
      }
      qty.addEventListener("input", update);
      price.addEventListener("input", update);
      update();
    });

    /* ---- Client-side table filter: <input data-table-filter="#tableId"> ---- */
    document.querySelectorAll("[data-table-filter]").forEach(function (input) {
      var table = document.querySelector(input.getAttribute("data-table-filter"));
      if (!table) return;
      input.addEventListener("input", function () {
        var term = input.value.toLowerCase().trim();
        table.querySelectorAll("tbody tr[data-row]").forEach(function (row) {
          row.style.display = row.textContent.toLowerCase().indexOf(term) !== -1 ? "" : "none";
        });
      });
    });

    /* ---- Password visibility toggles ---- */
    document.querySelectorAll("[data-toggle-password]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var input = document.querySelector(btn.getAttribute("data-toggle-password"));
        if (!input) return;
        var isPassword = input.type === "password";
        input.type = isPassword ? "text" : "password";
        var icon = btn.querySelector("i");
        if (icon) icon.className = isPassword ? "fa-solid fa-eye-slash" : "fa-solid fa-eye";
      });
    });

    /* ---- Fill unit price from selected inventory item ---- */
    document.querySelectorAll("[data-price-from-select]").forEach(function (select) {
      var target = document.querySelector(select.getAttribute("data-price-from-select"));
      if (!target) return;
      function sync() {
        var opt = select.options[select.selectedIndex];
        var price = opt ? opt.getAttribute("data-price") : null;
        if (price !== null && price !== "") target.value = price;
      }
      select.addEventListener("change", sync);
      sync();
    });

    /* ---- Max quantity hint for stock-out ---- */
    document.querySelectorAll("[data-max-from-select]").forEach(function (select) {
      var target = document.querySelector(select.getAttribute("data-max-from-select"));
      if (!target) return;
      function sync() {
        var opt = select.options[select.selectedIndex];
        var stock = opt ? opt.getAttribute("data-stock") : null;
        if (stock !== null && stock !== "") {
          target.setAttribute("max", stock);
          target.title = "Available: " + stock;
        }
      }
      select.addEventListener("change", sync);
      sync();
    });
  });
})();
