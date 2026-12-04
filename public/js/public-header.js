(function () {
    var header = document.getElementById('siteHeader');
    if (!header) return;

    var root = document.documentElement;
    var ticking = false;

    function updateHeader() {
        header.classList.toggle('is-scrolled', window.scrollY > 18);
        ticking = false;
    }

    function requestUpdate() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(updateHeader);
    }

    window.addEventListener('scroll', requestUpdate, { passive: true });
    updateHeader();

    // HP (Android/iPhone) selalu memakai header ringkas. Laptop/tablet: ringkas atau tidaknya diatur CSS
    // (media query lebar <= 760px), sehingga tidak bergantung pada skrip ini.
    if (/Android.+Mobile|iPhone|iPod/i.test(navigator.userAgent)) root.classList.add('hdr-phone');
})();
