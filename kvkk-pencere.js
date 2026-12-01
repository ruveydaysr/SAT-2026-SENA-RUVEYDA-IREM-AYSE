(() => {
    const baglanti = document.getElementById('kvkk-metnini-ac');
    const pencere = document.getElementById('kvkk-pencere');
    if (!baglanti || typeof pencere?.showModal !== 'function') return;

    baglanti.addEventListener('click', (olay) => {
        olay.preventDefault();
        pencere.showModal();
        pencere.scrollTop = 0;
    });

    pencere.addEventListener('close', () => {
        baglanti.focus({ preventScroll: true });
    });
})();
