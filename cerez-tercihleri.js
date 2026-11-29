(() => {
    const panel = document.querySelector('[data-cerez-panel]');
    const ayarDugmeleri = document.querySelectorAll('[data-cerez-ayar]');
    const harita = document.querySelector('[data-cerez-harita]');
    const depolamaAnahtari = 'aris-pati.cerez-tercihi.v1';
    const baslik = panel.querySelector('h2');
    let secim;
    let acanDugme;

    try {
        secim = localStorage.getItem(depolamaAnahtari);
    } catch {
        secim = null;
    }

    function haritayiGuncelle() {
        if (!harita) return;

        const izinVar = secim === 'kabul';
        const bilgi = document.querySelector('[data-cerez-harita-bilgi]');
        bilgi.hidden = izinVar;
        if (!izinVar) {
            harita.replaceChildren();
        } else if (!harita.firstElementChild) {
            const sablon = document.querySelector('[data-cerez-harita-sablon]');
            harita.append(sablon.content.cloneNode(true));
        }
    }

    ayarDugmeleri.forEach((dugme) => {
        dugme.hidden = false;
        dugme.addEventListener('click', (olay) => {
            olay.preventDefault();
            acanDugme = dugme;
            panel.hidden = false;
            baslik.focus();
        });
    });

    panel.querySelectorAll('[data-cerez-secim]').forEach((dugme) => {
        dugme.addEventListener('click', () => {
            secim = dugme.dataset.cerezSecim;
            try {
                localStorage.setItem(depolamaAnahtari, secim);
            } catch {
                // Tarayıcı depolamayı kapattıysa tercih bu sayfada uygulanır.
            }
            haritayiGuncelle();
            panel.hidden = true;
            (acanDugme ?? ayarDugmeleri[0]).focus();
            acanDugme = null;
        });
    });

    panel.hidden = secim === 'kabul' || secim === 'ret';
    haritayiGuncelle();
})();
