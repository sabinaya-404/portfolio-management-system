(() => {
  "use strict";

  document.querySelectorAll("[data-password-toggle]").forEach((button) => {
    const field = button.closest(".password-field");
    const input = field ? field.querySelector("input") : null;
    if (!input) return;

    button.addEventListener("click", () => {
      const isShowing = input.type === "text";
      input.type = isShowing ? "password" : "text";
      button.classList.toggle("is-showing", !isShowing);
      button.setAttribute("aria-pressed", String(!isShowing));
      button.setAttribute(
        "aria-label",
        isShowing ? "Show password" : "Hide password",
      );
      input.focus();
    });
  });
})();
