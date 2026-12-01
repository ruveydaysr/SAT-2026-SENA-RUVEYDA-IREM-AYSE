(() => {
    const uyari = document.querySelector('[data-giris-sayaci]');
    const sure = uyari?.querySelector('[data-giris-suresi]');
    const dugme = document.querySelector('button[type="submit"][name="giris"]');
    if (!sure || !dugme) return;

    const bitis = performance.now() + Number(uyari.dataset.girisSayaci) * 1000;
    dugme.disabled = true;

    function sayaciGuncelle() {
        const kalan = Math.max(0, Math.ceil((bitis - performance.now()) / 1000));
        const gosterilen = kalan === 180 ? 179 : kalan;
        const dakika = String(Math.floor(gosterilen / 60)).padStart(2, '0');
        const saniye = String(gosterilen % 60).padStart(2, '0');

        if (kalan === 0) {
            uyari.hidden = true;
            dugme.disabled = false;
            return;
        }

        sure.textContent = dakika + ':' + saniye;
        window.setTimeout(sayaciGuncelle, 250);
    }

    sayaciGuncelle();
})();
