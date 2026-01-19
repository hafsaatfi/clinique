// Gestion des erreurs de console liées au tracking prevention
// Ces erreurs sont normales et n'affectent pas le fonctionnement de l'application

(function () {
    // Intercepter les erreurs de tracking prevention
    const originalConsoleError = console.error;
    console.error = function (...args) {
        // Filtrer les erreurs de tracking prevention
        const message = args.join(" ");
        if (
            message.includes("Tracking Prevention blocked access to storage") ||
            message.includes("Failed to get main domain")
        ) {
            // Ces erreurs sont attendues et peuvent être ignorées
            return;
        }
        // Pour toutes les autres erreurs, utiliser le comportement normal
        originalConsoleError.apply(console, args);
    };

    // Intercepter les warnings similaires
    const originalConsoleWarn = console.warn;
    console.warn = function (...args) {
        const message = args.join(" ");
        if (
            message.includes("Tracking Prevention blocked access to storage") ||
            message.includes("Failed to get main domain")
        ) {
            return;
        }
        originalConsoleWarn.apply(console, args);
    };
})();
