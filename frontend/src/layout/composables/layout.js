import { computed, reactive } from "vue";

// Cargar preferencia guardada en localStorage si existe (estilo YouTube/GitHub)
const isClient = typeof window !== "undefined";
const savedDarkTheme = isClient ? localStorage.getItem("cfchm_dark_theme") === "true" : false;

// Aplicar inmediatamente la clase al HTML para evitar parpadeo blanco (FOUC)
if (isClient && savedDarkTheme) {
    document.documentElement.classList.add("app-dark");
}

const savedPrimary = isClient ? (localStorage.getItem("cfchm_primary_color") || "emerald") : "emerald";
const savedSurface = isClient ? localStorage.getItem("cfchm_surface_color") : null;
const savedPreset = isClient ? (localStorage.getItem("cfchm_preset") || "Aura") : "Aura";
const savedMenuMode = isClient ? (localStorage.getItem("cfchm_menu_mode") || "static") : "static";

const layoutConfig = reactive({
    preset: savedPreset,
    primary: savedPrimary,
    surface: savedSurface,
    darkTheme: savedDarkTheme,
    menuMode: savedMenuMode
});

const layoutState = reactive({
    staticMenuInactive: false,
    overlayMenuActive: false,
    profileSidebarVisible: false,
    configSidebarVisible: false,
    sidebarExpanded: false,
    menuHoverActive: false,
    activeMenuItem: null,
    activePath: null
});

export function useLayout() {
    const toggleDarkMode = () => {
        if (!document.startViewTransition) {
            executeDarkModeToggle();
            return;
        }

        document.startViewTransition(() => executeDarkModeToggle());
    };

    const executeDarkModeToggle = () => {
        layoutConfig.darkTheme = !layoutConfig.darkTheme;
        document.documentElement.classList.toggle("app-dark");
        try {
            localStorage.setItem("cfchm_dark_theme", layoutConfig.darkTheme ? "true" : "false");
        } catch (e) {
            console.error("Error al guardar darkTheme en localStorage:", e);
        }
    };

    const toggleMenu = () => {
        if (isDesktop()) {
            if (layoutConfig.menuMode === "static") {
                layoutState.staticMenuInactive = !layoutState.staticMenuInactive;
            }

            if (layoutConfig.menuMode === "overlay") {
                layoutState.overlayMenuActive = !layoutState.overlayMenuActive;
            }
        } else {
            layoutState.mobileMenuActive = !layoutState.mobileMenuActive;
        }
    };

    const toggleConfigSidebar = () => {
        layoutState.configSidebarVisible = !layoutState.configSidebarVisible;
    };

    const hideMobileMenu = () => {
        layoutState.mobileMenuActive = false;
    };

    const changeMenuMode = (event) => {
        const val = event.value || event;
        layoutConfig.menuMode = val;
        try {
            localStorage.setItem("cfchm_menu_mode", val);
        } catch (e) {}
        layoutState.staticMenuInactive = false;
        layoutState.mobileMenuActive = false;
        layoutState.sidebarExpanded = false;
        layoutState.menuHoverActive = false;
        layoutState.anchored = false;
    };

    const isDarkTheme = computed(() => layoutConfig.darkTheme);
    const isDesktop = () => window.innerWidth > 991;

    const hasOpenOverlay = computed(() => layoutState.overlayMenuActive);

    return {
        layoutConfig,
        layoutState,
        isDarkTheme,
        toggleDarkMode,
        toggleConfigSidebar,
        toggleMenu,
        hideMobileMenu,
        changeMenuMode,
        isDesktop,
        hasOpenOverlay
    };
}
