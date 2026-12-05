// HelpDesk Lite browser interactions.
// PHP renders the page content; JavaScript manages lightweight
// interface preferences and navigation interactions.

(() => {
    const appShell = document.querySelector("[data-app-shell]");
    const sidebarToggle = document.querySelector("[data-sidebar-toggle]");
    const sidebarBackdrop = document.querySelector("[data-sidebar-backdrop]");
    const themeToggle = document.querySelector("[data-theme-toggle]");
    const documentationLink = document.querySelector("[data-documentation-link]");

    const SETTINGS_KEY = "helpdesk-settings";

    const DEFAULT_SETTINGS = {
        defaultPriority: "Medium",
        compactTables: false,
        emailNotifications: true,
        ticketUpdates: true,
        assignmentNotifications: true,
    };

    // Safely read settings saved in this browser.
    function readSettings() {
        try {
            const saved = JSON.parse(
                localStorage.getItem(SETTINGS_KEY) || "{}"
            );

            if (saved && typeof saved === "object" && !Array.isArray(saved)) {
                return { ...DEFAULT_SETTINGS, ...saved };
            }
        } catch {
            // Fall back to defaults when storage is unavailable or invalid.
        }

        return { ...DEFAULT_SETTINGS };
    }

    let preferences = readSettings();

    // Store the selected theme and notify any settings controls.
    function applyTheme(theme, persist = true) {
        const safeTheme = theme === "dark" ? "dark" : "light";

        document.documentElement.dataset.theme = safeTheme;

        if (persist) {
            try {
                localStorage.setItem("helpdesk-theme", safeTheme);
            } catch {
                // The current page still changes theme if storage is disabled.
            }
        }

        const themeSelect = document.querySelector("[data-setting-theme]");

        if (themeSelect) {
            themeSelect.value = safeTheme;
        }
    }

    // Apply preferences that affect the current page layout.
    function applyPreferences() {
        document.body.classList.toggle(
            "compact-tables",
            preferences.compactTables === true
        );

        const ticketPriority = document.querySelector("[data-ticket-priority]");

        if (
        ticketPriority &&
        ticketPriority.dataset.useDefaultPriority === "true" &&
        ["Low", "Medium", "High", "Urgent"].includes(preferences.defaultPriority)
        ) {
        ticketPriority.value = preferences.defaultPriority;
        }
    }

    // Read the theme chosen in the initial HTML script.
    applyTheme(document.documentElement.dataset.theme || "light", false);
    applyPreferences();

    // Mobile navigation.
    function setSidebarOpen(isOpen) {
        appShell?.classList.toggle("sidebar-open", isOpen);
    }

    sidebarToggle?.addEventListener("click", () => {
        const isOpen = appShell?.classList.contains("sidebar-open") ?? false;
        setSidebarOpen(!isOpen);
    });

    sidebarBackdrop?.addEventListener("click", () => {
        setSidebarOpen(false);
    });

    document.querySelectorAll(".sidebar-link").forEach((link) => {
        link.addEventListener("click", () => setSidebarOpen(false));
    });

    // The header theme button and Settings page share the same theme.
    themeToggle?.addEventListener("click", () => {
        const currentTheme = document.documentElement.dataset.theme;
        applyTheme(currentTheme === "dark" ? "light" : "dark");
    });

    // Direct the documentation icon to the separate documentation service,
    // retaining the current hostname when using localhost or a LAN address.
    if (documentationLink) {
        const docsUrl = new URL(window.location.href);

        docsUrl.port = "8081";
        docsUrl.pathname = "/";
        docsUrl.search = "";
        docsUrl.hash = "";

        documentationLink.href = docsUrl.toString();
    }

    // Load saved preferences into the Settings form.
    const settingsForm = document.querySelector("[data-settings-form]");
    const settingsMessage = document.querySelector("[data-settings-message]");
    const settingsReset = document.querySelector("[data-settings-reset]");

    function fillSettingsForm() {
        if (!settingsForm) {
            return;
        }

        const themeSelect = settingsForm.querySelector("[data-setting-theme]");

        if (themeSelect) {
            themeSelect.value =
                document.documentElement.dataset.theme === "dark"
                    ? "dark"
                    : "light";
        }

        settingsForm.querySelectorAll("[data-setting]").forEach((control) => {
            const key = control.dataset.setting;

            if (!(key in preferences)) {
                return;
            }

            if (control.type === "checkbox") {
                control.checked = preferences[key] === true;
            } else {
                control.value = String(preferences[key]);
            }
        });
    }

    function showSettingsMessage(message) {
        if (!settingsMessage) {
            return;
        }

        settingsMessage.textContent = message;
        settingsMessage.hidden = false;
    }

    fillSettingsForm();

    settingsForm?.addEventListener("submit", (event) => {
        event.preventDefault();

        const nextPreferences = { ...DEFAULT_SETTINGS };

        settingsForm.querySelectorAll("[data-setting]").forEach((control) => {
            const key = control.dataset.setting;

            if (!(key in nextPreferences)) {
                return;
            }

            if (control.type === "checkbox") {
                nextPreferences[key] = control.checked;
            } else {
                nextPreferences[key] = control.value;
            }
        });

        // Keep the default priority within the permitted options.
        const allowedPriorities = ["Low", "Medium", "High", "Urgent"];

        if (!allowedPriorities.includes(nextPreferences.defaultPriority)) {
            nextPreferences.defaultPriority = "Medium";
        }

        const themeSelect = settingsForm.querySelector("[data-setting-theme]");
        const selectedTheme = themeSelect?.value === "dark" ? "dark" : "light";

        try {
            localStorage.setItem(SETTINGS_KEY, JSON.stringify(nextPreferences));
            localStorage.setItem("helpdesk-theme", selectedTheme);

            preferences = nextPreferences;

            applyTheme(selectedTheme, false);
            applyPreferences();

            showSettingsMessage("Preferences saved in this browser.");
        } catch {
            showSettingsMessage(
                "Could not save preferences. Check whether browser storage is available."
            );
        }
    });

    settingsReset?.addEventListener("click", () => {
        preferences = { ...DEFAULT_SETTINGS };

        try {
            localStorage.removeItem(SETTINGS_KEY);
            localStorage.setItem("helpdesk-theme", "light");
        } catch {
            // Still apply defaults to the current page.
        }

        applyTheme("light", false);
        applyPreferences();
        fillSettingsForm();

        showSettingsMessage("Default preferences restored.");
    });
})();