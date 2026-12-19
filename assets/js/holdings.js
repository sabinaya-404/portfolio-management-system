// Holdings form: async save/delete with live-region feedback.
    document.addEventListener("DOMContentLoaded", function () {
        const liveRegion = document.getElementById("holdingsLiveRegion");
        document.querySelectorAll("[data-holdings-form]").forEach(function (form) {
            form.addEventListener("submit", async function (event) {
                const submitter = event.submitter;
                if (submitter && submitter.hasAttribute("data-delete-holding")
                    && !window.confirm("Delete this holding? This action cannot be undone.")) {
                    event.preventDefault();
                    return;
                }
                if (!window.fetch) {
                    return;
                }
                event.preventDefault();
                form.setAttribute("aria-busy", "true");
                if (submitter) {
                    submitter.disabled = true;
                    submitter.dataset.originalText = submitter.textContent;
                    submitter.textContent = "Saving…";
                }
                if (liveRegion) {
                    liveRegion.textContent = "Saving holding…";
                }
                const data = new FormData(form);
                if (submitter && submitter.name) {
                    data.set(submitter.name, submitter.value);
                }
                try {
                    const response = await fetch("holdings.php", {
                        method: "POST",
                        headers: { "Accept": "application/json" },
                        body: data
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || "Unable to save holding.");
                    }
                    if (liveRegion) {
                        liveRegion.textContent = result.message;
                    }
                    window.location.reload();
                } catch (error) {
                    if (liveRegion) {
                        liveRegion.textContent = error.message;
                    }
                    if (submitter) {
                        submitter.disabled = false;
                        submitter.textContent = submitter.dataset.originalText || "Save";
                    }
                    form.removeAttribute("aria-busy");
                }
            });
        });
    });
    
