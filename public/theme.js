// Loaded blocking in <head> so the saved theme applies before first paint.
(function () {
    try {
        var theme = localStorage.getItem('theme');
        if (theme === 'light' || theme === 'dark') {
            document.documentElement.dataset.theme = theme;
        }
    } catch (e) {
        // Storage can be unavailable; the system theme still applies.
    }
})();
