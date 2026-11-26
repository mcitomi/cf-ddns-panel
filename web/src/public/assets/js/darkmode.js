(function () {
    const storageKey = "cfddns-theme";
    const root = document.documentElement;
    const toggleButton = document.getElementById("theme-toggle-btn");

    function getStoredTheme() {
        const storedTheme = localStorage.getItem(storageKey);
        return storedTheme === "dark" ? "dark" : "light";
    }

    function applyTheme(theme) {
        root.setAttribute("data-bs-theme", theme);
        if (toggleButton) {
            toggleButton.textContent = "Mode: " + (theme === "dark" ? "Dark" : "Light");
        }
    }

    const initialTheme = getStoredTheme();
    applyTheme(initialTheme);

    if (toggleButton) {
        toggleButton.addEventListener("click", function () {
            const currentTheme = root.getAttribute("data-bs-theme") === "dark" ? "dark" : "light";
            const nextTheme = currentTheme === "dark" ? "light" : "dark";
            localStorage.setItem(storageKey, nextTheme);
            applyTheme(nextTheme);
        });
    }
})();