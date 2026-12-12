(() => {
    const openButton = document.getElementById("ws-open");
    const sidebar = document.getElementById("workspace-sidebar");
    if (!openButton || !sidebar) return;
    const closeButton = sidebar.querySelector("[data-menu-close]");
    function setOpen(open, returnFocus = true) {
        document.body.classList.toggle("ws-open", open);
        openButton.setAttribute("aria-expanded", String(open));
        if (open) closeButton.focus();
        else if (returnFocus) openButton.focus();
    }
    openButton.addEventListener("click", () => setOpen(true));
    document.querySelectorAll("[data-menu-close]").forEach(button => button.addEventListener("click", () => setOpen(false)));
    document.addEventListener("keydown", event => {
        if (!document.body.classList.contains("ws-open")) return;
        if (event.key === "Escape") setOpen(false);
        if (event.key === "Tab") {
            const stops = [...sidebar.querySelectorAll("a[href],button:not([disabled])")];
            const first = stops[0], last = stops[stops.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    matchMedia("(min-width: 768px)").addEventListener("change", event => { if (event.matches) setOpen(false, false); });
})();
document.querySelectorAll("[data-chart]").forEach(button => {
    button.addEventListener("click", () => {
        document.querySelectorAll("[data-chart]").forEach(option => option.setAttribute("aria-pressed", String(option === button)));
        document.querySelectorAll("[data-chart-panel]").forEach(panel => { panel.hidden = panel.dataset.chartPanel !== button.dataset.chart; });
    });
});
