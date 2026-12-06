document.addEventListener("DOMContentLoaded", function () {
  var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // 1. User dropdown menu (profile / theme / logout) — bound first so nothing upstream can block it
  var userMenuBtn = document.getElementById("userMenuBtn");
  var userMenu = document.getElementById("userMenu");
  var userMenuWrap = userMenuBtn ? userMenuBtn.closest(".user-menu") : null;
  var themeToggleBtnEl = document.getElementById("themeToggleBtn");

  function setUserMenuOpen(open) {
    if (!userMenuBtn || !userMenu || !userMenuWrap) return;
    userMenuWrap.classList.toggle("is-open", open);
    userMenu.hidden = !open;
    userMenuBtn.setAttribute("aria-expanded", String(open));
  }

  if (userMenuBtn && userMenu && userMenuWrap) {
    userMenuBtn.addEventListener("click", function () {
      setUserMenuOpen(!userMenuWrap.classList.contains("is-open"));
    });

    document.addEventListener("click", function (event) {
      if (!userMenuWrap.contains(event.target)) {
        setUserMenuOpen(false);
      }
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !userMenu.hidden) {
        setUserMenuOpen(false);
        userMenuBtn.focus();
      }
    });

    if (themeToggleBtnEl) {
      themeToggleBtnEl.setAttribute(
        "aria-checked",
        String(document.documentElement.getAttribute("data-theme") === "dark"),
      );
      themeToggleBtnEl.addEventListener("click", function () {
        window.requestAnimationFrame(function () {
          themeToggleBtnEl.setAttribute(
            "aria-checked",
            String(document.documentElement.getAttribute("data-theme") === "dark"),
          );
        });
      });
    }
  }

  // 1a. Mobile table labels: copy each header's text onto its cells so the
  // <=640px card layout can label values (Qty, Purchase price, BOID, ...).
  document.querySelectorAll(".holdings-table, .data-table").forEach(function (table) {
    var headers = table.querySelectorAll("thead th");
    if (!headers.length) return;
    table.querySelectorAll("tbody tr").forEach(function (row) {
      Array.prototype.forEach.call(row.children, function (cell, index) {
        var header = headers[index];
        var label = header ? header.textContent.trim().replace(/\s+/g, " ") : "";
        if (label && !cell.hasAttribute("data-label")) {
          cell.setAttribute("data-label", label);
        }
      });
    });
  });

  // 1b. Custom dropdowns: enhance each native select with a button + listbox
  // whose open state is fully controlled (chevron flips with aria-expanded).
  // The native select stays in the DOM (visually hidden) carrying the form
  // value, so existing change handlers and auto-submit behavior are unchanged.
  document.querySelectorAll("select").forEach(function (sel) {
    if (sel.closest(".select-wrap")) return;

    var wrap = document.createElement("span");
    wrap.className = "select-wrap";
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(sel);
    sel.classList.add("select-native");
    sel.setAttribute("tabindex", "-1");
    sel.setAttribute("aria-hidden", "true");

    var button = document.createElement("button");
    button.type = "button";
    button.className = "select-button";
    button.setAttribute("aria-haspopup", "listbox");
    button.setAttribute("aria-expanded", "false");
    if (sel.id) {
      button.id = sel.id + "-button";
      button.setAttribute("aria-labelledby", button.id);
    }

    var listbox = document.createElement("ul");
    listbox.className = "select-listbox";
    listbox.setAttribute("role", "listbox");
    if (button.id) {
      listbox.setAttribute("aria-labelledby", button.id);
    }
    listbox.hidden = true;

    function syncButton() {
      var opt = sel.options[sel.selectedIndex];
      button.textContent = opt ? opt.textContent.trim() : "";
    }

    var items = [];
    Array.prototype.forEach.call(sel.options, function (opt) {
      var li = document.createElement("li");
      li.className = "select-option";
      li.setAttribute("role", "option");
      li.tabIndex = -1;
      li.textContent = opt.textContent.trim();
      if (opt.disabled) {
        li.classList.add("is-disabled");
        li.setAttribute("aria-disabled", "true");
      }
      listbox.appendChild(li);
      items.push({ li: li, opt: opt });
    });

    function enabledItems() {
      return items.filter(function (item) {
        return !item.opt.disabled && item.li.style.display !== "none";
      });
    }

    var searchInput = null;
    var noResultsItem = null;

    function filterItems() {
      if (!searchInput) return;
      var query = searchInput.value.trim().toLowerCase();
      var visible = 0;
      items.forEach(function (item) {
        var match = query === "" || item.opt.textContent.toLowerCase().indexOf(query) !== -1;
        item.li.style.display = match ? "" : "none";
        if (match && !item.opt.disabled) visible++;
      });
      if (noResultsItem) noResultsItem.hidden = visible > 0;
    }

    function markSelected() {
      items.forEach(function (item) {
        var selected = item.opt === sel.options[sel.selectedIndex];
        item.li.classList.toggle("is-selected", selected);
        item.li.setAttribute("aria-selected", String(selected));
      });
    }

    function setOpen(open) {
      wrap.classList.toggle("is-open", open);
      listbox.hidden = !open;
      button.setAttribute("aria-expanded", String(open));
      if (open) {
        markSelected();
      } else if (searchInput) {
        searchInput.value = "";
        filterItems();
      }
    }

    function focusItem(item) {
      items.forEach(function (it) {
        it.li.classList.remove("is-active");
      });
      item.li.classList.add("is-active");
      item.li.focus();
    }

    function openList(focusSelected) {
      setOpen(true);
      if (searchInput) {
        searchInput.focus();
        return;
      }
      var enabled = enabledItems();
      if (focusSelected && enabled.length) {
        var current = items.filter(function (item) {
          return item.opt === sel.options[sel.selectedIndex] && !item.opt.disabled;
        })[0] || enabled[0];
        focusItem(current);
      }
    }

    function choose(item) {
      sel.value = item.opt.value;
      syncButton();
      setOpen(false);
      button.focus();
      sel.dispatchEvent(new Event("change", { bubbles: true }));
    }

    button.addEventListener("click", function (event) {
      if (listbox.hidden) {
        // Keyboard-generated clicks have detail 0; move focus into the list.
        openList(event.detail === 0);
      } else {
        setOpen(false);
      }
    });
    button.addEventListener("keydown", function (event) {
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        openList(true);
      }
    });

    items.forEach(function (item) {
      item.li.addEventListener("click", function () {
        if (!item.opt.disabled) {
          choose(item);
        }
      });
      item.li.addEventListener("mouseenter", function () {
        if (!item.opt.disabled) {
          focusItem(item);
        }
      });
    });

    listbox.addEventListener("keydown", function (event) {
      var enabled = enabledItems();
      var current = items.filter(function (item) {
        return item.li.classList.contains("is-active");
      })[0];
      var idx = current ? enabled.indexOf(current) : -1;
      if (event.key === "Escape") {
        setOpen(false);
        button.focus();
      } else if (event.key === "ArrowDown") {
        event.preventDefault();
        if (enabled.length) focusItem(enabled[Math.min(enabled.length - 1, idx + 1)]);
      } else if (event.key === "ArrowUp") {
        event.preventDefault();
        if (enabled.length) focusItem(enabled[Math.max(0, idx - 1)]);
      } else if (event.key === "Home") {
        event.preventDefault();
        if (enabled.length) focusItem(enabled[0]);
      } else if (event.key === "End") {
        event.preventDefault();
        if (enabled.length) focusItem(enabled[enabled.length - 1]);
      } else if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        if (current) choose(current);
      } else if (event.key === "Tab") {
        setOpen(false);
      } else if (event.key.length === 1) {
        var ch = event.key.toLowerCase();
        var reordered = enabled.slice(idx + 1).concat(enabled.slice(0, idx + 1));
        var next = reordered.filter(function (item) {
          return item.opt.textContent.trim().toLowerCase().indexOf(ch) === 0;
        })[0];
        if (next) focusItem(next);
      }
    });

    // Optional type-to-filter search (opts in via data-searchable, e.g. company picker)
    if (sel.hasAttribute("data-searchable")) {
      var searchRow = document.createElement("li");
      searchRow.className = "select-search-row";
      searchInput = document.createElement("input");
      searchInput.type = "text";
      searchInput.className = "select-search";
      searchInput.placeholder = "Search\u2026";
      searchInput.setAttribute("aria-label", "Search options");
      searchInput.setAttribute("autocomplete", "off");
      searchRow.appendChild(searchInput);
      listbox.insertBefore(searchRow, listbox.firstChild);

      noResultsItem = document.createElement("li");
      noResultsItem.className = "select-no-results";
      noResultsItem.textContent = "No matching options";
      noResultsItem.hidden = true;
      listbox.appendChild(noResultsItem);

      searchInput.addEventListener("input", filterItems);
      searchInput.addEventListener("keydown", function (event) {
        event.stopPropagation();
        var enabled = enabledItems();
        if (event.key === "ArrowDown") {
          event.preventDefault();
          if (enabled.length) focusItem(enabled[0]);
        } else if (event.key === "Enter") {
          event.preventDefault();
          var current = items.filter(function (item) {
            return item.li.classList.contains("is-active") && item.li.style.display !== "none";
          })[0];
          if (current) choose(current);
          else if (enabled.length) choose(enabled[0]);
        } else if (event.key === "Escape") {
          setOpen(false);
          button.focus();
        }
      });
    }

    document.addEventListener("mousedown", function (event) {
      if (!listbox.hidden && !wrap.contains(event.target)) {
        setOpen(false);
      }
    });

    sel.addEventListener("change", syncButton);

    var chevron = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    chevron.setAttribute("class", "select-chevron");
    chevron.setAttribute("aria-hidden", "true");
    chevron.setAttribute("viewBox", "0 0 24 24");
    chevron.setAttribute("fill", "none");
    chevron.setAttribute("stroke", "currentColor");
    chevron.setAttribute("stroke-width", "2");
    chevron.setAttribute("stroke-linecap", "round");
    chevron.setAttribute("stroke-linejoin", "round");
    chevron.setAttribute("width", "16");
    chevron.setAttribute("height", "16");
    var path = document.createElementNS("http://www.w3.org/2000/svg", "path");
    path.setAttribute("d", "m6 9 6 6 6-6");
    chevron.appendChild(path);

    wrap.appendChild(button);
    wrap.appendChild(chevron);
    wrap.appendChild(listbox);
    syncButton();
  });

  // 1c. Custom form validation feedback (replaces native browser bubbles)
  function fieldLabel(field) {
    var label = "";
    if (field.labels && field.labels[0]) {
      label = field.labels[0].textContent;
    } else {
      label = field.getAttribute("aria-label") || "";
    }
    return label.replace(/\s*\*+$/, "").replace(/\s+/g, " ").trim();
  }

  function validationMessageFor(field) {
    var validity = field.validity;
    var label = fieldLabel(field);
    if (field.getAttribute("data-error")) {
      return field.getAttribute("data-error");
    }
    if (validity.valueMissing) {
      return label ? label + " is required." : "This field is required.";
    }
    if (validity.typeMismatch) {
      return field.type === "email" ? "Enter a valid email address." : "Please enter a valid value.";
    }
    if (validity.patternMismatch) {
      return label ? label + " does not match the requested format." : "Please match the requested format.";
    }
    if (validity.rangeUnderflow) {
      return label ? label + " must be at least " + field.min + "." : "Value is too small.";
    }
    if (validity.rangeOverflow) {
      return label ? label + " must be no more than " + field.max + "." : "Value is too large.";
    }
    if (validity.stepMismatch) {
      return "Please enter a valid amount.";
    }
    if (validity.tooShort) {
      return label ? label + " must be at least " + field.minLength + " characters." : "Value is too short.";
    }
    if (validity.tooLong) {
      return label ? label + " must be no more than " + field.maxLength + " characters." : "Value is too long.";
    }
    return "Please check this field.";
  }

  function setFieldError(field, message) {
    var wrap = field.closest(".select-wrap");
    var anchor = wrap || field;
    var errorId = field.id ? field.id + "-error" : "";
    var errorEl = errorId ? document.getElementById(errorId) : null;
    if (!errorEl) {
      errorEl = document.createElement("span");
      errorEl.className = "field-error";
      errorEl.setAttribute("role", "alert");
      if (errorId) {
        errorEl.id = errorId;
      }
      anchor.parentNode.insertBefore(errorEl, anchor.nextSibling);
    }
    errorEl.textContent = message;
    field.classList.add("is-invalid");
    field.setAttribute("aria-invalid", "true");
    if (errorId) {
      field.setAttribute("aria-describedby", errorId);
    }
    if (wrap) {
      wrap.classList.add("is-invalid");
    }
  }

  function clearFieldError(field) {
    var errorId = field.id ? field.id + "-error" : "";
    var errorEl = errorId ? document.getElementById(errorId) : null;
    if (errorEl) {
      errorEl.remove();
    }
    field.classList.remove("is-invalid");
    field.removeAttribute("aria-invalid");
    if (errorId && field.getAttribute("aria-describedby") === errorId) {
      field.removeAttribute("aria-describedby");
    }
    var wrap = field.closest(".select-wrap");
    if (wrap) {
      wrap.classList.remove("is-invalid");
    }
  }

  document.querySelectorAll("form").forEach(function (form) {
    form.noValidate = true;
    var fields = form.querySelectorAll("input, select, textarea");
    fields.forEach(function (field) {
      if (field.type === "hidden") return;
      ["input", "change"].forEach(function (evt) {
        field.addEventListener(evt, function () {
          clearFieldError(field);
        });
      });
    });
    form.addEventListener("submit", function (event) {
      var firstInvalid = null;
      fields.forEach(function (field) {
        if (field.disabled || field.type === "hidden") return;
        if (!field.checkValidity()) {
          if (!firstInvalid) {
            firstInvalid = field;
          }
          setFieldError(field, validationMessageFor(field));
        } else {
          clearFieldError(field);
        }
      });
      if (firstInvalid) {
        event.preventDefault();
        event.stopImmediatePropagation();
        var wrap = firstInvalid.closest(".select-wrap");
        var target = (wrap && wrap.querySelector(".select-button")) || firstInvalid;
        target.focus();
        target.scrollIntoView({ block: "center" });
      }
    });
  });

  // 2. Theme Toggle
  var themeBtn = document.getElementById("themeToggleBtn");
  var sunIcon = document.getElementById("themeIconSun");
  var moonIcon = document.getElementById("themeIconMoon");
  var themeText = document.getElementById("themeToggleText");

  function updateThemeUI(theme) {
    if (!themeBtn) return;
    var themeColorMeta = document.querySelector('meta[name="theme-color"]');
    if (themeColorMeta) {
      themeColorMeta.setAttribute("content", theme === "dark" ? "#0d1117" : "#f7f8fa");
    }
    if (theme === "dark") {
      if (sunIcon) sunIcon.style.display = "inline-block";
      if (moonIcon) moonIcon.style.display = "none";
      if (themeText) themeText.textContent = "Light";
    } else {
      if (sunIcon) sunIcon.style.display = "none";
      if (moonIcon) moonIcon.style.display = "inline-block";
      if (themeText) themeText.textContent = "Dark";
    }
  }

  var currentTheme = document.documentElement.getAttribute("data-theme") || "light";
  updateThemeUI(currentTheme);

  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      var current = document.documentElement.getAttribute("data-theme") || "light";
      var nextTheme = current === "dark" ? "light" : "dark";
      document.documentElement.setAttribute("data-theme", nextTheme);
      try {
        localStorage.setItem("portfolio_theme", nextTheme);
      } catch (error) {}
      updateThemeUI(nextTheme);
    });
  }

  // 2. Mobile Navigation Drawer + Backdrop
  var navToggle = document.getElementById("mobileNavToggle");
  var navClose = document.getElementById("mobileNavClose");
  var navigation = document.getElementById("primary-navigation");
  var backdrop = document.getElementById("sidebarBackdrop");

  function closeMobileNav(returnFocus) {
    document.body.classList.remove("nav-open");
    if (navToggle) {
      navToggle.setAttribute("aria-expanded", "false");
      if (returnFocus) navToggle.focus();
    }
  }

  if (navToggle && navigation) {
    navToggle.addEventListener("click", function () {
      var isOpen = document.body.classList.toggle("nav-open");
      navToggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });

    navigation.addEventListener("click", function (event) {
      if (event.target.closest("a")) {
        closeMobileNav(false);
      }
    });

    if (navClose) {
      navClose.addEventListener("click", function () {
        closeMobileNav(true);
      });
    }

    if (backdrop) {
      backdrop.addEventListener("click", function () {
        closeMobileNav(true);
      });
    }

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && document.body.classList.contains("nav-open")) {
        closeMobileNav(true);
      }
    });
  }

  // 3. Dismissible Alert Banners
  document.querySelectorAll(".alert-dismiss").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var alertEl = btn.closest(".alert");
      if (!alertEl) return;
      alertEl.style.opacity = "0";
      alertEl.style.transform = "translateY(-4px)";
      setTimeout(function () {
        alertEl.remove();
      }, reducedMotion ? 0 : 180);
    });
  });

  // 4. Accessible Custom Confirmation Modal
  var confirmModal = document.getElementById("confirmModal");
  var confirmMsg = document.getElementById("confirmModalMessage");
  var confirmAccept = document.getElementById("confirmModalAccept");
  var confirmCancel = document.getElementById("confirmModalCancel");
  var confirmClose = document.getElementById("confirmModalClose");
  var pendingForm = null;
  var lastFocusedBeforeModal = null;

  function closeConfirmModal() {
    if (!confirmModal) return;
    confirmModal.hidden = true;
    pendingForm = null;
    if (lastFocusedBeforeModal) {
      lastFocusedBeforeModal.focus();
      lastFocusedBeforeModal = null;
    }
  }

  if (confirmModal && confirmMsg && confirmAccept) {
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        if (form.dataset.confirmed === "true") {
          return;
        }
        event.preventDefault();
        pendingForm = form;
        lastFocusedBeforeModal = document.activeElement;
        confirmMsg.textContent = form.getAttribute("data-confirm") || "Are you sure you want to continue?";
        confirmModal.hidden = false;
        confirmAccept.focus();
      });
    });

    confirmAccept.addEventListener("click", function () {
      if (pendingForm) {
        var targetForm = pendingForm;
        targetForm.dataset.confirmed = "true";
        closeConfirmModal();
        targetForm.submit();
      }
    });

    if (confirmCancel) confirmCancel.addEventListener("click", closeConfirmModal);
    if (confirmClose) confirmClose.addEventListener("click", closeConfirmModal);

    confirmModal.addEventListener("click", function (event) {
      if (event.target === confirmModal) {
        closeConfirmModal();
      }
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !confirmModal.hidden) {
        closeConfirmModal();
      }
    });
  }

  // 5. Rolling digit (odometer) numbers for KPI figures
  document.querySelectorAll("[data-countup]").forEach(function (el) {
    var target = parseFloat(el.getAttribute("data-countup") || "0");
    if (isNaN(target) || target === 0 || reducedMotion) return;
    var prefix = el.getAttribute("data-prefix") || "";
    var decimals = parseInt(el.getAttribute("data-decimals") || "2", 10);
    var sign = target < 0 ? "-" : "";
    var formatted = Math.abs(target).toLocaleString("en-IN", {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    });
    el.setAttribute("aria-label", sign + prefix + formatted);
    el.textContent = "";

    var numberWrap = document.createElement("span");
    numberWrap.className = "odo-number";
    numberWrap.setAttribute("aria-hidden", "true");

    var prefixEl = document.createElement("span");
    prefixEl.className = "odo-prefix";
    prefixEl.textContent = sign + prefix;
    numberWrap.appendChild(prefixEl);

    var digitIndex = 0;
    formatted.split("").forEach(function (ch) {
      if (/[0-9]/.test(ch)) {
        var col = document.createElement("span");
        col.className = "odo-col";
        col.setAttribute("aria-hidden", "true");
        var strip = document.createElement("span");
        strip.className = "odo-strip";
        strip.style.setProperty("--odo-digit", ch);
        strip.style.transitionDelay = digitIndex * 35 + "ms";
        for (var d = 0; d <= 9; d++) {
          var digit = document.createElement("span");
          digit.className = "odo-digit";
          digit.textContent = d;
          strip.appendChild(digit);
        }
        col.appendChild(strip);
        numberWrap.appendChild(col);
        digitIndex++;
      } else {
        var separator = document.createElement("span");
        separator.className = "odo-static";
        separator.setAttribute("aria-hidden", "true");
        separator.textContent = ch;
        numberWrap.appendChild(separator);
      }
    });

    el.appendChild(numberWrap);
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        el.classList.add("odo-animate");
      });
    });
  });

  // 6. Interactive SVG Donut Chart Hover/Focus
  var donutWrap = document.querySelector("[data-donut-chart]");
  if (donutWrap) {
    var centerLabel = document.getElementById("donutCenterLabel");
    var centerValue = document.getElementById("donutCenterValue");
    var defaultLabel = centerLabel ? centerLabel.textContent : "";
    var defaultValue = centerValue ? centerValue.textContent : "";

    donutWrap.querySelectorAll(".donut-segment").forEach(function (seg) {
      function activate() {
        if (centerLabel) centerLabel.textContent = seg.getAttribute("data-value") || "";
        if (centerValue) centerValue.textContent = (seg.getAttribute("data-label") || "") + " · " + (seg.getAttribute("data-percent") || "");
      }
      function reset() {
        if (centerLabel) centerLabel.textContent = defaultLabel;
        if (centerValue) centerValue.textContent = defaultValue;
      }
      seg.addEventListener("mouseenter", activate);
      seg.addEventListener("focus", activate);
      seg.addEventListener("mouseleave", reset);
      seg.addEventListener("blur", reset);
    });
  }

  // 7. Live Holdings P/L Preview Calculator
  var addHoldingForm = document.getElementById("addHoldingForm");
  if (addHoldingForm) {
    var companySelect = document.getElementById("company_id");
    var qtyInput = document.getElementById("add_quantity");
    var priceInput = document.getElementById("add_purchase_price");
    var previewBox = document.getElementById("holdingPreview");
    var previewInvested = document.getElementById("previewInvested");
    var previewMarket = document.getElementById("previewMarket");
    var previewPL = document.getElementById("previewPL");

    function updateHoldingPreview() {
      if (!companySelect || !qtyInput || !priceInput || !previewBox) return;
      var selectedOption = companySelect.options[companySelect.selectedIndex];
      var currentPrice = parseFloat(selectedOption ? (selectedOption.getAttribute("data-price") || "0") : "0");
      var qty = parseInt(qtyInput.value || "0", 10);
      var purchasePrice = parseFloat(priceInput.value || "0");

      if (qty > 0 && purchasePrice > 0 && currentPrice >= 0 && companySelect.value !== "") {
        var invested = qty * purchasePrice;
        var market = qty * currentPrice;
        var pl = market - invested;
        previewBox.hidden = false;
        previewInvested.textContent = "Rs. " + invested.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        previewMarket.textContent = "Rs. " + market.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        previewPL.textContent = (pl >= 0 ? "+" : "−") + "Rs. " + Math.abs(pl).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        previewPL.className = pl >= 0 ? "value-positive" : "value-negative";
      } else {
        previewBox.hidden = true;
      }
    }

    if (companySelect) companySelect.addEventListener("change", updateHoldingPreview);
    if (qtyInput) qtyInput.addEventListener("input", updateHoldingPreview);
    if (priceInput) priceInput.addEventListener("input", updateHoldingPreview);
  }

  // 7b. Inline holding edit: live market value / P&L while typing
  var editQtyInput = document.getElementById("edit_quantity");
  var editPriceInput = document.getElementById("edit_purchase_price");
  if (editQtyInput && editPriceInput) {
    var editRow = editQtyInput.closest("tr");
    var inlineMarketCell = document.getElementById("inlineMarketCell");
    var inlineProfitCell = document.getElementById("inlineProfitCell");
    function formatRs(value) {
      return "Rs. " + value.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function updateInlineEdit() {
      var currentPrice = parseFloat(editRow.getAttribute("data-current-price") || "0");
      var qty = parseInt(editQtyInput.value || "0", 10);
      var price = parseFloat(editPriceInput.value || "0");
      if (!(qty > 0) || !(price > 0)) return;
      var market = qty * currentPrice;
      var profit = market - qty * price;
      if (inlineMarketCell) inlineMarketCell.textContent = formatRs(market);
      if (inlineProfitCell) {
        inlineProfitCell.textContent = (profit > 0 ? "+" : profit < 0 ? "\u2212" : "") + formatRs(Math.abs(profit));
        inlineProfitCell.className = "numeric-cell " + (profit > 0 ? "value-positive" : profit < 0 ? "value-negative" : "");
      }
    }
    editQtyInput.addEventListener("input", updateInlineEdit);
    editPriceInput.addEventListener("input", updateInlineEdit);
  }

  // 7c. Click-to-copy BOID badges
  document.querySelectorAll("[data-copy-value]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var value = btn.getAttribute("data-copy-value") || "";
      function showCopied() {
        var original = btn.textContent;
        btn.classList.add("is-copied");
        btn.textContent = "Copied";
        setTimeout(function () {
          btn.classList.remove("is-copied");
          btn.textContent = original;
        }, 1200);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(showCopied).catch(function () {});
      } else {
        var ta = document.createElement("textarea");
        ta.value = value;
        document.body.appendChild(ta);
        ta.select();
        try {
          document.execCommand("copy");
          showCopied();
        } catch (err) {}
        ta.remove();
      }
    });
  });

  // 8. Client-Side Sortable Tables
  document.querySelectorAll("[data-sortable-table]").forEach(function (table) {
    var headers = table.querySelectorAll("thead th[data-sort]");
    headers.forEach(function (th, colIndex) {
      function sortColumn() {
        var tbody = table.querySelector("tbody");
        if (!tbody) return;
        var rows = Array.prototype.slice.call(tbody.querySelectorAll("tr"));
        var sortType = th.getAttribute("data-sort") || "text";
        var currentDir = th.getAttribute("aria-sort") === "ascending" ? "descending" : "ascending";

        headers.forEach(function (h) { h.removeAttribute("aria-sort"); });
        th.setAttribute("aria-sort", currentDir);

        rows.sort(function (a, b) {
          var cellA = a.children[colIndex];
          var cellB = b.children[colIndex];
          var valA = cellA ? (cellA.getAttribute("data-sort-val") || cellA.textContent.trim()) : "";
          var valB = cellB ? (cellB.getAttribute("data-sort-val") || cellB.textContent.trim()) : "";

          if (sortType === "num") {
            var numA = parseFloat(valA) || 0;
            var numB = parseFloat(valB) || 0;
            return currentDir === "ascending" ? numA - numB : numB - numA;
          }
          return currentDir === "ascending"
            ? valA.localeCompare(valB, undefined, { sensitivity: "base" })
            : valB.localeCompare(valA, undefined, { sensitivity: "base" });
        });

        rows.forEach(function (row) { tbody.appendChild(row); });
      }

      th.addEventListener("click", sortColumn);
      th.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          sortColumn();
        }
      });
    });
  });

  // 9. Pagination (news feed + data tables)
  function createPagination(options) {
    var perPage = Math.max(1, parseInt(options.perPage || "8", 10) || 8);
    var page = 1;
    var scheduled = false;

    var nav = document.createElement("nav");
    nav.className = "pagination";
    nav.setAttribute("aria-label", options.label || "Pagination");
    var info = document.createElement("span");
    info.className = "pagination-info";
    info.setAttribute("aria-live", "polite");
    var controls = document.createElement("div");
    controls.className = "pagination-pages";
    nav.appendChild(info);
    nav.appendChild(controls);
    options.anchor.parentNode.insertBefore(nav, options.anchor.nextSibling);

    function pageNumbers(totalPages) {
      var pages = [];
      if (totalPages <= 7) {
        for (var i = 1; i <= totalPages; i++) pages.push(i);
        return pages;
      }
      pages.push(1);
      var start = Math.max(2, page - 1);
      var end = Math.min(totalPages - 1, page + 1);
      if (start > 2) pages.push("…");
      for (var p = start; p <= end; p++) pages.push(p);
      if (end < totalPages - 1) pages.push("…");
      pages.push(totalPages);
      return pages;
    }

    function render() {
      var items = options.getItems();
      var total = items.length;
      var totalPages = Math.max(1, Math.ceil(total / perPage));
      if (page > totalPages) page = totalPages;
      if (page < 1) page = 1;
      var startIndex = (page - 1) * perPage;
      items.forEach(function (item, index) {
        item.style.display = index >= startIndex && index < startIndex + perPage ? "" : "none";
      });
      nav.hidden = total <= perPage;
      controls.innerHTML = "";
      if (total === 0) {
        info.textContent = "";
        return;
      }
      info.textContent = "Showing " + (startIndex + 1) + "–" + Math.min(startIndex + perPage, total) + " of " + total;

      function makeButton(text, targetPage, opts) {
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "pagination-btn" + (opts && opts.active ? " is-active" : "");
        btn.textContent = text;
        if (opts && opts.label) btn.setAttribute("aria-label", opts.label);
        if (opts && opts.active) btn.setAttribute("aria-current", "page");
        if (opts && opts.disabled) btn.disabled = true;
        btn.addEventListener("click", function () {
          page = targetPage;
          render();
        });
        return btn;
      }

      controls.appendChild(makeButton("← Prev", page - 1, { label: "Previous page", disabled: page === 1 }));
      pageNumbers(totalPages).forEach(function (p) {
        if (p === "…") {
          var ellipsis = document.createElement("span");
          ellipsis.className = "pagination-ellipsis";
          ellipsis.textContent = "…";
          controls.appendChild(ellipsis);
        } else {
          controls.appendChild(makeButton(String(p), p, { label: "Page " + p, active: p === page }));
        }
      });
      controls.appendChild(makeButton("Next →", page + 1, { label: "Next page", disabled: page === totalPages }));
    }

    function schedule(resetPage) {
      if (resetPage) page = 1;
      if (scheduled) return;
      scheduled = true;
      window.requestAnimationFrame(function () {
        scheduled = false;
        render();
      });
    }

    return {
      render: render,
      schedule: schedule,
      setPage: function (p) {
        page = p;
      },
    };
  }

  document.querySelectorAll("table[data-paginate]").forEach(function (table) {
    var tbody = table.querySelector("tbody");
    if (!tbody) return;
    var pageSize = parseInt(table.getAttribute("data-page-size") || "8", 10) || 8;
    var caption = table.querySelector("caption");
    var pager = createPagination({
      perPage: String(pageSize),
      label: (caption ? caption.textContent.trim() + " pages" : "Table pages"),
      anchor: table.closest(".holdings-table-wrap") || table,
      getItems: function () {
        return Array.prototype.slice.call(tbody.querySelectorAll("tr")).filter(function (row) {
          return !row.hidden;
        });
      },
    });
    var rows = Array.prototype.slice.call(tbody.querySelectorAll("tr"));
    var editingIndex = rows.findIndex(function (row) {
      return row.classList.contains("editing-row");
    });
    if (editingIndex > -1) {
      pager.setPage(Math.floor(editingIndex / pageSize) + 1);
    }
    pager.render();
    if (window.MutationObserver) {
      var observer = new MutationObserver(function () {
        pager.schedule(true);
      });
      observer.observe(tbody, { childList: true, subtree: true, attributes: true, attributeFilter: ["hidden"] });
    }
  });

  var newsList = document.querySelector(".news-list");
  if (newsList) {
    var newsPager = createPagination({
      perPage: newsList.getAttribute("data-page-size") || "4",
      label: "News pages",
      anchor: newsList,
      getItems: function () {
        return Array.prototype.slice.call(newsList.querySelectorAll(".news-entry"));
      },
    });
    newsPager.render();
  }

});
